<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TelegramOperationDraft extends Model
{
    use HasUuids;

    protected $fillable = [
        'chat_id', 'thread_id', 'message_id', 'telegram_user_id', 'user_id',
        'operation', 'payload', 'preview', 'status', 'result_id', 'expires_at',
    ];

    protected $casts = [
        'thread_id' => 'integer',
        'message_id' => 'integer',
        'telegram_user_id' => 'integer',
        'user_id' => 'integer',
        'payload' => 'array',
        'expires_at' => 'datetime',
    ];
}
