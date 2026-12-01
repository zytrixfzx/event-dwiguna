<?php

namespace App\Actions;

use App\Enums\TicketStatus;
use App\Models\Registration;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

final class CancelTicket
{
    public function __construct(private ChangeRegistrationStatus $changeRegistrationStatus) {}

    public function handle(Ticket $ticket): Ticket
    {
        return DB::transaction(function () use ($ticket): Ticket {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Cancelled || $lockedTicket->cancelled_at !== null) {
                return $lockedTicket;
            }

            $lockedTicket->forceFill([
                'status' => TicketStatus::Cancelled,
                'cancelled_at' => now(),
            ])->save();

            /** @var Registration $registration */
            $registration = Registration::query()
                ->whereKey($lockedTicket->registration_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->changeRegistrationStatus->cancel($registration, $registration->notes);

            ActivityLogger::log('ticket.cancelled', $lockedTicket, [
                'registration_id' => $registration->getKey(),
            ], 'Tiket dibatalkan: #'.$lockedTicket->getKey());

            return $lockedTicket->refresh();
        });
    }
}
