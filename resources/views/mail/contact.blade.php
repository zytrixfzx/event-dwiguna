<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $data['subject'] }}</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:620px;margin:0 auto;padding:24px;">
        <div style="background:#ffffff;padding:24px;border-radius:12px;">
            <p style="margin:0;font-size:12px;color:#ea580c;font-weight:bold;letter-spacing:1px;">PESAN DARI WEBSITE EVENT DWIGUNA</p>
            <h1 style="font-size:20px;margin:10px 0 18px;">{{ $data['subject'] }}</h1>
            <p style="margin:0;line-height:1.8;">{!! nl2br(e($data['message'])) !!}</p>
            <hr style="border:0;border-top:1px solid #e2e8f0;margin:24px 0;">
            <p style="margin:0;font-size:13px;color:#475569;"><strong>{{ $data['name'] }}</strong> • {{ $data['email'] }}</p>
        </div>
    </div>
</body>
</html>
