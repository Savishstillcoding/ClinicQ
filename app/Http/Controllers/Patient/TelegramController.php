<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Support\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    /** Open the bot in Telegram with a one-time code. */
    public function connect(Request $request): RedirectResponse
    {
        abort_unless(Telegram::isConfigured(), 404);

        return redirect()->away(Telegram::connectLink($request->user()));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['telegram_chat_id' => null])->save();

        return redirect()->route('patient.dashboard')->with('status', 'Telegram is disconnected. We will not message you there anymore.');
    }
}
