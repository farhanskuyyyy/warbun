<?php

return [
    'bot_token' => env('TELEGRAM_BOT_TOKEN') ?: env('TELEGRAM_TOKEN'),
    'chat_id' => env('TELEGRAM_CHAT_ID'),
    'thread_id' => env('TELEGRAM_THREAD_ID'),
    'debt_chat_id' => env('TELEGRAM_DEBT_CHAT_ID'),
    'debt_thread_id' => env('TELEGRAM_DEBT_THREAD_ID'),
    'pos_chat_id' => env('TELEGRAM_POS_CHAT_ID'),
    'pos_thread_id' => env('TELEGRAM_POS_THREAD_ID'),
    'callback_mode' => env('TELEGRAM_CALLBACK_MODE', 'poll'),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    'staff' => env('TELEGRAM_STAFF', ''),
];
