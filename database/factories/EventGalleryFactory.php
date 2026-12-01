<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventGallery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventGallery>
 */
class EventGalleryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'path' => 'gallery/'.fake()->uuid().'.jpg',
            'caption' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}
