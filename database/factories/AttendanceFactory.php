<?php

namespace Database\Factories;

use App\Enums\ScanMode;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'ticket_id' => Ticket::factory(),
            'mode' => ScanMode::CheckIn,
            'scanned_at' => now(),
        ];
    }

    public function checkOut(): static
    {
        return $this->state(fn (): array => ['mode' => ScanMode::CheckOut]);
    }
}
