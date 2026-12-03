<?php

namespace App\Services\Travel\EuroAssist;

use InvalidArgumentException;

/** Euro Assist's country list has no entry for these travellers' nationality. */
class EuroAssistNationalityNotListed extends InvalidArgumentException
{
    /**
     * @param  list<EuroAssistTraveller>  $travellers
     */
    public function __construct(public readonly array $travellers)
    {
        parent::__construct('Euro Assist does not list the nationality of '.$this->names().' ('.implode(', ', array_unique(array_map(
            fn (EuroAssistTraveller $traveller) => (string) $traveller->nationality,
            $travellers,
        ))).').');
    }

    public function names(): string
    {
        return implode('، ', array_map(fn (EuroAssistTraveller $traveller) => $traveller->name(), $this->travellers));
    }
}
