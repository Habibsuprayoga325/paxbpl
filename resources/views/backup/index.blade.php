@extends('layouts.app')

@section('judul', 'Backup & Pemulihan')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/perisai.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Backup &amp; Pemulihan Data (.json)</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Cadangan JSON mencakup 17 tabel data inti organisasi. Untuk backup penuh server produksi, gunakan skrip VPS <code class="font-mono">deploy/backup-vps.sh</code>.</p>
            </div>
        </div>
    </div>

    <x-ui.pemberitahuan nada="peringatan" class="mb-5">
        <strong>Catatan Penting Produksi:</strong> File <code>.json</code> dari dasbor ini <strong>tidak mencakup</strong> tabel akun login (<code>users</code>) maupun file fisik PDF &amp; foto privat. Di VPS produksi, selalu jalankan backup penuh harian via <code>deploy/backup-vps.sh</code> (<code>pg_dump</code> + arsip <code>storage/app/private/dokumen</code> + salinan off-site ke Object Storage) dan lakukan uji pemulihan berkala dengan <code>deploy/restore-test.sh</code>.
    </x-ui.pemberitahuan>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <div class="fg-card lg:col-span-6 p-4 sm:p-6 space-y-4">
            <div>
                <h2 class="fg-card-title">Unduh Cadangan Database (.json)</h2>
                <p class="text-[13px] text-ink-600 mt-1">
                    Cadangan terakhir:
                    <strong class="tabular-nums text-ink-950">{{ $infoTerakhir['waktu'] ?? 'Belum pernah dibuat' }}</strong>
                    @if(! empty($infoTerakhir['oleh'])) oleh {{ $infoTerakhir['oleh'] }} @endif
                </p>
            </div>
            <a href="{{ route('backup.unduh') }}"
               class="fg-btn-primary">
                Unduh Cadangan (.json)
            </a>
        </div>

        <div class="fg-card lg:col-span-6 border-danger-200 p-4 sm:p-6">
            <h2 class="fg-card-title">Pulihkan Data dari Cadangan JSON</h2>
            <p class="text-[13px] text-ink-600 mt-1">Memulihkan seluruh 17 tabel cadangan (master data, kader, sertifikat, LK I, agenda, mandat, riwayat, surat masuk, profil, kop surat) dan menyinkronkan ulang sequence PostgreSQL.</p>
            <form method="POST" action="{{ route('backup.pulihkan') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="backup-file_backup" class="fg-label">Pilih File Cadangan (.json) *</label>
                    <input id="backup-file_backup" name="file_backup" type="file" accept=".json,application/json" required class="fg-input">
                </div>
                <div>
                    <label for="backup-konfirmasi" class="fg-label">Ketik <code class="font-mono font-bold text-danger-700">PULIHKAN</code> untuk konfirmasi *</label>
                    <input id="backup-konfirmasi" name="konfirmasi" type="text" required placeholder="PULIHKAN" class="fg-input">
                </div>
                <button type="submit" class="fg-btn-danger">
                    Jalankan Pemulihan
                </button>
            </form>
        </div>
    </div>

    <div class="fg-card p-4 sm:p-5">
        <h3 class="fg-card-title mb-3">Ringkasan Jumlah Baris Database Saat Ini</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            @foreach($statistik as $tbl => $cnt)
                <div class="p-3 rounded-lg border border-line-200 bg-canvas">
                    <div class="text-[13px] tabular-nums text-ink-500 truncate">{{ $tbl }}</div>
                    <div class="tabular-nums text-lg font-semibold text-ink-950 mt-0.5">{{ $cnt }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
