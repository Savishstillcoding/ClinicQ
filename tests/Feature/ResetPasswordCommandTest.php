<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_a_new_password(): void
    {
        $user = User::factory()->create(['email' => 'juan@test.com']);

        $this->artisan('clinicq:reset-password')
            ->expectsQuestion('Email of the account', 'juan@test.com')
            ->expectsQuestion('New password (at least 8 characters)', 'brand-new-pass')
            ->expectsQuestion('Type it again', 'brand-new-pass')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_mismatched_passwords_change_nothing(): void
    {
        $user = User::factory()->create(['email' => 'juan@test.com']);
        $hash = $user->password;

        $this->artisan('clinicq:reset-password')
            ->expectsQuestion('Email of the account', 'juan@test.com')
            ->expectsQuestion('New password (at least 8 characters)', 'brand-new-pass')
            ->expectsQuestion('Type it again', 'different-pass')
            ->assertFailed();

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_unknown_email_says_so(): void
    {
        $this->artisan('clinicq:reset-password')
            ->expectsQuestion('Email of the account', 'nobody@test.com')
            ->assertFailed();
    }
}
