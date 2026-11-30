<?php

namespace Tests\Unit;

use App\Support\PhilippineHolidays;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class PhilippineHolidaysTest extends TestCase
{
    public function test_fixed_holidays(): void
    {
        $this->assertSame('Rizal Day', PhilippineHolidays::nameFor(Carbon::parse('2026-12-30')));
        $this->assertSame('Bonifacio Day', PhilippineHolidays::nameFor(Carbon::parse('2026-11-30')));
        $this->assertNull(PhilippineHolidays::nameFor(Carbon::parse('2026-12-02')));
    }

    public function test_national_heroes_day_is_the_last_monday_of_august(): void
    {
        $this->assertSame('National Heroes Day', PhilippineHolidays::nameFor(Carbon::parse('2026-08-31')));
        $this->assertSame('National Heroes Day', PhilippineHolidays::nameFor(Carbon::parse('2027-08-30')));
    }

    public function test_holy_week_follows_easter(): void
    {
        // Easter 2026 is April 5; Easter 2027 is March 28.
        $this->assertSame('Maundy Thursday', PhilippineHolidays::nameFor(Carbon::parse('2026-04-02')));
        $this->assertSame('Good Friday', PhilippineHolidays::nameFor(Carbon::parse('2026-04-03')));
        $this->assertSame('Good Friday', PhilippineHolidays::nameFor(Carbon::parse('2027-03-26')));
    }
}
