@extends('layouts.app')

@section('judul', 'Admin Surat')

@section('konten')
    <link rel="stylesheet" href="{{ asset('css/workspace-rt.css') }}?v={{ @filemtime(public_path('css/workspace-rt.css')) ?: '1' }}">
    <script src="{{ asset('js/rt-formatter.js') }}?v={{ @filemtime(public_path('js/rt-formatter.js')) ?: '1' }}"></script>

    @php
        $metaTab = [
            'pedoman' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Pedoman Format',
                'desk' => 'Ukuran huruf, jenis huruf, spasi, kertas (Legal 21,59×35,56 cm / A4 / F4), dan margin per kelompok jenis surat.',
            ],
            'jenis' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Jenis Surat',
                'desk' => 'Kelola 10 jenis surat standar Ruang Tulis beserta SK MoT & SK Screener: Umum, Isi surat, Tanda tangan, Tata letak, & Lampiran.',
            ],
            'kop_surat' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Kop Surat',
                'desk' => 'Nama instansi per baris (font, ukuran, Character Spacing, & Line Spacing pt), alamat, kontak, logo kiri/kanan (wrap text, pangkas, geser), garis kop, Bismillah, & stempel unit.',
            ],
            'pejabat' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Penanda Tangan & Pihak Berwenang',
                'desk' => 'Daftar pejabat penanda tangan, gambar tanda tangan, serta teks Pihak Berwenang (di bawah tanggal, di atas tanda tangan) per unit.',
            ],
            'penomoran' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Penomoran',
                'desk' => 'Pola nomor surat otomatis dengan token Hijriah/Masehi dan nomor urut terakhir tiap kode jenis surat.',
            ],
            'pengguna' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Pengguna Workspace',
                'desk' => 'Ringkasan seluruh akun sistem yang terkorelasi dengan Workspace dan Admin Surat.',
            ],
            'keamanan' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Keamanan & Data',
                'desk' => 'Ekspor/impor pengaturan Admin Surat (.json), reset bawaan, dan tautan keamanan akun.',
            ],
        ];
        $aktifMeta = $metaTab[$tampilan] ?? $metaTab['kop_surat'];
    @endphp

    <div class="rt-wrap">
        {{-- Header Atas Admin Surat (Terpisah dari Menu Workspace) --}}
        <div class="rt-topbar">
            <div>
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/3d/pena.webp') }}" alt="" class="fg-gambar-kepala">
                    <div class="min-w-0">
                        <span class="rt-eyebrow">{{ $aktifMeta['eyebrow'] }}</span>
                        <h1 class="rt-title">{{ $aktifMeta['judul'] }}</h1>
                        <p class="rt-sub">{{ $aktifMeta['desk'] }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('workspace.index', ['unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                    &larr; Buka Workspace
                </a>
            </div>
        </div>

        {{-- Navigasi Tab Admin Surat (Ketat sesuai peran: SA/PA/BPL 7 tab penuh; Komisariat 3 tab unit Komisariat) --}}
        <nav class="rt-tabs" aria-label="Menu Admin Surat" x-data
             x-init="const t = $el.querySelector('.aktif'); if (t) $el.scrollLeft = t.getBoundingClientRect().left - $el.getBoundingClientRect().left - 24">
            @if($bolehAdminPenuh)
                <a href="{{ route('workspace.admin', ['tab' => 'pedoman', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'pedoman' ? 'aktif' : '' }}" @if($tampilan === 'pedoman') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
                    Pedoman Format
                </a>
                <a href="{{ route('workspace.admin', ['tab' => 'jenis', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'jenis' ? 'aktif' : '' }}" @if($tampilan === 'jenis') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                    Jenis Surat
                </a>
            @endif
            <a href="{{ route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'kop_surat' ? 'aktif' : '' }}" @if($tampilan === 'kop_surat') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><circle cx="7.5" cy="7" r="1"/></svg>
                Kop Surat
            </a>
            <a href="{{ route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'pejabat' ? 'aktif' : '' }}" @if($tampilan === 'pejabat') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17c3-4 5 2 8-2s4-6 5-3-2 6 1 6 4-2 4-2"/><path d="M3 21h18"/></svg>
                Penanda Tangan &amp; Pihak Berwenang
            </a>
            <a href="{{ route('workspace.admin', ['tab' => 'penomoran', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'penomoran' ? 'aktif' : '' }}" @if($tampilan === 'penomoran') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg>
                Penomoran
            </a>
            @if($bolehAdminPenuh)
                <a href="{{ route('workspace.admin', ['tab' => 'pengguna', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'pengguna' ? 'aktif' : '' }}" @if($tampilan === 'pengguna') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6 6 0 0 1 3.5 5.5"/></svg>
                    Pengguna
                </a>
            @endif
            @if(! empty($bolehKeamananData))
                <a href="{{ route('workspace.admin', ['tab' => 'keamanan', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'keamanan' ? 'aktif' : '' }}" @if($tampilan === 'keamanan') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Keamanan &amp; Data
                </a>
            @endif
        </nav>

        {{-- Pemilih Unit pada Tab Per-Unit (hanya Super Admin dapat berpindah antar-unit; PA/BPL/Komisariat terkunci ke unitnya sendiri) --}}
        @if(in_array($tampilan, ['kop_surat', 'pejabat', 'penomoran'], true))
            <div class="rt-unit-bar">
                <div class="rt-unit-seg" role="group" aria-label="Unit yang diatur">
                    <span class="rt-unit-label">Unit</span>
                    @foreach([
                        'bpl' => 'BPL',
                        'pa' => 'Bidang Pembinaan Anggota',
                        'komisariat' => 'Komisariat',
                    ] as $uKode => $uLabel)
                        @if($bolehPilihUnit || $unitAktif === $uKode)
                            <a href="{{ route('workspace.admin', ['tab' => $tampilan, 'unit' => $uKode]) }}"
                               class="rt-unit-btn {{ $unitAktif === $uKode ? 'aktif' : '' }}" @if($unitAktif === $uKode) aria-current="page" @endif>
                                {{ $uLabel }}
                            </a>
                        @endif
                    @endforeach
                </div>
                <span class="text-xs text-ink-500">
                    @if($bolehPilihUnit)
                        Kop surat, penanda tangan, dan penomoran diatur terpisah per unit. Pedoman format &amp; jenis surat berlaku untuk semua unit.
                    @else
                        Pengaturan khusus unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong> Anda (tidak mengubah pengaturan unit lain).
                    @endif
                </span>
            </div>
        @endif

        {{-- Konten Tab Admin Surat --}}
        @if($tampilan === 'pedoman')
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
