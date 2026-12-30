<?php

namespace App\Services;

use RuntimeException;

class TelegramTemporaryFailure extends RuntimeException
{
    public function __construct(string $message, public readonly int $retryAfter = 3)
    {
        parent::__construct($message);
    }
}
