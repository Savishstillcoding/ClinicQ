<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The clinic's booking calendar: which days are open, which times exist,
 * and which of those are still free. The rules live in config/clinic.php.
 *
 * Both the pages (to show choices) and the server check (to accept a booking)
 * use this class, so what a patient can pick and what the server accepts never drift apart.
 */
class ClinicSchedule
{
    /**
     * Read a "Y-m-d" date from the URL, or null if it is missing or not a real date.
     * (PHP would quietly turn 2026-02-31 into March 3; this says no instead.)
     */
    public static function parseDay(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $day = Carbon::createFromFormat('!Y-m-d', $value);

        return $day && $day->format('Y-m-d') === $value ? $day : null;
    }

    /** Open for booked check-ups: an open weekday and not a holiday. */
    public static function isOpenOn(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, config('clinic.open_days'), true)
            && PhilippineHolidays::nameFor(Carbon::parse($date)) === null;
    }

    /**
     * Every slot start time in a day, as "H:i": 08:00, 08:30 ... 16:30.
     *
     * @return list<string>
     */
    public static function slotTimes(): array
    {
        $minutes = (int) config('clinic.slot_minutes');
        $times = [];

        foreach (config('clinic.sessions') as [$start, $end]) {
            $slot = Carbon::createFromFormat('H:i', $start);
            $close = Carbon::createFromFormat('H:i', $end);

            while ($slot->copy()->addMinutes($minutes)->lte($close)) {
                $times[] = $slot->format('H:i');
                $slot->addMinutes($minutes);
            }
        }

        return $times;
    }

    /** First and last day a patient may book, counted from today. */
    public static function firstBookableDay(): Carbon
    {
        return today()->addDays((int) config('clinic.min_days_ahead'));
    }

    public static function lastBookableDay(): Carbon
    {
        return today()->addDays((int) config('clinic.max_days_ahead'));
    }

    /**
     * Open days inside the booking window, earliest first.
     *
     * @return Collection<int, Carbon>
     */
    public static function bookableDays(): Collection
    {
        $days = collect();
        for ($day = self::firstBookableDay(); $day->lte(self::lastBookableDay()); $day = $day->copy()->addDay()) {
            if (self::isOpenOn($day)) {
                $days->push($day);
            }
        }

        return $days;
    }

    /**
     * Open days staff may move a booking to: from today (patients start tomorrow)
     * to the end of the booking window.
     *
     * @return Collection<int, Carbon>
     */
    public static function staffDays(): Collection
    {
        $days = collect();
        for ($day = today(); $day->lte(self::lastBookableDay()); $day = $day->copy()->addDay()) {
            if (self::isOpenOn($day)) {
                $days->push($day);
            }
        }

        return $days;
    }

    /**
     * Free times staff may move a booking to on a day: free, and still ahead of
     * the clock if the day is today.
     *
     * @return list<string>
     */
    public static function staffFreeTimes(CarbonInterface $day): array
    {
        $free = self::freeTimes($day);
        if (Carbon::parse($day)->isToday()) {
            $now = now()->format('H:i');
            $free = array_values(array_filter($free, fn ($t) => $t > $now));
        }

        return $free;
    }

    /** A time staff may move a booking to (taken or not). */
    public static function isStaffBookable(CarbonInterface $startsAt): bool
    {
        $day = Carbon::parse($startsAt)->startOfDay();

        return $day->betweenIncluded(today(), self::lastBookableDay())
            && self::isOpenOn($day)
            && in_array($startsAt->format('H:i'), self::slotTimes(), true)
            && (int) $startsAt->format('s') === 0
            && Carbon::parse($startsAt)->isFuture();
    }

    /** A day the patient may pick: inside the window and open. */
    public static function isBookableDay(CarbonInterface $date): bool
    {
        $day = Carbon::parse($date)->startOfDay();

        return $day->betweenIncluded(self::firstBookableDay(), self::lastBookableDay())
            && self::isOpenOn($day);
    }

    /** A date and time the patient may book (taken or not). */
    public static function isBookable(CarbonInterface $startsAt): bool
    {
        return self::isBookableDay($startsAt)
            && in_array($startsAt->format('H:i'), self::slotTimes(), true)
            && (int) $startsAt->format('s') === 0;
    }

    /**
     * Slot times on a day that nobody holds yet.
     *
     * @return list<string>
     */
    public static function freeTimes(CarbonInterface $day): array
    {
        $taken = self::takenTimes($day, $day);

        return array_values(array_diff(self::slotTimes(), $taken[$day->toDateString()] ?? []));
    }

    /**
     * How many free slots each bookable day has, in one query.
     *
     * @return Collection<string, int> keyed by Y-m-d
     */
    public static function freeCounts(): Collection
    {
        $days = self::bookableDays();
        if ($days->isEmpty()) {
            return collect();
        }

        $taken = self::takenTimes($days->first(), $days->last());
        $total = count(self::slotTimes());

        return $days->mapWithKeys(fn (Carbon $day) => [
            $day->toDateString() => $total - count($taken[$day->toDateString()] ?? []),
        ]);
    }

    /**
     * Held slot times between two days, grouped by date.
     *
     * @return array<string, list<string>>
     */
    private static function takenTimes(CarbonInterface $from, CarbonInterface $to): array
    {
        return Appointment::query()
            ->where('holds_slot', true)
            ->whereBetween('starts_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->pluck('starts_at')
            ->map(fn ($at) => Carbon::parse($at))
            ->groupBy(fn (Carbon $at) => $at->toDateString())
            ->map(fn ($times) => $times->map(fn (Carbon $at) => $at->format('H:i'))->all())
            ->all();
    }
}
