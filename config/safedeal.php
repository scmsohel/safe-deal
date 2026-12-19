<?php

return [
    // Languages the site offers. Key = locale code, value = name shown in the switcher.
    'locales' => [
        'bn' => 'বাংলা',
        'en' => 'English',
    ],

    // Bangla first. Visitors can switch; the choice is remembered in a cookie.
    'default_locale' => env('SAFEDEAL_DEFAULT_LOCALE', 'bn'),
];
