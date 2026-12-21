@extends('layouts.app')

@section('judul', 'Surat Masuk')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Surat Permohonan Masuk</h1>
            <p class="text-sm text-ink-600 mt-0.5">Surat permohonan yang dikirim dari halaman publik. Catat tindak lanjut untuk setiap surat masuk.</p>
        </div>
        <span class="px-3 py-1.5 rounded border border-line-200 bg-white font-mono text-xs font-semibold text-ink-800">
            Surat baru: {{ $jumlahBaru }}
        </span>
    </div>

    <div class="flex gap-2 mb-4">
        @foreach(['' => 'Semua', 'baru' => 'Baru', 'ditindaklanjuti' => 'Ditindaklanjuti'] as $k => $lbl)
            <a href="{{ route('surat-masuk.index', $k ? ['status' => $k] : []) }}"
               class="px-3 py-1.5 rounded-md text-xs font-semibold {{ $status === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse($suratList as $s)
            <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-line-200">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded border text-xs font-semibold {{ $s->status === 'baru' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-hmi-50 border-hmi-200 text-hmi-800' }}">
                                {{ $s->status === 'baru' ? 'Baru' : 'Ditindaklanjuti' }}
                            </span>
                            <span class="font-mono text-xs text-ink-500">{{ $s->created_at?->format('d/m/Y H:i') }} WIB</span>
                        </div>
                        <h2 class="mt-1.5 font-bold text-ink-950">{{ $s->perihal ?: 'Permohonan Surat' }}</h2>
                        <div class="text-xs text-ink-600">Dari: <strong>{{ $s->dari }}</strong> &middot; Kontak: <span class="font-mono">{{ $s->kontak }}</span></div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('workspace.index', ['baru' => 1, 'baru_jenis' => 'pemberitahuan', 'data_tipe' => 'surat_masuk', 'data_id' => $s->id]) }}"
                           class="px-3 py-1.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 hover:bg-hmi-100 text-xs font-semibold shrink-0">
                            Buat Surat Balasan di Workspace
                        </a>
                        @if($s->berkas)
                            <a href="{{ route('berkas.dokumen', [$s->berkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded border border-line-300 text-xs font-semibold shrink-0">Unduh Lampiran PDF</a>
                        @endif
                    </div>
                </div>

                <p class="text-sm text-ink-800 whitespace-pre-line">{{ $s->isi }}</p>

                <form method="POST" action="{{ route('surat-masuk.tindak', $s) }}" class="pt-3 border-t border-line-200 grid sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-ink-700 mb-1">Status</label>
                        <select name="status" class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-sm">
                            <option value="baru" @selected($s->status === 'baru')>Baru</option>
                            <option value="ditindaklanjuti" @selected($s->status === 'ditindaklanjuti')>Ditindaklanjuti</option>
                        </select>
                    </div>
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-semibold text-ink-700 mb-1">Catatan Tindak Lanjut</label>
                        <input name="catatan" type="text" value="{{ $s->catatan }}" placeholder="Catatan penanganan oleh Admin PA..." class="w-full rounded-md border border-line-300 px-3 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3 flex justify-end">
                        <button type="submit" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Status</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">Belum ada surat permohonan masuk.</div>
        @endforelse
    </div>

    @if($suratList->hasPages())
        <div class="mt-4">{{ $suratList->links() }}</div>
    @endif
@endsection
