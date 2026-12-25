<?php

// Admin alerts on Telegram (always in Bangla; the admin reads them). No phone numbers, NID data or passwords go in here.
return [
    'signup' => "\u{1F464} <b>নতুন সাইন-আপ</b>\nনাম: :name\nইউজারনেম: :username\nকীভাবে: :how",
    'how_google' => 'Google',
    'how_manual' => 'নিজে ফর্ম পূরণ করে',
    'needs_admin' => 'আপনার কাজ আছে',
    'deal_line' => 'ডিল: <code>:code</code> · :title · :amount ৳',
    'parties_line' => 'ক্রেতা: :buyer · বিক্রেতা: :seller',
    'actor_line' => 'কে করেছেন: :who',
    'note_line' => 'বার্তা: :note',
    'kyc_submitted' => "\u{1FAAA} <b>নতুন পরিচয় যাচাইয়ের আবেদন</b>\nকে: :who\nআপনার কাজ আছে: দেখে অনুমোদন বা বাতিল করুন।",
    'kyc_approved' => "\u{2705} <b>পরিচয় যাচাই অনুমোদিত</b>\nকে: :who\nঅনুমোদন করেছেন: :by",
    'kyc_rejected' => "\u{274C} <b>পরিচয় যাচাই বাতিল</b>\nকে: :who\nবাতিল করেছেন: :by\nকারণ: :reason",
    'phone_asked' => "\u{1F4DE} <b>মোবাইল নম্বর বদলের আবেদন</b>\nকে: :who\nআপনার কাজ আছে: দেখে অনুমোদন বা বাতিল করুন।",
    'phone_approved' => "\u{2705} <b>মোবাইল নম্বর অনুমোদিত</b>\nকে: :who\nঅনুমোদন করেছেন: :by",
    'phone_rejected' => "\u{274C} <b>মোবাইল নম্বর বাতিল</b>\nকে: :who\nবাতিল করেছেন: :by\nকারণ: :reason",
    'profile_changed' => "\u{1F6E1} <b>নিরাপত্তার জন্য জরুরি তথ্য বদলেছে</b>\nকে: :who\n:changes",
    'field_name' => 'নাম',
    'field_username' => 'ইউজারনেম',
    'field_payout_method' => 'টাকা পাওয়ার মাধ্যম',
    'field_payout_number' => 'টাকা পাওয়ার নম্বর',
    'open_kyc' => 'আবেদন খুলুন',
    'open_phone' => 'আবেদনগুলো খুলুন',
    'open_user' => 'ইউজার খুলুন',
    'open_deal' => 'ডিল খুলুন',
    'test' => "\u{2705} Safe Deal টেলিগ্রাম অ্যালার্ট চালু হয়েছে। এখন থেকে সাইটের খবর এখানে আসবে।",
];
