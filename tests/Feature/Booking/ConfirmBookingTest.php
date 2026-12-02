<?php

namespace Tests\Feature\Booking;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The instructor's confirmation rule: the patient sees a summary of everything
 * and nothing is booked, and no slot is taken, until they press Confirm.
 * Clock frozen on Monday, December 14, 2026, 9:00 AM.
 */
class ConfirmBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 09:00'));
        $this->patient = User::factory()->create(['name' => 'Juan dela Cruz', 'phone' => '09171234567']);
    }

    private function review(array $data = [])
    {
        return $this->actingAs($this->patient)->post(route('patient.book.review'), $data + [
            'date' => '2026-12-15',
            'time' => '09:00',
            'reason' => 'I feel a bit dizzy and I vomit a lot.',
        ]);
    }

    public function test_review_shows_everything_and_saves_nothing(): void
    {
        $this->review()->assertRedirect(route('patient.book.confirm'));

        $this->assertSame(0, Appointment::count());

        $this->actingAs($this->patient)->get(route('patient.book.confirm'))
            ->assertOk()
            ->assertSee('Is this correct?')
            ->assertSee('Juan dela Cruz')
            ->assertSee('09171234567')
            ->assertSee($this->patient->email)
            ->assertSee('Tuesday, December 15, 2026')
            ->assertSee('9:00 AM')
            ->assertSee('I feel a bit dizzy and I vomit a lot.')
            ->assertSee('Confirm booking');

        // The slot is still free for everyone else.
        $this->actingAs(User::factory()->create())->get(route('patient.book', ['date' => '2026-12-15']))
            ->assertSee('value="09:00"', false);
    }

    public function test_confirm_saves_the_booking(): void
    {
        $this->review();

        $this->actingAs($this->patient)->post(route('patient.appointments.store'), [
            'date' => '2026-12-15', 'time' => '09:00', 'reason' => 'I feel a bit dizzy and I vomit a lot.',
        ])->assertRedirect(route('patient.dashboard'))
            ->assertSessionMissing('booking_draft');

        $this->assertDatabaseHas('appointments', ['user_id' => $this->patient->id, 'starts_at' => '2026-12-15 09:00:00']);
    }

    public function test_going_back_to_change_keeps_what_they_wrote(): void
    {
        $this->review();

        $this->actingAs($this->patient)->get(route('patient.book', ['date' => '2026-12-15']))
            ->assertSee('I feel a bit dizzy and I vomit a lot.')
            ->assertSee('value="09:00" checked', false);
    }

    public function test_review_refuses_a_time_someone_already_has(): void
    {
        Appointment::factory()->create(['starts_at' => '2026-12-15 09:00']);

        $this->review()->assertSessionHasErrors('time');
        $this->assertNull(session('booking_draft'));
    }

    public function test_review_still_checks_the_rules(): void
    {
        $this->review(['date' => '2026-12-14'])->assertSessionHasErrors('time');      // today
        $this->review(['time' => '12:00'])->assertSessionHasErrors('time');           // lunch
        $this->review(['reason' => str_repeat('a', 256)])->assertSessionHasErrors('reason');
    }

    public function test_confirm_page_without_a_draft_goes_back_to_the_day_list(): void
    {
        $this->actingAs($this->patient)->get(route('patient.book.confirm'))
            ->assertRedirect(route('patient.book'));
    }
}
