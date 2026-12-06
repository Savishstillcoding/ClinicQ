<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The ClinicQ Telegram bot: sending messages, and handling what people send it.
 *
 * Connecting works like this:
 *   1. The patient presses "Connect Telegram". We make a one-time code and
 *      open https://t.me/<bot>?start=<code>.
 *   2. They press Start in Telegram, so the bot receives "/start <code>".
 *   3. We find the patient with that code and save their chat ID.
 *
 * Sending never throws: if Telegram is down, the booking still goes through.
 */
class Telegram
{
    public const LINK_MINUTES = 30;

    public static function isConfigured(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.username'));
    }

    public static function send(string $chatId, string $text): bool
    {
        if (! filled(config('services.telegram.token'))) {
            return false;
        }

        try {
            return self::api('sendMessage', ['chat_id' => $chatId, 'text' => $text])->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram send failed: '.$e->getMessage());

            return false;
        }
    }

    public static function api(string $method, array $data = [], int $timeout = 5)
    {
        $token = config('services.telegram.token');

        return Http::timeout($timeout)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $data);
    }

    /** Make a fresh one-time code for this user and return the t.me link. */
    public static function connectLink(User $user): string
    {
        $code = Str::random(24);
        $user->forceFill([
            'telegram_link_code' => $code,
            'telegram_link_expires_at' => now()->addMinutes(self::LINK_MINUTES),
        ])->save();

        return 'https://t.me/'.config('services.telegram.username').'?start='.$code;
    }

    /** Handle one update from Telegram (from the webhook or from polling). */
    public static function handleUpdate(array $update): void
    {
        $chatId = (string) data_get($update, 'message.chat.id', '');
        $text = trim((string) data_get($update, 'message.text', ''));

        if ($chatId === '' || $text === '') {
            return;
        }

        if (preg_match('/^\/start(?:@\w+)?\s+(\S+)$/', $text, $m)) {
            self::connect($chatId, $m[1]);

            return;
        }

        if (preg_match('/^\/stop\b/', $text)) {
            $user = User::where('telegram_chat_id', $chatId)->first();
            $user?->forceFill(['telegram_chat_id' => null])->save();
            self::send($chatId, $user
                ? 'Done. ClinicQ will not message you here anymore. You can connect again from your ClinicQ page.'
                : 'This chat is not connected to ClinicQ.');

            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();
        self::send($chatId, $user
            ? "Hi {$user->name}! This chat is connected to ClinicQ. We message you here about your check-ups. To stop, send /stop."
            : 'Hi! To get ClinicQ messages here, log in to ClinicQ and press "Connect Telegram" on your page.');
    }

    private static function connect(string $chatId, string $code): void
    {
        $user = User::where('telegram_link_code', $code)
            ->where('telegram_link_expires_at', '>', now())
            ->first();

        if (! $user) {
            self::send($chatId, 'That link has expired. Please go back to ClinicQ and press "Connect Telegram" again.');

            return;
        }

        // One chat belongs to one account: free it from any other account first.
        User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);

        $user->forceFill([
            'telegram_chat_id' => $chatId,
            'telegram_link_code' => null,
            'telegram_link_expires_at' => null,
        ])->save();

        self::send($chatId, "Connected! Hi {$user->name}. ClinicQ will message you here when you book, the day before your check-up, and when your number is coming up. To stop, send /stop.");
    }
}
