<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'event_category_id' => EventCategory::factory(),
            'title' => fake()->sentence(3),
            'slug' => Str::slug(fake()->unique()->sentence(4)),
            'description' => fake()->paragraphs(3, true),
            'venue' => 'Aula SMK TI Dwiguna',
            'address' => 'Jl. Dwiguna No. 12',
            'city' => 'Bandung',
            'starts_at' => $startsAt,
            'ends_at' => Carbon::instance($startsAt)->addHours(4),
            'registration_deadline' => Carbon::instance($startsAt)->subDays(3),
            'capacity' => 100,
            'is_featured' => false,
            'is_trending' => false,
            'is_popular' => false,
            'is_demo' => false,
            'status' => EventStatus::Published,
            'organizer' => 'Dwiguna Eventhub',
            'contact_name' => 'Panitia Dwiguna',
            'contact_email' => 'panitia@event-dwiguna.test',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => EventStatus::Draft]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }

    public function popular(): static
    {
        return $this->state(fn (): array => ['is_popular' => true]);
    }

    public function trending(): static
    {
        return $this->state(fn (): array => ['is_trending' => true]);
    }

    public function demo(): static
    {
        return $this->state(fn (): array => ['is_demo' => true]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => ['status' => EventStatus::Cancelled]);
    }
}
