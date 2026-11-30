<?php

namespace Tests\Feature\Booking;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Booking rules (config/clinic.php defaults): Mon-Fri, 8-12 and 1-5, 30-minute slots,
 * one patient per slot, from tomorrow up to 14 days ahead, closed on holidays.
 *
 * The clock is frozen on Monday, December 14, 2026, 9:00 AM, so the window is
 * Tue Dec 15 to Mon Dec 28. It contains a weekend (19-20, 26-27) and holidays (24, 25).
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 09:00'));
        $this->patient = User::factory()->create();
    }

    private function book(User $user, string $date, string $time, ?string $reason = null)
    {
        return $this->actingAs($user)->post(route('patient.appointments.store'), [
            'date' => $date,
            'time' => $time,
            'reason' => $reason,
        ]);
    }

    // ---------- What the pages offer ----------

    public function test_day_list_offers_only_open_days_inside_the_window(): void
    {
        $page = $this->actingAs($this->patient)->get(route('patient.book'))->assertOk();

        foreach (['2026-12-15', '2026-12-18', '2026-12-21', '2026-12-28'] as $open) {
            $page->assertSee('date='.$open, false);
        }
        foreach ([
            '2026-12-14', // today: no same-day booking
            '2026-12-19', '2026-12-20', // weekend
            '2026-12-24', '2026-12-25', // Christmas Eve and Christmas Day
            '2026-12-29', // past the 14-day window
        ] as $closed) {
            $page->assertDontSee('date='.$closed, false);
        }
    }

    public function test_time_page_lists_the_slots_and_skips_lunch(): void
    {
        $this->actingAs($this->patient)
            ->get(route('patient.book', ['date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('8:00 AM')
            ->assertSee('11:30 AM')
            ->assertSee('1:00 PM')
            ->assertSee('4:30 PM')
            ->assertDontSee('12:00 PM')
            ->assertDontSee('5:00 PM');
    }

    public function test_taken_time_is_not_offered_and_a_full_day_says_full(): void
    {
        Appointment::factory()->create(['starts_at' => '2026-12-15 08:30']);

        $this->actingAs($this->patient)
            ->get(route('patient.book', ['date' => '2026-12-15']))
            ->assertDontSee('value="08:30"', false)
            ->assertSee('value="09:00"', false);

        // Fill every slot on Wednesday the 16th.
        foreach (['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
            '13:00', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'] as $time) {
            Appointment::factory()->create(['starts_at' => '2026-12-16 '.$time]);
        }

        $this->actingAs($this->patient)->get(route('patient.book'))
            ->assertDontSee('date=2026-12-16', false)
            ->assertSee('Full');
    }

    public function test_closed_or_made_up_day_in_the_address_goes_back_to_the_day_list(): void
    {
        foreach (['2026-12-20', '2026-12-25', '2026-02-31', 'tomorrow'] as $date) {
            $this->actingAs($this->patient)
                ->get(route('patient.book', ['date' => $date]))
                ->assertRedirect(route('patient.book'));
        }
    }

    // ---------- Booking ----------

    public function test_patient_can_book_a_free_slot(): void
    {
        $this->book($this->patient, '2026-12-15', '08:30', 'Fever since Saturday')
            ->assertRedirect(route('patient.dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('appointments', [
            'user_id' => $this->patient->id,
            'starts_at' => '2026-12-15 08:30:00',
            'reason' => 'Fever since Saturday',
            'status' => 'booked',
        ]);

        $this->actingAs($this->patient)->get(route('patient.dashboard'))
            ->assertSee('Tuesday, December 15')
            ->assertSee('8:30 AM')
            ->assertSee('Fever since Saturday')
            ->assertSee('Cancel this check-up');
    }

    public function test_cannot_book_today_a_weekend_a_holiday_or_past_the_window(): void
    {
        foreach (['2026-12-14', '2026-12-19', '2026-12-25', '2026-12-29'] as $date) {
            $this->book($this->patient, $date, '09:00')->assertSessionHasErrors('time');
        }

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_cannot_book_a_time_that_is_not_a_slot(): void
    {
        foreach (['07:30', '08:15', '12:00', '12:30', '17:00'] as $time) {
            $this->book($this->patient, '2026-12-15', $time)->assertSessionHasErrors('time');
        }

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_two_patients_cannot_get_the_same_time(): void
    {
        $this->book(User::factory()->create(), '2026-12-15', '10:00');

        $this->book($this->patient, '2026-12-15', '10:00')
            ->assertSessionHasErrors(['time' => 'Someone just booked 10:00 AM. Please pick another time.']);

        $this->assertSame(1, Appointment::where('starts_at', '2026-12-15 10:00')->count());
    }

    public function test_patient_can_hold_only_one_upcoming_booking(): void
    {
        $this->book($this->patient, '2026-12-15', '08:00');

        $this->book($this->patient, '2026-12-16', '08:00')
            ->assertRedirect(route('patient.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($this->patient)->get(route('patient.book'))
            ->assertRedirect(route('patient.dashboard'));

        $this->assertSame(1, $this->patient->appointments()->count());
    }

    public function test_note_is_optional_but_limited(): void
    {
        $this->book($this->patient, '2026-12-15', '09:00', str_repeat('a', 256))
            ->assertSessionHasErrors('reason');

        $this->book($this->patient, '2026-12-15', '09:00')
            ->assertSessionHasNoErrors();
    }

    // ---------- Cancelling ----------

    public function test_cancelling_frees_the_time_for_someone_else(): void
    {
        $this->book($this->patient, '2026-12-15', '09:00');
        $appointment = $this->patient->appointments()->first();

        $this->actingAs($this->patient)
            ->post(route('patient.appointments.cancel', $appointment))
            ->assertRedirect(route('patient.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $appointment->fresh()->status->value);

        // Someone else can now take 9:00, and the first patient can book again.
        $this->book(User::factory()->create(), '2026-12-15', '09:00')->assertSessionHasNoErrors();
        $this->book($this->patient, '2026-12-16', '09:00')->assertSessionHasNoErrors();
    }

    public function test_patient_cannot_cancel_someone_elses_booking(): void
    {
        $other = Appointment::factory()->create(['starts_at' => '2026-12-15 09:00']);

        $this->actingAs($this->patient)
            ->post(route('patient.appointments.cancel', $other))
            ->assertNotFound();

        $this->assertSame('booked', $other->fresh()->status->value);
    }

    public function test_past_booking_cannot_be_cancelled(): void
    {
        $past = Appointment::factory()->for($this->patient)->create(['starts_at' => '2026-12-11 09:00']);

        $this->actingAs($this->patient)
            ->post(route('patient.appointments.cancel', $past))
            ->assertSessionHas('error');

        $this->assertSame('booked', $past->fresh()->status->value);
    }

    // ---------- Who can do what ----------

    public function test_only_patients_can_book(): void
    {
        $this->post(route('patient.appointments.store'), ['date' => '2026-12-15', 'time' => '09:00'])
            ->assertRedirect(route('login'));

        $this->book(User::factory()->staff()->create(), '2026-12-15', '09:00')->assertForbidden();

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_staff_see_the_days_bookings_but_not_cancelled_ones(): void
    {
        $ana = User::factory()->create(['name' => 'Ana Reyes', 'phone' => '09171234567']);
        $ben = User::factory()->create(['name' => 'Ben Cruz']);
        Appointment::factory()->for($ana)->create(['starts_at' => '2026-12-15 08:00', 'reason' => 'BP check']);
        Appointment::factory()->for($ben)->cancelled()->create(['starts_at' => '2026-12-15 09:00']);

        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('staff.dashboard', ['date' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('09171234567')
            ->assertSee('BP check')
            ->assertDontSee('Ben Cruz');

        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('No check-ups booked for this day.');
    }
}
