@extends('layouts.app')

@section('judul', 'Workspace')

@section('konten')
    <link rel="stylesheet" href="{{ asset('css/workspace-rt.css') }}">

    <div class="rt-wrap">
        {{-- Header Atas Workspace (Terpisah dari Admin Surat) --}}
        <div class="rt-topbar">
            <div>
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/3d/pena.webp') }}" alt="" class="fg-gambar-kepala">
                    <div class="min-w-0">
                        <span class="rt-eyebrow">Workspace</span>
                        <h1 class="rt-title">Surat Keluar {{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }} &middot; {{ \App\Models\User::labelPeran($peran) }}</h1>
                        <p class="rt-sub">{{ $tanggalMasehiHariIni }} &middot; {{ $hijriahHariIni['teks'] }}</p>
                    </div>
                </div>
            </div>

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
        </div>

        {{-- Pemilih Unit (hanya Super Admin dapat berpindah antar-unit; peran lain terkunci ke unitnya sendiri) --}}
        <div class="rt-unit-bar">
            <div class="rt-unit-seg" role="group" aria-label="Pilih Unit">
                <span class="rt-unit-label">Unit</span>
                @foreach([
                    'bpl' => 'BPL',
                    'pa' => 'Bidang Pembinaan Anggota',
                    'komisariat' => 'Komisariat',
                ] as $uKode => $uLabel)
                    @if($bolehPilihUnit || $unitAktif === $uKode)
                        <a href="{{ route('workspace.index', ['unit' => $uKode]) }}"
                           class="rt-unit-btn {{ $unitAktif === $uKode ? 'aktif' : '' }}" @if($unitAktif === $uKode) aria-current="page" @endif>
                            {{ $uLabel }}
                        </a>
                    @endif
                @endforeach
            </div>
            <span class="text-xs text-ink-500">
                Buku agenda, nomor terakhir, dan surat baru mengikuti unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong>.
            </span>
        </div>

        @include('workspace.partials.tab-dashboard')
    </div>
@endsection
