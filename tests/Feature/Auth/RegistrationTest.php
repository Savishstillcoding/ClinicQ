<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maria Santos',
            'phone' => '09171234567',
            'email' => 'maria@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'privacy' => '1',
        ], $overrides);
    }

    public function test_sign_up_page_shows_the_privacy_notice(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Privacy notice')
            ->assertSee('I have read the privacy notice');
    }

    public function test_patient_can_sign_up_and_is_logged_in(): void
    {
        $response = $this->post('/register', $this->validData());

        $response->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertSame(Role::Patient, $user->role);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotSame('secret-pass', $user->password, 'Password must be hashed.');
    }

    public function test_privacy_notice_must_be_accepted(): void
    {
        $this->post('/register', $this->validData(['privacy' => null]))
            ->assertSessionHasErrors('privacy');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sign_up_form_cannot_make_an_admin(): void
    {
        // Someone edits the form in the browser to add role=admin.
        $this->post('/register', $this->validData(['role' => 'admin']));

        $this->assertSame(Role::Patient, User::firstOrFail()->role);
    }

    public function test_phone_must_be_a_philippine_mobile_number(): void
    {
        foreach (['12345', '0917123456', '9171234567', '0917-123-4567'] as $bad) {
            $this->post('/register', $this->validData(['phone' => $bad]))
                ->assertSessionHasErrors('phone');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $this->post('/register', $this->validData())
            ->assertSessionHasErrors('email');
    }
}
