@extends('layouts.app')

@section('judul', 'Sertifikat Saya')

@section('konten')
    <div x-data="{ pdfUrl: null, pdfJudul: '' }">
        <div class="mb-6">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/piagam.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Sertifikat Pelatihan Saya</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">Arsip resmi sertifikat pelatihan HMI milik Anda yang telah diverifikasi Bidang PA.</p>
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
                                    @click="pdfUrl = @js(route('berkas.sertifikat', $s)); pdfJudul = @js($s->labelLengkap().' — '.$s->pelaksana)"
                                    class="fg-btn-primary flex-1">
                                Lihat PDF
                            </button>
                            <a href="{{ route('berkas.sertifikat', [$s, 'unduh' => 1]) }}"
                               class="fg-btn-secondary">
                                Unduh PDF
                            </a>
                        @else
                            <span class="text-xs text-ink-500 italic">File PDF belum diunggah oleh Admin PA.</span>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.kosong gambar="piagam" class="fg-card md:col-span-2 sm:[&>img]:hidden">Belum ada sertifikat yang tercatat pada akun Anda. Hubungi Bidang PA Cabang bila sertifikat Anda belum masuk.</x-ui.kosong>
            @endforelse
        </div>

        {{-- Modal Pratinjau PDF --}}
        <div x-show="pdfUrl !== null" x-cloak class="fg-modal" @keydown.escape.window="pdfUrl = null">
            <div @click.outside="pdfUrl = null" class="fg-modal-box max-w-4xl h-[85vh]" role="dialog" aria-modal="true" aria-label="Pratinjau sertifikat">
                <div class="px-5 py-3.5 bg-hmi-900 text-white flex items-center justify-between gap-3">
                    <div class="font-bold text-sm truncate" x-text="pdfJudul"></div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a :href="pdfUrl + '?unduh=1'" class="fg-btn-secondary fg-btn-sm">Unduh PDF</a>
                        <button type="button" @click="pdfUrl = null" class="fg-btn-secondary fg-btn-sm">Tutup</button>
                    </div>
                </div>
                <iframe :src="pdfUrl" class="flex-1 w-full bg-ink-200" title="Pratinjau Sertifikat"></iframe>
            </div>
        </div>
    </div>
@endsection
