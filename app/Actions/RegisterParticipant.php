<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Event;
use App\Models\Registration;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use App\Support\RegistrationIdentity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RegisterParticipant
{
    public function __construct(
        private readonly IssueTicket $issueTicket,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Event $event, array $data): Registration
    {
        $lock = Cache::lock('registration-'.$event->getKey(), 15);

        if (! $lock->block(5)) {
            throw ValidationException::withMessages([
                'event' => 'Pendaftaran sedang ramai. Silakan coba beberapa saat lagi.',
            ]);
        }

        try {
            return DB::transaction(function () use ($event, $data): Registration {
                /** @var Event $lockedEvent */
                $lockedEvent = Event::query()
                    ->whereKey($event->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedEvent->status !== EventStatus::Published) {
                    throw ValidationException::withMessages([
                        'event' => 'Pendaftaran untuk event ini sedang tidak dibuka.',
                    ]);
                }

                if (now()->greaterThan($lockedEvent->registration_deadline)) {
                    throw ValidationException::withMessages([
                        'event' => 'Batas waktu pendaftaran sudah berakhir.',
                    ]);
                }

                $registeredCount = Registration::query()
                    ->where('event_id', $lockedEvent->getKey())
                    ->active()
                    ->lockForUpdate()
                    ->count();

                if ($registeredCount >= $lockedEvent->capacity) {
                    throw ValidationException::withMessages([
                        'event' => 'Kapasitas pendaftaran event ini sudah penuh.',
                    ]);
                }

                $email = RegistrationIdentity::normalizeEmail((string) $data['email']);
                $phone = RegistrationIdentity::normalizePhone((string) $data['phone']);

                $duplicate = Registration::query()
                    ->where('event_id', $lockedEvent->getKey())
                    ->where(fn ($query) => $query
                        ->where('email_normalized', $email)
                        ->orWhere('phone_normalized', $phone))
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'email' => 'Email atau nomor telepon ini sudah terdaftar pada event yang sama.',
                    ]);
                }

                $registration = Registration::query()->create([
                    'event_id' => $lockedEvent->getKey(),
                    'ticket_type_id' => null,
                    'code' => CodeGenerator::registrationCode(),
                    'name' => $data['name'],
                    'email' => $email,
                    'email_normalized' => $email,
                    'phone' => $data['phone'],
                    'phone_normalized' => $phone,
                    'institution' => null,
                    'class_identity' => null,
                    'custom_fields' => null,
                    'status' => RegistrationStatus::Confirmed,
                ]);

                ActivityLogger::log('registration.created', $registration, [
                    'event_id' => $lockedEvent->getKey(),
                    'code' => $registration->code,
                    'payment_required' => false,
                ], 'Pendaftaran baru: '.$registration->name);

                $this->issueTicket->handle($registration);
                SendTicketEmail::dispatch($registration)->afterCommit();

                return $registration;
            });
        } finally {
            $lock->release();
        }
    }
}
