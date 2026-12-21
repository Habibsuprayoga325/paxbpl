@extends('layouts.app')

@section('judul', 'Pengajuan & Pelaksanaan LK I')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Pengajuan &amp; Pelaksanaan LK I</h1>
        <p class="text-sm text-ink-600 mt-0.5">{{ auth()->user()->komisariat?->nama }} &middot; Alur resmi 7 tahap dari pengajuan awal hingga laporan pelaksanaan.</p>
    </div>

    {{-- Tab Navigasi --}}
    <div class="flex gap-2 mb-6 border-b border-line-200 pb-3">
        <a href="{{ route('lk1.index', ['tab' => 'pengajuan']) }}"
           class="px-3.5 py-2 rounded-md text-sm font-semibold {{ $tab === 'pengajuan' ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
            Pengajuan Aktif
        </a>
        <a href="{{ route('lk1.index', ['tab' => 'arsip']) }}"
           class="px-3.5 py-2 rounded-md text-sm font-semibold {{ $tab === 'arsip' ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
            Dokumen &amp; Arsip LK I ({{ $pengajuanList->count() }})
        </a>
    </div>

    @if($tab === 'pengajuan')
        @if(! $aktif)
            {{-- Belum ada pengajuan berjalan: Form C1a (3 Dokumen) --}}
            <div class="bg-white border border-line-200 rounded-lg p-6 max-w-2xl">
                <h2 class="text-base font-bold text-ink-950">Ajukan Latihan Kader I (LK I) Baru</h2>
                <p class="text-xs text-ink-600 mt-1">Unggah 3 dokumen persyaratan dalam format PDF asli (maksimal 5 MB per berkas) untuk ditinjau Admin PA.</p>

                <form method="POST" action="{{ route('lk1.ajuan') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">1. Surat Pengajuan LK I (PDF) *</label>
                        <input name="surat_pengajuan" type="file" accept="application/pdf,.pdf" required class="w-full text-xs text-ink-700 border border-line-300 rounded-md p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">2. Proposal Kegiatan LK I (PDF) *</label>
                        <input name="proposal_lk1" type="file" accept="application/pdf,.pdf" required class="w-full text-xs text-ink-700 border border-line-300 rounded-md p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">3. SK / Susunan Panitia (PDF) *</label>
                        <input name="susunan_panitia" type="file" accept="application/pdf,.pdf" required class="w-full text-xs text-ink-700 border border-line-300 rounded-md p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Catatan Tambahan (Opsional)</label>
                        <textarea name="catatan_ajuan" rows="2" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                        Kirim Pengajuan LK I
                    </button>
                </form>
            </div>
        @else
            {{-- Indikator 7 Tahap --}}
            @php
                $tahapList = [
                    1 => 'Ajuan Awal',
                    2 => 'Rakor I',
                    3 => 'Pendukung Rakor II',
                    4 => 'Rakor II',
                    5 => 'SK BPL',
                    6 => 'Pelaksanaan',
                    7 => 'Laporan Akhir',
                ];
                $tahapNow = $aktif->nomorTahap();
            @endphp
            <div class="bg-white border border-line-200 rounded-lg p-5 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-line-200">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-ink-500">Status Pengajuan Berjalan</div>
                        <div class="mt-1 text-base font-bold text-ink-950">{{ $aktif->labelStatus() }}</div>
                    </div>
                    @if($aktif->tanggal_mulai)
                        <div class="text-xs text-ink-600 font-mono">
                            LK I: {{ $aktif->tanggal_mulai->format('d/m/Y') }} – {{ $aktif->tanggal_selesai?->format('d/m/Y') }} ({{ $aktif->tempat }})
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-7 gap-2 mt-4">
                    @foreach($tahapList as $no => $lbl)
                        <div class="p-2.5 rounded border text-xs
                            {{ $no < $tahapNow ? 'bg-hmi-100 border-hmi-200 text-hmi-900 font-semibold' : ($no === $tahapNow ? 'bg-hmi-700 border-hmi-800 text-white font-bold' : 'bg-canvas border-line-200 text-ink-500') }}">
                            <div class="font-mono text-[10px]">Tahap {{ $no }}</div>
                            <div class="truncate mt-0.5">{{ $lbl }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Form Sesuai Status Saat Ini --}}
            <div class="grid lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 space-y-5">
                    @if($aktif->status === 'revisi_ajuan')
                        <div class="bg-white border border-gold-200 rounded-lg p-6">
                            <h2 class="text-base font-bold text-ink-950">Kirim Ulang Perbaikan Pengajuan Awal (3 Dokumen)</h2>
                            <form method="POST" action="{{ route('lk1.ajuan') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                                @csrf
                                <input type="hidden" name="pengajuan_id" value="{{ $aktif->id }}">
                                <div><label class="block text-xs font-semibold mb-1">1. Surat Pengajuan LK I (PDF) *</label><input name="surat_pengajuan" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <div><label class="block text-xs font-semibold mb-1">2. Proposal LK I (PDF) *</label><input name="proposal_lk1" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <div><label class="block text-xs font-semibold mb-1">3. Susunan Panitia (PDF) *</label><input name="susunan_panitia" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 text-white text-sm font-semibold cursor-pointer">Kirim Ulang Ajuan</button>
                            </form>
                        </div>

                    @elseif(in_array($aktif->status, ['isi_rakor1', 'revisi_rakor1', 'isi_rakor2', 'revisi_rakor2'], true))
                        @php
                            $rkKe = str_contains($aktif->status, 'rakor1') ? 1 : 2;
                            $revisi = str_starts_with($aktif->status, 'revisi_');
                        @endphp
                        <div class="bg-white border border-line-200 rounded-lg p-6">
                            <h2 class="text-base font-bold text-ink-950">{{ $revisi ? "Isi Jadwal Pengganti / Perbaikan Rakor {$rkKe}" : "Isi Rencana Rapat Koordinasi {$rkKe}" }}</h2>
                            <form method="POST" action="{{ route('lk1.rakor.rencana', [$aktif, $rkKe]) }}" class="mt-4 space-y-3.5">
                                @csrf
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div><label class="block text-xs font-semibold mb-1">Tanggal Rakor *</label><input name="tanggal" type="date" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                    <div><label class="block text-xs font-semibold mb-1">Waktu (WIB) *</label><input name="waktu" type="text" required placeholder="14:00 WIB" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                </div>
                                <div><label class="block text-xs font-semibold mb-1">Tempat / Tautan *</label><input name="tempat" type="text" required placeholder="Sekretariat Cabang / Google Meet" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                @if($revisi)
                                    <div><label class="block text-xs font-semibold mb-1">Alasan Jadwal Pengganti *</label><textarea name="alasan_pengganti" rows="2" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea></div>
                                @endif
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 text-white text-sm font-semibold cursor-pointer">Kirim Rencana Rakor {{ $rkKe }}</button>
                            </form>
                        </div>

                    @elseif(in_array($aktif->status, ['rakor1_disetujui', 'revisi_hasil_rakor1', 'rakor2_disetujui', 'revisi_hasil_rakor2'], true))
                        @php
                            $rkKe = str_contains($aktif->status, 'rakor1') ? 1 : 2;
                        @endphp
                        <div class="bg-white border border-line-200 rounded-lg p-6 space-y-5" x-data="{ hasil: 'terlaksana' }">
                            <h2 class="text-base font-bold text-ink-950">Laporkan Pelaksanaan Rakor {{ $rkKe }}</h2>

                            <div class="flex gap-2">
                                <button type="button" @click="hasil = 'terlaksana'" :class="hasil === 'terlaksana' ? 'bg-hmi-700 text-white' : 'bg-canvas border border-line-300 text-ink-700'" class="px-3.5 py-1.5 rounded-md text-xs font-semibold cursor-pointer">Rakor Terlaksana</button>
                                <button type="button" @click="hasil = 'tidak_terlaksana'" :class="hasil === 'tidak_terlaksana' ? 'bg-danger-600 text-white' : 'bg-canvas border border-line-300 text-ink-700'" class="px-3.5 py-1.5 rounded-md text-xs font-semibold cursor-pointer">Tidak Terlaksana</button>
                            </div>

                            <form x-show="hasil === 'terlaksana'" method="POST" action="{{ route('lk1.rakor.lapor', [$aktif, $rkKe]) }}" enctype="multipart/form-data" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="hasil" value="terlaksana">
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Upload 1 Dokumen Hasil Rakor {{ $rkKe }} (PDF) *</label>
                                    <input name="dokumen_hasil" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2">
                                </div>
                                @if($rkKe === 1)
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div><label class="block text-xs font-semibold mb-1">Tanggal Mulai LK I *</label><input name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai', $aktif->tanggal_mulai?->format('Y-m-d')) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                        <div><label class="block text-xs font-semibold mb-1">Tanggal Selesai LK I *</label><input name="tanggal_selesai" type="date" required value="{{ old('tanggal_selesai', $aktif->tanggal_selesai?->format('Y-m-d')) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                    </div>
                                    <div><label class="block text-xs font-semibold mb-1">Tempat Pelaksanaan LK I *</label><input name="tempat" type="text" required value="{{ old('tempat', $aktif->tempat) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                                @endif
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 text-white text-sm font-semibold cursor-pointer">Kirim Hasil Rakor {{ $rkKe }}</button>
                            </form>

                            <form x-show="hasil === 'tidak_terlaksana'" x-cloak method="POST" action="{{ route('lk1.rakor.lapor', [$aktif, $rkKe]) }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="hasil" value="tidak_terlaksana">
                                <div><label class="block text-xs font-semibold mb-1">Alasan Tidak Terlaksana *</label><textarea name="alasan_tidak_terlaksana" rows="3" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea></div>
                                <button type="submit" class="px-4 py-2 rounded-md bg-danger-600 text-white text-sm font-semibold cursor-pointer">Laporkan Tidak Terlaksana</button>
                            </form>
                        </div>

                    @elseif(in_array($aktif->status, ['isi_pendukung_rakor2', 'revisi_pendukung_rakor2'], true))
                        <div class="bg-white border border-line-200 rounded-lg p-6">
                            <h2 class="text-base font-bold text-ink-950">Data Pendukung Rakor II (Fiksasi Peserta + 4 Dokumen)</h2>
                            <p class="text-xs text-ink-600 mt-1">Pendaftaran peserta LK I publik telah otomatis dibuka. Verifikasi pendaftar di menu <a href="{{ route('pendaftar-lk1.index') }}" class="text-hmi-700 font-semibold underline">Pendaftar LK I</a>.</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('workspace.index', ['baru' => 1, 'baru_jenis' => 'pemberitahuan', 'data_tipe' => 'pengajuan_lk1', 'data_id' => $aktif->id]) }}"
                                   class="px-3 py-1.5 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-800 text-xs font-semibold hover:bg-hmi-100">
                                    Buat Surat Pemberitahuan LK I di Workspace &rarr;
                                </a>
                                <a href="{{ route('workspace.index', ['baru' => 1, 'baru_jenis' => 'permohonan', 'data_tipe' => 'pengajuan_lk1', 'data_id' => $aktif->id]) }}"
                                   class="px-3 py-1.5 rounded-md bg-hmi-50 border border-hmi-200 text-hmi-800 text-xs font-semibold hover:bg-hmi-100">
                                    Buat Surat Permohonan MoT / Screener di Workspace &rarr;
                                </a>
                            </div>
                            <form method="POST" action="{{ route('lk1.pendukung-rakor2', $aktif) }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                                @csrf
                                <div><label class="block text-xs font-semibold mb-1">Fiksasi Total Kepesertaan LK I *</label><input name="fiksasi_peserta" type="number" min="1" required value="{{ old('fiksasi_peserta', $aktif->data['fiksasi_peserta'] ?? '') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono"></div>
                                <div><label class="block text-xs font-semibold mb-1">1. Surat Pemberitahuan Pelaksanaan LK I ke Bidang PA (PDF) *</label><input name="surat_pemberitahuan_pa" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <div><label class="block text-xs font-semibold mb-1">2. Konsep LK I (PDF) *</label><input name="konsep_lk1" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <div><label class="block text-xs font-semibold mb-1">3. Surat Permohonan Master of Training / MoT (PDF) *</label><input name="surat_permohonan_mot" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <div><label class="block text-xs font-semibold mb-1">4. Surat Permohonan Screener (PDF) *</label><input name="surat_permohonan_screener" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 text-white text-sm font-semibold cursor-pointer">Kirim Data Pendukung Rakor II</button>
                            </form>
                        </div>

                    @elseif(in_array($aktif->status, ['berjalan', 'tinjau_laporan', 'revisi_laporan'], true))
                        @php
                            $jmlPeserta = $aktif->penilaian->count();
                            $namaKoordMot = $aktif->skMot()?->anggota['koordinator_nama'] ?? 'Koordinator MoT';
                            $sudahKunci = $aktif->penilaian_dikunci_at !== null;
                            $sudahSkLulus = $aktif->sk_kelulusan_berkas_id !== null;
                            $sertifikatLengkap = $aktif->semuaPesertaLulusBersertifikat();
                        @endphp

                        {{-- Checklist Kesiapan Penyelesaian LK I (tampil di tahap 6 & 7 termasuk saat laporan ditinjau Admin PA) --}}
                        <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700">Checklist Syarat Penyelesaian LK I</h2>
                                <span class="text-[11px] font-mono text-ink-500">MoT: {{ $namaKoordMot }}</span>
                            </div>
                            <div class="divide-y divide-line-200 text-xs">
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-ink-700">1. Peserta LK I terverifikasi (Komisariat)</span>
                                    @if($jmlPeserta > 0)
                                        <span class="font-mono font-semibold text-hmi-700">{{ $jmlPeserta }} peserta</span>
                                    @else
                                        <a href="{{ route('pendaftar-lk1.index') }}" class="font-semibold text-danger-600 underline">0 peserta — Tambah di Pendaftar LK I &rarr;</a>
                                    @endif
                                </div>
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-ink-700">2. Penilaian &amp; kunci kelulusan (Koordinator MoT)</span>
                                    <span class="font-semibold {{ $sudahKunci ? 'text-hmi-700' : 'text-gold-700' }}">{{ $sudahKunci ? 'Sudah dikunci' : 'Belum dikunci' }}</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-ink-700">3. SK Kelulusan LK I PDF (Koordinator MoT)</span>
                                    <span class="font-semibold {{ $sudahSkLulus ? 'text-hmi-700' : 'text-danger-600' }}">{{ $sudahSkLulus ? 'Sudah diunggah' : 'Belum diunggah' }}</span>
                                </div>
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-ink-700">4. Sertifikat LK I seluruh peserta lulus (Komisariat)</span>
                                    <span class="font-semibold {{ $sertifikatLengkap ? 'text-hmi-700' : 'text-danger-600' }}">
                                        {{ $sertifikatLengkap ? 'Lengkap' : ($menungguSertifikat->count() > 0 ? $menungguSertifikat->count().' menunggu unggah' : 'Menunggu kunci MoT') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Upload Sertifikat LK I peserta lulus (M3) — tetap tersedia saat status tinjau_laporan --}}
                        @if($menungguSertifikat->isNotEmpty())
                            <div class="bg-white border border-gold-200 rounded-lg p-5">
                                <h2 class="text-sm font-bold text-ink-950 uppercase tracking-wider">Unggah Sertifikat LK I Peserta Lulus ({{ $menungguSertifikat->count() }})</h2>
                                <p class="text-xs text-ink-600 mt-1">Syarat persetujuan Laporan Akhir: seluruh peserta lulus yang masih berstatus SK Kelulusan wajib diperbarui menjadi Sertifikat LK I resmi.</p>
                                <div class="mt-3 divide-y divide-line-200">
                                    @foreach($menungguSertifikat as $s)
                                        <form method="POST" action="{{ route('lk1.sertifikat-peserta', $s) }}" enctype="multipart/form-data" class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            @csrf
                                            <div class="text-sm font-semibold text-ink-950">{{ $s->kader?->nama }}</div>
                                            <div class="flex items-center gap-2">
                                                <input name="berkas" type="file" accept="application/pdf,.pdf" required class="text-xs text-ink-600 max-w-[200px]">
                                                <button type="submit" class="px-3 py-1.5 rounded bg-hmi-700 text-white text-xs font-semibold cursor-pointer shrink-0">Unggah PDF</button>
                                            </div>
                                        </form>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($aktif->status === 'tinjau_laporan')
                            <div class="bg-white border border-line-200 rounded-lg p-5 text-sm text-ink-700 space-y-1.5">
                                <div class="font-bold text-ink-950">Laporan Pelaksanaan Sedang Ditinjau Admin PA</div>
                                <p class="text-xs text-ink-600">
                                    Pastikan seluruh 4 poin pada checklist di atas sudah berstatus selesai/lengkap agar Admin PA dapat langsung menyetujui laporan tanpa perlu revisi.
                                </p>
                            </div>
                        @else
                            {{-- Laporan Pelaksanaan LK I (C5b) --}}
                            <div class="bg-white border border-line-200 rounded-lg p-6"
                                 x-data="{
                                    catatan: @js(old('catatan_pelaksanaan', $aktif->data['laporan']['catatan_pelaksanaan'] ?? '')),
                                    kendala: @js(old('kendala', $aktif->data['laporan']['kendala'] ?? '')),
                                    saran: @js(old('saran', $aktif->data['laporan']['saran'] ?? '')),
                                    hitungKata(s) { const t = (s || '').trim(); return t ? t.split(/\s+/).length : 0; }
                                 }">
                                <h2 class="text-base font-bold text-ink-950">Kirim Laporan Pelaksanaan LK I</h2>
                                <p class="text-xs text-ink-600 mt-1">Isi ringkasan pelaksanaan, kendala, dan saran (panduan Flowchart: 100–200 kata per bagian) serta unggah dokumen laporan PDF.</p>
                                <form method="POST" action="{{ route('lk1.laporan', $aktif) }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                                    @csrf
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-xs font-semibold">Catatan Pelaksanaan *</label>
                                            <span class="font-mono text-[11px]" :class="hitungKata(catatan) >= 100 && hitungKata(catatan) <= 200 ? 'text-hmi-700 font-semibold' : 'text-ink-500'" x-text="hitungKata(catatan) + ' kata (panduan 100–200)'"></span>
                                        </div>
                                        <textarea name="catatan_pelaksanaan" rows="4" required x-model="catatan" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-xs font-semibold">Kendala *</label>
                                            <span class="font-mono text-[11px]" :class="hitungKata(kendala) >= 100 && hitungKata(kendala) <= 200 ? 'text-hmi-700 font-semibold' : 'text-ink-500'" x-text="hitungKata(kendala) + ' kata (panduan 100–200)'"></span>
                                        </div>
                                        <textarea name="kendala" rows="3" required x-model="kendala" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-xs font-semibold">Saran &amp; Rekomendasi *</label>
                                            <span class="font-mono text-[11px]" :class="hitungKata(saran) >= 100 && hitungKata(saran) <= 200 ? 'text-hmi-700 font-semibold' : 'text-ink-500'" x-text="hitungKata(saran) + ' kata (panduan 100–200)'"></span>
                                        </div>
                                        <textarea name="saran" rows="3" required x-model="saran" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                                    </div>
                                    <div><label class="block text-xs font-semibold mb-1">Dokumen Laporan Pelaksanaan (PDF) *</label><input name="dokumen_laporan" type="file" accept="application/pdf,.pdf" required class="w-full text-xs border border-line-300 rounded-md p-2"></div>
                                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 text-white text-sm font-semibold cursor-pointer">Kirim Laporan Akhir ke Admin PA</button>
                                </form>
                            </div>
                        @endif

                    @else
                        <div class="bg-white border border-line-200 rounded-lg p-6 text-sm text-ink-600">
                            Pengajuan Anda sedang dalam proses verifikasi oleh <strong>{{ $aktif->status === 'menunggu_sk' ? 'Admin BPL' : 'Admin PA' }}</strong>. Notifikasi otomatis akan masuk begitu ada keputusan.
                        </div>
                    @endif
                </div>

                {{-- Riwayat Tahap di Kolom Kanan --}}
                <div class="lg:col-span-5 bg-white border border-line-200 rounded-lg p-5 h-fit">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-ink-700 mb-3">Riwayat Proses Pengajuan</h3>
                    <div class="divide-y divide-line-200 text-xs">
                        @foreach($aktif->riwayat as $r)
                            <div class="py-2.5">
                                <div class="font-semibold text-ink-950">{{ $r->aksi }}</div>
                                @if($r->keterangan)
                                    <div class="text-ink-600 mt-0.5">{{ $r->keterangan }}</div>
                                @endif
                                <div class="text-ink-500 font-mono text-[11px] mt-1">
                                    {{ $r->created_at?->format('d/m/Y H:i') }} WIB &middot; {{ $r->oleh?->nama ?? 'Sistem' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    @else
        {{-- TAB DOKUMEN & ARSIP LK I --}}
        <div class="space-y-4">
            @forelse($pengajuanList as $p)
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-line-200">
                        <div>
                            <div class="font-bold text-ink-950">Pengajuan LK I #{{ $p->id }} — {{ $p->komisariat?->nama }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">
                                Status: <strong>{{ $p->labelStatus() }}</strong>
                                @if($p->tanggal_mulai) &middot; {{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }} @endif
                            </div>
                        </div>
                        <span class="font-mono text-xs text-ink-500">Dibuat {{ $p->created_at?->format('d/m/Y') }}</span>
                    </div>

                    @if($p->sk->isNotEmpty())
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-hmi-800 mb-2">SK Resmi dari BPL (PDF &amp; Word)</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($p->sk as $sk)
                                    @if($sk->pdfBerkas)
                                        <a href="{{ route('berkas.dokumen', [$sk->pdfBerkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-900 text-xs font-semibold">
                                            Unduh {{ $sk->labelJenis() }} (PDF)
                                        </a>
                                    @endif
                                    @if($sk->docxBerkas)
                                        <a href="{{ route('berkas.dokumen', [$sk->docxBerkas, 'unduh' => 1]) }}" class="px-3 py-1.5 rounded border border-line-300 bg-canvas text-ink-800 text-xs font-semibold">
                                            Unduh {{ $sk->labelJenis() }} (Word)
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-ink-500 mb-2">Dokumen Tahapan &amp; Kelulusan</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($p->dokumenTahap as $dok)
                                @if($dok->berkas)
                                    <a href="{{ route('berkas.dokumen', [$dok->berkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-line-200 bg-canvas hover:bg-hmi-50 text-xs font-medium text-ink-800">
                                        T{{ $dok->tahap }}: {{ $dok->labelJenis() }}
                                    </a>
                                @endif
                            @endforeach
                            @if($p->skKelulusanBerkas)
                                <a href="{{ route('berkas.dokumen', [$p->skKelulusanBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-50 text-xs font-semibold text-hmi-800">
                                    Unduh SK Kelulusan LK I
                                </a>
                            @endif
                            @if($p->beritaAcaraBerkas)
                                <a href="{{ route('berkas.dokumen', [$p->beritaAcaraBerkas, 'unduh' => 1]) }}" class="px-2.5 py-1 rounded border border-gold-200 bg-gold-50 text-xs font-semibold text-gold-700">
                                    Unduh Berita Acara LK I (PDF)
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
                    Belum ada riwayat pengajuan LK I.
                </div>
            @endforelse
        </div>
    @endif
@endsection
