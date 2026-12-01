<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketType>
 */
class TicketTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->unique()->randomElement(['Reguler', 'VIP', 'Early Bird', 'Student']),
            'description' => fake()->sentence(),
            'price' => 0,
            'capacity' => 100,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
