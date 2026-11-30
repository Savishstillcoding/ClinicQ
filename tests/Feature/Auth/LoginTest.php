<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_lands_on_its_own_dashboard(): void
    {
        $cases = [
            [User::factory()->create(), 'patient.dashboard'],
            [User::factory()->staff()->create(), 'staff.dashboard'],
            [User::factory()->admin()->create(), 'admin.dashboard'],
        ];

        foreach ($cases as [$user, $route]) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route($route));

            $this->post('/logout');
        }
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_log_in_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(429);   // Too Many Requests, even with the right password
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
