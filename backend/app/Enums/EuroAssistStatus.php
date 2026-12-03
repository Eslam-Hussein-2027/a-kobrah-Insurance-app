<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

/**
 * Where a travel policy stands at Euro Assist (live mode).
 */
enum EuroAssistStatus: string
{
    use HasLabel;

    /** Created there to get the price; not active. */
    case Draft = 'draft';

    /** Paid; to be published there (also after a failed attempt that may be retried as is). */
    case Pending = 'pending';

    /** Refused there: needs someone to fix the data and retry, or refund. */
    case Failed = 'failed';

    /** Published there: the customer's cover is active, with Euro Assist's number and certificate. */
    case Published = 'published';

    public static function translationGroup(): string
    {
        return 'euroassist_status';
    }
}
