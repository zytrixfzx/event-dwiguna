@php
    $qr = \App\Support\QrCode::pngDataUri(
        \App\Support\QrCode::payload((string) ($registration->ticket?->token ?? '')),
        280,
    );
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; margin: 0; }
        .header { background: #1f2937; color: #ffffff; padding: 18px 24px; }
        .header small { color: #fdba74; letter-spacing: 2px; font-weight: bold; }
        .body { padding: 24px; border: 1px solid #e2e8f0; margin: 20px 24px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td { padding: 7px 0; }
        td.label { color: #64748b; width: 38%; }
        .qr { text-align: center; margin-top: 16px; }
        .qr img { width: 190px; height: 190px; }
        .footer { font-size: 10px; color: #64748b; text-align: center; margin-top: 18px; }
    </style>
</head>
<body>
    <div class="header">
        <small>EVENT DWIGUNA</small>
        <h1 style="margin:6px 0 0;font-size:20px;">Tiket Digital Peserta</h1>
    </div>
    <div class="body">
        <h2 style="font-size:15px;margin:0 0 12px;">{{ $registration->event->title }}</h2>
        <table>
            <tr><td class="label">Kode Registrasi</td><td><strong>{{ $registration->code }}</strong></td></tr>
            <tr><td class="label">Nama Peserta</td><td>{{ $registration->name }}</td></tr>
            <tr><td class="label">Email</td><td>{{ $registration->email }}</td></tr>
            <tr><td class="label">Institusi</td><td>{{ $registration->institution ?: '-' }}</td></tr>
            <tr><td class="label">Waktu</td><td>{{ $registration->event->starts_at->translatedFormat('d F Y, H:i') }} WIB</td></tr>
            <tr><td class="label">Lokasi</td><td>{{ $registration->event->venue }}</td></tr>
        </table>
        <div class="qr">
            <img src="{{ $qr }}" alt="QR Tiket">
            <p style="font-size:10px;color:#64748b;">Tunjukkan QR ini kepada petugas saat check-in.</p>
        </div>
        <p class="footer">Tiket ini bersifat pribadi. QR hanya memuat token unik tanpa data identitas.</p>
    </div>
</body>
</html>
