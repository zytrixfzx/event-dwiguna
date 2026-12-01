<?php

namespace App\Mail;

use App\Models\Certificate;
use App\Support\EmailSubject;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class CertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Certificate $certificate) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailSubject::certificate($this->certificate->event),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.certificate',
            with: [
                'certificate' => $this->certificate,
                'event' => $this->certificate->event,
                'posterUrl' => $this->certificate->event->posterUrl(),
                'registration' => $this->certificate->registration,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->certificate->pdf_path || ! Storage::exists($this->certificate->pdf_path)) {
            throw new RuntimeException('PDF sertifikat tidak ditemukan. Email tidak dikirim agar penerima tidak menerima pesan tanpa lampiran.');
        }

        return [
            Attachment::fromStorage($this->certificate->pdf_path)
                ->as('sertifikat-'.$this->certificate->number.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
