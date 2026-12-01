<?php

namespace App\Support;

final class MailConfiguration
{
    /** @var array<int, string> */
    private const SIMULATED_MAILERS = ['log', 'array'];

    public static function isSimulated(): bool
    {
        return in_array((string) config('mail.default'), self::SIMULATED_MAILERS, true);
    }

    public static function simulationReason(): string
    {
        return 'Email hanya disimulasikan oleh driver '.config('mail.default').'. Tidak ada pesan yang dikirim ke penerima.';
    }

    public static function fromName(): string
    {
        return (string) config('mail.from.name');
    }

    public static function fromAddress(): string
    {
        return (string) config('mail.from.address');
    }

    public static function fromLabel(): string
    {
        return self::fromName().' <'.(self::fromAddress() !== '' ? self::fromAddress() : 'alamat-email-belum-diisi').'>';
    }

    /**
     * @return array<int, string>
     */
    public static function issues(): array
    {
        $issues = [];

        if (self::isSimulated()) {
            $issues[] = 'MAIL_MAILER masih menggunakan driver simulasi ('.config('mail.default').'). Isi kredensial SMTP/API provider dan gunakan driver nyata sebelum produksi.';
        }

        if (self::fromAddress() === ''
            || str_ends_with(self::fromAddress(), '@example.com')
            || str_ends_with(self::fromAddress(), '@localhost')) {
            $issues[] = 'MAIL_FROM_ADDRESS belum memakai alamat email resmi yang terverifikasi. Ganti dengan identitas pengirim sekolah.';
        }

        if (self::fromName() === '') {
            $issues[] = 'MAIL_FROM_NAME kosong. Isi dengan "EVENT DWIGUNA".';
        }

        if (config('mail.default') === 'smtp') {
            $missingSmtpSettings = array_keys(array_filter(
                [
                    'MAIL_HOST' => config('mail.mailers.smtp.host'),
                    'MAIL_USERNAME' => config('mail.mailers.smtp.username'),
                    'MAIL_PASSWORD' => config('mail.mailers.smtp.password'),
                ],
                fn (mixed $value): bool => trim((string) $value) === '',
            ));

            if ($missingSmtpSettings !== []) {
                $issues[] = 'Konfigurasi SMTP belum lengkap. Isi '.implode(', ', $missingSmtpSettings).' sebelum mengirim email.';
            }
        }

        return $issues;
    }

    public static function hasIssues(): bool
    {
        return self::issues() !== [];
    }
}
