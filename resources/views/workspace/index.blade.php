@extends('layouts.app')

@section('judul', 'Workspace Dokumen')

@section('konten')
    <link rel="stylesheet" href="{{ asset('css/workspace-rt.css') }}">

    @php
        $metaTab = [
            'dashboard' => [
                'eyebrow' => 'WORKSPACE · FOKUS NULIS TANPA RIBET FORMAT',
                'judul' => 'Surat Keluar '.(\App\Models\WorkspaceDokumen::labelUnit($unitAktif)).' · '.(\App\Models\User::labelPeran($peran)),
                'desk' => $tanggalMasehiHariIni.' · '.$hijriahHariIni['teks'],
            ],
            'pedoman' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · ATUR SEKALI, BERLAKU UNTUK SEMUA SURAT',
                'judul' => 'Pedoman Format',
                'desk' => 'Ukuran huruf, jenis huruf, spasi, kertas (Legal / A4 / F4), dan margin per kelompok jenis surat.',
            ],
            'jenis' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · ATUR SEKALI, BERLAKU UNTUK SEMUA SURAT',
                'judul' => 'Jenis Surat',
                'desk' => 'Kelola 10 jenis surat standar Ruang Tulis beserta SK MoT & SK Screener: Umum, Isi surat, Tanda tangan, Tata letak, & Lampiran.',
            ],
            'kop_surat' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · 3 UNIT (BPL, BIDANG PA, KOMISARIAT)',
                'judul' => 'Kop Surat',
                'desk' => 'Nama instansi per baris, alamat, kontak, logo kiri/kanan, stempel, & sinkronisasi ke Studio Header Bebas.',
            ],
            'pejabat' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · 3 UNIT (BPL, BIDANG PA, KOMISARIAT)',
                'judul' => 'Penanda Tangan',
                'desk' => 'Daftar pejabat penanda tangan dan gambar tanda tangan per unit (BPL, Bidang PA, Komisariat).',
            ],
            'penomoran' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · 3 UNIT (BPL, BIDANG PA, KOMISARIAT)',
                'judul' => 'Penomoran',
                'desk' => 'Pola nomor surat otomatis dengan token Hijriah/Masehi dan nomor urut terakhir tiap kode jenis surat.',
            ],
            'pengguna' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · KORELASI PERAN PENGGUNA',
                'judul' => 'Pengguna Workspace',
                'desk' => 'Ringkasan seluruh akun sistem yang terkorelasi dengan Workspace (Super Admin, Admin PA, Admin BPL, Komisariat, Instruktur, & Kader).',
            ],
            'keamanan' => [
                'eyebrow' => 'PENGATURAN WORKSPACE · CADANGAN & TRANSFER KONFIGURASI',
                'judul' => 'Keamanan & Data',
                'desk' => 'Ekspor/impor pengaturan Workspace (.json), reset bawaan, dan tautan keamanan akun.',
            ],
        ];
        $aktifMeta = $metaTab[$tampilan] ?? $metaTab['dashboard'];
    @endphp

    <div class="rt-wrap">
        {{-- Header Atas ala Ruang Tulis --}}
        <div class="rt-topbar">
            <div>
                <span class="rt-eyebrow">{{ $aktifMeta['eyebrow'] }}</span>
                <h1 class="rt-title">{{ $aktifMeta['judul'] }}</h1>
                <p class="rt-sub">{{ $aktifMeta['desk'] }}</p>
            </div>

            @if($tampilan === 'dashboard')
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-ink-500">Buat cepat</span>
                    @foreach($buatCepat as $bc)
                        <form method="POST" action="{{ route('workspace.surat-baru') }}" class="inline">
                            @csrf
                            <input type="hidden" name="jenis" value="{{ $bc['id'] }}">
                            <input type="hidden" name="unit" value="{{ $unitAktif }}">
                            <button type="submit" class="rt-pill-quick">{{ str_replace('Surat ', '', $bc['nama']) }}</button>
                        </form>
                    @endforeach
                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('buka-modal-surat-baru'))" class="rt-btn rt-btn-primary">
                        + Surat baru
                    </button>
                </div>
            @elseif($bolehAdminWs)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('workspace.index', ['tampilan' => 'header_footer', 'kop' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                        Studio Header &amp; Garis Bebas
                    </a>
                    <a href="{{ route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                        &larr; Buku Agenda
                    </a>
                </div>
            @endif
        </div>

        {{-- Navigasi Tab Workspace (Hanya tampil jika Admin Workspace punya tab pengaturan) --}}
        @if($bolehAdminWs)
        <nav class="rt-tabs" aria-label="Menu Workspace">
            <a href="{{ route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'dashboard' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Buku Agenda
            </a>

            <a href="{{ route('workspace.index', ['tampilan' => 'pedoman', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'pedoman' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
                Pedoman Format
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'jenis', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'jenis' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                Jenis Surat
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'kop_surat' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><circle cx="7.5" cy="7" r="1"/></svg>
                Kop Surat
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'pejabat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'pejabat' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17c3-4 5 2 8-2s4-6 5-3-2 6 1 6 4-2 4-2"/><path d="M3 21h18"/></svg>
                Penanda Tangan
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'penomoran', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'penomoran' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg>
                Penomoran
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'pengguna', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'pengguna' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6 6 0 0 1 3.5 5.5"/></svg>
                Pengguna
            </a>
            <a href="{{ route('workspace.index', ['tampilan' => 'keamanan', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'keamanan' ? 'aktif' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg>
                Keamanan &amp; Data
            </a>
        </nav>
        @endif

        {{-- Pemilih 3 Unit (BPL, Bidang PA, Komisariat) untuk tab per-unit & Dashboard --}}
        @if(in_array($tampilan, ['dashboard', 'kop_surat', 'pejabat', 'penomoran'], true))
            <div class="rt-unit-bar">
                <div class="rt-unit-seg" role="group" aria-label="Pilih Unit">
                    <span class="rt-unit-label">Unit</span>
                    @foreach([
                        'bpl' => 'BPL',
                        'pa' => 'Bidang PA',
                        'komisariat' => 'Komisariat',
                    ] as $uKode => $uLabel)
                        @if($bolehAdminWs || $unitAktif === $uKode)
                            <a href="{{ route('workspace.index', ['tampilan' => $tampilan, 'unit' => $uKode]) }}"
                               class="rt-unit-btn {{ $unitAktif === $uKode ? 'aktif' : '' }}">
                                {{ $uLabel }}
                            </a>
                        @endif
                    @endforeach
                </div>
                <span class="text-xs text-ink-500">
                    @if($tampilan === 'dashboard')
                        Buku agenda, nomor terakhir, dan surat baru mengikuti unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong>.
                    @else
                        Kop surat, penanda tangan, dan penomoran diatur terpisah per unit. Pedoman format &amp; jenis surat berlaku untuk semua unit.
                    @endif
                </span>
            </div>
        @endif

        {{-- Konten per Tab --}}
        @if($tampilan === 'dashboard')
            @include('workspace.partials.tab-dashboard')
        @elseif($tampilan === 'pedoman')
            @include('workspace.partials.tab-pedoman')
        @elseif($tampilan === 'jenis')
            @include('workspace.partials.tab-jenis')
        @elseif($tampilan === 'kop_surat')
            @include('workspace.partials.tab-kop')
        @elseif($tampilan === 'pejabat')
            @include('workspace.partials.tab-pejabat')
        @elseif($tampilan === 'penomoran')
            @include('workspace.partials.tab-penomoran')
        @elseif($tampilan === 'pengguna' || $tampilan === 'keamanan')
            @include('workspace.partials.tab-pengguna-keamanan')
        @endif
    </div>
@endsection
