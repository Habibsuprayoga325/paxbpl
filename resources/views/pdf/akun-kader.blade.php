<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Akun Pengguna — Sistem Integrasi Kaderisasi dan Administrasi Elektronik</title>
    <style>
        @page { margin: 14mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #141A17; line-height: 1.38; }
        .kop { border-bottom: 2px solid #00753A; padding-bottom: 8px; margin-bottom: 12px; }
        h1 { font-size: 13pt; margin: 0 0 3px; color: #00753A; }
        .sub { font-size: 8.5pt; color: #4B5563; }
        .meta { margin: 8px 0 12px; padding: 7px 10px; background: #F6F8F5; border: 1px solid #D1DDD5; font-size: 8.5pt; }
        .meta strong { color: #12211A; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #E3F1E8; color: #12211A; font-weight: bold; font-size: 8.5pt; }
        tr:nth-child(even) td { background: #FAFDFB; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-weight: bold; font-size: 8.5pt; }
        .muted { font-size: 7.8pt; color: #526058; }
        .status-aktif { color: #00753A; font-weight: bold; }
        .status-nonaktif { color: #991B1B; font-weight: bold; }
        .note { margin-top: 12px; padding: 8px 10px; background: #F6F8F5; border: 1px solid #CBD5E1; font-size: 8pt; color: #334155; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>DAFTAR AKUN &amp; KREDENSIAL PENGGUNA</h1>
        <div class="sub">
            Sistem Integrasi Kaderisasi dan Administrasi Elektronik &mdash; HMI Cabang (P) Kabupaten Bekasi
        </div>
    </div>

    <div class="meta">
        <strong>Filter Peran:</strong> {{ $labelPeran }}
        &nbsp;|&nbsp; <strong>Status:</strong> {{ $labelStatus }}
        &nbsp;|&nbsp; <strong>Komisariat:</strong> {{ $labelKomisariat }}
        &nbsp;|&nbsp; <strong>Total:</strong> {{ count($barisAkun) }} akun
        &nbsp;|&nbsp; <strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%; text-align: center;">No</th>
                <th style="width: 21%;">Nama Lengkap</th>
                <th style="width: 17%;">Komisariat / Unit</th>
                <th style="width: 12%;">Peran</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 14%;">Username</th>
                <th style="width: 14%;">Kata Sandi</th>
                <th style="width: 8%;">No. WA</th>
            </tr>
        </thead>
        <tbody>
            @forelse($barisAkun as $i => $ak)
                <tr>
                    <td style="text-align: center;">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $ak['nama'] }}</strong>
                        @if($ak['nim'])
                            <div class="muted">NIM: {{ $ak['nim'] }}</div>
                        @endif
                    </td>
                    <td>{{ $ak['komisariat'] }}</td>
                    <td>
                        {{ $ak['peran'] }}
                        @if($ak['is_instruktur'])
                            <div class="muted">+ Instruktur</div>
                        @endif
                    </td>
                    <td>
                        <span class="{{ $ak['aktif'] ? 'status-aktif' : 'status-nonaktif' }}">
                            {{ $ak['aktif'] ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        @if($ak['wajib_ganti_sandi'])
                            <div class="muted">Belum ganti sandi</div>
                        @endif
                    </td>
                    <td class="mono">{{ $ak['username'] }}</td>
                    <td class="mono">{{ $ak['sandi'] }}</td>
                    <td class="muted">{{ $ak['no_hp'] ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 14px;">Tidak ada akun yang cocok dengan filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note">
        <strong>Dokumen Rahasia (Khusus Super Admin):</strong> Bagikan username dan kata sandi secara pribadi kepada masing-masing kader atau pengurus yang bersangkutan. Jangan menyebarluaskan dokumen ini di grup terbuka.
    </div>
</body>
</html>
