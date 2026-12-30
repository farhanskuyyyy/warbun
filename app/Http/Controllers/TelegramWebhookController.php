<?php

namespace App\Http\Controllers;

use App\Services\TelegramOrderActions;
use App\Services\TelegramOrderAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramOrderAlerts $telegram, TelegramOrderActions $actions): JsonResponse
    {
        abort_unless($telegram->webhookConfigured(), 404);
        abort_unless(hash_equals((string) config('telegram.webhook_secret'), (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $callback = $request->input('callback_query');
        $answer = is_array($callback) ? $actions->handle($callback) : null;

        return response()->json($answer ? ['method' => 'answerCallbackQuery'] + $answer : ['ok' => true]);
    }
}
