<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // Tomorrow at a fixed time; tests that care about the day pass their own starts_at.
            'starts_at' => now()->addDay()->setTime(9, 0),
            'reason' => fake()->optional()->sentence(4),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'holds_slot' => null,
        ]);
    }
}
