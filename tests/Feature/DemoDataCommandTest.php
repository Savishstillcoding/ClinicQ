<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Models\User;
use App\Support\ClinicQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * clinicq:demo-data, run on demo day: Wednesday, December 9, 2026, 7:30 AM.
 */
class DemoDataCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-09 07:30'));
    }

    public function test_it_makes_todays_bookings_that_staff_can_check_in(): void
    {
        $this->artisan('clinicq:demo-data --force')->assertSuccessful();

        $juan = User::where('email', 'juan@demo.clinicq.test')->firstOrFail();
        $this->assertTrue($juan->isPatient());
        $this->assertSame(5, Appointment::whereDate('starts_at', '2026-12-09')->count());

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertSee('Juan dela Cruz')
            ->assertSee(route('staff.queue.check-in', $juan->appointments()->first()), false);

        // The demo patient can log in with the shared password.
        auth()->logout();
        $this->post(route('login'), ['email' => 'juan@demo.clinicq.test', 'password' => 'demo-patient'])
            ->assertRedirect(route('patient.dashboard'));
    }

    public function test_the_first_bookable_day_shows_as_full(): void
    {
        $this->artisan('clinicq:demo-data --force');

        $this->actingAs(User::factory()->create())->get(route('patient.book'))
            ->assertOk()
            ->assertSee('Full');
    }

    public function test_running_it_again_replaces_the_demo_and_leaves_real_people_alone(): void
    {
        $real = Appointment::factory()->create(['starts_at' => '2026-12-09 08:00']);
        $walkIn = ClinicQueue::addWalkIn('Real walk-in', null);

        $this->artisan('clinicq:demo-data --force');
        $juan = User::where('email', 'juan@demo.clinicq.test')->first();
        ClinicQueue::checkIn($juan->appointments()->first());
        $usersAfterFirst = User::count();

        $this->artisan('clinicq:demo-data --force')->assertSuccessful();

        $this->assertSame($usersAfterFirst, User::count());
        $this->assertSame(1, User::where('email', 'juan@demo.clinicq.test')->count());
        $this->assertNotNull($real->fresh());
        $this->assertNotNull($walkIn->fresh());
        // Juan's old number is gone; only the real walk-in is in line.
        $this->assertSame(1, QueueEntry::count());
        // The real 8:00 booking kept its slot; the demo bookings went around it.
        $this->assertSame(1, Appointment::where('starts_at', '2026-12-09 08:00:00')->count());
    }

    public function test_clear_line_empties_todays_line(): void
    {
        ClinicQueue::addWalkIn('Rehearsal walk-in', null);

        $this->artisan('clinicq:demo-data --force --clear-line');

        $this->assertSame(0, QueueEntry::count());
    }

    public function test_it_asks_first_and_saying_no_changes_nothing(): void
    {
        $this->artisan('clinicq:demo-data')
            ->expectsConfirmation('Go ahead?', 'no')
            ->assertSuccessful();

        $this->assertSame(0, User::count());
    }
}
