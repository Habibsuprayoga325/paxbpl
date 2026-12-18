@extends('layouts.app')

@section('judul', 'Kop Surat Resmi')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Pengaturan Kop Surat Resmi</h1>
            <p class="text-sm text-ink-600 mt-0.5">Otomatis tersinkron sebagai <strong>Header Terkunci</strong> pada menu Workspace serta seluruh SK, Surat Mandat, dan Berita Acara.</p>
        </div>
        <a href="{{ route('workspace.index', ['tampilan' => 'header_footer']) }}"
           class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold shrink-0 w-fit">
            Buka Workspace (Header &amp; Footer) &rarr;
        </a>
    </div>

    <div class="grid lg:grid-cols-12 gap-6" x-data="{
        baris1: @js(old('baris1', $kop['baris1'])),
        baris2: @js(old('baris2', $kop['baris2'])),
        baris3: @js(old('baris3', $kop['baris3'])),
        alamat: @js(old('alamat', $kop['alamat'])),
        kontak: @js(old('kontak', $kop['kontak']))
    }">
        <div class="lg:col-span-6 bg-white border border-line-200 rounded-lg p-6">
            <form method="POST" action="{{ route('kop.simpan') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 1 (Nama Organisasi) *</label>
                    <input name="baris1" type="text" required x-model="baris1" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 2 (Cabang) *</label>
                    <input name="baris2" type="text" required x-model="baris2" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Baris 3 (Bidang / Lembaga) *</label>
                    <input name="baris3" type="text" required x-model="baris3" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Alamat Sekretariat *</label>
                    <input name="alamat" type="text" required x-model="alamat" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Kontak / Email *</label>
                    <input name="kontak" type="text" required x-model="kontak" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">File Master Kop Surat Word (.docx, Opsional)</label>
                    <input name="berkas_kop" type="file" accept=".docx" class="w-full text-xs text-ink-600 border border-line-300 rounded-md p-2">
                    @if($berkasKop)
                        <div class="mt-1.5 text-xs text-ink-600 flex items-center justify-between">
                            <span>Terpasang: <span class="font-mono text-hmi-800">{{ $berkasKop->nama_asli }}</span></span>
                            <a href="{{ route('berkas.dokumen', [$berkasKop, 'unduh' => 1]) }}" class="text-hmi-700 font-semibold hover:underline">Unduh .docx</a>
                        </div>
                    @endif
                </div>
                <button type="submit" class="px-5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Kop Surat
                </button>
            </form>
        </div>

        {{-- Pratinjau Kop Surat Live --}}
        <div class="lg:col-span-6 bg-white border border-line-200 rounded-lg p-6 h-fit">
            <div class="text-xs font-bold uppercase tracking-wider text-ink-500 mb-4">Pratinjau Kop Surat (Langsung)</div>
            <div class="border border-line-200 rounded p-6 bg-white">
                <div class="flex items-center gap-4 pb-3 border-b-2 border-hmi-900">
                    <img src="{{ asset('images/logo-bpl-hmi.png') }}" alt="Logo" class="w-14 h-14 object-contain shrink-0">
                    <div class="flex-1 text-center">
                        <div class="text-sm font-extrabold text-hmi-900" x-text="baris1 || '-'"></div>
                        <div class="text-xs font-bold text-ink-950" x-text="baris2 || '-'"></div>
                        <div class="text-xs font-bold text-ink-800" x-text="baris3 || '-'"></div>
                        <div class="text-[10px] text-ink-500 mt-0.5"><span x-text="alamat || '-'"></span> &middot; <span x-text="kontak || '-'"></span></div>
                    </div>
                </div>
                <div class="mt-5 text-center text-xs text-ink-500 italic">
                    — Isi dokumen Berita Acara / SK dicetak di bawah garis kop ini —
                </div>
            </div>
        </div>
    </div>
@endsection
