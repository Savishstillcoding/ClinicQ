<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_need_no_log_in(): void
    {
        $this->get('/')->assertOk();
        $this->get('/privacy')->assertOk();
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        foreach (['/my', '/staff', '/admin'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_patient_cannot_open_staff_or_admin_pages(): void
    {
        $patient = User::factory()->create();

        $this->actingAs($patient)->get('/my')->assertOk();
        $this->actingAs($patient)->get('/staff')->assertForbidden();
        $this->actingAs($patient)->get('/admin')->assertForbidden();
    }

    public function test_staff_can_open_staff_page_but_not_admin(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/staff')->assertOk();
        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $this->actingAs($staff)->get('/my')->assertForbidden();
    }

    public function test_admin_can_open_admin_and_staff_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/staff')->assertOk();
    }

    public function test_logged_in_user_opening_login_goes_to_their_dashboard(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/login')->assertRedirect(route('staff.dashboard'));
    }
}
