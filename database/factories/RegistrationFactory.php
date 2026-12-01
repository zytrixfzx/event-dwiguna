<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'code' => CodeGenerator::registrationCode(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'institution' => 'SMK TI Dwiguna',
            'class_identity' => fake()->randomElement(['XI RPL 1', 'XII TKJ 2', 'XII RPL 1']),
            'status' => RegistrationStatus::Confirmed,
            'registered_at' => now(),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => RegistrationStatus::Cancelled]);
    }
}
