<?php

namespace App\Http\Resources;

use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Models\PolicyTraveller;
use App\Services\Policy\PolicyVerificationService;
use App\Support\Country;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Policy */
class PolicyResource extends JsonResource
{
    /** Relations every endpoint loads before returning this resource. */
    public const RELATIONS = ['vehicle', 'coverageType', 'travellers'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // The number on the policy the customer holds: the authority's (LISA-…) or Euro Assist's once they issued it.
            'policy_no' => $this->displayNumber(),
            'reference' => $this->policy_no,
            'official' => $this->isIssuedOutside(),
            'product' => $this->product->toArray(),
            'title' => $this->displayName(),
            'status' => $this->status->toArray(),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'premium' => Money::format($this->premium),
            'currency' => config('insurance.currency'),
            'issued_at' => $this->issued_at?->toIso8601String(),
            // When cover begins (issued policies): never before the period, and at the earliest
            // two hours after issuance (company rule).
            'effective_at' => $this->when($this->issued_at !== null, fn () => $this->effectiveFrom()->toIso8601String(), null),
            'cover_started' => $this->coverHasStarted(),
            // Issued, cover not begun yet: when it begins, in the company's time zone.
            'starts_message' => $this->when(
                $this->isActive() && ! $this->coverHasStarted(),
                fn () => __('messages.policy.starts_at', [
                    'time' => $this->effectiveFrom()->format('H:i'),
                    'date' => $this->effectiveFrom()->format('Y-m-d'),
                ]),
                null,
            ),
            'previous_policy_id' => $this->previous_policy_id,
            // Motor only.
            'vehicle' => $this->when($this->vehicle_id !== null, fn () => new VehicleResource($this->whenLoaded('vehicle')), null),
            'coverage_type' => $this->when(
                $this->coverage_type_id !== null,
                fn () => new CoverageTypeResource($this->whenLoaded('coverageType')),
                null,
            ),
            // Travel only.
            'travel' => $this->when($this->isTravel(), fn () => self::travelData($this->resource), null),
            'can_download_pdf' => $this->isActive(),
            'pdf_url' => $this->when(
                $this->isActive(),
                fn () => route('api.v1.policies.pdf', $this->resource),
            ),
            // Same link as the QR printed on the policy (issued policies only).
            'verification_url' => $this->when(
                in_array($this->status, [PolicyStatus::Active, PolicyStatus::Expired], true),
                fn () => app(PolicyVerificationService::class)->url($this->resource),
            ),
            // Paid, waiting for the authority (motor) or Euro Assist (travel) to issue it.
            'issuing_message' => $this->when(
                $this->isIssuing(),
                fn () => $this->isTravel() ? __('messages.euroassist.issuing') : __('messages.regulator.issuing'),
                null,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function travelData(Policy $policy): array
    {
        return [
            'zone' => $policy->travel_zone?->toArray(),
            'days' => $policy->travel_days,
            'travellers' => $policy->relationLoaded('travellers')
                ? $policy->travellers->map(fn (PolicyTraveller $traveller) => [
                    'full_name' => $traveller->full_name,
                    'nationality' => Country::toArray($traveller->nationality),
                    'birth_date' => $traveller->birth_date->toDateString(),
                    'passport_no' => $traveller->passport_no,
                ])->values()->all()
                : [],
        ];
    }
}
