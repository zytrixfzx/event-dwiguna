<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { margin: 0; font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; }
        .page { border: 10px double #f59e0b; padding: 45px 55px; min-height: 440px; position: relative; }
        .brand { text-align: center; color: #ea580c; letter-spacing: 3px; font-size: 11px; font-weight: bold; }
        .content { margin-top: 30px; text-align: center; font-size: 13px; line-height: 1.7; }
        .content h1 { color: #ea580c; font-size: 26px; margin: 20px 0; text-transform: uppercase; }
        .content h2 { font-size: 18px; margin: 12px 0; }
        .number { margin-top: 30px; color: #64748b; font-size: 10px; letter-spacing: 2px; }
        .signature { margin-top: 35px; font-size: 11px; }
    </style>
</head>
<body>
    <div class="page">
        <p class="brand">EVENT DWIGUNA</p>
        <div class="content">{!! $content !!}</div>
        <p class="signature">{{ $certificate->issued_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}<br><strong>Panitia EVENT DWIGUNA</strong></p>
    </div>
</body>
</html>
