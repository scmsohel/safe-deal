<?php

return [
    // Languages the site offers. Key = locale code, value = name shown in the switcher.
    'locales' => [
        'bn' => 'বাংলা',
        'en' => 'English',
    ],

    // Bangla first. Visitors can switch; the choice is remembered in a cookie.
    'default_locale' => env('SAFEDEAL_DEFAULT_LOCALE', 'bn'),

    // Payout methods a seller can receive money in (mobile wallets).
    'payout_methods' => ['bkash', 'nagad', 'rocket'],

    // The 64 districts. Names for display are in lang/*/districts.php.
    'districts' => ['Bagerhat', 'Bandarban', 'Barguna', 'Barishal', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapainawabganj', 'Chattogram', 'Chuadanga', 'Cumilla', 'CoxsBazar', 'Dhaka', 'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokathi', 'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Khulna', 'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj', 'Mymensingh', 'Naogaon', 'Narail', 'Narayanganj', 'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari', 'Rajshahi', 'Rangamati', 'Rangpur', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Sylhet', 'Tangail', 'Thakurgaon'],
];
