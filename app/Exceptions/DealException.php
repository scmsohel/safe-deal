<?php

namespace App\Exceptions;

use DomainException;

/**
 * A deal rule was broken (wrong state, wrong person, over the limit...).
 * $reason is a short code that can be turned into a translated message (see the deal language files).
 * $params fill the :placeholders of that message.
 */
class DealException extends DomainException
{
    /** Reasons that are shown in a pop-up, because they stop the person from doing what they came to do. */
    public const POPUP = ['restricted_buy', 'restricted_sell', 'restricted_sell_amount', 'seller_info_needed', 'seller_verify_needed', 'seller_amount_verify_needed', 'paused'];

    /** @param array<string, string|int> $params */
    public function __construct(public readonly string $reason, public readonly array $params = [])
    {
        parent::__construct($reason);
    }

    public function userMessage(): string
    {
        return __('deal.errors.'.$this->reason, $this->params);
    }

    /**
     * What to flash to the session: a pop-up for the rule reasons, a normal red bar for the rest.
     *
     * @return array<string, mixed>
     */
    public function flash(): array
    {
        if (in_array($this->reason, self::POPUP, true)) {
            return ['popup' => ['title' => __('deal.popup_title'), 'text' => $this->userMessage()]];
        }

        return ['error' => $this->userMessage()];
    }
}
