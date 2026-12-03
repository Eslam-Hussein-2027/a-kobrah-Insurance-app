<?php

namespace App\Services\Travel;

use App\Services\Payments\PaymentGatewayManager;
use InvalidArgumentException;

/**
 * How far the link with Euro Assist's travel policy system goes (config insurance.euroassist.mode).
 */
enum EuroAssistMode: string
{
    /** No link: our travel prices, number and PDF. */
    case Off = 'off';

    /** Euro Assist's prices (draft policies), and paid policies published there (their number and PDF). */
    case Live = 'live';

    public static function current(): self
    {
        $value = strtolower(trim((string) config('insurance.euroassist.mode', 'off')));

        return self::tryFrom($value)
            ?? throw new InvalidArgumentException("Unsupported EUROASSIST_MODE \"{$value}\": use off or live.");
    }

    /** Travel prices come from Euro Assist, so travellers' names must be in Latin letters. */
    public function pricesAtProvider(): bool
    {
        return $this === self::Live;
    }

    /**
     * Paid travel policies are published at Euro Assist. Never while payments are a test: that would
     * activate real cover for test money.
     */
    public function publishes(): bool
    {
        return $this === self::Live && ! PaymentGatewayManager::usesTestMoney();
    }

    /** Live was asked for, but payments are a test: drafts only (see publishes()). */
    public function liveBlockedByTestPayments(): bool
    {
        return $this === self::Live && PaymentGatewayManager::usesTestMoney();
    }
}
