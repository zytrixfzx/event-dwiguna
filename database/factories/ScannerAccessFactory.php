<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\ScannerAccess;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScannerAccess>
 */
class ScannerAccessFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'label' => 'Scanner '.fake()->word(),
            'token_hash' => CodeGenerator::tokenHash(CodeGenerator::token()),
            'expires_at' => now()->addDay(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['revoked_at' => now()]);
    }
}
