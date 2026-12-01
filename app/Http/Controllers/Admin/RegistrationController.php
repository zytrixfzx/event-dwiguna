<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeRegistrationStatus;
use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TicketStatus;
use App\Jobs\SendTicketEmail;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\Registration;
use App\Support\ActivityLogger;
use App\Support\EmailResendGuard;
use App\Support\EmailSubject;
use App\Support\RegistrationIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

final class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $eventId = (int) $request->query('event_id', 0);

        return view('admin.registrations.index', [
            'registrations' => Registration::query()
                ->with(['event', 'ticket'])
                ->when($query !== '', function ($builder) use ($query): void {
                    $builder->where(function ($nested) use ($query): void {
                        $nested->where('name', 'like', '%'.$query.'%')
                            ->orWhere('email', 'like', '%'.$query.'%')
                            ->orWhere('code', 'like', '%'.$query.'%');
                    });
                })
                ->when($status !== '', fn ($builder) => $builder->where('status', $status))
                ->when($eventId > 0, fn ($builder) => $builder->where('event_id', $eventId))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'events' => Event::query()->orderBy('title')->get(['id', 'title']),
            'statuses' => RegistrationStatus::cases(),
            'filters' => ['q' => $query, 'status' => $status, 'event_id' => $eventId],
        ]);
    }

    public function show(Registration $registration): View
    {
        return view('admin.registrations.show', [
            'registration' => $registration->load(['event', 'ticketType', 'ticket', 'attendances', 'certificate']),
            'ticketEmailLog' => EmailLog::query()
                ->where('registration_id', $registration->getKey())
                ->where('mailable', TicketMail::class)
                ->latest()
                ->first(),
        ]);
    }

    public function update(
        Request $request,
        Registration $registration,
        ChangeRegistrationStatus $changeRegistrationStatus,
    ): RedirectResponse {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => RegistrationIdentity::normalizeEmail($request->input('email')),
            ]);
        }

        $emailRules = $registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null
            ? ['prohibited']
            : [
                'sometimes',
                'required',
                'string',
                'email',
                'max:254',
                Rule::unique('registrations', 'email_normalized')
                    ->where(fn ($query) => $query->where('event_id', $registration->event_id))
                    ->ignore($registration->getKey()),
            ];

        $data = $request->validate([
            'status' => ['required', Rule::enum(RegistrationStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'email' => $emailRules,
        ]);

        if (($data['status'] ?? null) === RegistrationStatus::Cancelled->value
            && isset($data['email'])
            && $data['email'] !== $registration->email) {
            throw ValidationException::withMessages([
                'email' => 'Email peserta tidak dapat diubah bersamaan dengan pembatalan pendaftaran.',
            ]);
        }

        $registration = $changeRegistrationStatus->handle(
            $registration,
            RegistrationStatus::from($data['status']),
            $data['notes'] ?? null,
        );

        $message = 'Status pendaftaran berhasil diperbarui.';
        $emailChanged = isset($data['email']) && $data['email'] !== $registration->email;

        if ($emailChanged) {
            $registration->forceFill([
                'email' => $data['email'],
                'email_normalized' => RegistrationIdentity::normalizeEmail($data['email']),
            ])->save();
            $registration->loadMissing(['event', 'ticket']);

            if ($registration->ticket !== null
                && $registration->ticket->status !== TicketStatus::Cancelled
                && $registration->status !== RegistrationStatus::Cancelled
                && $registration->cancelled_at === null) {
                $dispatchKey = Str::uuid()->toString();

                EmailLog::query()->create([
                    'dispatch_key' => $dispatchKey,
                    'registration_id' => $registration->getKey(),
                    'mailable' => TicketMail::class,
                    'recipient' => $registration->email,
                    'subject' => EmailSubject::ticket($registration->event),
                    'status' => EmailStatus::Queued,
                ]);

                SendTicketEmail::dispatch($registration, $dispatchKey);
                $message .= ' Tiket sedang dikirim ke '.$registration->email.'.';
            } else {
                $message .= ' Email diperbarui, tetapi tiket aktif tidak ditemukan untuk dikirim.';
            }

            ActivityLogger::log('registration.email_updated', $registration, [
                'email_changed' => true,
            ], 'Email pendaftar diperbarui: '.$registration->code);
        }

        return back()->with('success', $message);
    }

    public function resend(Registration $registration): RedirectResponse
    {
        $registration->loadMissing('ticket');

        if ($registration->ticket === null) {
            abort(404, 'Tiket tidak ditemukan.');
        }

        if ($registration->status === RegistrationStatus::Cancelled || $registration->cancelled_at !== null) {
            throw ValidationException::withMessages(['email' => 'Pendaftaran peserta sudah dibatalkan.']);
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

        ActivityLogger::log('ticket.email_resent', $registration, [], 'Tiket dikirim ulang: '.$registration->code);

        return back()->with('success', 'Email tiket telah dimasukkan ke antrean pengiriman.');
    }
}
