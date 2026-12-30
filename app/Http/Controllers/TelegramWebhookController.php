<?php

namespace App\Http\Controllers;

use App\Services\TelegramOrderAlerts;
use App\Services\TelegramUpdates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramOrderAlerts $telegram, TelegramUpdates $updates): JsonResponse
    {
        abort_unless($telegram->webhookConfigured(), 404);
        abort_unless(hash_equals((string) config('telegram.webhook_secret'), (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $answer = $updates->handle($request->all());

        return response()->json($answer ? ['method' => 'answerCallbackQuery'] + $answer : ['ok' => true]);
    }
}
