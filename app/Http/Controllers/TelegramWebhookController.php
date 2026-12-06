<?php

namespace App\Http\Controllers;

use App\Support\Telegram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Telegram calls this when someone messages the bot. Telegram sends back the
 * secret we gave it when the webhook was set (clinicq:telegram-webhook), so
 * nobody else can pretend to be Telegram.
 */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('services.telegram.webhook_secret');
        abort_if($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 404);

        Telegram::handleUpdate($request->json()->all());

        return response()->json(['ok' => true]);
    }
}
