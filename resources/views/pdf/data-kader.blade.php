<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Kader HMI Cabang (P) Kabupaten Bekasi</title>
    <style>
        @page { margin: 14mm 12mm 14mm 12mm; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            color: #12211A;
            margin: 0;
            padding: 0;
        }
        .kop {
            border-bottom: 2.5px solid #00753A;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-judul {
            font-size: 13pt;
            font-weight: bold;
            color: #00753A;
            margin: 0 0 2px;
        }
        .kop-sub {
            font-size: 9.5pt;
            font-weight: bold;
            color: #12211A;
            margin: 0 0 4px;
        }
        .kop-meta {
            font-size: 8pt;
            color: #526058;
            margin: 0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data th {
            background: #00753A;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 8.2pt;
            text-align: left;
            padding: 6px 6px;
            border: 1px solid #005C2E;
        }
        table.data td {
            padding: 5px 6px;
            border: 1px solid #CFD8D3;
            vertical-align: top;
            font-size: 8.2pt;
            line-height: 1.3;
        }
        table.data tr:nth-child(even) td {
            background: #F6F8F5;
        }
        .num { text-align: center; white-space: nowrap; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; font-size: 7.8pt; white-space: nowrap; }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 7.5pt;
            font-weight: bold;
            background: #E6F4EC;
            color: #005C2E;
        }
        .kosong {
            text-align: center;
            padding: 18px;
            color: #526058;
            font-style: italic;
        }
        .kaki {
            margin-top: 10px;
            font-size: 7.8pt;
            color: #526058;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="kop">
        <div class="kop-judul">DATA KADER HIMPUNAN MAHASISWA ISLAM (HMI)</div>
        <div class="kop-sub">CABANG (PERSIAPAN) KABUPATEN BEKASI &mdash; BIDANG PEMBINAAN ANGGOTA &times; BPL</div>
        <p class="kop-meta">
            Cakupan: <strong>{{ $ringkasanKomisariat }}</strong>
            @if($filterRingkas !== '') &middot; Filter: <strong>{{ $filterRingkas }}</strong> @endif
            &middot; Total: <strong>{{ $kaderList->count() }} kader</strong>
            &middot; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
        </p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="num" style="width: 28px;">No</th>
                <th style="width: 17%;">Nama Lengkap</th>
                <th style="width: 13%;">NIK</th>
                @if(! $sembunyikanNim)
                    <th style="width: 10%;">NIM</th>
                @endif
                <th class="num" style="width: 30px;">JK</th>
                <th style="width: 15%;">Komisariat</th>
                <th style="width: 19%;">Kampus / Jurusan</th>
                <th style="width: 13%;">Jenjang</th>
                <th style="width: 7%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kaderList as $idx => $k)
                @php
                    $jenjangTeks = $k->sertifikat->pluck('jenjang')->unique()->implode(', ');
                @endphp
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $k->nama }}</strong>
                        @if($k->hp)<div style="font-size: 7.4pt; color: #526058;">{{ $k->hp }}</div>@endif
                    </td>
                    <td class="mono">{{ $k->nik ?: '-' }}</td>
                    @if(! $sembunyikanNim)
                        <td class="mono">{{ $k->nim ?: '-' }}</td>
                    @endif
                    <td class="num">{{ $k->jenis_kelamin === 'P' ? 'P' : 'L' }}</td>
                    <td>{{ $k->komisariat?->namaSingkat() ?? '-' }}</td>
                    <td>
                        {{ $k->kampus ?: '-' }}
                        @if($k->jurusan)<div style="font-size: 7.4pt; color: #526058;">{{ $k->jurusan }}</div>@endif
                    </td>
                    <td>{{ $jenjangTeks ?: '-' }}</td>
                    <td><span class="badge">{{ ucfirst($k->status) }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $sembunyikanNim ? 8 : 9 }}" class="kosong">Tidak ada data kader yang sesuai dengan filter pilihan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="kaki">
        Dashboard PA &times; BPL &mdash; HMI Cabang (P) Kabupaten Bekasi
    </div>
</body>
</html>
