<?php

namespace App\Mail;

use App\Models\Registration;
use App\Support\EmailSubject;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

final class TicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailSubject::ticket($this->registration->event),
        );
    }

    public function content(): Content
    {
        $this->registration->loadMissing(['event', 'ticket']);

        return new Content(
            view: 'mail.ticket',
            with: [
                'registration' => $this->registration,
                'event' => $this->registration->event,
                'posterImage' => $this->posterImage(),
                'qrCodePng' => QrCode::png(
                    QrCode::payload((string) $this->registration->ticket?->token),
                ),
            ],
        );
    }

    /**
     * @return array{data: string, mime: string}|null
     */
    private function posterImage(): ?array
    {
        $posterPath = $this->registration->event->poster_path;

        if ($posterPath === null) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($posterPath)) {
            return null;
        }

        $mime = $disk->mimeType($posterPath);

        if (! is_string($mime) || ! str_starts_with($mime, 'image/')) {
            return null;
        }

        return [
            'data' => $disk->get($posterPath),
            'mime' => $mime,
        ];
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdf = Pdf::loadView('pdf.ticket', [
            'registration' => $this->registration->loadMissing(['event', 'ticket']),
        ])->setPaper('a4', 'portrait')->output();

        return [
            Attachment::fromData(
                fn () => $pdf,
                'tiket-'.$this->registration->code.'.pdf',
            )->withMime('application/pdf'),
        ];
    }
}
