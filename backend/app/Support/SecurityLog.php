<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Security events, in their own log (config/logging.php → security): who tried what, from where.
 * Never pass passwords, codes or tokens; phone numbers are masked.
 */
final class SecurityLog
{
    /** Something to look at when it repeats: failed sign-in, blocked request, bad signature. */
    public static function warning(string $event, array $context = []): void
    {
        Log::channel('security')->warning($event, self::context($context));
    }

    /** Normal but sensitive: staff sign-ins, admin actions, password changes. */
    public static function info(string $event, array $context = []): void
    {
        Log::channel('security')->info($event, self::context($context));
    }

    /** "0912345678" → "091****678": enough to spot a pattern, not to reuse the number. */
    public static function maskPhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }

        return strlen($phone) <= 6 ? '***' : substr($phone, 0, 3).str_repeat('*', strlen($phone) - 6).substr($phone, -3);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private static function context(array $context): array
    {
        $request = app()->bound('request') ? request() : null;

        return $context + array_filter([
            'ip' => $request?->ip(),
            'user_id' => $request?->user()?->getAuthIdentifier(),
            'route' => $request?->route()?->getName(),
            'agent' => $request ? mb_substr((string) $request->userAgent(), 0, 120) : null,
        ], fn ($value) => $value !== null && $value !== '');
    }
}
