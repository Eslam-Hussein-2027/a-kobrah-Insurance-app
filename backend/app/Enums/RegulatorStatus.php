<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

/**
 * Where a paid policy stands at the Insurance Supervisory Authority (live mode).
 */
enum RegulatorStatus: string
{
    use HasLabel;

    /** Not sent yet, or safe to send again (nothing was created there). */
    case Pending = 'pending';

    /** Sent, but no clear answer: it may exist there. Looked up before sending again. */
    case Unknown = 'unknown';

    /** Refused (data, tariff, empty pool, key): needs someone to fix it and retry. */
    case Failed = 'failed';

    /** Issued there: regulator_policy_id / regulator_policy_no are set. */
    case Issued = 'issued';

    /** Cancelled there within the grace period. */
    case Cancelled = 'cancelled';

    public static function translationGroup(): string
    {
        return 'regulator_status';
    }
}
