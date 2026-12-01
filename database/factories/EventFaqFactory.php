<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventFaq;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventFaq>
 */
class EventFaqFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'question' => fake()->sentence(8).'?',
            'answer' => fake()->paragraph(),
            'sort_order' => 0,
        ];
    }
}
