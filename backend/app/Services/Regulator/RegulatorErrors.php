<?php

namespace App\Services\Regulator;

use App\Exceptions\BusinessRuleException;
use App\Services\Regulator\Lisa\LisaErrorType;
use App\Services\Regulator\Lisa\LisaException;
use Illuminate\Support\Facades\Log;

/**
 * Turns a failed call to the authority into what the customer sees. The authority's own Arabic
 * messages (data or tariff problems) are shown as they are; set-up problems are logged for us and
 * shown as "try again later".
 */
final class RegulatorErrors
{
    public static function forCustomer(LisaException $exception): BusinessRuleException
    {
        self::report($exception);

        return match ($exception->type) {
            LisaErrorType::Validation, LisaErrorType::Rejected, LisaErrorType::NotFound => new BusinessRuleException(
                $exception->regulatorMessage() ?? __('messages.regulator.unavailable'),
                422,
            ),
            LisaErrorType::RateLimited => new BusinessRuleException(__('messages.regulator.busy'), 429),
            LisaErrorType::PoolExhausted => new BusinessRuleException(__('messages.regulator.pool_empty'), 503),
            default => new BusinessRuleException(__('messages.regulator.unavailable'), 503),
        };
    }

    /** Problems only we can fix go to the log at a level someone will see. */
    public static function report(LisaException $exception, array $context = []): void
    {
        $context += ['type' => $exception->type->value, 'status' => $exception->status];

        match ($exception->type) {
            LisaErrorType::NotConfigured, LisaErrorType::Unauthorized, LisaErrorType::Forbidden, LisaErrorType::PoolExhausted => Log::critical('Regulator: '.$exception->getMessage(), $context),
            LisaErrorType::Validation, LisaErrorType::Rejected, LisaErrorType::NotFound, LisaErrorType::RateLimited => Log::info('Regulator: '.$exception->getMessage(), $context),
            default => Log::warning('Regulator: '.$exception->getMessage(), $context),
        };
    }
}
