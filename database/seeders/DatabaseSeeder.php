<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts for local development (password: "password").
     * Never seeded in production: real staff accounts are made by the admin.
     */
    public function run(): void
    {
        if (App::isProduction()) {
            $this->command?->warn('Skipping demo accounts in production.');

            return;
        }

        $accounts = [
            ['Clinic Admin', 'admin@clinicq.test', Role::Admin],
            ['Nurse Joy', 'staff@clinicq.test', Role::Staff],
            ['Juan Dela Cruz', 'patient@clinicq.test', Role::Patient],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill([
                'name' => $name,
                'phone' => '09171234567',
                'password' => 'password',
                'privacy_accepted_at' => now(),
            ]);
            $user->role = $role;
            $user->save();
        }
    }
}
