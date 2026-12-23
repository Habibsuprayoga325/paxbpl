<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Akun Kader Baru LK I</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #141A17; line-height: 1.4; }
        h1 { font-size: 13pt; margin: 0 0 4px; color: #00753A; }
        .sub { font-size: 9pt; color: #4B5563; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #CBD5E1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #F1F5F9; font-weight: bold; font-size: 9pt; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-weight: bold; }
        .note { margin-top: 14px; padding: 8px 10px; background: #F6F8F5; border: 1px solid #CBD5E1; font-size: 8.5pt; color: #334155; }
    </style>
</head>
<body>
    <h1>DAFTAR AKUN KADER BARU HASIL KELULUSAN LK I</h1>
    <div class="sub">
        {{ $pengajuan->komisariat?->nama ?? 'Komisariat' }}
        @if($pengajuan->tanggal_mulai)
            &middot; Pelaksanaan: {{ $pengajuan->tanggal_mulai->format('d/m/Y') }} – {{ $pengajuan->tanggal_selesai?->format('d/m/Y') }}
        @endif
        &middot; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 24%;">Nama Kader</th>
                <th style="width: 14%;">NIM</th>
                <th style="width: 18%;">NIK</th>
                <th style="width: 19%;">Username</th>
                <th style="width: 20%;">Sandi Sementara</th>
            </tr>
        </thead>
        <tbody>
            @forelse($akunList as $i => $ak)
                <tr>
                    <td style="text-align: center;">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $ak['nama'] ?? '-' }}</strong>
                        @if(! empty($ak['kampus']))
                            <div style="font-size: 8.5pt; color: #475569;">{{ $ak['kampus'] }}</div>
                        @endif
                    </td>
                    <td>{{ $ak['nim'] ?? '-' }}</td>
                    <td>{{ $ak['nik'] ?? '-' }}</td>
                    <td class="mono">{{ $ak['username'] ?? '-' }}</td>
                    <td class="mono">{{ $ak['sandi'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Belum ada akun kader baru tercatat pada gelombang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        <strong>Catatan Keamanan:</strong> Bagikan kredensial ini secara pribadi kepada masing-masing kader baru. Setiap kader diwajibkan mengganti kata sandi pada saat login pertama kali ke Dashboard PA &times; BPL.
    </div>
</body>
</html>
