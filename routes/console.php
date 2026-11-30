<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/*
 * Make (or promote) a staff or admin account. Sign-up only ever makes patients,
 * so this is how the clinic gets its first admin, including on the live site:
 *
 *   php artisan clinicq:create-admin                 (local database)
 *   php artisan clinicq:create-admin --env=backup    (TiDB, from your laptop)
 *
 * The password is typed hidden and never printed.
 */
Artisan::command('clinicq:create-admin', function () {
    $role = Role::from(select('What kind of account?', [
        Role::Admin->value => 'Admin (everything)',
        Role::Staff->value => 'Staff (the line and bookings)',
    ], default: Role::Admin->value));

    $email = text('Email', required: true, validate: fn ($v) => Validator::make(['email' => $v], ['email' => 'email'])->fails() ? 'Please type a real email address.' : null);
    $existing = User::where('email', $email)->first();

    if ($existing) {
        $existing->forceFill(['role' => $role])->save();
        $this->info("{$existing->name} ({$email}) is now {$role->label()}. Their password did not change.");

        return 0;
    }

    $name = text('Full name', required: true);
    $plain = password('Password (at least 8 characters)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'At least 8 characters, please.' : null);

    $user = new User(['name' => $name, 'email' => $email, 'password' => $plain]);
    $user->forceFill(['role' => $role, 'email_verified_at' => now()])->save();

    $this->info("Created {$role->label()} account for {$name} ({$email}). Log in with that email and password.");

    return 0;
})->purpose('Create a staff or admin account (or promote an existing one)');
