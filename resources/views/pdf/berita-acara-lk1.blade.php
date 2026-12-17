<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #141A17; line-height: 1.45; margin: 22px 26px; }
        .kop { border-bottom: 2.5px solid #0B3B21; padding-bottom: 8px; margin-bottom: 14px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop-title { font-size: 13px; font-weight: bold; color: #0B3B21; text-align: center; }
        .kop-sub { font-size: 10.5px; font-weight: bold; text-align: center; }
        .kop-addr { font-size: 8.5px; color: #526058; text-align: center; }
        h1 { text-align: center; font-size: 13px; text-decoration: underline; margin: 8px 0 4px; }
        h2 { font-size: 11.5px; color: #0B3B21; border-bottom: 1px solid #CBD4CF; padding-bottom: 3px; margin-top: 16px; }
        table.tbl { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9.5px; }
        table.tbl th, table.tbl td { border: 1px solid #CBD4CF; padding: 5px 6px; text-align: left; vertical-align: top; }
        table.tbl th { background: #EBF4EE; color: #0B3B21; }
        .page-break { page-break-before: always; }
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

    <h1>BERITA ACARA PELAKSANAAN LATIHAN KADER I (LK I)</h1>
    <p style="text-align:center; margin-top:0;">{{ $pengajuan->komisariat?->nama ?? '-' }} &middot; Disahkan {{ $tanggalTerbit }}</p>

    <table class="tbl">
        <tr><th style="width: 180px;">Komisariat Pelaksana</th><td>{{ $pengajuan->komisariat?->nama ?? '-' }}</td></tr>
        <tr><th>Tanggal Pelaksanaan</th><td>{{ $pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><th>Tempat</th><td>{{ $pengajuan->tempat ?? '-' }}</td></tr>
        <tr><th>Total Peserta Dinilai</th><td>{{ $penilaianList->count() }} orang (Lulus: {{ $penilaianList->where('lulus', true)->count() }} orang)</td></tr>
    </table>

    @php($lap = $pengajuan->data['laporan'] ?? [])
    <h2>Ringkasan Laporan Pelaksanaan</h2>
    <p><strong>Catatan Pelaksanaan:</strong><br>{{ $lap['catatan_pelaksanaan'] ?? '-' }}</p>
    <p><strong>Kendala:</strong><br>{{ $lap['kendala'] ?? '-' }}</p>
    <p><strong>Saran &amp; Rekomendasi:</strong><br>{{ $lap['saran'] ?? '-' }}</p>

    <h2>Lampiran I — Daftar Dokumentasi &amp; Berkas Tahapan</h2>
    <table class="tbl">
        <thead><tr><th>Tahap</th><th>Jenis Dokumen</th><th>Nama Berkas</th></tr></thead>
        <tbody>
            @foreach($pengajuan->dokumenTahap as $d)
                <tr><td>Tahap {{ $d->tahap }}</td><td>{{ $d->labelJenis() }}</td><td>{{ $d->berkas?->nama_asli ?? '-' }}</td></tr>
            @endforeach
            @foreach($pengajuan->sk as $sk)
                <tr><td>SK BPL</td><td>{{ $sk->labelJenis() }}</td><td>{{ $sk->nomor }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="page-break"></div>
    <h2>Lampiran II — Penilaian Kuantitatif Peserta LK I</h2>
    <table class="tbl">
        <thead>
            <tr>
                <th>No</th><th>Nama</th><th>NIM</th><th>Afektif (50%)</th><th>Tugas</th><th>Tes</th><th>Hafalan</th><th>Psiko (30%)</th><th>Total</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($penilaianList as $i => $p)
                @php($n = $p->nilai ?? [])
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->kader?->nama ?? $p->pendaftar?->nama ?? '-' }}</td>
                    <td>{{ $p->kader?->nim ?? $p->pendaftar?->nim ?? '-' }}</td>
                    <td>{{ $n['afektif'] ?? 0 }}</td>
                    <td>{{ $n['tugas'] ?? 0 }}</td>
                    <td>{{ $n['tes'] ?? 0 }}</td>
                    <td>{{ $n['hafalan'] ?? 0 }}</td>
                    <td>{{ $n['psikomotorik'] ?? 0 }}</td>
                    <td><strong>{{ number_format((float) $p->total_nilai, 2) }}</strong></td>
                    <td><strong>{{ $p->lulus ? 'LULUS' : 'TIDAK LULUS' }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;">Belum ada data penilaian.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Lampiran III — Penilaian Kualitatif Peserta LK I</h2>
    <table class="tbl">
        <thead>
            <tr><th>No</th><th>Nama</th><th>Afektif</th><th>Kognitif</th><th>Psikomotorik</th><th>Kesimpulan &amp; Rekomendasi</th></tr>
        </thead>
        <tbody>
            @forelse($penilaianList as $i => $p)
                @php($k = $p->kualitatif ?? [])
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->kader?->nama ?? $p->pendaftar?->nama ?? '-' }}</td>
                    <td>{{ $k['afektif'] ?? '-' }}</td>
                    <td>{{ $k['kognitif'] ?? '-' }}</td>
                    <td>{{ $k['psikomotorik'] ?? '-' }}</td>
                    <td>{{ $k['rekomendasi'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Belum ada catatan kualitatif.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
