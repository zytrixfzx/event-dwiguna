<?php

namespace Database\Factories;

use App\Models\Gallery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'path' => 'gallery/'.fake()->uuid().'.jpg',
            'caption' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
