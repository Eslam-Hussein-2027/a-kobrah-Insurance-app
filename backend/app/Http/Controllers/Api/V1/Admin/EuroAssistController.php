<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminPolicyResource;
use App\Http\Responses\ApiResponse;
use App\Models\Policy;
use App\Services\Travel\EuroAssistIssuer;
use Illuminate\Http\JsonResponse;

/**
 * Paid travel policies Euro Assist has not published: try again, or give up and refund.
 */
class EuroAssistController extends Controller
{
    public function __construct(private readonly EuroAssistIssuer $issuer) {}

    public function retry(Policy $policy): JsonResponse
    {
        $policy = $this->issuer->retry($policy);

        return ApiResponse::success($this->resource($policy), __('messages.euroassist.retry_started'));
    }

    /** Give up on a paid travel policy Euro Assist did not publish; the payment is marked for refund. */
    public function refund(Policy $policy): JsonResponse
    {
        $policy = $this->issuer->refund($policy);

        return ApiResponse::success($this->resource($policy), __('messages.euroassist.refunded'));
    }

    private function resource(Policy $policy): AdminPolicyResource
    {
        return new AdminPolicyResource($policy->load([...AdminPolicyResource::RELATIONS, 'payments.confirmedBy']));
    }
}
