<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Support\ClinicQueue;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    /** Polled every few seconds by the patient page so the numbers update by themselves. */
    public function data(Request $request): JsonResponse
    {
        return response()->json(self::state($request->user()));
    }

    /**
     * What the patient's ticket shows. Shared with the dashboard so the first paint
     * and the live updates always agree.
     *
     * @return array{serving: ?int, mine: ?array{number: int, status: string, ahead: ?int, message: string}}
     */
    public static function state(User $user): array
    {
        $entry = QueueEntry::today()->where('user_id', $user->id)->latest('id')->first();

        return [
            'serving' => ClinicQueue::serving()?->number,
            'mine' => $entry ? [
                'number' => $entry->number,
                'status' => $entry->status->value,
                'ahead' => $ahead = ClinicQueue::aheadOf($entry),
                'message' => self::message($entry, $ahead),
            ] : null,
        ];
    }

    private static function message(QueueEntry $entry, ?int $ahead): string
    {
        return match ($entry->status->value) {
            'serving' => 'It is your turn. Please go in now.',
            'done' => 'You are done for today. Get well soon.',
            'skipped' => 'We called your number and missed you. Please tell the front desk you are here.',
            default => match (true) {
                $ahead === 0 => 'You are next. Please stay close to the door.',
                $ahead <= ClinicQueue::COMING_UP => "You are coming up: {$ahead} ".($ahead === 1 ? 'person' : 'people').' ahead of you.',
                default => "{$ahead} people ahead of you. We will show it here when you are close.",
            },
        };
    }
}
