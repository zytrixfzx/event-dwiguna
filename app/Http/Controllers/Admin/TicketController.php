<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CancelTicket;
use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Jobs\SendTicketEmail;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use App\Support\EmailResendGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        return view('admin.tickets.index', [
            'tickets' => Ticket::query()
                ->with(['registration', 'event'])
                ->when($query !== '', function ($builder) use ($query): void {
                    $builder->where(function ($nested) use ($query): void {
                        $nested->whereHas('registration', fn ($inner) => $inner
                            ->where('name', 'like', '%'.$query.'%')
                            ->orWhere('code', 'like', '%'.$query.'%'));
                    });
                })
                ->when($status !== '', fn ($builder) => $builder->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'statuses' => TicketStatus::cases(),
            'filters' => ['q' => $query, 'status' => $status],
        ]);
    }

    public function show(Ticket $ticket): View
    {
        return view('admin.tickets.show', [
            'ticket' => $ticket->load(['registration', 'event', 'attendances']),
        ]);
    }

    public function cancel(Ticket $ticket, CancelTicket $cancelTicket): RedirectResponse
    {
        if ($ticket->status === TicketStatus::Cancelled || $ticket->cancelled_at !== null) {
            return back()->with('error', 'Tiket ini sudah dibatalkan.');
        }

        $cancelTicket->handle($ticket);

        return back()->with('success', 'Tiket berhasil dibatalkan.');
    }

    public function activate(Ticket $ticket): RedirectResponse
    {
        $ticket->loadMissing('registration');

        if ($ticket->status !== TicketStatus::Cancelled && $ticket->cancelled_at === null) {
            return back()->with('error', 'Tiket ini tidak dalam kondisi dibatalkan.');
        }

        if ($ticket->registration->status === RegistrationStatus::Cancelled
            || $ticket->registration->cancelled_at !== null) {
            throw ValidationException::withMessages([
                'ticket' => 'Pendaftaran peserta sudah dibatalkan. Tiket tidak dapat diaktifkan kembali; buat pendaftaran baru.',
            ]);
        }

        $ticket->forceFill([
            'status' => TicketStatus::Active,
            'cancelled_at' => null,
        ])->save();

        ActivityLogger::log('ticket.activated', $ticket, [], 'Tiket diaktifkan kembali: #'.$ticket->getKey());

        return back()->with('success', 'Tiket berhasil diaktifkan kembali.');
    }

    public function resend(Ticket $ticket): RedirectResponse
    {
        $ticket->loadMissing('registration');
        $registration = $ticket->registration;

        if ($registration->status === RegistrationStatus::Cancelled
            || $registration->cancelled_at !== null
            || $ticket->status === TicketStatus::Cancelled
            || $ticket->cancelled_at !== null) {
            throw ValidationException::withMessages([
                'email' => 'Tiket atau pendaftaran sudah dibatalkan. Email tidak dikirim ulang.',
            ]);
        }

        /** @var EmailLog|null $log */
        $log = EmailLog::query()
            ->where('registration_id', $registration->getKey())
            ->where('mailable', TicketMail::class)
            ->latest()
            ->first();

        EmailResendGuard::ensureAllowed($log);

        if ($log !== null) {
            $log->update(['status' => EmailStatus::Queued, 'error' => null]);
        }

        SendTicketEmail::dispatch($registration, $log?->dispatch_key);

        ActivityLogger::log('ticket.email_resent', $ticket, [], 'Email tiket dikirim ulang: #'.$ticket->getKey());

        return back()->with('success', 'Email tiket telah dimasukkan ke antrean pengiriman.');
    }
}
