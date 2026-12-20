<?php

namespace App\Exceptions;

use DomainException;

/**
 * A deal rule was broken (wrong state, wrong person, over the limit...).
 * $reason is a short code that can be turned into a translated message (see the deal language files).
 */
class DealException extends DomainException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
