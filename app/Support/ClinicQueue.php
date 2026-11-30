<?php

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\QueueStatus;
use App\Models\Appointment;
use App\Models\QueueEntry;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Today's line. Every change to the queue goes through here, so the rules live in one place:
 *
 *  - Check-in and walk-ins hand out the next number (1, 2, 3 ... from 1 again each day).
 *  - One person is with the doctor at a time.
 *  - Call next: the current patient is done, the next in line is called.
 *  - Skip: the current patient did not answer; they are set aside and the next is called.
 *  - Recall: a skipped patient goes back to the FRONT of the line.
 */
class ClinicQueue
{
    /** How many numbers away counts as "coming up" on the patient's screen. */
    public const COMING_UP = 3;

    /** Give a booked patient their number. Only today's bookings, only once. */
    public static function checkIn(Appointment $appointment): QueueEntry
    {
        return DB::transaction(function () use ($appointment) {
            // Lock the booking first: if two staff press "Check in" together, the second
            // waits here, then sees it is already checked in, instead of making a second number.
            $appointment = Appointment::with('user')->lockForUpdate()->findOrFail($appointment->id);

            if ($appointment->status !== AppointmentStatus::Booked || ! $appointment->starts_at->isToday()) {
                throw new RuntimeException('Only today\'s booked check-ups can be checked in.');
            }

            $entry = self::addToLine(fn (QueueEntry $entry) => $entry->forceFill([
                'appointment_id' => $appointment->id,
                'user_id' => $appointment->user_id,
                'name' => $appointment->user->name,
                'reason' => $appointment->reason,
            ]));

            $appointment->forceFill(['status' => AppointmentStatus::CheckedIn])->save();

            return $entry;
        });
    }

    /** Someone who came without booking. */
    public static function addWalkIn(string $name, ?string $reason): QueueEntry
    {
        return self::addToLine(fn (QueueEntry $entry) => $entry->forceFill([
            'name' => $name,
            'reason' => $reason,
        ]));
    }

    /** Finish whoever is with the doctor, then call the next person. Returns who was called, or null. */
    public static function callNext(): ?QueueEntry
    {
        return self::advance(QueueStatus::Done);
    }

    /** Set aside whoever was called but did not come, then call the next person. */
    public static function skip(): ?QueueEntry
    {
        return self::advance(QueueStatus::Skipped);
    }

    /** A skipped patient showed up after all: back to the front of the line. */
    public static function recall(QueueEntry $entry): void
    {
        if ($entry->status !== QueueStatus::Skipped || ! $entry->queue_date->isToday()) {
            throw new RuntimeException('Only someone skipped today can be recalled.');
        }

        $entry->forceFill(['status' => QueueStatus::Waiting, 'recalled_at' => now()])->save();
    }

    public static function serving(): ?QueueEntry
    {
        return QueueEntry::today()->where('status', QueueStatus::Serving)->first();
    }

    /**
     * Waiting people, in the order they will be called.
     *
     * @return Collection<int, QueueEntry>
     */
    public static function line(): Collection
    {
        return QueueEntry::today()->inLine()->get();
    }

    /** How many people will be called before this one (0 = next). Null if they are not waiting. */
    public static function aheadOf(QueueEntry $entry): ?int
    {
        if ($entry->status !== QueueStatus::Waiting) {
            return null;
        }

        return self::line()->search(fn (QueueEntry $e) => $e->is($entry));
    }

    /**
     * Today's counts for the staff screen.
     *
     * @return array{waiting: int, skipped: int, done: int, total: int}
     */
    public static function counts(): array
    {
        $byStatus = QueueEntry::today()
            ->selectRaw('status, count(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        return [
            'waiting' => (int) ($byStatus['waiting'] ?? 0),
            'skipped' => (int) ($byStatus['skipped'] ?? 0),
            'done' => (int) ($byStatus['done'] ?? 0),
            'total' => (int) $byStatus->sum(),
        ];
    }

    /**
     * Create a row with the next free number for today.
     *
     * Two staff can press at the same moment and both read "highest is 6". The unique
     * index on (queue_date, number) lets only one of them save 7; the other gets an
     * error, reads again (now 7) and saves 8. A savepoint keeps the outer transaction alive.
     */
    private static function addToLine(callable $fill): QueueEntry
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($fill) {
                    $entry = new QueueEntry;
                    $fill($entry);
                    $entry->forceFill([
                        'queue_date' => today()->toDateString(),
                        'number' => (int) QueueEntry::today()->max('number') + 1,
                    ])->save();

                    return $entry;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    private static function advance(QueueStatus $currentBecomes): ?QueueEntry
    {
        return DB::transaction(function () use ($currentBecomes) {
            // Lock today's serving and waiting rows so two staff pressing at once
            // cannot call the same person or skip two people.
            $rows = QueueEntry::today()
                ->whereIn('status', [QueueStatus::Serving, QueueStatus::Waiting])
                ->lockForUpdate()
                ->get();

            foreach ($rows->where('status', QueueStatus::Serving) as $current) {
                $current->forceFill(['status' => $currentBecomes, 'finished_at' => now()])->save();
            }

            $next = QueueEntry::today()->inLine()->first();
            $next?->forceFill(['status' => QueueStatus::Serving, 'called_at' => now()])->save();

            return $next;
        });
    }
}
