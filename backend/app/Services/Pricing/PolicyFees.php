<?php

namespace App\Services\Pricing;

/**
 * Charges added to a compulsory motor premium (tax, supervision fee, stamp duty, issuance fee),
 * configured in config/insurance.php → policy.fees.
 */
class PolicyFees
{
    /**
     * @return list<array{key: string, amount: string}>
     */
    public function for(string $netPremium): array
    {
        return array_map(function (array $fee) use ($netPremium) {
            $amount = $fee['type'] === 'percent'
                ? (float) $netPremium * (float) $fee['value'] / 100
                : (float) $fee['value'];

            return ['key' => (string) $fee['key'], 'amount' => self::money($amount)];
        }, array_values((array) config('insurance.policy.fees')));
    }

    /**
     * @param  list<array{key: string, amount: string}>  $fees
     */
    public static function total(string $netPremium, array $fees): string
    {
        return self::money(array_sum(array_map(fn (array $fee) => (float) $fee['amount'], $fees)) + (float) $netPremium);
    }

    public static function money(float $amount): string
    {
        return number_format(round($amount, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }
}
