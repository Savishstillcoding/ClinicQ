<?php

namespace Tests\Feature\Telegram;

use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Telegram notifications, against a fake Telegram (nothing real is sent).
 * Clock frozen on Monday, December 14, 2026, 8:00 AM.
 */
class TelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 08:00'));
        config([
            'services.telegram.token' => 'test-token',
            'services.telegram.username' => 'clinicq_test_bot',
            'services.telegram.webhook_secret' => 'webhook-secret-123456',
            'services.cron.secret' => 'cron-secret-123456',
        ]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    }

    private function connected(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['telegram_chat_id' => '5550'.$user->id])->save();

        return $user;
    }

    /** @return list<string> texts sent to this chat */
    private function sentTo(User $user): array
    {
        return Http::recorded()
            ->filter(fn ($pair) => str_contains($pair[0]->url(), '/sendMessage') && ($pair[0]->data()['chat_id'] ?? null) === $user->telegram_chat_id)
            ->map(fn ($pair) => $pair[0]->data()['text'])
            ->values()->all();
    }

    private function webhook(array $update, string $secret = 'webhook-secret-123456')
    {
        return $this->postJson(route('telegram.webhook'), $update, ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    // ---------- Connecting ----------

    public function test_patient_connects_with_a_one_time_code(): void
    {
        $patient = User::factory()->create(['name' => 'Juan dela Cruz']);

        $response = $this->actingAs($patient)->post(route('patient.telegram.connect'));
        $code = $patient->fresh()->telegram_link_code;
        $response->assertRedirect("https://t.me/clinicq_test_bot?start={$code}");

        $this->webhook(['message' => ['chat' => ['id' => 777], 'text' => "/start {$code}"]])->assertOk();

        $patient->refresh();
        $this->assertSame('777', $patient->telegram_chat_id);
        $this->assertNull($patient->telegram_link_code);
        $this->assertStringContainsString('Connected! Hi Juan dela Cruz.', $this->sentTo($patient)[0]);

        $this->actingAs($patient)->get(route('patient.dashboard'))->assertSee('Disconnect Telegram');
    }

    public function test_expired_or_wrong_codes_do_not_connect(): void
    {
        $patient = User::factory()->create();
        $this->actingAs($patient)->post(route('patient.telegram.connect'));
        $code = $patient->fresh()->telegram_link_code;

        $this->travel(31)->minutes();
        $this->webhook(['message' => ['chat' => ['id' => 777], 'text' => "/start {$code}"]]);
        $this->webhook(['message' => ['chat' => ['id' => 777], 'text' => '/start made-up-code']]);

        $this->assertNull($patient->fresh()->telegram_chat_id);
    }

    public function test_webhook_needs_telegrams_secret(): void
    {
        $patient = User::factory()->create();
        $patient->forceFill(['telegram_link_code' => 'abc', 'telegram_link_expires_at' => now()->addMinutes(5)])->save();

        $this->webhook(['message' => ['chat' => ['id' => 666], 'text' => '/start abc']], 'wrong')->assertNotFound();

        $this->assertNull($patient->fresh()->telegram_chat_id);
    }

    public function test_stop_and_disconnect_end_the_messages(): void
    {
        $patient = $this->connected();
        $this->webhook(['message' => ['chat' => ['id' => (int) $patient->telegram_chat_id], 'text' => '/stop']]);
        $this->assertNull($patient->fresh()->telegram_chat_id);

        $other = $this->connected();
        $this->actingAs($other)->post(route('patient.telegram.disconnect'))->assertRedirect(route('patient.dashboard'));
        $this->assertNull($other->fresh()->telegram_chat_id);
    }

    // ---------- The four messages ----------

    public function test_booking_sends_a_confirmation(): void
    {
        $patient = $this->connected();

        $this->actingAs($patient)->post(route('patient.appointments.store'), ['date' => '2026-12-15', 'time' => '09:00']);

        $this->assertSame(['ClinicQ: Your check-up is booked for Tuesday, December 15 at 9:00 AM. Please arrive 15 minutes early. You get your queue number when you check in at the clinic.'], $this->sentTo($patient));
    }

    public function test_reminder_goes_out_once_for_tomorrow_only(): void
    {
        $tomorrow = Appointment::factory()->for($a = $this->connected())->create(['starts_at' => '2026-12-15 09:00']);
        Appointment::factory()->for($b = $this->connected())->create(['starts_at' => '2026-12-16 09:00']);
        Appointment::factory()->for($c = $this->connected())->cancelled()->create(['starts_at' => '2026-12-15 10:00']);
        Appointment::factory()->create(['starts_at' => '2026-12-15 11:00']); // not connected

        $this->get(route('cron.reminders', 'cron-secret-123456'))->assertExactJson(['sent' => 1]);
        // The scheduler runs twice by mistake: nobody gets a second message.
        $this->get(route('cron.reminders', 'cron-secret-123456'))->assertExactJson(['sent' => 0]);

        $this->assertCount(1, $this->sentTo($a));
        $this->assertStringContainsString('tomorrow, Tuesday, December 15 at 9:00 AM. Please bring your ID and any previous prescriptions or lab results.', $this->sentTo($a)[0]);
        $this->assertSame([], $this->sentTo($b));
        $this->assertSame([], $this->sentTo($c));
    }

    public function test_reminder_url_needs_the_secret(): void
    {
        $this->get(route('cron.reminders', 'guess'))->assertNotFound();
    }

    public function test_reschedule_sends_the_new_time_and_the_reminder_moves_with_it(): void
    {
        $patient = $this->connected();
        $booking = Appointment::factory()->for($patient)->create(['starts_at' => '2026-12-15 09:00']);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('staff.appointments.move.update', $booking), ['date' => '2026-12-17', 'time' => '14:00']);

        $this->assertStringContainsString('New time: Thursday, December 17 at 2:00 PM.', $this->sentTo($patient)[0]);

        // No reminder on the 14th for the 15th anymore...
        $this->get(route('cron.reminders', 'cron-secret-123456'))->assertExactJson(['sent' => 0]);
        // ...it comes on the 16th, for the 17th.
        $this->travelTo(Carbon::parse('2026-12-16 18:00'));
        $this->get(route('cron.reminders', 'cron-secret-123456'))->assertExactJson(['sent' => 1]);
    }

    public function test_coming_up_and_your_turn_are_sent_once_each(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 08:00'));
        $staff = User::factory()->staff()->create();
        foreach (['A', 'B', 'C', 'D'] as $name) {
            ClinicQueue::addWalkIn($name, null);
        }
        $patient = $this->connected();
        $booking = Appointment::factory()->for($patient)->create(['starts_at' => '2026-12-15 09:00']);

        // Checked in as 005 with 4 ahead: too far for a message.
        $this->actingAs($staff)->post(route('staff.queue.check-in', $booking));
        $this->assertSame([], $this->sentTo($patient));

        $this->actingAs($staff)->post(route('staff.queue.call-next')); // A serving: 3 ahead (B, C, D)
        $this->assertSame(['ClinicQ: Your number 005 is coming up. 3 people ahead of you. Please stay near the clinic.'], $this->sentTo($patient));

        $this->actingAs($staff)->post(route('staff.queue.call-next')); // still coming up: no repeat
        $this->assertCount(1, $this->sentTo($patient));

        foreach (range(1, 3) as $i) {
            $this->actingAs($staff)->post(route('staff.queue.call-next'));
        }
        $this->assertSame('ClinicQ: It is your turn. Number 005, please go in now.', $this->sentTo($patient)[1]);
        $this->assertCount(2, $this->sentTo($patient));
    }

    public function test_a_telegram_outage_never_breaks_booking(): void
    {
        Http::swap(new Factory);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 502)]);
        $patient = $this->connected();

        $this->actingAs($patient)->post(route('patient.appointments.store'), ['date' => '2026-12-15', 'time' => '09:00'])
            ->assertRedirect(route('patient.dashboard'));

        $this->assertDatabaseHas('appointments', ['user_id' => $patient->id]);
        // Not marked as sent, so it is not lost for good.
        $this->assertDatabaseCount('notification_log', 0);
    }

    public function test_without_a_bot_token_nothing_is_sent_and_the_box_is_hidden(): void
    {
        config(['services.telegram.token' => null]);
        $patient = $this->connected();

        $this->actingAs($patient)->post(route('patient.appointments.store'), ['date' => '2026-12-15', 'time' => '09:00']);

        Http::assertNothingSent();
        $this->actingAs($patient)->get(route('patient.dashboard'))->assertDontSee('Messages on Telegram');
    }
}
