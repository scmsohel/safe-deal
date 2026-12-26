<?php

// Answers of the help bot (the round button at the bottom right). Plain facts only; times and fees come from the admin settings.
// 'keys' are words people may type (Bangla, English, Banglish); the bot picks the answer with the most hits.
return [
    'name' => 'Safe Deal Assistant',
    'status' => 'Online · questions about Safe Deal',
    'open' => 'Open the assistant',
    'close' => 'Close',
    'greeting' => 'Hello 👋 I am the Safe Deal assistant.',
    'greeting_2' => 'Ask about fees, sending money, getting paid, identity checks or problems in a deal. Pick a question below or type your own.',
    'placeholder' => 'Type your question...',
    'send' => 'Send',
    'more' => 'More questions',
    'not_found' => 'I do not have an answer for that. Pick one of the questions above, or contact us directly.',
    'contact_label' => 'Contact us',
    'fee_free' => 'There is no fee right now.',
    'fee_paid' => 'Right now it is :pct%, minimum ৳:min.',
    'items' => [
        ['q' => 'How does Safe Deal work?', 'keys' => ['how', 'work', 'safe deal', 'start', 'what is', 'কীভাবে', 'কিভাবে', 'kivabe', 'kibhabe'],
            'a' => "1) The buyer sends money to the admin's bKash, Nagad or Rocket number and submits the TrxID.\n2) The admin checks that the money arrived.\n3) The seller delivers the product or work.\n4) When the buyer says it is fine, the admin pays the seller."],
        ['q' => 'What is the fee?', 'keys' => ['fee', 'charge', 'commission', 'cost', 'price', 'ফি', 'চার্জ'],
            'a' => ':fee The home page calculator shows the exact amount.'],
        ['q' => 'How do I send the money?', 'keys' => ['send', 'pay', 'payment', 'trxid', 'trx', 'bkash', 'nagad', 'rocket', 'deposit', 'পাঠাব'],
            'a' => 'After the deal is accepted, the deal page shows the admin number. Send the money there, then submit the method, your number and the TrxID. If you do not submit within :pay hours the deal may be cancelled. One TrxID works for one deal only.'],
        ['q' => 'How do I get paid?', 'keys' => ['paid', 'get paid', 'receive', 'withdraw', 'cash', 'payout', 'seller', 'পাব'],
            'a' => 'When the buyer says the product is fine, the admin sends the money to the payout number saved in your profile. Keep that number correct.'],
        ['q' => 'Why is the NID check needed?', 'keys' => ['nid', 'identity', 'verify', 'verification', 'kyc', 'selfie', 'id card', 'পরিচয়'],
            'a' => 'To know real people and reduce fraud. You give photos of both sides of the NID, a selfie and the NID number, and the admin approves. The photos are stored encrypted and deleted some days after the decision. One NID works for one account.'],
        ['q' => 'What if something goes wrong?', 'keys' => ['wrong', 'problem', 'refund', 'scam', 'dispute', 'complaint', 'admin', 'not received', 'ভুল', 'সমস্যা'],
            'a' => "• If the seller does not deliver in time, the buyer can ask for a refund and the admin sends the money back.\n• For a wrong product, write what is wrong and ask for a fix, up to :fixes times.\n• If that does not help, call the admin from the deal page. The admin hears both sides and decides."],
        ['q' => 'How much time do I get?', 'keys' => ['time', 'deadline', 'hours', 'late', 'how long', 'সময়'],
            'a' => ':pay hours to pay, :deliver hours for the seller to deliver, and :check hours for the buyer to check. These are fixed when the deal is created and never change later.'],
        ['q' => 'Is my information safe?', 'keys' => ['information', 'safe', 'secure', 'privacy', 'data', 'private', 'তথ্য'],
            'a' => 'Only the admin sees your mobile and payout numbers. Others see your name, rating and number of deals.'],
    ],
];
