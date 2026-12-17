<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #141A17; line-height: 1.5; margin: 24px 30px; }
        .kop { border-bottom: 2.5px solid #0B3B21; padding-bottom: 10px; margin-bottom: 18px; }
        .kop table { width: 100%; border-collapse: collapse; }
        .kop-title { font-size: 13px; font-weight: bold; color: #0B3B21; text-align: center; }
        .kop-sub { font-size: 11px; font-weight: bold; text-align: center; }
        .kop-addr { font-size: 9px; color: #526058; text-align: center; margin-top: 2px; }
        .judul { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; margin-top: 8px; }
        .nomor { text-align: center; font-size: 10px; margin-bottom: 16px; }
        table.meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        table.meta td { padding: 4px 6px; vertical-align: top; }
        table.list { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.list th, table.list td { border: 1px solid #CBD4CF; padding: 6px 8px; text-align: left; }
        table.list th { background: #EBF4EE; color: #0B3B21; font-weight: bold; }
        .ttd { margin-top: 32px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    <div class="kop">
        <table>
            <tr>
                <td style="width: 68px;">
                    @if($kop['logo_base64'])
                        <img src="{{ $kop['logo_base64'] }}" style="width: 58px; height: 58px;">
                    @endif
                </td>
                <td>
                    <div class="kop-title">{{ $kop['baris1'] }}</div>
                    <div class="kop-sub">{{ $kop['baris2'] }}</div>
                    <div class="kop-sub">BADAN PENGELOLA LATIHAN (BPL)</div>
                    <div class="kop-addr">{{ $kop['alamat'] }} &middot; {{ $kop['kontak'] }}</div>
                </td>
                <td style="width: 68px;"></td>
            </tr>
        </table>
    </div>

    <div class="judul">{{ $judulSk }}</div>
    <div class="nomor">Nomor: {{ $nomorSk }}</div>

    <p><em>Bismillahirrahmanirrahim.</em> Dengan mengharap ridho Allah SWT, Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi menimbang dan memutuskan susunan tim pengelola Latihan Kader I (LK I) sebagai berikut:</p>

    <table class="meta">
        <tr><td style="width: 170px;"><strong>Komisariat Pelaksana</strong></td><td>: {{ $pengajuan->komisariat?->nama ?? '-' }}</td></tr>
        <tr><td><strong>Waktu Pelaksanaan</strong></td><td>: {{ $pengajuan->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $pengajuan->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><td><strong>Tempat</strong></td><td>: {{ $pengajuan->tempat ?? '-' }}</td></tr>
    </table>

    @if($jenis === 'mot')
        <table class="list">
            <thead>
                <tr><th style="width: 40px;">No</th><th>Nama Instruktur</th><th style="width: 150px;">Peran</th></tr>
            </thead>
            <tbody>
                <tr><td>1</td><td><strong>{{ $anggota['koordinator_nama'] ?? '-' }}</strong></td><td>Koordinator MoT</td></tr>
                @foreach($anggota['anggota_nama'] ?? [] as $idx => $nm)
                    <tr><td>{{ $idx + 2 }}</td><td>{{ $nm }}</td><td>Anggota MoT</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table class="list">
            <thead>
                <tr><th style="width: 40px;">No</th><th>Nama Instruktur</th><th style="width: 150px;">Peran</th></tr>
            </thead>
            <tbody>
                @foreach($anggota['screener_nama'] ?? [] as $idx => $nm)
                    <tr><td>{{ $idx + 1 }}</td><td>{{ $nm }}</td><td>Tim Screener</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p style="margin-top: 14px;">Surat Keputusan ini berlaku sejak tanggal ditetapkan sampai selesainya seluruh rangkaian pelaksanaan dan pelaporan LK I. <em>Billahitaufiq wal hidayah.</em></p>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Kabupaten Bekasi, {{ $tanggalTerbit }}<br>
                <strong>BADAN PENGELOLA LATIHAN</strong><br>
                <strong>HMI CABANG (P) KABUPATEN BEKASI</strong>
                <br><br><br><br>
                <strong>Ketua Umum BPL</strong>
            </td>
        </tr>
    </table>
</body>
</html>
