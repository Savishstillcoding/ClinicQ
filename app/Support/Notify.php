<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The messages ClinicQ sends to patients on Telegram.
 *
 * Every message has a key, and notification_log has a unique index on it, so
 * a message is sent at most once even if two requests try at the same time:
 *   booked:{appointment}
 *   rescheduled:{appointment}:{new time}
 *   reminder:{appointment}:{date}       (moves with a reschedule: new date, new key)
 *   coming-up:{queue entry}
 *   your-turn:{queue entry}
 *
 * Patients who have not connected Telegram are simply skipped.
 */
class Notify
{
    public static function booked(Appointment $appointment): void
    {
        self::once($appointment->user, 'booked', 'booked:'.$appointment->id, $appointment,
            "ClinicQ: Your check-up is booked for {$appointment->whenLabel()}. Please arrive 15 minutes early. You get your queue number when you check in at the clinic.");
    }

    public static function rescheduled(Appointment $appointment): void
    {
        self::once($appointment->user, 'rescheduled', 'rescheduled:'.$appointment->id.':'.$appointment->starts_at->format('YmdHi'), $appointment,
            "ClinicQ: The clinic moved your check-up. New time: {$appointment->whenLabel()}. If this time does not work for you, please call or visit the clinic.");
    }

    /**
     * The day-before reminder, for every booking tomorrow.
     *
     * @return int how many were sent this time
     */
    public static function sendReminders(): int
    {
        $sent = 0;
        $tomorrow = today()->addDay();

        Appointment::query()
            ->where('status', AppointmentStatus::Booked)
            ->whereBetween('starts_at', [$tomorrow->copy()->startOfDay(), $tomorrow->copy()->endOfDay()])
            ->whereHas('user', fn ($q) => $q->whereNotNull('telegram_chat_id'))
            ->with('user')
            ->orderBy('starts_at')
            ->each(function (Appointment $appointment) use (&$sent) {
                $sent += (int) self::once($appointment->user, 'reminder', 'reminder:'.$appointment->id.':'.$appointment->starts_at->toDateString(), $appointment,
                    'ClinicQ reminder: Your check-up is tomorrow, '.$appointment->whenLabel().'. Please bring your ID and any previous prescriptions or lab results. Arrive 15 minutes early.');
            });

        return $sent;
    }

    /** After the line changes: tell whoever is now serving, and whoever is close. */
    public static function lineChanged(): void
    {
        $serving = ClinicQueue::serving();
        if ($serving?->user) {
            self::once($serving->user, 'your-turn', 'your-turn:'.$serving->id, $serving->appointment,
                "ClinicQ: It is your turn. Number {$serving->label()}, please go in now.");
        }

        foreach (ClinicQueue::line()->take(ClinicQueue::COMING_UP + 1)->values() as $ahead => $entry) {
            if (! $entry->user) {
                continue;
            }
            $text = $ahead === 0
                ? "ClinicQ: You are next. Number {$entry->label()}, please stay close to the door."
                : "ClinicQ: Your number {$entry->label()} is coming up. ".($ahead === 1 ? '1 person' : "{$ahead} people")." ahead of you. Please stay near the clinic.";
            self::once($entry->user, 'coming-up', 'coming-up:'.$entry->id, $entry->appointment, $text);
        }
    }

    /** Send once per key. Returns true if it was sent now. */
    private static function once(?User $user, string $kind, string $key, ?Appointment $appointment, string $text): bool
    {
        if (! $user?->telegram_chat_id || ! Telegram::isConfigured()) {
            return false;
        }

        // Claim the key first. If another request already claimed it, stop.
        $claimed = DB::table('notification_log')->insertOrIgnore([
            'user_id' => $user->id,
            'appointment_id' => $appointment?->id,
            'kind' => $kind,
            'key' => $key,
            'sent_at' => now(),
        ]);
        if ($claimed === 0) {
            return false;
        }

        if (! Telegram::send($user->telegram_chat_id, $text)) {
            // Not sent: give the key back so the next try can send it.
            DB::table('notification_log')->where('key', $key)->delete();

            return false;
        }

        return true;
    }
}
