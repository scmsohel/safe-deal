<?php

// Admin alerts on Telegram (always in Bangla; the admin reads them). No phone numbers, NID data or passwords go in here.
return [
    'signup' => "\u{1F464} <b>নতুন সাইন-আপ</b>\n\n<blockquote>নাম: <b>:name</b>\nইউজারনেম: :username\nকীভাবে: :how</blockquote>",
    'how_google' => 'Google',
    'how_manual' => 'নিজে ফর্ম পূরণ করে',
    'needs_admin' => "\u{26A0}\u{FE0F} <b>আপনার কাজ আছে</b>",
    // A deal message: heading, then a box with one fact on each line.
    'deal_title' => '<b>:title</b>',
    'deal_amount' => "\u{1F4B5} টাকা: <b>৳:amount</b>",
    'deal_buyer' => "\u{1F6D2} ক্রেতা: :who",
    'deal_seller' => "\u{1F3EA} বিক্রেতা: :who",
    'deal_actor' => "\u{270D}\u{FE0F} করেছেন: :who",
    'deal_code' => "\u{1F516} কোড: <code>:code</code>",
    'not_joined' => 'এখনো যোগ দেননি',
    'note_line' => "\u{1F4AC} বার্তা: :note",
    'kyc_submitted' => "\u{1FAAA} <b>নতুন পরিচয় যাচাইয়ের আবেদন</b>\n\n<blockquote>কে: :who</blockquote>\n\u{26A0}\u{FE0F} <b>আপনার কাজ আছে:</b> দেখে অনুমোদন বা বাতিল করুন।",
    'kyc_approved' => "\u{2705} <b>পরিচয় যাচাই অনুমোদিত</b>\n\n<blockquote>কে: :who\nঅনুমোদন করেছেন: :by</blockquote>",
    'kyc_rejected' => "\u{274C} <b>পরিচয় যাচাই বাতিল</b>\n\n<blockquote>কে: :who\nবাতিল করেছেন: :by\nকারণ: :reason</blockquote>",
    'phone_asked' => "\u{1F4DE} <b>মোবাইল নম্বর বদলের আবেদন</b>\n\n<blockquote>কে: :who</blockquote>\n\u{26A0}\u{FE0F} <b>আপনার কাজ আছে:</b> দেখে অনুমোদন বা বাতিল করুন।",
    'phone_approved' => "\u{2705} <b>মোবাইল নম্বর অনুমোদিত</b>\n\n<blockquote>কে: :who\nঅনুমোদন করেছেন: :by</blockquote>",
    'phone_rejected' => "\u{274C} <b>মোবাইল নম্বর বাতিল</b>\n\n<blockquote>কে: :who\nবাতিল করেছেন: :by\nকারণ: :reason</blockquote>",
    'profile_changed' => "\u{1F6E1}\u{FE0F} <b>নিরাপত্তার জন্য জরুরি তথ্য বদলেছে</b>\n\n<blockquote>কে: :who\n:changes</blockquote>",
    'field_name' => 'নাম',
    'field_username' => 'ইউজারনেম',
    'field_payout_method' => 'টাকা পাওয়ার মাধ্যম',
    'field_payout_number' => 'টাকা পাওয়ার নম্বর',
    'open_kyc' => "\u{1F449} আবেদন খুলুন",
    'open_phone' => "\u{1F449} আবেদনগুলো খুলুন",
    'open_user' => "\u{1F449} ইউজার খুলুন",
    'open_deal' => "\u{1F449} ডিল খুলুন",
    'test' => "\u{2705} Safe Deal টেলিগ্রাম অ্যালার্ট চালু হয়েছে। এখন থেকে সাইটের খবর এখানে আসবে।",
];
