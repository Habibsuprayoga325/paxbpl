@extends('layouts.app')

@section('judul', 'Sertifikat Saya')

@section('konten')
    <div>
        <div class="mb-6">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/piagam.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Sertifikat Pelatihan Saya</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">Arsip resmi sertifikat pelatihan HMI milik Anda yang telah diverifikasi Bidang Pembinaan Anggota.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($sertifikatList as $s)
                <div class="fg-card p-4 sm:p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="fg-status {{ $s->jenjang === 'SC' ? 'khusus' : 'berhasil' }}">
                                {{ $s->labelLengkap() }}
                            </span>
                            <span class="text-xs font-bold text-ink-500">Tahun {{ $s->tahun }}</span>
                        </div>
                        <h2 class="fg-card-title mt-3">{{ $s->pelaksana }}</h2>
                        <p class="text-[13px] text-ink-500 mt-1">
                            Status: <strong class="text-hmi-700">Lulus & Terverifikasi</strong>
                            @if($s->berkas)
                                &middot; {{ $s->berkas->ukuranTerbaca() }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-3 border-t border-line-200">
                        @if($s->berkas)
                            <button type="button"
                                    @click="window.bukaPratinjauPdf(@js(route('berkas.sertifikat', $s)), @js($s->labelLengkap().' — '.$s->pelaksana))"
                                    class="fg-btn-primary flex-1">
                                Lihat PDF
                            </button>
                            <a href="{{ route('berkas.sertifikat', [$s, 'unduh' => 1]) }}"
                               class="fg-btn-secondary">
                                Unduh PDF
                            </a>
                        @else
                            <span class="text-xs text-ink-500 italic">File PDF belum diunggah oleh Admin Pembinaan Anggota.</span>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.kosong gambar="piagam" class="fg-card md:col-span-2 sm:[&>img]:hidden">Belum ada sertifikat yang tercatat pada akun Anda. Hubungi Bidang Pembinaan Anggota Cabang bila sertifikat Anda belum masuk.</x-ui.kosong>
            @endforelse
        </div>
    </div>
@endsection
