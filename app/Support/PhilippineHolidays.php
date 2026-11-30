<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Philippine holidays to print in red on the calendar, like a wall calendar.
 *
 * Fixed-date holidays are listed directly. Moveable ones that follow a rule
 * (Holy Week, National Heroes Day) are calculated. Eid'l Fitr and Eid'l Adha
 * are set by proclamation each year, so they are not included.
 */
class PhilippineHolidays
{
    private const FIXED = [
        '01-01' => "New Year's Day",
        '02-25' => 'EDSA Anniversary',
        '04-09' => 'Araw ng Kagitingan',
        '05-01' => 'Labor Day',
        '06-12' => 'Independence Day',
        '08-21' => 'Ninoy Aquino Day',
        '11-01' => "All Saints' Day",
        '11-02' => "All Souls' Day",
        '11-30' => 'Bonifacio Day',
        '12-08' => 'Immaculate Conception',
        '12-24' => 'Christmas Eve',
        '12-25' => 'Christmas Day',
        '12-30' => 'Rizal Day',
        '12-31' => 'Last day of the year',
    ];

    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    /**
     * All holidays in a year, keyed by Y-m-d.
     *
     * @return array<string, string>
     */
    public static function forYear(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        $holidays = [];
        foreach (self::FIXED as $monthDay => $name) {
            $holidays["{$year}-{$monthDay}"] = $name;
        }

        $easter = self::easterSunday($year);
        $holidays[$easter->copy()->subDays(3)->toDateString()] = 'Maundy Thursday';
        $holidays[$easter->copy()->subDays(2)->toDateString()] = 'Good Friday';
        $holidays[$easter->copy()->subDay()->toDateString()] = 'Black Saturday';

        // National Heroes Day: last Monday of August.
        $heroes = Carbon::create($year, 8, 31)->startOfDay();
        while (! $heroes->isMonday()) {
            $heroes->subDay();
        }
        $holidays[$heroes->toDateString()] = 'National Heroes Day';

        return self::$cache[$year] = $holidays;
    }

    /** The holiday name for a date, or null. */
    public static function nameFor(Carbon $date): ?string
    {
        return self::forYear($date->year)[$date->toDateString()] ?? null;
    }

    /** Easter Sunday (Gregorian calendar, anonymous algorithm). */
    private static function easterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day)->startOfDay();
    }
}
