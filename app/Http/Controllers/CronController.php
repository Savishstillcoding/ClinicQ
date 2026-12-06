<?php

namespace App\Http\Controllers;

use App\Support\Notify;
use Illuminate\Http\JsonResponse;

/**
 * The daily trigger. Render's free plan has no cron, so a free outside
 * scheduler (cron-job.org) opens this URL once a day:
 *   https://<site>/cron/reminders/<CRON_SECRET>
 * Running it twice is safe: each reminder is sent only once.
 */
class CronController extends Controller
{
    public function reminders(string $secret): JsonResponse
    {
        $expected = (string) config('services.cron.secret');
        abort_if($expected === '' || ! hash_equals($expected, $secret), 404);

        return response()->json(['sent' => Notify::sendReminders()]);
    }
}
