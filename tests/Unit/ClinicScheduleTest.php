<?php

namespace Tests\Unit;

use App\Support\ClinicSchedule;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClinicScheduleTest extends TestCase
{
    public function test_default_day_has_sixteen_half_hour_slots_with_a_lunch_break(): void
    {
        $times = ClinicSchedule::slotTimes();

        $this->assertCount(16, $times);
        $this->assertSame('08:00', $times[0]);
        $this->assertSame('11:30', $times[7]);
        $this->assertSame('13:00', $times[8]);
        $this->assertSame('16:30', $times[15]);
    }

    public function test_slots_follow_the_config(): void
    {
        config(['clinic.sessions' => [['09:00', '10:00']], 'clinic.slot_minutes' => 20]);

        $this->assertSame(['09:00', '09:20', '09:40'], ClinicSchedule::slotTimes());
    }

    public function test_weekends_and_holidays_are_closed(): void
    {
        $this->assertTrue(ClinicSchedule::isOpenOn(Carbon::parse('2026-12-15')));  // Tuesday
        $this->assertFalse(ClinicSchedule::isOpenOn(Carbon::parse('2026-12-19'))); // Saturday
        $this->assertFalse(ClinicSchedule::isOpenOn(Carbon::parse('2026-12-20'))); // Sunday
        $this->assertFalse(ClinicSchedule::isOpenOn(Carbon::parse('2026-12-08'))); // Immaculate Conception
    }

    public function test_parse_day_refuses_impossible_dates(): void
    {
        $this->assertSame('2026-12-15', ClinicSchedule::parseDay('2026-12-15')?->toDateString());
        $this->assertNull(ClinicSchedule::parseDay('2026-02-31'));
        $this->assertNull(ClinicSchedule::parseDay('next week'));
        $this->assertNull(ClinicSchedule::parseDay(['2026-12-15']));
    }
}
