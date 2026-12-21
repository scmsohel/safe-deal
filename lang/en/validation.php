<?php

// Only our own wording. The standard messages come from Laravel itself.
return [
    'custom' => [
        'username' => ['regex' => 'The username must start with a lowercase letter and be 3 to 20 characters: letters, numbers and _ only.'],
        'payout_number' => ['regex' => 'Enter a valid mobile number, like 01712345678.'],
        'facebook_url' => ['regex' => 'This must be a Facebook link.'],
        'phone' => ['regex' => 'Enter a valid mobile number, like 01712345678.'],
        'rules' => ['accepted' => 'Please accept the rules to continue.'],
    ],

    'attributes' => [
        'facebook_url' => 'Facebook link',
        'payout_method' => 'method',
        'payout_number' => 'mobile number',
        'phone' => 'phone number',
    ],
];
