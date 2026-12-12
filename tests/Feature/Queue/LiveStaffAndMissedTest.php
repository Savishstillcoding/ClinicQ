<?php

namespace Tests\Feature\Queue;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The live staff screen (public/js/app.js swaps the parts marked data-live-region)
 * and "Missed": a booking nobody came to once its day has passed.
 * The clock is frozen on Tuesday, December 15, 2026, 8:00 AM.
 */
class LiveStaffAndMissedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 08:00'));
    }

    // ---------- Live staff screen ----------

    public function test_staff_screen_marks_every_part_the_script_refreshes(): void
    {
        $response = $this->actingAs(User::factory()->staff()->create())->get(route('staff.dashboard'));

        foreach (['counts', 'serving', 'line', 'skipped', 'bookings'] as $region) {
            $response->assertSee('data-live-region="'.$region.'"', false);
        }
    }

    public function test_the_live_screen_shows_new_check_ins_on_the_next_read(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = Appointment::factory()
            ->for(User::factory()->create(['name' => 'Maria Santos']))
            ->create(['starts_at' => '2026-12-15 09:00']);

        // What the script fetches: the very same page, read again after someone else checked in.
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertSee('Check in');
        $this->actingAs($staff)->post(route('staff.queue.check-in', $booking));
        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertSee('Maria Santos')
            ->assertSee('No. 001');
    }

    public function test_a_logged_out_poll_is_sent_to_the_login_page(): void
    {
        // The script ignores redirects, so a finished session never replaces the screen.
        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));
    }

    // ---------- Missed bookings ----------

    public function test_a_booking_from_a_past_day_that_nobody_came_to_is_missed(): void
    {
        $past = Appointment::factory()->create(['starts_at' => '2026-12-14 09:00']);
        $today = Appointment::factory()->create(['starts_at' => '2026-12-15 07:00']);
        $future = Appointment::factory()->create(['starts_at' => '2026-12-16 09:00']);
        $cancelled = Appointment::factory()->cancelled()->create(['starts_at' => '2026-12-14 10:00']);

        $this->assertTrue($past->isMissed());
        $this->assertSame('Missed', $past->statusLabel());

        // Today's booking is still open: a late patient can be checked in.
        $this->assertFalse($today->isMissed());
        $this->assertFalse($future->isMissed());
        $this->assertFalse($cancelled->isMissed());
        $this->assertSame('Cancelled', $cancelled->statusLabel());
    }

    public function test_a_checked_in_booking_is_not_missed(): void
    {
        $booking = Appointment::factory()->create(['starts_at' => '2026-12-14 09:00']);
        $booking->forceFill(['status' => 'checked_in'])->save();

        $this->assertFalse($booking->fresh()->isMissed());
        $this->assertSame('Checked in', $booking->fresh()->statusLabel());
    }

    public function test_patient_history_says_missed(): void
    {
        $patient = User::factory()->create();
        Appointment::factory()->for($patient)->create(['starts_at' => '2026-12-10 09:00']);
        Appointment::factory()->for($patient)->cancelled()->create(['starts_at' => '2026-12-11 09:00']);

        $this->actingAs($patient)->get(route('patient.dashboard'))
            ->assertSee('Missed')
            ->assertSee('Cancelled');
    }

    public function test_staff_see_missed_not_not_yet_on_a_past_day(): void
    {
        $booking = Appointment::factory()
            ->for(User::factory()->create(['name' => 'Pedro Cruz']))
            ->create(['starts_at' => '2026-12-14 09:00']);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('staff.dashboard', ['date' => '2026-12-14']))
            ->assertSee('Pedro Cruz')
            ->assertSee('Missed')
            ->assertDontSee('Not yet')
            ->assertDontSee(route('staff.queue.check-in', $booking), false);
    }
}
