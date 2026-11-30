<?php

namespace App\Services\Regulator;

use InvalidArgumentException;

/**
 * How far the link with the Insurance Supervisory Authority goes (config insurance.regulator.mode).
 */
enum RegulatorMode: string
{
    /** No link: our own tariff, number and PDF. */
    case Off = 'off';

    /** Official vehicle classes and prices; the policy is still numbered and printed here. */
    case Inquiry = 'inquiry';

    /** As Inquiry, and paid policies are issued at the authority (official number and PDF). */
    case Live = 'live';

    public static function current(): self
    {
        $value = strtolower(trim((string) config('insurance.regulator.mode', 'off')));

        return self::tryFrom($value)
            ?? throw new InvalidArgumentException("Unsupported REGULATOR_MODE \"{$value}\": use off, inquiry or live.");
    }

    /** Vehicle classes and premiums come from the authority. */
    public function usesAuthority(): bool
    {
        return $this !== self::Off;
    }

    /**
     * Paid compulsory policies are issued at the authority. Never while payments are a test (simulator or
     * DPAY sandbox): the authority has no test system, so that would issue real policies for test money.
     */
    public function issuesAtAuthority(): bool
    {
        return $this === self::Live && ! self::paymentsAreTest();
    }

    /** Live was asked for, but payments are a test: issuing stays here (see issuesAtAuthority()). */
    public function liveBlockedByTestPayments(): bool
    {
        return $this === self::Live && self::paymentsAreTest();
    }

    private static function paymentsAreTest(): bool
    {
        $gateway = (string) config('payments.default');

        return $gateway === 'simulator' || ($gateway === 'dpay' && (bool) config('payments.gateways.dpay.sandbox'));
    }
}
