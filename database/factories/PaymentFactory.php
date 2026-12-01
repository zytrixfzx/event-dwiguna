<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Registration;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'event_id' => fn (array $attributes): int => Registration::query()
                ->whereKey($attributes['registration_id'])
                ->firstOrFail()
                ->event_id,
            'ticket_type_id' => null,
            'code' => CodeGenerator::paymentCode(),
            'attempt' => 1,
            'amount' => 50000,
            'currency' => 'IDR',
            'method' => null,
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addMinutes(30),
            'paid_at' => null,
            'failure_reason' => null,
            'meta' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Failed,
            'failure_reason' => 'simulation_error',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Expired,
            'expires_at' => now()->subMinute(),
        ]);
    }
}
