<?php

use App\Support\MailConfiguration;

test('reports a missing Gmail app password when SMTP is enabled', function () {
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.gmail.com',
        'mail.mailers.smtp.username' => 'tickets@example.test',
        'mail.mailers.smtp.password' => '',
        'mail.from.address' => 'tickets@example.test',
        'mail.from.name' => 'EVENT DWIGUNA',
    ]);

    expect(MailConfiguration::issues())
        ->toContain('Konfigurasi SMTP belum lengkap. Isi MAIL_PASSWORD sebelum mengirim email.');
});

test('accepts complete Gmail SMTP credentials', function () {
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.gmail.com',
        'mail.mailers.smtp.username' => 'tickets@example.test',
        'mail.mailers.smtp.password' => 'test-app-password',
        'mail.from.address' => 'tickets@example.test',
        'mail.from.name' => 'EVENT DWIGUNA',
    ]);

    expect(MailConfiguration::issues())->toBe([]);
});
