<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSchedule>
 */
class EventScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'day' => 'Hari 1',
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}
