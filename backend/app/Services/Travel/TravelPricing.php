<?php

namespace App\Services\Travel;

use App\Enums\TravelZone;
use App\Exceptions\BusinessRuleException;
use App\Models\InsuredPerson;
use App\Models\User;
use App\Services\Pricing\TravelQuoteService;
use App\Services\Travel\EuroAssist\EuroAssistClient;
use App\Services\Travel\EuroAssist\EuroAssistDraft;
use App\Services\Travel\EuroAssist\EuroAssistErrorType;
use App\Services\Travel\EuroAssist\EuroAssistException;
use App\Services\Travel\EuroAssist\EuroAssistLookups;
use App\Services\Travel\EuroAssist\EuroAssistNationalityNotListed;
use App\Services\Travel\EuroAssist\EuroAssistPolicyInput;
use App\Services\Travel\EuroAssist\EuroAssistTraveller;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * The price of a travel policy for the customer's chosen travellers.
 *
 * Our table (zone × trip length) always decides which trips are offered. With the Euro Assist link on,
 * the price is Euro Assist's: a draft policy is created there (they calculate the premium from each
 * traveller's age) and kept for the same customer, travellers and dates, so asking again or issuing
 * right after does not create another one. Issuing takes the draft over: one draft per policy.
 */
class TravelPricing
{
    public function __construct(
        private readonly TravelQuoteService $tariff,
        private readonly EuroAssistClient $euroAssist,
        private readonly Cache $cache,
    ) {}

    /**
     * @param  Collection<int, InsuredPerson>  $travellers  first = the main traveller
     * @param  bool  $forIssue  the policy is being created: take the draft over (it is not offered again)
     *
     * @throws BusinessRuleException
     */
    public function price(
        User $customer,
        TravelZone $zone,
        int $days,
        CarbonImmutable $start,
        Collection $travellers,
        bool $forIssue = false,
    ): TravelPrice {
        $withoutPassport = $travellers->filter(fn (InsuredPerson $person) => blank($person->passport_no));

        if ($withoutPassport->isNotEmpty()) {
            throw new BusinessRuleException(__('messages.travel.passport_required', [
                'names' => $this->names($withoutPassport),
            ]));
        }

        $quote = $this->tariff->quote($zone, $days, $travellers->count());

        if (! EuroAssistMode::current()->pricesAtProvider()) {
            return TravelPrice::fromTariff($quote);
        }

        $input = $this->input($customer, $zone, $days, $start, $travellers);

        return TravelPrice::fromDraft($quote, $this->draft($customer, $input, $forIssue));
    }

    /**
     * The price calculator, before any traveller is saved: each traveller's price by age (from tomorrow).
     *
     * With Euro Assist on, their price list is asked through a draft for a stand-in traveller of that age
     * (single policy; it is never published). The price for a zone, trip length and age is kept and shared
     * by all customers, so drafts are rarely created. A family or group priced at issue may differ a little.
     *
     * @param  list<CarbonImmutable>  $birthDates
     *
     * @throws BusinessRuleException
     */
    public function estimate(TravelZone $zone, int $days, array $birthDates): TravelEstimate
    {
        $quote = $this->tariff->quote($zone, $days, count($birthDates));
        $start = CarbonImmutable::parse(CarbonImmutable::now('Africa/Tripoli')->addDay()->toDateString());
        $source = EuroAssistMode::current()->pricesAtProvider() ? TravelPrice::SOURCE_EUROASSIST : TravelPrice::SOURCE_TARIFF;
        $lookups = null;
        $travellers = [];

        foreach ($birthDates as $birthDate) {
            $age = (int) $birthDate->diffInYears($start);

            $travellers[] = [
                'age' => $age,
                'premium' => $source === TravelPrice::SOURCE_TARIFF
                    ? (string) $quote->rate->price
                    : $this->agePrice($zone, $days, $start, $birthDate, $age, $lookups),
            ];
        }

        return new TravelEstimate($zone, $days, $travellers, $quote->currency, $source);
    }

    /**
     * Euro Assist's price for one traveller of this age: kept, or asked with a draft for a stand-in.
     *
     * @throws BusinessRuleException
     */
    private function agePrice(TravelZone $zone, int $days, CarbonImmutable $start, CarbonImmutable $birthDate, int $age, ?EuroAssistLookups &$lookups): string
    {
        $key = 'euroassist:estimate:'.substr(hash('sha256', (string) json_encode([
            config('insurance.euroassist.base_url'),
            config('insurance.euroassist.plan'),
            config('insurance.euroassist.zones')[$zone->value] ?? null,
            $days,
            $age,
        ])), 0, 24);
        $cached = $this->cache->get($key);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $context = ['estimate' => ['zone' => $zone->value, 'days' => $days, 'age' => $age]];

        try {
            $lookups ??= $this->euroAssist->lookups();
            $draft = $this->euroAssist->createDraft(EuroAssistPolicyInput::make($zone, $days, $start, [
                new EuroAssistTraveller('PRICE', 'ESTIMATE', $birthDate, 'X0000000', 'male', (string) config('countries.default')),
            ], $lookups));
        } catch (EuroAssistException $exception) {
            throw self::forCustomer($exception, $context);
        } catch (InvalidArgumentException $exception) {
            Log::error('Euro Assist: price estimate cannot be sent', [...$context, 'reason' => $exception->getMessage()]);

            throw new BusinessRuleException(__('messages.euroassist.unavailable'), 503);
        }

        Log::info('Euro Assist: draft created for a price estimate', [...$context, 'euroassist_policy_id' => $draft->id, 'premium' => $draft->premium]);
        $this->cache->put($key, $draft->premium, now()->addMinutes(max(1, (int) config('insurance.euroassist.estimate_minutes'))));

        return $draft->premium;
    }

