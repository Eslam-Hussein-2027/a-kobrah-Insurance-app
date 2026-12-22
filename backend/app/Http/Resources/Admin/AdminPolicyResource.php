<?php

namespace App\Http\Resources\Admin;

use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Http\Resources\CoverageTypeResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\PolicyResource;
use App\Http\Resources\VehicleResource;
use App\Models\Policy;
use App\Services\Policy\PolicyVerificationService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Policy */
class AdminPolicyResource extends JsonResource
{
    public const RELATIONS = ['user', 'vehicle', 'coverageType', 'travellers'];

    public function toArray(Request $request): array
    {
        $customer = $this->relationLoaded('user') ? $this->user : null;

        return [
            'id' => $this->id,
            'policy_no' => $this->policy_no,
            // The Insurance Supervisory Authority's side (live link).
            'regulator' => $this->regulatorData(),
            // Euro Assist's side (travel, live link).
            'euroassist' => $this->euroAssistData(),
            'product' => $this->product->toArray(),
            'title' => $this->displayName(),
            'status' => $this->status->toArray(),
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'premium' => Money::format($this->premium),
            'currency' => config('insurance.currency'),
            'issued_at' => $this->issued_at?->toIso8601String(),
            // When cover begins: two hours after issuance at the earliest (company rule).
            'effective_at' => $this->issued_at !== null ? $this->effectiveFrom()->toIso8601String() : null,
            'customer' => $customer ? [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'national_id' => $customer->national_id,
            ] : null,
            'vehicle' => $this->when($this->vehicle_id !== null, fn () => new VehicleResource($this->whenLoaded('vehicle')), null),
            'coverage_type' => $this->when(
                $this->coverage_type_id !== null,
                fn () => new CoverageTypeResource($this->whenLoaded('coverageType')),
                null,
            ),
            'travel' => $this->when($this->isTravel(), fn () => PolicyResource::travelData($this->resource), null),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'pricing_snapshot' => $this->when($request->routeIs('api.v1.admin.policies.show'), $this->pricing_snapshot),
            // Same link as the QR printed on the policy (issued policies only).
            'verification_url' => $this->when(
                in_array($this->status, [PolicyStatus::Active, PolicyStatus::Expired], true),
                fn () => app(PolicyVerificationService::class)->url($this->resource),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function euroAssistData(): ?array
    {
        if ($this->euroassist_status === null && $this->euroassist_policy_id === null) {
            return null;
        }

        return [
            'policy_id' => $this->euroassist_policy_id,
            'policy_no' => $this->euroassist_policy_no,
            'status' => $this->euroassist_status?->toArray(),
            'error' => $this->euroassist_error,
            'attempts' => $this->euroassist_attempts,
            'attempted_at' => $this->euroassist_attempted_at?->toIso8601String(),
            // Actions the dashboard offers.
            'can_retry' => $this->isIssuing(),
            'can_refund' => $this->isIssuing(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function regulatorData(): ?array
    {
        if ($this->regulator_status === null && $this->regulator_policy_id === null) {
            return null;
        }

        $graceHours = (int) config('insurance.regulator.cancel_grace_hours');
        $cancellableUntil = $this->isIssuedByRegulator() && $this->issued_at !== null
            ? $this->issued_at->addHours($graceHours)
            : null;

        return [
            'policy_id' => $this->regulator_policy_id,
            'policy_no' => $this->regulator_policy_no,
            'status' => $this->regulator_status?->toArray(),
            'error' => $this->regulator_error,
            'attempts' => $this->regulator_attempts,
            'attempted_at' => $this->regulator_attempted_at?->toIso8601String(),
            // Actions the dashboard offers.
            'can_retry' => $this->isIssuing(),
            'can_refund' => $this->isIssuing() && $this->regulator_status !== RegulatorStatus::Unknown,
            'can_cancel' => $this->isActive() && $cancellableUntil !== null && $cancellableUntil->isFuture(),
            'cancellable_until' => $cancellableUntil?->toIso8601String(),
        ];
    }
}
