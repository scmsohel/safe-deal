<?php

// Bangla messages for the rules we use. Anything missing falls back to English.
return [
    'required' => ':attribute দিতে হবে।',
    'accepted' => ':attribute মানতে হবে।',
    'unique' => 'এই :attribute আগেই নেওয়া হয়ে গেছে।',
    'in' => 'সঠিক :attribute বেছে নিন।',
    'url' => ':attribute সঠিক লিংক হতে হবে।',
    'min' => ['string' => ':attribute কমপক্ষে :min অক্ষরের হতে হবে।'],
    'max' => ['string' => ':attribute :max অক্ষরের বেশি হতে পারবে না।'],
    'regex' => ':attribute সঠিক নয়।',
    'email' => ':attribute সঠিক হতে হবে।',
    'confirmed' => ':attribute দুবার একই দিতে হবে।',
    'not_in' => 'এই :attribute নেওয়া যাবে না।',

    'custom' => [
        'username' => ['regex' => 'ইউজারনেম ইংরেজি ছোট হাতের অক্ষর দিয়ে শুরু হতে হবে। ৩ থেকে ২০ অক্ষর, শুধু অক্ষর, সংখ্যা আর _ চলবে।'],
        'payout_number' => ['regex' => 'সঠিক মোবাইল নম্বর দিন, যেমন 01712345678।'],
        'whatsapp' => ['regex' => 'সঠিক ১১ সংখ্যার WhatsApp নম্বর দিন।'],
        'telegram' => ['regex' => 'সঠিক Telegram ইউজারনেম দিন (৫-৩২ অক্ষর)।'],
        'facebook_url' => ['regex' => 'এটা ফেসবুকের লিংক হতে হবে।'],
        'phone' => ['regex' => 'সঠিক মোবাইল নম্বর দিন, যেমন 01712345678।'],
        'rules' => ['accepted' => 'চালিয়ে যেতে নিয়মগুলো মেনে নিয়ে টিক দিন।'],
    ],

    'attributes' => [
        'name' => 'নাম',
        'username' => 'ইউজারনেম',
        'district' => 'জেলা',
        'facebook_url' => 'ফেসবুক লিংক',
        'whatsapp' => 'WhatsApp নম্বর',
        'address' => 'ঠিকানা',
        'telegram' => 'Telegram ইউজারনেম',
        'payout_method' => 'মাধ্যম',
        'payout_number' => 'মোবাইল নম্বর',
        'email' => 'ইমেইল',
        'phone' => 'ফোন নম্বর',
        'password' => 'পাসওয়ার্ড',
    ],
];
