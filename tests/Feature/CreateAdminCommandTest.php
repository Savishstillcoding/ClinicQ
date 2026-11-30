<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_who_can_log_in(): void
    {
        $this->artisan('clinicq:create-admin')
            ->expectsChoice('What kind of account?', 'admin', ['admin' => 'Admin (everything)', 'staff' => 'Staff (the line and bookings)'])
            ->expectsQuestion('Email', 'head@clinic.test')
            ->expectsQuestion('Full name', 'Dra. Santos')
            ->expectsQuestion('Password (at least 8 characters)', 'a-long-password')
            ->assertSuccessful();

        $admin = User::where('email', 'head@clinic.test')->firstOrFail();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue(Hash::check('a-long-password', $admin->password));
    }

    public function test_it_promotes_an_existing_account_without_touching_the_password(): void
    {
        $user = User::factory()->create(['email' => 'nurse@clinic.test']);
        $hash = $user->password;

        $this->artisan('clinicq:create-admin')
            ->expectsChoice('What kind of account?', 'staff', ['admin' => 'Admin (everything)', 'staff' => 'Staff (the line and bookings)'])
            ->expectsQuestion('Email', 'nurse@clinic.test')
            ->assertSuccessful();

        $this->assertSame(Role::Staff, $user->fresh()->role);
        $this->assertSame($hash, $user->fresh()->password);
    }
}
