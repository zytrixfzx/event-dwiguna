<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #1f2937; font-size: 10px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p.meta { color: #64748b; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1f2937; color: #fff; text-align: left; padding: 7px 6px; }
        td { border-bottom: 1px solid #e2e8f0; padding: 6px; }
        tr:nth-child(even) td { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>Laporan Pendaftaran Event</h1>
    <p class="meta">Periode: {{ $filters['from'] }} s.d. {{ $filters['to'] }} • Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
    <table>
        <thead><tr><th>Kode</th><th>Event</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Institusi</th><th>Status</th><th>Tanggal</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['code'] }}</td><td>{{ $row['event'] }}</td><td>{{ $row['name'] }}</td>
                    <td>{{ $row['email'] }}</td><td>{{ $row['phone'] }}</td><td>{{ $row['institution'] }}</td>
                    <td>{{ $row['status'] }}</td><td>{{ $row['registered_at'] }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:20px;">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
