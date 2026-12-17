@extends('layouts.app')

@section('judul', 'Backup & Pemulihan')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Backup &amp; Pemulihan Data (.json)</h1>
        <p class="text-sm text-ink-600 mt-0.5">Unduh salinan data sistem secara berkala. Untuk VPS produksi, jalankan pula script <code class="font-mono">deploy/backup-vps.sh</code> untuk backup penuh PostgreSQL &amp; file PDF.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 mb-6">
        <div class="lg:col-span-6 bg-white border border-line-200 rounded-lg p-6 space-y-4">
            <div>
                <h2 class="text-base font-bold text-ink-950">Unduh Cadangan Database (.json)</h2>
                <p class="text-xs text-ink-600 mt-1">
                    Cadangan terakhir:
                    <strong class="font-mono text-ink-950">{{ $infoTerakhir['waktu'] ?? 'Belum pernah dibuat' }}</strong>
                    @if(! empty($infoTerakhir['oleh'])) oleh {{ $infoTerakhir['oleh'] }} @endif
                </p>
            </div>
            <a href="{{ route('backup.unduh') }}"
               class="inline-block px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold">
                Unduh Cadangan (.json)
            </a>
        </div>

        <div class="lg:col-span-6 bg-white border border-danger-200 rounded-lg p-6">
            <h2 class="text-base font-bold text-ink-950">Pulihkan Data dari Cadangan JSON</h2>
            <p class="text-xs text-ink-600 mt-1">Memulihkan seluruh 17 tabel cadangan (master data, kader, sertifikat, LK I, agenda, mandat, riwayat, surat masuk, profil, kop surat) dan menyinkronkan ulang sequence PostgreSQL.</p>
            <form method="POST" action="{{ route('backup.pulihkan') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Pilih File Cadangan (.json) *</label>
                    <input name="file_backup" type="file" accept=".json,application/json" required class="w-full text-xs border border-line-300 rounded-md p-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Ketik <code class="font-mono font-bold text-danger-700">PULIHKAN</code> untuk konfirmasi *</label>
                    <input name="konfirmasi" type="text" required placeholder="PULIHKAN" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                </div>
                <button type="submit" class="px-4 py-2 rounded-md bg-danger-600 hover:bg-danger-700 text-white text-xs font-semibold cursor-pointer">
                    Jalankan Pemulihan
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white border border-line-200 rounded-lg p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-3">Ringkasan Jumlah Baris Database Saat Ini</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            @foreach($statistik as $tbl => $cnt)
                <div class="p-3 rounded border border-line-200 bg-canvas">
                    <div class="text-[11px] font-mono text-ink-500 truncate">{{ $tbl }}</div>
                    <div class="font-mono tabular-nums text-lg font-semibold text-ink-950 mt-0.5">{{ $cnt }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
