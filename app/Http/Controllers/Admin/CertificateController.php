<?php

namespace App\Http\Controllers\Admin;

use App\Actions\IssueCertificate;
use App\Enums\CertificateStatus;
use App\Enums\EmailStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\StoreCertificateRequest;
use App\Jobs\GenerateCertificate;
use App\Jobs\SendCertificateEmail;
use App\Models\Certificate;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\Registration;
use App\Support\ActivityLogger;
use App\Support\EmailResendGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $eventId = (int) $request->query('event_id', 0);
        $status = (string) $request->query('status', '');

        return view('admin.certificates.index', [
            'certificates' => Certificate::query()
                ->with(['event', 'registration'])
                ->when($eventId > 0, fn ($builder) => $builder->where('event_id', $eventId))
                ->when($status !== '', fn ($builder) => $builder->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'events' => Event::query()->orderBy('starts_at', 'desc')->get(['id', 'title']),
            'statuses' => CertificateStatus::cases(),
            'filters' => ['event_id' => $eventId, 'status' => $status],
            'eligibleParticipants' => Registration::query()
                ->with('event')
                ->active()
                ->whereDoesntHave('certificate')
                ->latest()
                ->limit(100)
                ->get(['id', 'name', 'code', 'event_id']),
        ]);
    }

    public function store(StoreCertificateRequest $request): RedirectResponse
    {
        /** @var Registration $registration */
        $registration = Registration::query()->findOrFail($request->integer('registration_id'));

        GenerateCertificate::dispatch($registration)->afterCommit();

        ActivityLogger::log('certificate.issue_queued', $registration, [
            'event_id' => $registration->event_id,
            'registration_code' => $registration->code,
        ], 'Penerbitan sertifikat dimasukkan ke antrean: '.$registration->name);

        return back()->with('success', 'Sertifikat sedang dibuat di antrean.');
    }

    public function show(Certificate $certificate): View
    {
        return view('admin.certificates.show', [
            'certificate' => $certificate->load(['event', 'registration', 'template']),
            'emailLogs' => EmailLog::query()
                ->where('certificate_id', $certificate->getKey())
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    public function issue(Certificate $certificate): RedirectResponse
    {
        $certificate->loadMissing('registration');

        $error = IssueCertificate::eligibilityError($certificate->registration);

        if ($error !== null) {
            throw ValidationException::withMessages(['certificate' => $error]);
        }

        GenerateCertificate::dispatch($certificate->registration)->afterCommit();

        ActivityLogger::log('certificate.issue_queued', $certificate, [], 'Penerbitan sertifikat dimasukkan ke antrean: '.$certificate->number);

        return back()->with('success', 'Sertifikat sedang dibuat di antrean.');
    }

    public function resend(Certificate $certificate): RedirectResponse
    {
        $certificate->loadMissing('registration');

        if ($certificate->status === CertificateStatus::Cancelled
            || $certificate->registration->status === RegistrationStatus::Cancelled
            || $certificate->registration->cancelled_at !== null) {
            throw ValidationException::withMessages(['email' => 'Sertifikat atau pendaftaran peserta sudah dibatalkan.']);
        }

        if (! $certificate->pdf_path || ! Storage::exists($certificate->pdf_path)) {
            throw ValidationException::withMessages(['email' => 'PDF sertifikat belum tersedia. Terbitkan sertifikat terlebih dahulu.']);
        }

        EmailResendGuard::ensureAllowed($this->latestEmailLog($certificate));

        SendCertificateEmail::dispatch($certificate);

        ActivityLogger::log('certificate.email_queued', $certificate, [], 'Email sertifikat dimasukkan ke antrean: '.$certificate->number);

        return back()->with('success', 'Email sertifikat telah dimasukkan ke antrean pengiriman.');
    }

    public function download(Certificate $certificate): BinaryFileResponse|RedirectResponse
    {
        if (! $certificate->pdf_path || ! Storage::exists($certificate->pdf_path)) {
            return back()->with('error', 'PDF sertifikat belum tersedia.');
        }

        return response()->download(
            Storage::path($certificate->pdf_path),
            'sertifikat-'.$certificate->number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function update(Request $request, Certificate $certificate): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(CertificateStatus::class)],
        ]);

        $status = CertificateStatus::from((string) $data['status']);

        DB::transaction(function () use ($certificate, $status): void {
            /** @var Certificate $locked */
            $locked = Certificate::query()->whereKey($certificate->getKey())->lockForUpdate()->firstOrFail();
            $locked->loadMissing('registration');

            if ($locked->registration->status === RegistrationStatus::Cancelled
                || $locked->registration->cancelled_at !== null) {
                throw ValidationException::withMessages(['status' => 'Pendaftaran peserta sudah dibatalkan.']);
            }

            if ($locked->status === CertificateStatus::Sent
                && in_array($status, [CertificateStatus::Draft, CertificateStatus::Issued], true)) {
                throw ValidationException::withMessages(['status' => 'Sertifikat yang sudah terkirim tidak dapat dikembalikan ke status sebelumnya.']);
            }

            if ($status === CertificateStatus::Sent) {
                if (! $locked->pdf_path || ! Storage::exists($locked->pdf_path)) {
                    throw ValidationException::withMessages(['status' => 'PDF sertifikat belum tersedia. Sertifikat belum bisa ditandai terkirim.']);
                }

                $latestLog = $this->latestEmailLog($locked);

                if ($latestLog?->status !== EmailStatus::Sent) {
                    throw ValidationException::withMessages(['status' => 'Email belum dikonfirmasi terkirim oleh penyedia email. Gunakan tombol kirim ulang.']);
                }
            }

            $attributes = ['status' => $status];

            if (in_array($status, [CertificateStatus::Issued, CertificateStatus::Sent], true)) {
                if (! $locked->pdf_path || ! Storage::exists($locked->pdf_path)) {
                    throw ValidationException::withMessages(['status' => 'PDF sertifikat belum tersedia.']);
                }

                $attributes['issued_at'] = $locked->issued_at ?? now();
            }

            if ($status === CertificateStatus::Sent) {
                $attributes['sent_at'] = now();
            }

            if ($status === CertificateStatus::Cancelled) {
                $attributes['cancelled_at'] = $locked->cancelled_at ?? now();
            } else {
                $attributes['cancelled_at'] = null;
            }

            $locked->update($attributes);

            ActivityLogger::log('certificate.updated', $locked, [
                'status' => $status->value,
            ], 'Status sertifikat diperbarui: '.$locked->number);
        });

        return back()->with('success', 'Status sertifikat berhasil diperbarui.');
    }

    private function latestEmailLog(Certificate $certificate): ?EmailLog
    {
        /** @var EmailLog|null $log */
        $log = EmailLog::query()
            ->where('certificate_id', $certificate->getKey())
            ->latest()
            ->first();

        return $log;
    }
}
