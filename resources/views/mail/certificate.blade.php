<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Sertifikat {{ $certificate->number }}</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:620px;margin:0 auto;padding:24px;">
        <div style="background:#1f2937;padding:24px;border-radius:12px 12px 0 0;color:#ffffff;">
            <p style="margin:0;font-size:12px;letter-spacing:2px;color:#fdba74;font-weight:bold;">EVENT DWIGUNA</p>
            <h1 style="margin:8px 0 0;font-size:24px;">Sertifikat Kehadiran</h1>
        </div>
        <div style="background:#ffffff;padding:28px;border-radius:0 0 12px 12px;">
            <p style="margin:0 0 16px;">Halo <strong>{{ $registration->name }}</strong>,</p>
            <p style="margin:0 0 20px;line-height:1.7;color:#475569;">Terima kasih atas partisipasi Anda dalam <strong>{{ $event->title }}</strong>. Sertifikat kehadiran Anda telah diterbitkan dan terlampir pada email ini.</p>
            @if ($posterUrl)
                <img src="{{ $posterUrl }}" alt="Poster {{ $event->title }}" style="display:block;width:100%;max-width:560px;height:auto;border-radius:10px;margin:0 0 20px;">
            @endif
            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <tr><td style="padding:8px 0;color:#64748b;">Nomor Sertifikat</td><td style="padding:8px 0;font-weight:bold;">{{ $certificate->number }}</td></tr>
                <tr><td style="padding:8px 0;color:#64748b;">Event</td><td style="padding:8px 0;font-weight:bold;">{{ $event->title }}</td></tr>
                <tr><td style="padding:8px 0;color:#64748b;">Tanggal</td><td style="padding:8px 0;">{{ $event->starts_at->translatedFormat('d F Y') }}</td></tr>
                <tr><td style="padding:8px 0;color:#64748b;">Lokasi</td><td style="padding:8px 0;">{{ $event->venue }}</td></tr>
            </table>
            <p style="margin:24px 0 0;font-size:12px;line-height:1.7;color:#64748b;">Anda juga dapat mengunduh sertifikat melalui halaman Cek Tiket dengan kode registrasi dan email pendaftar.</p>
            <p style="margin:16px 0 0;padding-top:16px;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8;">Dikirim oleh {{ \App\Support\MailConfiguration::fromLabel() }}</p>
        </div>
    </div>
</body>
</html>
