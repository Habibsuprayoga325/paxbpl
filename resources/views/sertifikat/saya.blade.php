@extends('layouts.app')

@section('judul', 'Sertifikat Saya')

@section('konten')
    <div x-data="{ pdfUrl: null, pdfJudul: '' }">
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-ink-950">Sertifikat Pelatihan Saya</h1>
            <p class="text-sm text-ink-600 mt-0.5">Arsip resmi sertifikat pelatihan HMI milik Anda yang telah diverifikasi Bidang PA.</p>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            @forelse($sertifikatList as $s)
                <div class="bg-white rounded-2xl border border-ink-200 p-5 flex flex-col justify-between gap-4 shadow-xs">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-3 py-1 rounded-xl text-xs font-extrabold
                                {{ $s->jenjang === 'SC' ? 'bg-gold-100 text-gold-700' : 'bg-hmi-700 text-white' }}">
                                {{ $s->labelLengkap() }}
                            </span>
                            <span class="text-xs font-bold text-ink-500">Tahun {{ $s->tahun }}</span>
                        </div>
                        <h2 class="mt-3 font-bold text-base text-ink-950">{{ $s->pelaksana }}</h2>
                        <p class="text-xs text-ink-500 mt-1">
                            Status: <strong class="text-hmi-700">Lulus & Terverifikasi</strong>
                            @if($s->berkas)
                                &middot; {{ $s->berkas->ukuranTerbaca() }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-3 border-t border-ink-200/70">
                        @if($s->berkas)
                            <button type="button"
                                    @click="pdfUrl = @js(route('berkas.sertifikat', $s)); pdfJudul = @js($s->labelLengkap().' — '.$s->pelaksana)"
                                    class="flex-1 px-3.5 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-bold text-center cursor-pointer">
                                Lihat PDF
                            </button>
                            <a href="{{ route('berkas.sertifikat', [$s, 'unduh' => 1]) }}"
                               class="px-4 py-2 rounded-xl border border-ink-200 hover:bg-hmi-50 text-ink-800 text-xs font-bold text-center">
                                Unduh PDF
                            </a>
                        @else
                            <span class="text-xs text-ink-500 italic">File PDF belum diunggah oleh Admin PA.</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-2xl border border-dashed border-ink-200 p-10 text-center text-sm text-ink-500">
                    Belum ada sertifikat yang tercatat pada akun Anda. Hubungi Bidang PA Cabang bila sertifikat Anda belum masuk.
                </div>
            @endforelse
        </div>

        {{-- Modal Pratinjau PDF --}}
        <div x-show="pdfUrl !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/75">
            <div @click.outside="pdfUrl = null" class="bg-white rounded-2xl max-w-4xl w-full h-[85vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-3.5 bg-hmi-900 text-white flex items-center justify-between gap-3">
                    <div class="font-bold text-sm truncate" x-text="pdfJudul"></div>
                    <div class="flex items-center gap-2">
                        <a :href="pdfUrl + '?unduh=1'" class="px-3 py-1 rounded-lg bg-gold-500 text-ink-950 text-xs font-bold">Unduh PDF</a>
                        <button type="button" @click="pdfUrl = null" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold cursor-pointer">Tutup</button>
                    </div>
                </div>
                <iframe :src="pdfUrl" class="flex-1 w-full bg-ink-200" title="Pratinjau Sertifikat"></iframe>
            </div>
        </div>
    </div>
@endsection
