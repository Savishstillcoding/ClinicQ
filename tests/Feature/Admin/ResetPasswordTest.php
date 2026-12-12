<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * "Reset a password" on the admin page: the admin sets a new password for someone who forgot theirs.
 */
class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function fakeSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    public function test_admin_page_shows_the_reset_form_and_a_button_per_team_member(): void
    {
        $nurse = User::factory()->staff()->create(['email' => 'joy@clinic.test']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Reset a password')
            ->assertSee(route('admin.dashboard', ['reset' => $nurse->email]), false);

        // The team member's button fills in their email.
        $this->actingAs($this->admin)->get(route('admin.dashboard', ['reset' => $nurse->email]))
            ->assertSee('value="joy@clinic.test"', false);
    }

    public function test_admin_can_reset_a_patients_password_and_they_are_logged_out_everywhere(): void
    {
        $patient = User::factory()->create(['email' => 'juan@example.com', 'remember_token' => 'old-token']);
        $this->fakeSession($patient, 'patient-phone');

        $this->actingAs($this->admin)->post(route('admin.password.reset'), [
            'account_email' => 'juan@example.com',
            'new_password' => 'brand-new-pass',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $patient->refresh();
        $this->assertTrue(Hash::check('brand-new-pass', $patient->password));
        $this->assertNotSame('old-token', $patient->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'patient-phone']);
    }

    public function test_the_new_password_works_for_logging_in(): void
    {
        $nurse = User::factory()->staff()->create(['email' => 'joy@clinic.test']);

        $this->actingAs($this->admin)->post(route('admin.password.reset'), [
            'account_email' => 'joy@clinic.test',
            'new_password' => 'brand-new-pass',
        ]);
        auth()->logout();

        $this->post('/login', ['email' => 'joy@clinic.test', 'password' => 'brand-new-pass'])
            ->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($nurse);
    }

    public function test_unknown_email_and_short_password_are_refused(): void
    {
        $patient = User::factory()->create(['email' => 'juan@example.com']);
        $oldHash = $patient->password;

        $this->actingAs($this->admin)->post(route('admin.password.reset'), [
            'account_email' => 'nobody@example.com',
            'new_password' => 'brand-new-pass',
        ])->assertSessionHasErrors('account_email', null, 'reset');

        $this->actingAs($this->admin)->post(route('admin.password.reset'), [
            'account_email' => 'juan@example.com',
            'new_password' => 'short',
        ])->assertSessionHasErrors('new_password', null, 'reset');

        $this->assertSame($oldHash, $patient->fresh()->password);
    }

    public function test_only_admins_can_reset_passwords(): void
    {
        $patient = User::factory()->create(['email' => 'juan@example.com']);

        foreach ([User::factory()->staff()->create(), User::factory()->create()] as $notAdmin) {
            $this->actingAs($notAdmin)->post(route('admin.password.reset'), [
                'account_email' => 'juan@example.com',
                'new_password' => 'brand-new-pass',
            ])->assertForbidden();
        }

        auth()->logout();
        $this->post(route('admin.password.reset'), [
            'account_email' => 'juan@example.com',
            'new_password' => 'brand-new-pass',
        ])->assertRedirect(route('login'));

        $this->assertFalse(Hash::check('brand-new-pass', $patient->fresh()->password));
    }
}
