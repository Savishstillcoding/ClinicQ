<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** "My details": a patient edits their name, mobile number and password. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function patient(): User
    {
        return User::factory()->create([
            'name' => 'Maria Santos',
            'phone' => '09171234567',
            'email' => 'maria@example.com',
            'password' => 'old-password',
        ]);
    }

    // ---------- Who can open it ----------

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get(route('patient.profile'))->assertRedirect(route('login'));
        $this->post(route('patient.profile.update'), ['name' => 'X', 'phone' => '09171234567'])
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_use_the_patient_page(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('patient.profile'))
            ->assertForbidden();
    }

    public function test_the_page_shows_the_current_details(): void
    {
        $this->actingAs($this->patient())->get(route('patient.profile'))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertSee('09171234567')
            ->assertSee('maria@example.com');
    }

    // ---------- Name and mobile number ----------

    public function test_patient_can_change_name_and_phone(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.update'), [
            'name' => 'Maria S. Reyes',
            'phone' => '09981112222',
        ])->assertRedirect(route('patient.profile'))->assertSessionHas('status');

        $this->assertSame('Maria S. Reyes', $user->fresh()->name);
        $this->assertSame('09981112222', $user->fresh()->phone);
    }

    public function test_phone_must_look_like_a_philippine_mobile_number(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.update'), ['name' => 'Maria', 'phone' => '12345'])
            ->assertSessionHasErrors('phone');

        $this->assertSame('09171234567', $user->fresh()->phone);
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->patient())->post(route('patient.profile.update'), ['name' => '', 'phone' => '09171234567'])
            ->assertSessionHasErrors('name');
    }

    public function test_the_form_cannot_change_email_or_role(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.update'), [
            'name' => 'Maria',
            'phone' => '09171234567',
            'email' => 'hacker@example.com',
            'role' => 'admin',
        ]);

        $this->assertSame('maria@example.com', $user->fresh()->email);
        $this->assertSame(Role::Patient, $user->fresh()->role);
    }

    // ---------- Password ----------

    public function test_patient_can_change_their_password(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect(route('patient.profile'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
        $this->assertFalse(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_current_password_must_be_right(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'not-my-password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_new_password_must_be_long_enough_and_confirmed(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'different-pass',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_new_password_must_differ_from_the_current_one(): void
    {
        $this->actingAs($this->patient())->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'old-password',
            'password_confirmation' => 'old-password',
        ])->assertSessionHasErrorsIn('password', 'password');
    }

    public function test_changing_the_password_cancels_keep_me_logged_in_cookies(): void
    {
        $user = $this->patient();
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ]);

        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);
    }

    public function test_changing_the_password_logs_out_other_devices_only(): void
    {
        $user = $this->patient();
        $now = now()->timestamp;

        // Two other devices that are logged in as this patient, and someone else's session.
        foreach (['other-phone', 'other-laptop'] as $id) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => $now]);
        }
        $stranger = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'strangers', 'user_id' => $stranger->id, 'payload' => '', 'last_activity' => $now]);

        $this->actingAs($user)->post(route('patient.profile.password'), [
            'current_password' => 'old-password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHas('status');

        $this->assertDatabaseMissing('sessions', ['id' => 'other-phone']);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-laptop']);
        $this->assertDatabaseHas('sessions', ['id' => 'strangers']);
    }
}
