@extends('layouts.app')

@section('judul', 'Peserta & Penilaian LK I (MoT)')

@section('konten')
    @php
        $terkunciSemua = $pengajuan->penilaian_dikunci_at !== null;
        $materiKeys = \App\Models\PenilaianLk1::MATERI_WAJIB;
        $barisInit = $penilaianList->map(function ($p) use ($materiKeys, $terkunciSemua) {
            $n = is_array($p->nilai) ? $p->nilai : [];
            $k = is_array($p->kualitatif) ? $p->kualitatif : [];
            $afM = [];
            $tgM = [];
            $psM = [];
            $psSesi = [];
            $punyaAfMateri = isset($n['afektif_materi']) && is_array($n['afektif_materi']);
            $punyaTgMateri = isset($n['tugas_materi']) && is_array($n['tugas_materi']);
            $punyaPsMateri = isset($n['psiko_materi']) && is_array($n['psiko_materi']);
            foreach (array_keys($materiKeys) as $mk) {
                $afM[$mk] = $punyaAfMateri ? (float) ($n['afektif_materi'][$mk] ?? 0) : 0;
                $tgM[$mk] = $punyaTgMateri ? (float) ($n['tugas_materi'][$mk] ?? 0) : (float) ($n['tugas'] ?? 0);
                $psM[$mk] = $punyaPsMateri ? (float) ($n['psiko_materi'][$mk] ?? 0) : 0;
                $sesiRaw = (isset($n['psiko_sesi'][$mk]) && is_array($n['psiko_sesi'][$mk])) ? $n['psiko_sesi'][$mk] : array_fill(0, 10, 0);
                $psSesi[$mk] = array_map(fn ($v) => (float) $v, array_pad(array_slice($sesiRaw, 0, 10), 10, 0));
            }
            if (! $punyaAfMateri && isset($n['afektif']) && (float) $n['afektif'] < 100 && (float) $n['afektif'] > 0) {
                $afM['spi_sph'] = round(100 - (float) $n['afektif'], 2);
            }
            if (! $punyaPsMateri && isset($n['psikomotorik']) && (float) $n['psikomotorik'] > 0) {
                $psM['spi_sph'] = (float) $n['psikomotorik'];
            }

            return [
                'id' => $p->id,
                'nama' => (string) ($p->kader?->nama ?? $p->pendaftar?->nama ?? '-'),
                'nim' => (string) ($p->kader?->nim ?? $p->pendaftar?->nim ?? '-'),
                'prodi' => (string) ($p->pendaftar?->jurusan ?? $p->kader?->jurusan ?? '-'),
                'fak_univ' => trim(($p->pendaftar?->fakultas ?? $p->kader?->fakultas ?? '').' / '.($p->pendaftar?->kampus ?? $p->kader?->kampus ?? ''), ' /') ?: '-',
                'afektif_materi' => $afM,
                'tugas_materi' => $tgM,
                'tes1' => (float) ($n['tes1'] ?? $n['tes'] ?? 0),
                'tes2' => (float) ($n['tes2'] ?? $n['hafalan'] ?? 0),
                'psiko_materi' => $psM,
                'psiko_sesi' => $psSesi,
                'rekomendasi' => (string) ($k['rekomendasi'] ?? ''),
                'terkunci' => $p->dikunci_at !== null || $terkunciSemua,
            ];
        })->values();
    @endphp

    <div class="mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Peserta &amp; Penilaian LK I</h1>
            <p class="mt-1 text-sm text-ink-600 max-w-3xl">
                {{ $pengajuan->komisariat?->nama }} &middot; Peran Anda:
                <strong class="text-hmi-800">{{ $peranMot === 'koordinator' ? 'Koordinator MoT' : 'Anggota MoT' }}</strong>
                &middot; Spreadsheet Kuantitatif: Afektif (50%) + Kognitif (20%) + Psikomotorik (30%) &middot; Lulus &ge; 60.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 lg:shrink-0">
            @if($daftarPengajuan->count() > 1)
                <form method="GET" action="{{ route('peserta-lk1.index') }}" class="flex items-center">
                    <select aria-label="Pilih LK I" name="pengajuan_id" onchange="this.form.submit()" class="fg-input sm:w-auto">
                        @foreach($daftarPengajuan as $dp)
                            <option value="{{ $dp->id }}" @selected($dp->id === $pengajuan->id)>
                                LK I: {{ $dp->komisariat?->namaSingkat() }} ({{ $dp->tanggal_mulai?->format('d/m/Y') ?? '#' . $dp->id }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('peserta-lk1.ekspor-csv', $pengajuan) }}" class="fg-btn-secondary">Unduh Rekap (.csv)</a>
            <a href="{{ route('peserta-lk1.ekspor', $pengajuan) }}" class="fg-btn-secondary">Unduh Excel (.xlsx)</a>
            @if($peranMot === 'koordinator' && ! $terkunciSemua && $penilaianList->isNotEmpty())
                <form method="POST" action="{{ route('peserta-lk1.kunci', $pengajuan) }}"
                      data-konfirmasi="Kunci penilaian LK I sekarang? Nilai tidak bisa diubah lagi dan peserta yang lulus (>= 60) otomatis menjadi kader baru beserta akun login."
                      data-konfirmasi-judul="Kunci Penilaian & Tetapkan Kelulusan"
                      data-konfirmasi-tombol="Ya, Kunci Penilaian"
                      data-konfirmasi-jenis="utama">
                    @csrf
                    <button type="submit" class="fg-btn-primary">
                        Kunci Penilaian &amp; Tetapkan Kelulusan
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Ringkasan 3 Langkah Kerja MoT --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
        <div class="fg-card p-3.5">
            <div class="text-sm font-semibold text-ink-800">Langkah 1 &middot; Peserta Terverifikasi</div>
            <div class="mt-1 tabular-nums text-lg font-bold {{ $penilaianList->isNotEmpty() ? 'text-hmi-700' : 'text-danger-600' }}">
                {{ $penilaianList->count() }} orang
            </div>
        </div>
        <div class="fg-card p-3.5">
            <div class="text-sm font-semibold text-ink-800">Langkah 2 &middot; Kunci Kelulusan</div>
            <div class="mt-1 text-sm font-bold {{ $terkunciSemua ? 'text-hmi-700' : 'text-peach-700' }}">
                {{ $terkunciSemua ? 'Sudah dikunci' : 'Menunggu penilaian & kunci Koordinator' }}
            </div>
        </div>
        <div class="fg-card p-3.5">
            <div class="text-sm font-semibold text-ink-800">Langkah 3 &middot; SK Kelulusan (Workspace)</div>
            <div class="mt-1 text-sm font-bold {{ $pengajuan->skKelulusanBerkas ? 'text-hmi-700' : 'text-ink-600' }}">
                {{ $pengajuan->skKelulusanBerkas ? 'Sudah tersedia' : 'Aktif setelah penilaian dikunci' }}
            </div>
        </div>
    </div>

    {{-- Banner Akun Kader Baru hasil kelulusan LK I + Tombol Download PDF & CSV di sampingnya --}}
    @if(! empty($akunBaruList))
        <div class="mb-5 fg-card border-hmi-200 p-4 sm:p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="fg-card-title">Akun Kader Baru Dibuat Otomatis ({{ count($akunBaruList) }} akun)</h2>
                    <p class="text-[13px] text-ink-600 mt-0.5">Bagikan kredensial secara pribadi ke masing-masing kader lulus atau unduh sebagai PDF/CSV.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('peserta-lk1.akun-baru.pdf', $pengajuan) }}" data-no-pdf-preview class="fg-btn-primary fg-btn-sm">
                        Unduh PDF Akun
                    </a>
                    <a href="{{ route('peserta-lk1.akun-baru.csv', $pengajuan) }}" class="fg-btn-secondary fg-btn-sm">
                        Unduh CSV Akun
                    </a>
                </div>
            </div>
            <div class="mt-3 overflow-x-auto bg-white border border-line-200 rounded-xl">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIM</th>
                            <th scope="col">NIK</th>
                            <th scope="col">Username</th>
                            <th scope="col">Sandi Sementara</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($akunBaruList as $ak)
                            <tr>
                                <td class="font-semibold">{{ $ak['nama'] ?? '-' }}</td>
                                <td data-label="NIM" class="tabular-nums"><div>{{ $ak['nim'] ?? '-' }}</div></td>
                                <td data-label="NIK" class="tabular-nums"><div>{{ $ak['nik'] ?? '-' }}</div></td>
                                <td data-label="Username" class="font-mono tabular-nums"><div>{{ $ak['username'] ?? '-' }}</div></td>
                                <td data-label="Sandi Sementara" class="font-mono font-bold text-hmi-800 tabular-nums"><div>{{ $ak['sandi'] ?? '-' }}</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Panel SK Kelulusan (KHUSUS Workspace — tanpa unggah PDF eksternal + tombol Unduh PDF) --}}
    @if($terkunciSemua)
        <div class="fg-card mb-5 border-hmi-200 p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="text-sm font-semibold text-hmi-700">Penilaian Sudah Dikunci ({{ $pengajuan->penilaian_dikunci_at->format('d/m/Y H:i') }} WIB)</div>
                <p class="text-[13px] text-ink-600 mt-1">
                    @if($pengajuan->skKelulusanBerkas)
                        SK Kelulusan LK I sudah tersimpan dari Workspace dan tersedia di profil peserta lulus serta Arsip Dokumen.
                    @else
                        Langkah wajib Koordinator MoT: susun <strong>SK Kelulusan LK I</strong> langsung di Workspace agar otomatis menjadi PDF resmi di profil peserta lulus &amp; Arsip Dokumen.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($pengajuan->skKelulusanBerkas)
                    <a href="{{ route('berkas.dokumen', $pengajuan->skKelulusanBerkas) }}" data-pdf-preview data-pdf-judul="SK Kelulusan LK I" class="fg-btn-secondary text-hmi-800 fg-btn-sm">Pratinjau PDF</a>
                    <a href="{{ route('berkas.dokumen', [$pengajuan->skKelulusanBerkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh PDF</a>
                @endif
                @if($peranMot === 'koordinator')
                    <a href="{{ route('workspace.editor', ['jenis' => 'sk_kelulusan', 'sumber' => 'sk_kelulusan', 'id' => $pengajuan->id, 'kembali' => route('peserta-lk1.index', ['pengajuan_id' => $pengajuan->id], false)]) }}"
                       class="fg-btn-primary">
                        {{ $pengajuan->skKelulusanBerkas ? 'Edit SK Kelulusan di Workspace' : 'Buat SK Kelulusan di Workspace' }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- SPREADSHEET PENILAIAN PESERTA LK I (Multi-Sheet & Impor/Ekspor CSV) --}}
    @if($penilaianList->isEmpty())
        <div class="fg-card border-peach-200 p-8 text-center space-y-2">
            <div class="text-sm font-bold text-ink-950">Belum ada peserta terverifikasi dari {{ $pengajuan->komisariat?->nama }} untuk LK I ini.</div>
            <p class="text-[13px] text-ink-600 max-w-xl mx-auto leading-relaxed">
                Spreadsheet penilaian &amp; tombol <strong>Kunci Penilaian</strong> otomatis aktif begitu minimal 1 peserta diterima oleh Admin Komisariat di menu <strong>Pendaftar LK I</strong>.
            </p>
        </div>
    @else
        <div class="fg-card p-4 sm:p-5 space-y-4"
             x-data="{
                 sheet: 'afektif',
                 psikoTab: 'total',
                 bukaImporCsv: false,
                 adaPerubahan: false,
                 rows: @js($barisInit),
                 num(v) { const n = Number(v); return Number.isFinite(n) && n >= 0 ? n : 0; },
                 afektifJumlah(r) {
                     const m = r.afektif_materi || {};
                     const kurang = this.num(m.spi_sph) + this.num(m.ndp) + this.num(m.mission) + this.num(m.konstitusi) + this.num(m.kmo);
                     return Math.max(0, Number((100 - kurang).toFixed(2)));
                 },
                 afektifKonv(r) { return Number((this.afektifJumlah(r) * 0.5).toFixed(2)); },
                 tugasJumlah(r) {
                     const m = r.tugas_materi || {};
                     return Number((this.num(m.spi_sph) + this.num(m.ndp) + this.num(m.mission) + this.num(m.konstitusi) + this.num(m.kmo)).toFixed(2));
                 },
                 tugasRata(r) { return Number((this.tugasJumlah(r) / 5).toFixed(2)); },
                 kognitifTotal(r) {
                     return Number(((this.tugasRata(r) + this.num(r.tes1) + this.num(r.tes2)) / 3).toFixed(2));
                 },
                 kognitifKonv(r) { return Number((this.kognitifTotal(r) * 0.2).toFixed(2)); },
                 hitungSesiKeMateri(r, mk) {
                     const arr = (r.psiko_sesi && r.psiko_sesi[mk]) ? r.psiko_sesi[mk] : [];
                     let s = 0;
                     for (let i = 0; i < 10; i++) s += this.num(arr[i]);
                     r.psiko_materi[mk] = Number(s.toFixed(2));
                     this.adaPerubahan = true;
                 },
                 psikoTotal(r) {
                     const m = r.psiko_materi || {};
                     return Number((this.num(m.spi_sph) + this.num(m.ndp) + this.num(m.mission) + this.num(m.konstitusi) + this.num(m.kmo)).toFixed(2));
                 },
                 psikoKonv(r) { return Number((this.psikoTotal(r) * 0.3).toFixed(2)); },
                 nilaiTotal(r) {
                     return Number((this.afektifKonv(r) + this.kognitifKonv(r) + this.psikoKonv(r)).toFixed(2));
                 },
                 predikat(tot) {
                     if (tot >= 85) return 'ISTIMEWA';
                     if (tot >= 75) return 'BAIK';
                     if (tot >= 60) return 'CUKUP';
                     return 'KURANG';
                 }
             }"
             x-init="window.addEventListener('beforeunload', (e) => { if (!adaPerubahan) return; e.preventDefault(); e.returnValue = ''; })">

            {{-- Toolbar Spreadsheet & Impor/Template CSV --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-line-200">
                <div class="fg-tabs" role="tablist" aria-label="Lembar Spreadsheet Penilaian">
                    <button type="button" role="tab" @click="sheet = 'afektif'" :class="sheet === 'afektif' && 'aktif'" class="fg-tab">1. Afektif (50%)</button>
                    <button type="button" role="tab" @click="sheet = 'kognitif'" :class="sheet === 'kognitif' && 'aktif'" class="fg-tab">2. Kognitif (20%)</button>
                    <button type="button" role="tab" @click="sheet = 'psikomotorik'" :class="sheet === 'psikomotorik' && 'aktif'" class="fg-tab">3. Psikomotorik (30%)</button>
                    <button type="button" role="tab" @click="sheet = 'rekap'" :class="sheet === 'rekap' && 'aktif'" class="fg-tab">4. Rekap &amp; Status</button>
                </div>

                @if(! $terkunciSemua)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('peserta-lk1.template-csv', $pengajuan) }}" class="fg-btn-secondary fg-btn-sm">Template CSV</a>
                        <button type="button" @click="bukaImporCsv = !bukaImporCsv" class="fg-btn-secondary fg-btn-sm">Impor CSV</button>
                        <button type="submit" form="form-spreadsheet-lk1" class="fg-btn-primary fg-btn-sm">Simpan Semua Nilai</button>
                    </div>
                @endif
            </div>

            {{-- Panel Impor CSV Nilai --}}
            @if(! $terkunciSemua)
                <form x-show="bukaImporCsv" x-cloak method="POST" action="{{ route('peserta-lk1.impor-csv', $pengajuan) }}" enctype="multipart/form-data"
                      class="fg-tile p-3.5 flex flex-col sm:flex-row sm:items-end gap-3">
                    @csrf
                    <div class="flex-1 min-w-0">
                        <label for="impor-csv-nilai" class="fg-label">Unggah File Penilaian (.csv)</label>
                        <input id="impor-csv-nilai" name="file_csv" type="file" accept=".csv,text/csv" required class="fg-input">
                        <p class="fg-hint">Unduh <strong>Template CSV</strong> terlebih dahulu, isi angka penilaian per materi di Excel/Google Sheets, lalu unggah kembali di sini.</p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="submit" class="fg-btn-primary fg-btn-sm">Proses Impor CSV</button>
                        <button type="button" @click="bukaImporCsv = false" class="fg-btn-secondary fg-btn-sm">Tutup</button>
                    </div>
                </form>
            @endif

            {{-- Form Massal Spreadsheet --}}
            <form id="form-spreadsheet-lk1" method="POST" action="{{ route('peserta-lk1.simpan-massal', $pengajuan) }}" @submit="adaPerubahan = false">
                @csrf

                {{-- Hidden inputs agar seluruh sheet tersimpan konsisten walau pengguna sedang berada di tab mana pun --}}
                <template x-for="r in rows" :key="'hid-' + r.id">
                    <div>
                        <template x-for="mk in ['spi_sph','ndp','mission','konstitusi','kmo']" :key="'haf-' + r.id + '-' + mk">
                            <span>
                                <input type="hidden" :name="`baris[${r.id}][afektif_materi][${mk}]`" :value="r.afektif_materi[mk]">
                                <input type="hidden" :name="`baris[${r.id}][tugas_materi][${mk}]`" :value="r.tugas_materi[mk]">
                                <input type="hidden" :name="`baris[${r.id}][psiko_materi][${mk}]`" :value="r.psiko_materi[mk]">
                                <template x-for="sIdx in [0,1,2,3,4,5,6,7,8,9]" :key="'hps-' + r.id + '-' + mk + '-' + sIdx">
                                    <input type="hidden" :name="`baris[${r.id}][psiko_sesi][${mk}][${sIdx}]`" :value="r.psiko_sesi[mk][sIdx]">
                                </template>
                            </span>
                        </template>
                        <input type="hidden" :name="`baris[${r.id}][tes1]`" :value="r.tes1">
                        <input type="hidden" :name="`baris[${r.id}][tes2]`" :value="r.tes2">
                        <input type="hidden" :name="`baris[${r.id}][kual_rekomendasi]`" :value="r.rekomendasi">
                    </div>
                </template>

                {{-- SHEET 1: AFEKTIF KUANTITATIF (50%) --}}
                <div x-show="sheet === 'afektif'" class="space-y-2">
                    <p class="text-xs text-ink-600">
                        <strong>Afektif (Kuantitatif · 50% · Sistem Poin Pengurangan BPL):</strong> Nilai dasar <strong>100</strong> dikurangi total poin pengurangan/pelanggaran pada 5 materi wajib (SPI/SPH, NDP, Mission HMI, Konstitusi, KMO). Isi <strong>0</strong> bila tidak ada pengurangan (nilai tetap 100), atau isi angka pengurangan (mis. 5 / 10).
                    </p>
                    <div class="overflow-x-auto border border-line-200 rounded-xl">
                        <table class="w-full border-collapse text-xs sm:text-[13px]">
                            <thead class="bg-canvas text-ink-700 border-b border-line-200">
                                <tr>
                                    <th class="px-2.5 py-2 text-center w-10 border-r border-line-200">No</th>
                                    <th class="px-3 py-2 text-left min-w-[170px] border-r border-line-200">Nama Peserta</th>
                                    <th class="px-2.5 py-2 text-left min-w-[130px] border-r border-line-200">Prodi / Kampus</th>
                                    @foreach($materiKeys as $mk => $mLabel)
                                        <th class="px-2 py-2 text-center w-22 border-r border-line-200">{{ $mLabel }}</th>
                                    @endforeach
                                    <th class="px-2.5 py-2 text-center w-20 border-r border-line-200 bg-hmi-50/70 text-hmi-900">Jumlah</th>
                                    <th class="px-2.5 py-2 text-center w-24 bg-hmi-50/70 text-hmi-900">Konv. 50%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-200">
                                <template x-for="(r, idx) in rows" :key="'af-' + r.id">
                                    <tr class="hover:bg-canvas/60">
                                        <td class="px-2.5 py-1.5 text-center tabular-nums border-r border-line-200 text-ink-500" x-text="idx + 1"></td>
                                        <td class="px-3 py-1.5 border-r border-line-200">
                                            <div class="font-semibold text-ink-950" x-text="r.nama"></div>
                                            <div class="text-xs text-ink-500 tabular-nums" x-text="'NIM ' + r.nim"></div>
                                        </td>
                                        <td class="px-2.5 py-1.5 border-r border-line-200 text-ink-600">
                                            <div class="truncate max-w-[160px]" x-text="r.prodi"></div>
                                            <div class="text-xs text-ink-500 truncate max-w-[160px]" x-text="r.fak_univ"></div>
                                        </td>
                                        <template x-for="mk in ['spi_sph','ndp','mission','konstitusi','kmo']" :key="'afc-' + r.id + '-' + mk">
                                            <td class="p-1 border-r border-line-200">
                                                <input type="number" step="0.5" min="0" max="100"
                                                       :aria-label="'Pengurangan Afektif ' + mk + ' ' + r.nama"
                                                       x-model.number="r.afektif_materi[mk]"
                                                       @input="adaPerubahan = true"
                                                       @wheel.prevent
                                                       :disabled="r.terkunci"
                                                       class="w-full min-h-9 px-2 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                            </td>
                                        </template>
                                        <td class="px-2.5 py-1.5 text-center font-bold tabular-nums border-r border-line-200 bg-hmi-50/40 text-ink-950" x-text="afektifJumlah(r)"></td>
                                        <td class="px-2.5 py-1.5 text-center font-bold tabular-nums bg-hmi-50/40 text-hmi-800" x-text="afektifKonv(r)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- SHEET 2: KOGNITIF — TUGAS 5 MATERI + TES 1 + TES 2 (20%) --}}
                <div x-show="sheet === 'kognitif'" x-cloak class="space-y-2">
                    <p class="text-xs text-ink-600">
                        <strong>Kognitif (20%):</strong> Gabungan <strong>Rata-rata Tugas 5 Materi</strong>, <strong>Nilai Tes 1</strong>, dan <strong>Nilai Tes 2</strong> (rumus: <code>(Rata² Tugas + Tes 1 + Tes 2) / 3 × 20%</code>).
                    </p>
                    <div class="overflow-x-auto border border-line-200 rounded-xl">
                        <table class="w-full border-collapse text-xs sm:text-[13px]">
                            <thead class="bg-canvas text-ink-700 border-b border-line-200">
                                <tr>
                                    <th class="px-2.5 py-2 text-center w-10 border-r border-line-200">No</th>
                                    <th class="px-3 py-2 text-left min-w-[160px] border-r border-line-200">Nama Peserta</th>
                                    @foreach($materiKeys as $mk => $mLabel)
                                        <th class="px-1.5 py-2 text-center w-20 border-r border-line-200">Tgs {{ $mLabel }}</th>
                                    @endforeach
                                    <th class="px-2 py-2 text-center w-18 border-r border-line-200 bg-canvas">Rata²</th>
                                    <th class="px-2 py-2 text-center w-20 border-r border-line-200">Tes 1</th>
                                    <th class="px-2 py-2 text-center w-20 border-r border-line-200">Tes 2</th>
                                    <th class="px-2 py-2 text-center w-20 border-r border-line-200 bg-hmi-50/70 text-hmi-900">Total</th>
                                    <th class="px-2 py-2 text-center w-22 bg-hmi-50/70 text-hmi-900">Konv. 20%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-200">
                                <template x-for="(r, idx) in rows" :key="'kg-' + r.id">
                                    <tr class="hover:bg-canvas/60">
                                        <td class="px-2.5 py-1.5 text-center tabular-nums border-r border-line-200 text-ink-500" x-text="idx + 1"></td>
                                        <td class="px-3 py-1.5 font-semibold text-ink-950 border-r border-line-200" x-text="r.nama"></td>
                                        <template x-for="mk in ['spi_sph','ndp','mission','konstitusi','kmo']" :key="'tgc-' + r.id + '-' + mk">
                                            <td class="p-1 border-r border-line-200">
                                                <input type="number" step="0.5" min="0" max="100"
                                                       :aria-label="'Tugas ' + mk + ' ' + r.nama"
                                                       x-model.number="r.tugas_materi[mk]"
                                                       @input="adaPerubahan = true"
                                                       @wheel.prevent
                                                       :disabled="r.terkunci"
                                                       class="w-full min-h-9 px-1.5 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                            </td>
                                        </template>
                                        <td class="px-2 py-1.5 text-center font-semibold tabular-nums border-r border-line-200 bg-canvas text-ink-800" x-text="tugasRata(r)"></td>
                                        <td class="p-1 border-r border-line-200">
                                            <input type="number" step="0.5" min="0" max="100"
                                                   :aria-label="'Nilai Tes 1 ' + r.nama"
                                                   x-model.number="r.tes1"
                                                   @input="adaPerubahan = true"
                                                   @wheel.prevent
                                                   :disabled="r.terkunci"
                                                   class="w-full min-h-9 px-1.5 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                        </td>
                                        <td class="p-1 border-r border-line-200">
                                            <input type="number" step="0.5" min="0" max="100"
                                                   :aria-label="'Nilai Tes 2 ' + r.nama"
                                                   x-model.number="r.tes2"
                                                   @input="adaPerubahan = true"
                                                   @wheel.prevent
                                                   :disabled="r.terkunci"
                                                   class="w-full min-h-9 px-1.5 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                        </td>
                                        <td class="px-2 py-1.5 text-center font-bold tabular-nums border-r border-line-200 bg-hmi-50/40 text-ink-950" x-text="kognitifTotal(r)"></td>
                                        <td class="px-2 py-1.5 text-center font-bold tabular-nums bg-hmi-50/40 text-hmi-800" x-text="kognitifKonv(r)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- SHEET 3: PSIKOMOTORIK — KEAKTIFAN PER 5 MATERI & SESI 1..10 (30%) --}}
                <div x-show="sheet === 'psikomotorik'" x-cloak class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-ink-600">
                            <strong>Psikomotorik (Keaktifan · 30%):</strong> Isi langsung jumlah keaktifan 5 materi di tab <strong>Total 5 Materi</strong>, atau catat rincian poin keaktifan sesi 1–10 per materi.
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['total' => 'Total 5 Materi', 'spi_sph' => 'M1: SPI/SPH', 'kmo' => 'M2: KMO', 'konstitusi' => 'M3: Konstitusi', 'ndp' => 'M4: NDP', 'mission' => 'M5: Mission HMI'] as $pk => $pLbl)
                                <button type="button" @click="psikoTab = '{{ $pk }}'"
                                        :class="psikoTab === '{{ $pk }}' ? 'fg-btn-primary fg-btn-sm' : 'fg-btn-secondary fg-btn-sm'">
                                    {{ $pLbl }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Sub-tab Total 5 Materi --}}
                    <div x-show="psikoTab === 'total'" class="overflow-x-auto border border-line-200 rounded-xl">
                        <table class="w-full border-collapse text-xs sm:text-[13px]">
                            <thead class="bg-canvas text-ink-700 border-b border-line-200">
                                <tr>
                                    <th class="px-2.5 py-2 text-center w-10 border-r border-line-200">No</th>
                                    <th class="px-3 py-2 text-left min-w-[170px] border-r border-line-200">Nama Peserta</th>
                                    @foreach($materiKeys as $mk => $mLabel)
                                        <th class="px-2 py-2 text-center w-22 border-r border-line-200">{{ $mLabel }}</th>
                                    @endforeach
                                    <th class="px-2.5 py-2 text-center w-20 border-r border-line-200 bg-hmi-50/70 text-hmi-900">Total</th>
                                    <th class="px-2.5 py-2 text-center w-24 bg-hmi-50/70 text-hmi-900">Konv. 30%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-200">
                                <template x-for="(r, idx) in rows" :key="'pst-' + r.id">
                                    <tr class="hover:bg-canvas/60">
                                        <td class="px-2.5 py-1.5 text-center tabular-nums border-r border-line-200 text-ink-500" x-text="idx + 1"></td>
                                        <td class="px-3 py-1.5 font-semibold text-ink-950 border-r border-line-200" x-text="r.nama"></td>
                                        <template x-for="mk in ['spi_sph','ndp','mission','konstitusi','kmo']" :key="'psc-' + r.id + '-' + mk">
                                            <td class="p-1 border-r border-line-200">
                                                <input type="number" step="0.5" min="0" max="100"
                                                       :aria-label="'Keaktifan ' + mk + ' ' + r.nama"
                                                       x-model.number="r.psiko_materi[mk]"
                                                       @input="adaPerubahan = true"
                                                       @wheel.prevent
                                                       :disabled="r.terkunci"
                                                       class="w-full min-h-9 px-2 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                            </td>
                                        </template>
                                        <td class="px-2.5 py-1.5 text-center font-bold tabular-nums border-r border-line-200 bg-hmi-50/40 text-ink-950" x-text="psikoTotal(r)"></td>
                                        <td class="px-2.5 py-1.5 text-center font-bold tabular-nums bg-hmi-50/40 text-hmi-800" x-text="psikoKonv(r)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Sub-tab Rincian Sesi 1..10 per Materi --}}
                    @foreach($materiKeys as $mk => $mLabel)
                        <div x-show="psikoTab === '{{ $mk }}'" x-cloak class="overflow-x-auto border border-line-200 rounded-xl">
                            <table class="w-full border-collapse text-xs sm:text-[13px]">
                                <thead class="bg-canvas text-ink-700 border-b border-line-200">
                                    <tr>
                                        <th class="px-2.5 py-2 text-center w-10 border-r border-line-200">No</th>
                                        <th class="px-3 py-2 text-left min-w-[160px] border-r border-line-200">Nama Peserta ({{ $mLabel }})</th>
                                        @for($si = 1; $si <= 10; $si++)
                                            <th class="px-1 py-2 text-center w-14 border-r border-line-200">{{ $si }}</th>
                                        @endfor
                                        <th class="px-2.5 py-2 text-center w-20 bg-hmi-50/70 text-hmi-900">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line-200">
                                    <template x-for="(r, idx) in rows" :key="'pss-{{ $mk }}-' + r.id">
                                        <tr class="hover:bg-canvas/60">
                                            <td class="px-2.5 py-1.5 text-center tabular-nums border-r border-line-200 text-ink-500" x-text="idx + 1"></td>
                                            <td class="px-3 py-1.5 font-semibold text-ink-950 border-r border-line-200" x-text="r.nama"></td>
                                            <template x-for="sIdx in [0,1,2,3,4,5,6,7,8,9]" :key="'pssi-{{ $mk }}-' + r.id + '-' + sIdx">
                                                <td class="p-1 border-r border-line-200">
                                                    <input type="number" step="1" min="0" max="20"
                                                           :aria-label="'Keaktifan {{ $mLabel }} sesi ' + (sIdx + 1) + ' ' + r.nama"
                                                           x-model.number="r.psiko_sesi['{{ $mk }}'][sIdx]"
                                                           @input="hitungSesiKeMateri(r, '{{ $mk }}')"
                                                           @wheel.prevent
                                                           :disabled="r.terkunci"
                                                           class="w-full min-h-8 px-1 py-1 text-center tabular-nums rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                                </td>
                                            </template>
                                            <td class="px-2.5 py-1.5 text-center font-bold tabular-nums bg-hmi-50/40 text-hmi-800" x-text="r.psiko_materi['{{ $mk }}']"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>

                {{-- SHEET 4: REKAP AKHIR, STATUS & PREDIKAT --}}
                <div x-show="sheet === 'rekap'" x-cloak class="space-y-2">
                    <p class="text-xs text-ink-600">
                        <strong>Rekap Akhir:</strong> Total otomatis dari konversi Afektif (50%) + Kognitif (20%) + Psikomotorik (30%). Batas lulus &ge; <strong>60</strong>.
                    </p>
                    <div class="overflow-x-auto border border-line-200 rounded-xl">
                        <table class="w-full border-collapse text-xs sm:text-[13px]">
                            <thead class="bg-canvas text-ink-700 border-b border-line-200">
                                <tr>
                                    <th rowspan="2" class="px-2.5 py-2 text-center w-10 border-r border-line-200">No</th>
                                    <th rowspan="2" class="px-3 py-2 text-left min-w-[160px] border-r border-line-200">Nama Peserta</th>
                                    <th colspan="2" class="px-2 py-1.5 text-center border-r border-b border-line-200">Afektif (50%)</th>
                                    <th colspan="2" class="px-2 py-1.5 text-center border-r border-b border-line-200">Kognitif (20%)</th>
                                    <th colspan="2" class="px-2 py-1.5 text-center border-r border-b border-line-200">Psikomotorik (30%)</th>
                                    <th rowspan="2" class="px-2.5 py-2 text-center w-22 border-r border-line-200 bg-hmi-50/70 text-hmi-900">Nilai Total</th>
                                    <th rowspan="2" class="px-2.5 py-2 text-center w-26 border-r border-line-200">Status</th>
                                    <th rowspan="2" class="px-2.5 py-2 text-center w-24 border-r border-line-200">Predikat</th>
                                    <th rowspan="2" class="px-2.5 py-2 text-left min-w-[180px]">Catatan / Rekomendasi</th>
                                </tr>
                                <tr class="bg-canvas/70 text-xs text-ink-600">
                                    <th class="px-2 py-1 text-center border-r border-line-200">Total</th>
                                    <th class="px-2 py-1 text-center border-r border-line-200">Konv.</th>
                                    <th class="px-2 py-1 text-center border-r border-line-200">Total</th>
                                    <th class="px-2 py-1 text-center border-r border-line-200">Konv.</th>
                                    <th class="px-2 py-1 text-center border-r border-line-200">Total</th>
                                    <th class="px-2 py-1 text-center border-r border-line-200">Konv.</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-200">
                                <template x-for="(r, idx) in rows" :key="'rk-' + r.id">
                                    <tr class="hover:bg-canvas/60">
                                        <td class="px-2.5 py-2 text-center tabular-nums border-r border-line-200 text-ink-500" x-text="idx + 1"></td>
                                        <td class="px-3 py-2 border-r border-line-200">
                                            <div class="font-semibold text-ink-950" x-text="r.nama"></div>
                                            <div class="text-xs text-ink-500 truncate max-w-[170px]" x-text="r.prodi + ' · ' + r.fak_univ"></div>
                                        </td>
                                        <td class="px-2 py-2 text-center tabular-nums border-r border-line-200" x-text="afektifJumlah(r)"></td>
                                        <td class="px-2 py-2 text-center tabular-nums font-medium border-r border-line-200" x-text="afektifKonv(r)"></td>
                                        <td class="px-2 py-2 text-center tabular-nums border-r border-line-200" x-text="kognitifTotal(r)"></td>
                                        <td class="px-2 py-2 text-center tabular-nums font-medium border-r border-line-200" x-text="kognitifKonv(r)"></td>
                                        <td class="px-2 py-2 text-center tabular-nums border-r border-line-200" x-text="psikoTotal(r)"></td>
                                        <td class="px-2 py-2 text-center tabular-nums font-medium border-r border-line-200" x-text="psikoKonv(r)"></td>
                                        <td class="px-2.5 py-2 text-center font-bold tabular-nums border-r border-line-200 bg-hmi-50/40 text-ink-950" x-text="nilaiTotal(r).toFixed(2)"></td>
                                        <td class="px-2.5 py-2 text-center border-r border-line-200">
                                            <span class="fg-status" :class="nilaiTotal(r) >= 60 ? 'berhasil' : 'bahaya'" x-text="nilaiTotal(r) >= 60 ? 'LULUS' : 'BELUM LULUS'"></span>
                                        </td>
                                        <td class="px-2.5 py-2 text-center font-semibold border-r border-line-200 text-ink-800" x-text="predikat(nilaiTotal(r))"></td>
                                        <td class="p-1">
                                            <input type="text"
                                                   :aria-label="'Catatan rekomendasi ' + r.nama"
                                                   x-model="r.rekomendasi"
                                                   @input="adaPerubahan = true"
                                                   :disabled="r.terkunci"
                                                   placeholder="Catatan singkat..."
                                                   class="w-full min-h-9 px-2 py-1 text-xs rounded-lg border border-line-300 bg-white focus:border-hmi-700 focus:outline-none disabled:bg-canvas">
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                @if(! $terkunciSemua)
                    <div class="mt-4 pt-3 border-t border-line-200 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs text-ink-600" x-text="adaPerubahan ? 'Ada perubahan nilai yang belum disimpan.' : 'Semua perhitungan live otomatis mengikuti rumus resmi LK I.'"></span>
                        <button type="submit" class="fg-btn-primary">Simpan Semua Nilai Spreadsheet</button>
                    </div>
                @endif
            </form>
        </div>
    @endif
@endsection
