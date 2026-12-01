<?php

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\Registration;
use App\Models\Ticket;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'event_id' => fn (array $attributes): int => Registration::query()
                ->whereKey($attributes['registration_id'])
                ->firstOrFail()
                ->event_id,
            'token' => CodeGenerator::token(),
            'token_hash' => fn (array $attributes): string => CodeGenerator::tokenHash($attributes['token']),
            'status' => TicketStatus::Active,
            'issued_at' => now(),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => TicketStatus::Cancelled]);
    }
}
