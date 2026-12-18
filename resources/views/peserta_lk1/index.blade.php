@extends('layouts.app')

@section('judul', 'Peserta & Penilaian LK I (MoT)')

@section('konten')
    <div class="mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Peserta &amp; Penilaian LK I</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                {{ $pengajuan->komisariat?->nama }} &middot; Peran Anda:
                <strong class="text-hmi-800">{{ $peranMot === 'koordinator' ? 'Koordinator MoT' : 'Anggota MoT' }}</strong>
                &middot; Rumus: Afektif 50% + Kognitif (rata-rata Tugas, Tes, Hafalan) 20% + Psikomotorik 30% (Lulus &ge; 60).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($daftarPengajuan->count() > 1)
                <form method="GET" action="{{ route('peserta-lk1.index') }}" class="flex items-center">
                    <select name="pengajuan_id" onchange="this.form.submit()" class="rounded-md border border-line-300 bg-white px-3 py-2 text-xs font-semibold text-ink-800">
                        @foreach($daftarPengajuan as $dp)
                            <option value="{{ $dp->id }}" @selected($dp->id === $pengajuan->id)>
                                LK I: {{ $dp->komisariat?->namaSingkat() }} ({{ $dp->tanggal_mulai?->format('d/m/Y') ?? '#' . $dp->id }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('peserta-lk1.ekspor', $pengajuan) }}"
               class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold">
                Unduh Data Peserta (.xlsx)
            </a>
            @if($peranMot === 'koordinator' && ! $pengajuan->penilaian_dikunci_at && $penilaianList->isNotEmpty())
                <form method="POST" action="{{ route('peserta-lk1.kunci', $pengajuan) }}"
                      data-konfirmasi="Kunci penilaian LK I sekarang? Nilai tidak bisa diubah lagi dan peserta yang lulus (>= 60) otomatis menjadi kader baru beserta akun login."
                      data-konfirmasi-judul="Kunci Penilaian & Tetapkan Kelulusan"
                      data-konfirmasi-tombol="Ya, Kunci Penilaian"
                      data-konfirmasi-jenis="utama">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                        Kunci Penilaian &amp; Tetapkan Kelulusan
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Ringkasan 3 Langkah Kerja MoT --}}
    <div class="grid sm:grid-cols-3 gap-3 mb-5">
        <div class="bg-white border border-line-200 rounded-lg p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Langkah 1 &middot; Peserta Terverifikasi</div>
            <div class="mt-1 font-mono tabular-nums text-lg font-bold {{ $penilaianList->isNotEmpty() ? 'text-hmi-700' : 'text-danger-600' }}">
                {{ $penilaianList->count() }} orang
            </div>
        </div>
        <div class="bg-white border border-line-200 rounded-lg p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Langkah 2 &middot; Kunci Kelulusan</div>
            <div class="mt-1 text-sm font-bold {{ $pengajuan->penilaian_dikunci_at ? 'text-hmi-700' : 'text-gold-700' }}">
                {{ $pengajuan->penilaian_dikunci_at ? 'Sudah dikunci' : 'Menunggu penilaian & kunci Koordinator' }}
            </div>
        </div>
        <div class="bg-white border border-line-200 rounded-lg p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500">Langkah 3 &middot; SK Kelulusan (PDF)</div>
            <div class="mt-1 text-sm font-bold {{ $pengajuan->skKelulusanBerkas ? 'text-hmi-700' : 'text-ink-600' }}">
                {{ $pengajuan->skKelulusanBerkas ? 'Sudah diunggah' : 'Aktif setelah penilaian dikunci' }}
            </div>
        </div>
    </div>

    {{-- Banner Akun Kader Baru hasil kelulusan LK I --}}
    @if(session('akun_lulus_lk1') && count(session('akun_lulus_lk1')) > 0)
        <div class="mb-5 bg-gold-50 border border-gold-200 rounded-lg p-5">
            <h2 class="text-sm font-bold text-gold-700 uppercase tracking-wider">Akun Kader Baru Dibuat Otomatis (Catat Sekali Ini)</h2>
            <div class="mt-3 overflow-x-auto bg-white border border-line-200 rounded-md">
                <table class="w-full text-xs text-left">
                    <thead class="bg-canvas border-b border-line-200"><tr><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Username</th><th class="px-3 py-2">Sandi Sementara</th></tr></thead>
                    <tbody class="divide-y divide-line-200">
                        @foreach(session('akun_lulus_lk1') as $ak)
                            <tr><td class="px-3 py-2 font-semibold">{{ $ak['nama'] }}</td><td class="px-3 py-2 font-mono">{{ $ak['username'] }}</td><td class="px-3 py-2 font-mono font-bold text-hmi-800">{{ $ak['sandi'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Panel Upload SK Kelulusan Wajib (Koordinator MoT setelah penilaian dikunci) --}}
    @if($pengajuan->penilaian_dikunci_at)
        <div class="mb-5 bg-white border border-hmi-200 rounded-lg p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-hmi-700">Penilaian Sudah Dikunci ({{ $pengajuan->penilaian_dikunci_at->format('d/m/Y H:i') }} WIB)</div>
                <p class="text-xs text-ink-600 mt-1">
                    @if($pengajuan->skKelulusanBerkas)
                        SK Kelulusan LK I sudah diunggah dan tersedia di profil peserta lulus serta Arsip Dokumen Admin PA.
                    @else
                        Langkah wajib Koordinator MoT: unggah PDF <strong>SK Kelulusan LK I</strong> agar Komisariat &amp; Admin PA dapat menyelesaikan laporan akhir.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($pengajuan->skKelulusanBerkas)
                    <a href="{{ route('berkas.dokumen', [$pengajuan->skKelulusanBerkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-900 text-xs font-semibold">Unduh SK Kelulusan</a>
                @endif
                @if($peranMot === 'koordinator')
                    <form method="POST" action="{{ route('peserta-lk1.sk-kelulusan', $pengajuan) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                        @csrf
                        <input name="sk_kelulusan" type="file" accept="application/pdf,.pdf" required class="text-xs text-ink-600 max-w-[200px]">
                        <button type="submit" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                            {{ $pengajuan->skKelulusanBerkas ? 'Ganti SK Kelulusan' : 'Unggah SK Kelulusan' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- Daftar Penilaian Peserta --}}
    <div class="space-y-4">
        @forelse($penilaianList as $p)
            @php($n = $p->nilai ?? [])
            @php($k = $p->kualitatif ?? [])
            @php($terkunci = $p->dikunci_at !== null || $pengajuan->penilaian_dikunci_at !== null)
            <div class="bg-white border border-line-200 rounded-lg p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-line-200">
                    <div>
                        <div class="font-bold text-ink-950">{{ $p->kader?->nama ?? $p->pendaftar?->nama ?? '-' }}</div>
                        <div class="text-xs text-ink-500 font-mono">
                            NIM: {{ $p->kader?->nim ?? $p->pendaftar?->nim ?? '-' }} &middot; {{ $p->pendaftar?->kampus ?? $p->kader?->kampus ?? '-' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-sm font-bold text-ink-950">Total: {{ number_format((float) $p->total_nilai, 2) }}</span>
                        <span class="px-2 py-0.5 rounded border text-xs font-semibold {{ $p->lulus ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-danger-50 border-danger-200 text-danger-700' }}">
                            {{ $p->lulus ? 'LULUS' : 'BELUM LULUS' }}
                        </span>
                    </div>
                </div>

                <form method="POST" action="{{ route('peserta-lk1.nilai', $p) }}" class="mt-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                        @foreach(['afektif' => 'Afektif (50%)', 'tugas' => 'Tugas', 'tes' => 'Tes', 'hafalan' => 'Hafalan', 'psikomotorik' => 'Psikomotorik (30%)'] as $field => $lbl)
                            <div>
                                <label class="block text-[11px] font-semibold text-ink-700 mb-1">{{ $lbl }}</label>
                                <input name="{{ $field }}" type="number" step="0.5" min="0" max="100" required
                                       value="{{ $n[$field] ?? 0 }}" @disabled($terkunci)
                                       class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-sm font-mono disabled:bg-canvas">
                            </div>
                        @endforeach
                    </div>

                    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-ink-700 mb-1">Kualitatif Afektif</label>
                            <input name="kual_afektif" type="text" value="{{ $k['afektif'] ?? '' }}" @disabled($terkunci) class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-ink-700 mb-1">Kualitatif Kognitif</label>
                            <input name="kual_kognitif" type="text" value="{{ $k['kognitif'] ?? '' }}" @disabled($terkunci) class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-ink-700 mb-1">Kualitatif Psikomotorik</label>
                            <input name="kual_psikomotorik" type="text" value="{{ $k['psikomotorik'] ?? '' }}" @disabled($terkunci) class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-ink-700 mb-1">Kesimpulan &amp; Rekomendasi</label>
                            <input name="kual_rekomendasi" type="text" value="{{ $k['rekomendasi'] ?? '' }}" @disabled($terkunci) class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                        </div>
                    </div>

                    @if(! $terkunci)
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                Simpan Nilai
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @empty
            <div class="bg-white border border-gold-200 rounded-lg p-8 text-center space-y-2">
                <div class="text-sm font-bold text-ink-950">Belum ada peserta terverifikasi dari {{ $pengajuan->komisariat?->nama }} untuk LK I ini.</div>
                <p class="text-xs text-ink-600 max-w-xl mx-auto leading-relaxed">
                    Tombol <strong>Kunci Penilaian &amp; Tetapkan Kelulusan</strong> serta form <strong>Unggah SK Kelulusan LK I</strong> otomatis muncul begitu minimal 1 peserta diverifikasi oleh Admin Komisariat di menu <strong>Pendaftar LK I</strong> (lewat pendaftaran publik maupun tombol <strong>+ Tambah Pendaftar Manual</strong>).
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pengaman Flowchart C5: peringatan pop-up jika keluar halaman sebelum menyimpan perubahan nilai --}}
    <script>
        (function () {
            let adaPerubahan = false;
            document.querySelectorAll('form[action*="/peserta-lk1/nilai/"]').forEach((form) => {
                form.addEventListener('input', () => { adaPerubahan = true; });
                form.addEventListener('submit', () => { adaPerubahan = false; });
            });
            window.addEventListener('beforeunload', (e) => {
                if (!adaPerubahan) return;
                e.preventDefault();
                e.returnValue = '';
            });
        })();
    </script>
@endsection
