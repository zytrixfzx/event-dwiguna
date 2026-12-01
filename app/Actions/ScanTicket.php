<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Enums\ScanMode;
use App\Enums\TicketStatus;
use App\Models\Attendance;
use App\Models\ScannerAccess;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use App\Support\CodeGenerator;
use App\Support\QrCode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScanTicket
{
    /**
     * @return array{ok: bool, message: string, participant?: string, event?: string, time?: string, photo?: string, photo_label?: string}
     */
    public function handle(ScannerAccess $access, string $payload, ScanMode $mode): array
    {
        if (! $access->isValid()) {
            throw ValidationException::withMessages([
                'token' => 'Link scanner tidak aktif atau sudah kedaluwarsa.',
            ]);
        }

        $tokenHash = CodeGenerator::tokenHash(QrCode::tokenFromPayload($payload));

        /** @var Ticket|null $ticket */
        $ticket = Ticket::query()->where('token_hash', $tokenHash)->first();

        if ($ticket === null) {
            return $this->failure($access, 'Tiket tidak ditemukan.');
        }

        return DB::transaction(function () use ($ticket, $access, $mode): array {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->getKey())
                ->lockForUpdate()
                ->with(['registration', 'event'])
                ->firstOrFail();

            if ($access->event_id !== null && $lockedTicket->event_id !== $access->event_id) {
                return $this->failure($access, 'Tiket tidak berlaku untuk event ini.', $lockedTicket);
            }

            if ($lockedTicket->status === TicketStatus::Cancelled) {
                return $this->failure($access, 'Tiket sudah dibatalkan.', $lockedTicket);
            }

            if ($lockedTicket->registration->status === RegistrationStatus::Cancelled
                || $lockedTicket->registration->cancelled_at !== null) {
                return $this->failure($access, 'Pendaftaran peserta sudah dibatalkan.', $lockedTicket);
            }

            if ($mode === ScanMode::CheckOut && ! $this->hasAttendance($lockedTicket, ScanMode::CheckIn)) {
                return $this->failure($access, 'Peserta belum melakukan check-in.', $lockedTicket);
            }

            if ($this->hasAttendance($lockedTicket, $mode)) {
                return $this->failure($access, 'Peserta sudah melakukan '.$mode->label().'.', $lockedTicket);
            }

            try {
                Attendance::query()->create([
                    'event_id' => $lockedTicket->event_id,
                    'ticket_id' => $lockedTicket->getKey(),
                    'scanner_access_id' => $access->getKey(),
                    'mode' => $mode,
                    'scanned_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return $this->failure($access, 'Peserta sudah melakukan '.$mode->label().'.', $lockedTicket);
            }

            $lockedTicket->update([
                'status' => $mode === ScanMode::CheckIn
                    ? TicketStatus::CheckedIn
                    : TicketStatus::CheckedOut,
            ]);

            $access->update(['last_used_at' => now()]);

            ActivityLogger::log('attendance.'.$mode->value, $lockedTicket, [
                'event_id' => $lockedTicket->event_id,
                'scanner_access_id' => $access->getKey(),
            ], $mode->label().' berhasil: '.$lockedTicket->registration->name);

            if ($mode === ScanMode::CheckOut) {
                IssueCertificate::dispatchOrQueue($lockedTicket->registration);
            }

            $result = [
                'ok' => true,
                'message' => $mode->label().' berhasil.',
                'participant' => $lockedTicket->registration->name,
                'event' => $lockedTicket->event->title,
                'time' => now()->translatedFormat('d F Y, H:i').' WIB',
            ];

            $posterUrl = $lockedTicket->event->posterUrl();

            if ($posterUrl !== null) {
                $result['photo'] = $posterUrl;
                $result['photo_label'] = 'Poster event';
            }

            return $result;
        });
    }

    private function hasAttendance(Ticket $ticket, ScanMode $mode): bool
    {
        return Attendance::query()
            ->where('ticket_id', $ticket->getKey())
            ->where('mode', $mode)
            ->lockForUpdate()
            ->exists();
    }

    /**
     * @return array{ok: false, message: string}
     */
    private function failure(ScannerAccess $access, string $message, ?Ticket $ticket = null): array
    {
        $access->update(['last_used_at' => now()]);

        ActivityLogger::log('attendance.scan_rejected', $ticket ?? $access, [
            'mode' => null,
            'scanner_access_id' => $access->getKey(),
            'reason' => $message,
        ], 'Scan ditolak: '.$message);

        return ['ok' => false, 'message' => $message];
    }
}
