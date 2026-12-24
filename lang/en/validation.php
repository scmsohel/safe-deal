<?php

// Only our own wording. The standard messages come from Laravel itself.
return [
    'custom' => [
        'username' => ['regex' => 'The username must start with a lowercase letter and be 3 to 20 characters: letters, numbers and _ only.'],
        'payout_number' => ['regex' => 'Enter a valid mobile number, like 01712345678.'],
        'whatsapp' => ['regex' => 'Enter a valid 11 digit WhatsApp number.'],
        'telegram' => ['regex' => 'Enter a valid Telegram username (5-32 characters).'],
        'facebook_url' => ['regex' => 'This must be a Facebook link.'],
        'phone' => ['regex' => 'Enter a valid mobile number, like 01712345678.'],
        'rules' => ['accepted' => 'Please accept the rules to continue.'],
    ],

    'attributes' => [
        'facebook_url' => 'Facebook link',
        'whatsapp' => 'WhatsApp number',
        'address' => 'address',
        'telegram' => 'Telegram username',
        'payout_method' => 'method',
        'payout_number' => 'mobile number',
        'phone' => 'phone number',
    ],
];
