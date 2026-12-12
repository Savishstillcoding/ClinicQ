<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_the_privacy_pop_up_on_their_first_visit(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="privacy-dialog"', false)
            ->assertSee('data-privacy-first-visit', false)
            ->assertSee('What we collect')
            ->assertSee('I understand');
    }

    public function test_logged_in_users_can_open_it_but_it_does_not_pop_up_by_itself(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('id="privacy-dialog"', false)
            ->assertDontSee('data-privacy-first-visit', false);
    }

    public function test_the_privacy_page_has_the_notice_but_no_pop_up(): void
    {
        $this->get('/privacy')
            ->assertOk()
            ->assertSee('What we collect')
            ->assertDontSee('id="privacy-dialog"', false);
    }
}
