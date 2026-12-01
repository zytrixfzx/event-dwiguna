<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventSpeaker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSpeaker>
 */
class EventSpeakerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->name(),
            'role' => 'Narasumber',
            'bio' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}
