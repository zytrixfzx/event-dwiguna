<?php

namespace Database\Factories;

use App\Enums\EmailStatus;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailLog>
 */
class EmailLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mailable' => 'TicketMail',
            'recipient' => fake()->unique()->safeEmail(),
            'subject' => 'Tiket Anda',
            'status' => EmailStatus::Sent,
            'attempts' => 1,
            'sent_at' => now(),
        ];
    }
}
