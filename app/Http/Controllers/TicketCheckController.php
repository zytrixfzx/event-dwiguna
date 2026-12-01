<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Http\Requests\CheckTicketRequest;
use App\Models\Registration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

final class TicketCheckController extends Controller
{
    public function index(): View
    {
        return view('public.tickets.check');
    }

    public function verify(CheckTicketRequest $request): View
    {
        $email = mb_strtolower((string) $request->input('email'));
        $code = mb_strtoupper((string) $request->input('code'));

        $registration = Registration::query()
            ->with(['event', 'ticket', 'certificate'])
            ->where('code', $code)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        return view('public.tickets.check', [
            'result' => $registration ? [
                'code' => $registration->code,
                'event' => $registration->event->title,
                'participant' => $registration->maskedName(),
                'registrationStatus' => $registration->status->label(),
                'ticketStatus' => $registration->ticket?->status->label() ?? 'Tidak tersedia',
                'startsAt' => $registration->event->starts_at->translatedFormat('d F Y, H:i'),
                'venue' => $registration->event->venue,
                'certificateStatus' => $registration->certificate?->status->label(),
            ] : null,
            'error' => $registration === null ? 'Kode registrasi dan email tidak cocok.' : null,
        ]);
    }

    public function download(CheckTicketRequest $request): Response
    {
        $registration = Registration::query()
            ->with(['event', 'ticket'])
            ->where('code', mb_strtoupper((string) $request->input('code')))
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $request->input('email'))])
            ->firstOrFail();

        abort_if($registration->ticket === null, 404, 'Tiket tidak ditemukan.');

        abort_if(
            $registration->status === RegistrationStatus::Cancelled
                || $registration->cancelled_at !== null
                || $registration->ticket->status === TicketStatus::Cancelled
                || $registration->ticket->cancelled_at !== null,
            403,
            'Tiket ini sudah dibatalkan dan tidak dapat diunduh.',
        );

        return Pdf::loadView('pdf.ticket', ['registration' => $registration])
            ->setPaper('a4', 'portrait')
            ->download('tiket-'.$registration->code.'.pdf');
    }
}
