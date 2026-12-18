<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #141A17; line-height: 1.5; margin: 22px 28px; }
        .kop { border-bottom: 2.5px solid #0B3B21; padding-bottom: 8px; margin-bottom: 14px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop-title { font-size: 13px; font-weight: bold; color: #0B3B21; text-align: center; }
        .kop-sub { font-size: 10.5px; font-weight: bold; text-align: center; }
        .kop-addr { font-size: 8.5px; color: #526058; text-align: center; }
        h1 { text-align: center; font-size: 13px; text-decoration: underline; margin: 10px 0 12px; }
        h2 { font-size: 11px; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin-top: 14px; }
        table.tbl { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9.8px; }
        table.tbl th, table.tbl td { border: 1px solid #CBD4CF; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.tbl th { background: #EBF4EE; color: #0B3B21; }
    </style>
</head>
<body>
    <div class="kop">
        <table>
            <tr>
                <td style="width: 60px;">
                    @if($kop['logo_base64'])
                        <img src="{{ $kop['logo_base64'] }}" style="width: 52px; height: 52px;">
                    @endif
                </td>
                <td>
                    <div class="kop-title">{{ $kop['baris1'] }}</div>
                    <div class="kop-sub">{{ $kop['baris2'] }}</div>
                    <div class="kop-sub">{{ $kop['baris3'] }}</div>
                    <div class="kop-addr">{{ $kop['alamat'] }} &middot; {{ $kop['kontak'] }}</div>
                </td>
                <td style="width: 60px;"></td>
            </tr>
        </table>
    </div>

    <h1>{{ $agenda->jenis === \App\Models\Agenda::JENIS_RAPAT_HARIAN ? 'BERITA ACARA RAPAT HARIAN' : 'BERITA ACARA KEGIATAN' }}</h1>

    @php
        $not = $agenda->notulensi ?? [];
    @endphp
    <table class="tbl">
        <tr><th style="width: 170px;">Jenis &amp; Judul Kegiatan</th><td>{{ $agenda->labelJenis() }} — {{ $agenda->judul }}</td></tr>
        <tr><th>Hari / Tanggal &amp; Waktu</th><td>{{ $agenda->tanggal?->format('d/m/Y') }} ({{ $agenda->jam_mulai }}–{{ $agenda->jam_selesai }} WIB)</td></tr>
        <tr><th>Tempat / Tautan</th><td>{{ $agenda->tempat }}</td></tr>
        <tr><th>Penyelenggara / Pembuat</th><td>{{ $agenda->pembuat?->nama }} ({{ \App\Models\User::labelPeran($agenda->pembuat_role) }})</td></tr>
        @if($agenda->namaPemateri() !== '-')
            <tr><th>Pemateri</th><td>{{ $agenda->namaPemateri() }}</td></tr>
        @endif
        @if(! empty($not['pimpinan']))
            <tr><th>Pimpinan Rapat</th><td>{{ $not['pimpinan'] }}</td></tr>
        @endif
        @if(! empty($not['notulis']))
            <tr><th>Notulis</th><td>{{ $not['notulis'] }}</td></tr>
        @endif
    </table>

    <h2>Ringkasan &amp; Pembahasan</h2>
    <p>{!! nl2br(e($not['ringkasan'] ?? $not['pembahasan'] ?? '-')) !!}</p>

    @if(! empty($not['poin_penting']))
        <h2>Poin Penting</h2>
        <p>{!! nl2br(e($not['poin_penting'])) !!}</p>
    @endif

    @if(! empty($not['tindak_lanjut']))
        <h2>Tindak Lanjut</h2>
        <p>{!! nl2br(e($not['tindak_lanjut'])) !!}</p>
    @endif

    @if(! empty($not['hadir_lainnya']))
        <h2>Peserta Hadir Lainnya</h2>
        <p>{!! nl2br(e($not['hadir_lainnya'])) !!}</p>
    @endif

    @php
        $rekapHadir = $agenda->ringkasanKehadiran();
        $pesertaBa = $agenda->penerima
            ->reject(fn ($p) => $agenda->pemateri_kader_id && (int) $p->kader_id === (int) $agenda->pemateri_kader_id)
            ->values();
    @endphp
    @if($pesertaBa->isNotEmpty())
        <h2>Daftar Kehadiran Peserta</h2>
        <p style="margin: 4px 0 6px; font-size: 9.8px;">
            Total Sasaran: <strong>{{ $rekapHadir['sasaran'] }}</strong> &middot;
            Hadir: <strong>{{ $rekapHadir['hadir'] }}</strong> &middot;
            Tidak Hadir: <strong>{{ $rekapHadir['tidak_hadir'] }}</strong>
        </p>
        <table class="tbl">
            <thead>
                <tr><th style="width: 35px;">No</th><th>Nama</th><th>Konfirmasi</th><th>Status Akhir</th><th>Catatan Kualitatif</th></tr>
            </thead>
            <tbody>
                @foreach($pesertaBa as $i => $p)
                    @php
                        $statusAkhir = $p->status_verifikasi
                            ? ucfirst(str_replace('_', ' ', $p->status_verifikasi))
                            : ($p->konfirmasi === 'hadir' ? 'Hadir' : 'Tidak hadir');
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->kader?->nama ?? $p->penerima_key }}</td>
                        <td>{{ $p->konfirmasi ? ucfirst(str_replace('_', ' ', $p->konfirmasi)) : 'Belum konfirmasi' }}</td>
                        <td>{{ $statusAkhir }}</td>
                        <td>{{ $p->penilaian_kualitatif ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p style="margin-top: 24px; text-align: right;">Kabupaten Bekasi, {{ $tanggalTerbit }}</p>
</body>
</html>
