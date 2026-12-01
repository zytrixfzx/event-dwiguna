<?php

namespace Database\Factories;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Event;
use App\Models\Registration;
use App\Support\CodeGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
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
            'template_id' => CertificateTemplate::factory(),
            'number' => fn (array $attributes): string => CodeGenerator::certificateNumber(
                Event::query()->whereKey($attributes['event_id'])->firstOrFail(),
                (int) $attributes['registration_id'],
            ),
            'status' => CertificateStatus::Issued,
            'issued_at' => now(),
        ];
    }
}
