<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_wrong_link_shows_the_clinicq_404_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('We cannot find that page')
            ->assertSee('Go to the home page');
    }

    public function test_a_patient_opening_the_staff_page_sees_a_plain_explanation(): void
    {
        $this->actingAs(User::factory()->create())->get('/staff')
            ->assertForbidden()
            ->assertSee('your account cannot open this page');
    }

    public function test_the_server_error_page_needs_no_database_or_log_in(): void
    {
        // Rendered on its own, exactly as Laravel would when something breaks.
        $html = view('errors.500')->render();

        $this->assertStringContainsString('Something went wrong on our side', $html);
        $this->assertStringNotContainsString('Log out', $html);
    }
}
