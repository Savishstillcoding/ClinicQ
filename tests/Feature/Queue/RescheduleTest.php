<?php

namespace Tests\Feature\Queue;

use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Staff move a booking to a new date and time.
 * Clock frozen on Tuesday, December 15, 2026, 10:00 AM.
 */
class RescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Appointment $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 10:00'));
        $this->staff = User::factory()->staff()->create();
        $this->booking = Appointment::factory()
            ->for(User::factory()->create(['name' => 'Juan dela Cruz']))
            ->create(['starts_at' => '2026-12-16 09:00', 'reason' => 'Cough']);
    }

    private function move(string $date, string $time, ?Appointment $booking = null, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->staff)
            ->post(route('staff.appointments.move.update', $booking ?? $this->booking), ['date' => $date, 'time' => $time]);
    }

    public function test_staff_move_a_booking_and_the_old_time_becomes_free(): void
    {
        $this->move('2026-12-17', '14:00')
            ->assertRedirect(route('staff.dashboard', ['date' => '2026-12-17']))
            ->assertSessionHas('status', 'Moved Juan dela Cruz to Thursday, December 17 at 2:00 PM.');

        $this->assertSame('2026-12-17 14:00:00', $this->booking->fresh()->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('booked', $this->booking->fresh()->status->value);

        // Another patient can now book the old time.
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('patient.appointments.store'), ['date' => '2026-12-16', 'time' => '09:00'])
            ->assertRedirect(route('patient.dashboard'));
        $this->assertDatabaseHas('appointments', ['user_id' => $other->id, 'starts_at' => '2026-12-16 09:00:00']);
    }

    public function test_the_patient_sees_the_new_time(): void
    {
        $this->move('2026-12-17', '14:00');

        $this->actingAs($this->booking->user)->get(route('patient.dashboard'))
            ->assertSee('Thursday, December 17')
            ->assertSee('2:00 PM');
    }

    public function test_cannot_move_onto_a_time_someone_holds(): void
    {
        Appointment::factory()->create(['starts_at' => '2026-12-17 14:00']);

        $this->move('2026-12-17', '14:00')->assertSessionHasErrors('time');
        $this->assertSame('2026-12-16 09:00', $this->booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_staff_can_move_to_later_today_but_not_earlier_today_or_closed_days(): void
    {
        $this->move('2026-12-15', '09:00')->assertSessionHasErrors('time');   // already past
        $this->move('2026-12-19', '09:00')->assertSessionHasErrors('time');   // Saturday
        $this->move('2026-12-25', '09:00')->assertSessionHasErrors('time');   // Christmas
        $this->move('2027-01-15', '09:00')->assertSessionHasErrors('time');   // past the window
        $this->move('2026-12-17', '12:00')->assertSessionHasErrors('time');   // lunch

        $this->move('2026-12-15', '15:00')->assertSessionHasNoErrors();
        $this->assertSame('2026-12-15 15:00', $this->booking->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_checked_in_or_cancelled_bookings_cannot_move(): void
    {
        $today = Appointment::factory()->create(['starts_at' => '2026-12-15 11:00']);
        ClinicQueue::checkIn($today);
        $cancelled = Appointment::factory()->cancelled()->create(['starts_at' => '2026-12-18 09:00']);

        $this->move('2026-12-17', '10:00', $today)->assertSessionHas('error');
        $this->move('2026-12-17', '10:00', $cancelled)->assertSessionHas('error');
        $this->actingAs($this->staff)->get(route('staff.appointments.move', $today))->assertRedirect(route('staff.dashboard'));

        $this->assertSame('2026-12-15 11:00', $today->fresh()->starts_at->format('Y-m-d H:i'));
    }

    public function test_pages_show_open_days_then_free_times(): void
    {
        Appointment::factory()->create(['starts_at' => '2026-12-17 08:00']);

        $this->actingAs($this->staff)->get(route('staff.appointments.move', $this->booking))
            ->assertOk()
            ->assertSee('Juan dela Cruz')
            ->assertSee('Now booked for Wednesday, December 16 at 9:00 AM')
            ->assertSee('Today')
            ->assertDontSee('Saturday');

        $this->actingAs($this->staff)->get(route('staff.appointments.move', [$this->booking, 'date' => '2026-12-17']))
            ->assertOk()
            ->assertDontSee('value="08:00"', false)
            ->assertSee('value="08:30"', false);

        $this->actingAs($this->staff)->get(route('staff.dashboard', ['date' => '2026-12-16']))
            ->assertSee(route('staff.appointments.move', $this->booking), false);
    }

    public function test_patients_cannot_move_bookings(): void
    {
        $this->move('2026-12-17', '14:00', null, $this->booking->user)->assertForbidden();
        $this->assertSame('2026-12-16 09:00', $this->booking->fresh()->starts_at->format('Y-m-d H:i'));
    }
}