    /**
     * Euro Assist's draft for these exact travellers and dates: the one created when the customer asked
     * for the price, or a new one.
     *
     * @throws BusinessRuleException
     */
    private function draft(User $customer, EuroAssistPolicyInput $input, bool $forIssue): EuroAssistDraft
    {
        $key = 'euroassist:draft:'.$customer->id.':'.$input->fingerprint();
        $cached = $forIssue ? $this->cache->pull($key) : $this->cache->get($key);

        if (is_array($cached) && isset($cached['id'], $cached['premium'])) {
            return new EuroAssistDraft($cached['id'], $cached['policy_no'] ?? null, $cached['premium'], $cached['currency'] ?? null);
        }

        try {
            $draft = $this->euroAssist->createDraft($input);
        } catch (EuroAssistException $exception) {
            throw self::forCustomer($exception, ['customer_id' => $customer->id]);
        }

        Log::info('Euro Assist: draft policy created', [
            'customer_id' => $customer->id,
            'euroassist_policy_id' => $draft->id,
            'premium' => $draft->premium,
        ]);

        if (! $forIssue) {
            $this->cache->put($key, [
                'id' => $draft->id,
                'policy_no' => $draft->policyNo,
                'premium' => $draft->premium,
                'currency' => $draft->currency,
            ], now()->addMinutes(max(1, (int) config('insurance.euroassist.quote_minutes'))));
        }

        return $draft;
    }

    /**
     * Euro Assist prints the passport names (the certificate is used for visas): Latin letters, and
     * gender and nationality are required. Nationalities and relationships go as their ids, from their
     * lists.
     *
     * @param  Collection<int, InsuredPerson>  $travellers
     *
     * @throws BusinessRuleException
     */
    private function input(User $customer, TravelZone $zone, int $days, CarbonImmutable $start, Collection $travellers): EuroAssistPolicyInput
    {
        $list = $travellers->map(fn (InsuredPerson $person) => EuroAssistTraveller::fromPerson($person));

        $notLatin = $list->reject(fn (EuroAssistTraveller $traveller) => $traveller->hasLatinName());

        if ($notLatin->isNotEmpty()) {
            throw new BusinessRuleException(__('messages.euroassist.latin_names_required', [
                'names' => $notLatin->map(fn (EuroAssistTraveller $traveller) => $traveller->name())->implode('، '),
            ]));
        }

        $incomplete = $list->reject(fn (EuroAssistTraveller $traveller) => $traveller->isComplete());

        if ($incomplete->isNotEmpty()) {
            throw new BusinessRuleException(__('messages.euroassist.details_missing', [
                'names' => $incomplete->map(fn (EuroAssistTraveller $traveller) => $traveller->name())->implode('، '),
            ]));
        }

        try {
            $lookups = $this->euroAssist->lookups();
        } catch (EuroAssistException $exception) {
            throw self::forCustomer($exception, ['customer_id' => $customer->id]);
        }

        try {
            return EuroAssistPolicyInput::make($zone, $days, $start, $list->values()->all(), $lookups);
        } catch (EuroAssistNationalityNotListed $exception) {
            Log::warning('Euro Assist: nationality not in their country list', ['reason' => $exception->getMessage()]);

            throw new BusinessRuleException(__('messages.euroassist.nationality_not_listed', ['names' => $exception->names()]));
        } catch (InvalidArgumentException $exception) {
            Log::error('Euro Assist: travel policy cannot be sent', ['reason' => $exception->getMessage()]);

            throw new BusinessRuleException(__('messages.euroassist.unavailable'), 503);
        }
    }

    /**
     * What the customer is told: Euro Assist's own reason for a refused request, otherwise "try again
     * later". Everything else (login, address, server) is for the logs.
     *
     * @param  array<string, mixed>  $context
     */
    public static function forCustomer(EuroAssistException $exception, array $context = []): BusinessRuleException
    {
        if ($exception->isNoPrice()) {
            Log::warning('Euro Assist has no price for this trip', [...$context, 'message' => $exception->providerMessage()]);

            return new BusinessRuleException(__('messages.euroassist.no_price'));
        }

        if ($exception->type === EuroAssistErrorType::Rejected && $exception->providerMessage() !== null) {
            Log::warning('Euro Assist refused a travel policy', [...$context, 'message' => $exception->providerMessage()]);

            return new BusinessRuleException(__('messages.euroassist.refused', ['message' => $exception->providerMessage()]));
        }

        Log::error('Euro Assist: request failed', [...$context, 'type' => $exception->type->value, 'error' => $exception->getMessage()]);

        return new BusinessRuleException(__('messages.euroassist.unavailable'), 503);
    }

    /**
     * @param  Collection<int, InsuredPerson>  $persons
     */
    private function names(Collection $persons): string
    {
        return $persons->map(fn (InsuredPerson $person) => $person->displayName())->implode('، ');
    }
}
