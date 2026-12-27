<?php

return [
    // Languages the site offers. Key = locale code, value = name shown in the switcher.
    'locales' => [
        'bn' => 'বাংলা',
        'en' => 'English',
    ],

    // Bangla first. Visitors can switch; the choice is remembered in a cookie.
    'default_locale' => env('SAFEDEAL_DEFAULT_LOCALE', 'bn'),

    // Times on the site are shown in this time zone (they are stored in UTC).
    'display_timezone' => env('SAFEDEAL_DISPLAY_TIMEZONE', 'Asia/Dhaka'),

    // Usernames nobody may take, so nobody can pretend to be the site or its admin.
    'reserved_usernames' => ['admin', 'administrator', 'root', 'support', 'help', 'staff', 'moderator', 'system', 'safedeal', 'safe_deal', 'official'],

    // The public home page shows counters and recent deals. They are kept for this many seconds (0 = always fresh).
    'home_cache_seconds' => env('SAFEDEAL_HOME_CACHE_SECONDS', 60),

    // Payout methods a seller can receive money in (mobile wallets).
    'payout_methods' => ['bkash', 'nagad', 'rocket'],

    // The 64 districts. Names for display are in lang/*/districts.php.
    'districts' => ['Bagerhat', 'Bandarban', 'Barguna', 'Barishal', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapainawabganj', 'Chattogram', 'Chuadanga', 'Cumilla', 'CoxsBazar', 'Dhaka', 'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokathi', 'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Khulna', 'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj', 'Mymensingh', 'Naogaon', 'Narail', 'Narayanganj', 'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari', 'Rajshahi', 'Rangamati', 'Rangpur', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Sylhet', 'Tangail', 'Thakurgaon'],

    // Phone verification (Telegram/WhatsApp) is not built yet. When it is, set this to true.
    // It MUST be true before real customers' money is used (docs/04-security-and-legal.md).
    // When true, only people whose identity check (KYC) the admin approved can open or accept deals.
    'require_kyc' => env('SAFEDEAL_REQUIRE_KYC', false),
    // KYC images are deleted this many days after the admin's decision (0 = keep until a person asks).
    'kyc_keep_days' => (int) env('SAFEDEAL_KYC_KEEP_DAYS', 90),
    // Telegram alerts: a payment of at least this many taka is marked as big; disk usage at or above this percent raises an alert.
    'alert_big_amount' => (int) env('SAFEDEAL_ALERT_BIG_AMOUNT', 10000),
    'alert_disk_percent' => (int) env('SAFEDEAL_ALERT_DISK_PERCENT', 90),
    'require_phone_verified' => env('SAFEDEAL_REQUIRE_PHONE_VERIFIED', false),

    // Admin-editable settings. These are the defaults; saved values live in the `settings` table.
    // The type of the default decides how a saved value is read back.
    'settings_defaults' => [
        'fee_percent' => 0.0,          // launch: 0% fee
        'fee_minimum' => 0,            // taka, the smallest fee charged when a fee applies
        'deal_min' => 50,              // taka
        'deal_max' => 10000,           // taka
        'new_account_deal_max' => 2000, // taka, limit while a user has few completed deals
        'unverified_seller_deals' => 3, // deals an unverified person may take as seller; 0 = must verify first
        'unverified_seller_max' => 3000, // taka, largest deal an unverified person may sell
        'telegram_token_enc' => '',      // Telegram bot token, encrypted with the app key (set on the admin Telegram page, never shown again)
        'telegram_chat_id' => '',        // the admin's Telegram chat
        'telegram_webhook_secret_enc' => '', // secret of the Telegram webhook, encrypted
        'telegram_admin_user_id' => '',      // the admin account that Telegram buttons act as
        // 1 = this kind of Telegram alert is sent (admin page: Telegram alerts)
        'tg_alert_signup' => 1,
        'tg_alert_deal_events' => 1,
        'tg_alert_deal_admin' => 1,
        'tg_alert_kyc' => 1,
        'tg_alert_phone' => 1,
        'tg_alert_profile' => 1,
        'tg_alert_error' => 1,
        'tg_alert_disk' => 1,
        'tg_alert_rating' => 1,
        'tg_alert_suspicious' => 1,
        'tg_alert_daily' => 1,
        'tg_alert_support' => 1,
        // News bar at the top of the site: master switch (off at first), and which lines may appear
        'ticker_on' => 0,
        'ticker_show_users' => 1,
        'ticker_show_verified' => 1,
        'ticker_speed' => 70,          // pixels per second
        'beta_notice_on' => 1,         // the "site is being built" line at the very top
        'ticker_show_total' => 1,
        'ticker_show_today' => 1,
        'ticker_show_maintenance' => 1,
        'ticker_show_custom' => 1,
        'maintenance_on' => 0,          // 1 = the maintenance switch is on
        'maintenance_stop_deals' => 1,    // while on: no new deals
        'maintenance_stop_accept' => 1,   // while on: no accepting of deals
        'maintenance_stop_payments' => 0, // while on: no payment (TrxID) submissions
        'maintenance_stop_signups' => 1,  // while on: no new accounts
        'maintenance_stop_kyc' => 0,      // while on: no new identity requests
        'maintenance_message' => '',      // text for people; empty = a default text
        'new_account_deals' => 3,      // completed deals needed to leave the new-account limit
        'pay_hours' => 12,             // buyer must pay
        'verify_hours' => 2,           // admin must verify payment
        'deliver_hours' => 24,         // seller must deliver
        'check_hours' => 24,           // buyer must check
        'max_revisions' => 2,          // fix requests per deal
        'invite_days' => 7,            // how long an invitation stays open
        'admin_bkash_number' => '',    // numbers buyers send money to
        'admin_nagad_number' => '',
        'admin_rocket_number' => '',
        'admin_bkash_type' => 'personal', // personal or agent: decides what the buyer is told to do
        'admin_nagad_type' => 'personal',
        'admin_rocket_type' => 'personal',
        'welcome_on' => 0,             // pop-up for new visitors and members with no finished deal
        'welcome_title_bn' => 'Safe Deal-এ স্বাগতম!',
        'welcome_title_en' => 'Welcome to Safe Deal!',
        'welcome_msg_bn' => 'টাকা আমাদের কাছে নিরাপদে থাকে, কাজ বুঝে পেলে তবেই বিক্রেতা পান।',
        'welcome_msg_en' => 'Your money stays safe with us. The seller is paid only after you get what you ordered.',
        'welcome_code' => '',          // optional coupon code shown in the pop-up
        'contact_telegram' => '',      // public contact links on the home page (https only, empty = not shown)
        'contact_whatsapp' => '',
        'contact_facebook' => '',
    ],

    // YouTube video shown in the "How it works" section of the home page (the part after youtu.be/). Empty = no video.
    'home_video_youtube_id' => 'YKCJUxuWO9M',

    // Deal categories (names shown in lang/*/deal.php).
    'categories' => ['design', 'software', 'service', 'gadget', 'other'],
];
