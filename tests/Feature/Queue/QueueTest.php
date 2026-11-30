<?php

namespace Tests\Feature\Queue;

use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Today's line: check-in and walk-ins get numbers, Call next / Skip / Recall,
 * and what patients and the waiting-room screen see.
 * The clock is frozen on Tuesday, December 15, 2026, 8:00 AM.
 */
class QueueTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 08:00'));
        $this->staff = User::factory()->staff()->create();
    }

    private function bookingToday(string $time = '09:00', array $user = []): Appointment
    {
        return Appointment::factory()
            ->for(User::factory()->create($user))
            ->create(['starts_at' => '2026-12-15 '.$time, 'reason' => 'Cough']);
    }

    private function staffPost(string $route, mixed $param = null, array $data = [])
    {
        return $this->actingAs($this->staff)->post(route($route, $param), $data);
    }

    private function walkIn(string $name): QueueEntry
    {
        $this->staffPost('staff.queue.walk-in', null, ['name' => $name]);

        return QueueEntry::where('name', $name)->firstOrFail();
    }

    // ---------- Getting a number ----------

    public function test_checking_in_a_booking_gives_the_next_number_once(): void
    {
        $booking = $this->bookingToday();

        $this->staffPost('staff.queue.check-in', $booking)
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('status', fn ($s) => str_contains($s, '001'));

        $this->assertSame('checked_in', $booking->fresh()->status->value);
        $this->assertDatabaseHas('queue_entries', ['appointment_id' => $booking->id, 'number' => 1, 'status' => 'waiting']);

        // Pressing again does not make a second number.
        $this->staffPost('staff.queue.check-in', $booking)->assertSessionHas('error');
        $this->assertSame(1, QueueEntry::count());
    }

    public function test_only_todays_bookings_can_be_checked_in(): void
    {
        $tomorrow = Appointment::factory()->create(['starts_at' => '2026-12-16 09:00']);

        $this->staffPost('staff.queue.check-in', $tomorrow)->assertSessionHas('error');
        $this->assertSame(0, QueueEntry::count());
    }

    public function test_walk_ins_and_check_ins_share_one_number_sequence(): void
    {
        $this->walkIn('Lola Nena');
        $this->staffPost('staff.queue.check-in', $this->bookingToday());
        $this->walkIn('Mang Ramon');

        $this->assertSame([1, 2, 3], QueueEntry::orderBy('number')->pluck('number')->all());
        $this->assertNull(QueueEntry::where('name', 'Lola Nena')->value('appointment_id'));
    }

    public function test_numbers_start_again_at_one_each_day(): void
    {
        $this->walkIn('Monday person');
        $this->walkIn('Second person');

        $this->travelTo(Carbon::parse('2026-12-16 08:00'));
        $this->walkIn('Wednesday person');

        $this->assertSame(1, QueueEntry::where('name', 'Wednesday person')->value('number'));
    }

    public function test_walk_in_needs_a_name(): void
    {
        $this->staffPost('staff.queue.walk-in', null, ['name' => ''])->assertSessionHasErrors('name');
        $this->assertSame(0, QueueEntry::count());
    }

    // ---------- Calling ----------

    public function test_call_next_serves_in_number_order_and_finishes_the_last_one(): void
    {
        $one = $this->walkIn('One');
        $two = $this->walkIn('Two');

        $this->staffPost('staff.queue.call-next')->assertSessionHas('status', 'Now serving 001: One.');
        $this->assertSame('serving', $one->fresh()->status->value);

        $this->staffPost('staff.queue.call-next');
        $this->assertSame('done', $one->fresh()->status->value);
        $this->assertSame('serving', $two->fresh()->status->value);

        $this->staffPost('staff.queue.call-next')->assertSessionHas('status', 'No one is waiting.');
        $this->assertSame('done', $two->fresh()->status->value);
    }

    public function test_skip_sets_the_patient_aside_and_recall_puts_them_at_the_front(): void
    {
        $one = $this->walkIn('One');
        $two = $this->walkIn('Two');
        $three = $this->walkIn('Three');

        $this->staffPost('staff.queue.call-next');           // 001 serving
        $this->staffPost('staff.queue.skip');                // 001 skipped, 002 serving
        $this->assertSame('skipped', $one->fresh()->status->value);
        $this->assertSame('serving', $two->fresh()->status->value);

        $this->staffPost('staff.queue.recall', $one)->assertSessionHas('status');
        $this->assertSame('waiting', $one->fresh()->status->value);

        // 001 was recalled, so they are called before 003.
        $this->staffPost('staff.queue.call-next');
        $this->assertSame('serving', $one->fresh()->status->value);
        $this->assertSame('waiting', $three->fresh()->status->value);
    }

    public function test_only_skipped_patients_can_be_recalled(): void
    {
        $one = $this->walkIn('One');

        $this->staffPost('staff.queue.recall', $one)->assertSessionHas('error');
        $this->assertNull($one->fresh()->recalled_at);
    }

    public function test_staff_page_shows_the_line_and_real_counts(): void
    {
        $this->walkIn('Lola Nena');
        $this->walkIn('Mang Ramon');
        $this->walkIn('Aling Rosa');
        $this->staffPost('staff.queue.call-next'); // Lola serving
        $this->staffPost('staff.queue.skip');      // Lola skipped, Mang serving
        $booking = $this->bookingToday('10:00', ['name' => 'Ana Reyes']);

        $this->actingAs($this->staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Waiting', '1', 'Skipped', '1', 'Done', '0', 'Total today', '3'])
            ->assertSee('Mang Ramon')          // now serving
            ->assertSee('Aling Rosa')          // waiting
            ->assertSee('Recall to front')     // Lola skipped
            ->assertSee(route('staff.queue.check-in', $booking), false);
    }

    // ---------- What patients and the waiting room see ----------

    public function test_patient_sees_their_number_and_when_they_are_coming_up(): void
    {
        foreach (['A', 'B', 'C', 'D'] as $name) {
            $this->walkIn($name);
        }
        $booking = $this->bookingToday();
        $this->staffPost('staff.queue.check-in', $booking); // number 005, 4 people ahead
        $patient = $booking->user;

        $this->actingAs($patient)->getJson(route('patient.queue.data'))
            ->assertJson(['serving' => null, 'mine' => ['number' => 5, 'status' => 'waiting', 'ahead' => 4]])
            ->assertJsonPath('mine.message', '4 people ahead of you. We will show it here when you are close.');

        $this->staffPost('staff.queue.call-next'); // A serving, 3 ahead (B, C, D)
        $this->actingAs($patient)->getJson(route('patient.queue.data'))
            ->assertJson(['serving' => 1, 'mine' => ['ahead' => 3]])
            ->assertJsonPath('mine.message', 'You are coming up: 3 people ahead of you.');

        foreach (range(1, 4) as $i) {
            $this->staffPost('staff.queue.call-next');
        }
        $this->actingAs($patient)->getJson(route('patient.queue.data'))
            ->assertJson(['serving' => 5, 'mine' => ['status' => 'serving']])
            ->assertJsonPath('mine.message', 'It is your turn. Please go in now.');

        $this->actingAs($patient)->get(route('patient.dashboard'))
            ->assertSee('005')
            ->assertSee('It is your turn. Please go in now.');
    }

    public function test_after_check_in_the_patient_can_book_their_next_visit(): void
    {
        $booking = $this->bookingToday();
        $this->staffPost('staff.queue.check-in', $booking);

        $this->actingAs($booking->user)->get(route('patient.book'))->assertOk();
    }

    public function test_waiting_room_board_is_public_and_shows_numbers_only(): void
    {
        $this->walkIn('Lola Nena');
        $this->walkIn('Mang Ramon');
        $this->staffPost('staff.queue.call-next');

        $this->get(route('board'))
            ->assertOk()
            ->assertSee('001')
            ->assertSee('002')
            ->assertDontSee('Lola Nena')
            ->assertDontSee('Mang Ramon');

        $this->getJson(route('board.data'))->assertExactJson(['serving' => 1, 'next' => [2]]);
    }

    public function test_patients_cannot_press_staff_buttons(): void
    {
        $patient = User::factory()->create();
        $this->walkIn('One');

        $this->actingAs($patient)->post(route('staff.queue.call-next'))->assertForbidden();
        $this->actingAs($patient)->post(route('staff.queue.walk-in'), ['name' => 'Sneaky'])->assertForbidden();

        $this->assertSame('waiting', QueueEntry::first()->status->value);
        $this->assertSame(1, QueueEntry::count());
    }
}
