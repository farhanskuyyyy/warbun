<?php

return [
    'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'chat_id' => env('TELEGRAM_CHAT_ID'),
    'thread_id' => env('TELEGRAM_THREAD_ID'),
    'callback_mode' => env('TELEGRAM_CALLBACK_MODE', 'poll'),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    'staff' => env('TELEGRAM_STAFF', ''),
];
