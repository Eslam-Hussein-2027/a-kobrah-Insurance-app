<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PolicyStatus;
use App\Enums\RegulatorStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminPolicyResource;
use App\Http\Responses\ApiResponse;
use App\Models\Policy;
use App\Services\Regulator\Lisa\LisaClient;
use App\Services\Regulator\RegulatorIssuer;
use App\Services\Regulator\RegulatorMode;
use App\Services\Regulator\RegulatorPool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The link with the Insurance Supervisory Authority, for the dashboard: its state, the company's
 * pool of codes, and what to do with paid policies the authority has not issued.
 */
class RegulatorController extends Controller
{
    public function __construct(private readonly RegulatorIssuer $issuer) {}

    public function show(Request $request, RegulatorPool $pool, LisaClient $client): JsonResponse
    {
        $mode = RegulatorMode::current();
        $stats = $mode->usesAuthority() && $client->isConfigured() ? $pool->stats($request->boolean('refresh')) : null;

        $waiting = Policy::query()
            ->where('status', PolicyStatus::Issuing)
            ->selectRaw('regulator_status, count(*) as total')
            ->groupBy('regulator_status')
            ->pluck('total', 'regulator_status');

        return ApiResponse::success([
            'mode' => $mode->value,
            // Live was asked for, but payments are a test: policies are not sent to the authority.
            'live_blocked_by_test_payments' => $mode->liveBlockedByTestPayments(),
            'configured' => $client->isConfigured(),
            'pool' => $stats?->toArray(),
            'low_pool' => $stats !== null && $stats->unused < (int) config('insurance.regulator.low_pool_warning'),
            'issuing' => [
                'total' => (int) $waiting->sum(),
                'failed' => (int) ($waiting[RegulatorStatus::Failed->value] ?? 0),
                'unknown' => (int) ($waiting[RegulatorStatus::Unknown->value] ?? 0),
            ],
        ]);
    }

    public function retry(Policy $policy): JsonResponse
    {
        $policy = $this->issuer->retry($policy);

        return ApiResponse::success($this->resource($policy), __('messages.regulator.retry_started'));
    }

    /** Give up on a paid policy the authority did not issue; the payment is marked for refund. */
    public function refund(Policy $policy): JsonResponse
    {
        $policy = $this->issuer->abandon($policy);

        return ApiResponse::success($this->resource($policy), __('messages.policy.cancelled'));
    }

    /** Cancel an issued policy at the authority (within its grace period); the payment is marked for refund. */
    public function cancel(Request $request, Policy $policy): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $policy = $this->issuer->cancel($policy, $request->user(), $data['reason']);

        return ApiResponse::success($this->resource($policy), __('messages.regulator.cancelled'));
    }

    private function resource(Policy $policy): AdminPolicyResource
    {
        return new AdminPolicyResource($policy->load([...AdminPolicyResource::RELATIONS, 'payments.confirmedBy']));
    }
}
