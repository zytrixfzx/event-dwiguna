<?php

namespace App\Http\Controllers;

use App\Actions\RegisterParticipant;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Support\MailConfiguration;
use App\Support\QrCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class RegistrationController extends Controller
{
    public function create(Event $event): View
    {
        abort_unless($event->isRegistrationOpen(), 404, 'Pendaftaran event ini belum dibuka atau sudah ditutup.');

        return view('public.registration.create', ['event' => $event]);
    }

    public function store(
        StoreRegistrationRequest $request,
        Event $event,
        RegisterParticipant $action,
    ): RedirectResponse {
        $registration = $action->handle($event, $request->validated());

        $request->session()->put([
            'registration_success_id' => $registration->getKey(),
            'registration_success_email' => $registration->email,
        ]);

        return redirect()->route('registration.success');
    }

    public function success(): View|RedirectResponse
    {
        $registrationId = session('registration_success_id');

        if (! $registrationId) {
            return redirect()->route('tickets.check')
                ->with('status', 'Silakan cek tiket Anda menggunakan kode registrasi.');
        }

        /** @var Registration $registration */
        $registration = Registration::query()
            ->with(['event', 'ticket'])
            ->whereKey($registrationId)
            ->where('email', session('registration_success_email'))
            ->firstOrFail();

        return view('public.registration.success', [
            'registration' => $registration,
            'qrCode' => QrCode::dataUri(
                QrCode::payload((string) $registration->ticket?->token),
            ),
            'mailSimulated' => MailConfiguration::isSimulated(),
        ]);
    }
}
