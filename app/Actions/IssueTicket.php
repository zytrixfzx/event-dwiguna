<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Models\Registration;
use App\Models\Ticket;
use App\Support\CodeGenerator;
use Illuminate\Validation\ValidationException;

final class IssueTicket
{
    public function handle(Registration $registration): Ticket
    {
        if ($registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null) {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran yang dibatalkan tidak dapat menerbitkan tiket.',
            ]);
        }

        $existing = Ticket::query()
            ->where('registration_id', $registration->getKey())
            ->first();

        if ($existing instanceof Ticket) {
            if ($existing->status === TicketStatus::Cancelled) {
                $reactivatedToken = CodeGenerator::token();

                $existing->forceFill([
                    'token' => $reactivatedToken,
                    'token_hash' => CodeGenerator::tokenHash($reactivatedToken),
                    'status' => TicketStatus::Active,
                    'issued_at' => now(),
                    'cancelled_at' => null,
                ])->save();
            }

            return $existing->refresh();
        }

        $token = CodeGenerator::token();

        return Ticket::query()->create([
            'registration_id' => $registration->getKey(),
            'event_id' => $registration->event_id,
            'token' => $token,
            'token_hash' => CodeGenerator::tokenHash($token),
            'status' => TicketStatus::Active,
            'issued_at' => now(),
        ]);
    }
}
