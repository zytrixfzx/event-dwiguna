<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendCertificateEmail;
use App\Jobs\SendTicketEmail;
use App\Mail\CertificateMail;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Support\EmailResendGuard;
use App\Support\MailConfiguration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');

        return view('admin.email-logs.index', [
            'logs' => EmailLog::query()
                ->with(['registration', 'certificate.registration'])
                ->when($status !== '', fn ($builder) => $builder->where('status', $status))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'statuses' => EmailStatus::cases(),
            'filters' => ['status' => $status],
            'mailFromLabel' => MailConfiguration::fromLabel(),
            'mailIssues' => MailConfiguration::issues(),
        ]);
    }

    public function retry(EmailLog $log): RedirectResponse
    {
        EmailResendGuard::ensureAllowed($log);

        $dispatch = null;

        if ($log->mailable === TicketMail::class && $log->registration_id !== null) {
            $registration = $log->registration;

            if ($registration === null
                || $registration->status === RegistrationStatus::Cancelled
                || $registration->cancelled_at !== null) {
                throw ValidationException::withMessages(['email' => 'Pendaftaran peserta sudah dibatalkan.']);
            }

            $registration->loadMissing('ticket');

            if ($registration->ticket === null) {
                throw ValidationException::withMessages(['email' => 'Tiket peserta tidak ditemukan.']);
            }

            $dispatch = fn () => SendTicketEmail::dispatch($registration, $log->dispatch_key);
        } elseif ($log->mailable === CertificateMail::class && $log->certificate_id !== null) {
            $certificate = $log->certificate;

            if ($certificate === null || ! $certificate->pdf_path || ! Storage::exists($certificate->pdf_path)) {
                throw ValidationException::withMessages(['email' => 'PDF sertifikat belum tersedia.']);
            }

            $certificate->loadMissing('registration');

            if ($certificate->registration->status === RegistrationStatus::Cancelled
                || $certificate->registration->cancelled_at !== null) {
                throw ValidationException::withMessages(['email' => 'Pendaftaran peserta sudah dibatalkan.']);
            }

            $dispatch = fn () => SendCertificateEmail::dispatch($certificate, $log->dispatch_key);
        } else {
            throw ValidationException::withMessages(['email' => 'Email ini tidak dapat dikirim ulang.']);
        }

        $log->update(['status' => EmailStatus::Queued, 'error' => null]);
        $dispatch();

        return back()->with('success', 'Email telah dimasukkan kembali ke antrean.');
    }
}
