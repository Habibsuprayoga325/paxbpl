@extends('layouts.app')

@section('judul', 'Tugas Verifikasi')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Tugas Menunggu Verifikasi</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                Seluruh keputusan verifikasi {{ \App\Models\User::labelPeran($peran) }} dikelompokkan berdasarkan alur kerja.
            </p>
        </div>
        <span class="px-3 py-1.5 rounded border border-line-200 bg-white font-mono text-xs font-semibold text-ink-800">
            Total menunggu: {{ $ringkasan['total'] }}
        </span>
    </div>

    {{-- Ringkasan per kelompok (kelas statis eksplisit agar terkompilasi penuh oleh Tailwind v4 tanpa garis gantung) --}}
    <div class="grid grid-cols-1 {{ $peran === 'admin_bpl' ? 'sm:grid-cols-2 lg:grid-cols-5' : 'sm:grid-cols-3' }} gap-3 mb-6">
        @foreach($ringkasan['kelompok'] as $label => $jml)
            <div class="bg-white border border-line-200 rounded-lg p-4">
                <div class="text-xs text-ink-500">{{ $label }}</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold {{ $jml > 0 ? 'text-hmi-700' : 'text-ink-500' }}">{{ $jml }}</div>
            </div>
        @endforeach
    </div>

    @if($ringkasan['total'] === 0 && ($peran !== 'admin_pa' || $rakorBerjalan->isEmpty()))
        <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
            Tidak ada tugas verifikasi yang menunggu saat ini.
        </div>
    @endif

    {{-- ================= ADMIN PA ================= --}}
    @if($peran === 'admin_pa')
        {{-- 1. Tahapan LK I --}}
        @if($pengajuanLk1->isNotEmpty())
            <section class="mb-6 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Verifikasi Tahapan LK I ({{ $pengajuanLk1->count() }})</h2>
                @foreach($pengajuanLk1 as $p)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-3 border-b border-line-200">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">
                                    Tahap {{ $p->nomorTahap() }} &middot; {{ $p->labelStatus() }}
                                </span>
                                <h3 class="mt-1.5 text-base font-bold text-ink-950">{{ $p->komisariat?->nama }}</h3>
                                @if($p->tanggal_mulai)
                                    <p class="text-xs text-ink-600 mt-0.5">
                                        Jadwal LK I: <span class="font-mono">{{ $p->tanggal_mulai->format('d/m/Y') }}</span> s.d. <span class="font-mono">{{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                                    </p>
                                @endif
                            </div>
                            <span class="font-mono text-xs text-ink-500">Diperbarui {{ $p->updated_at?->format('d/m/Y H:i') }} WIB</span>
                        </div>

                        {{-- Detail spesifik tahap --}}
                        @if(in_array($p->status, ['tinjau_rakor1', 'tinjau_rakor2'], true))
                            @php
                                $rk = $p->data[$p->status === 'tinjau_rakor1' ? 'rakor1' : 'rakor2'] ?? [];
                            @endphp
                            <div class="bg-canvas border border-line-200 rounded-md p-3.5 text-xs sm:text-sm grid sm:grid-cols-3 gap-2">
                                <div><span class="text-ink-500 block text-xs">Tanggal</span><strong class="font-mono">{{ $rk['tanggal'] ?? '-' }}</strong></div>
                                <div><span class="text-ink-500 block text-xs">Waktu</span><strong class="font-mono">{{ $rk['waktu'] ?? '-' }}</strong></div>
                                <div><span class="text-ink-500 block text-xs">Tempat</span><strong>{{ $rk['tempat'] ?? '-' }}</strong></div>
                                @if(! empty($rk['alasan_pengganti']))
                                    <div class="sm:col-span-3 pt-2 border-t border-line-200 text-xs text-gold-700">Alasan jadwal pengganti: {{ $rk['alasan_pengganti'] }}</div>
                                @endif
                            </div>
                        @elseif($p->status === 'tinjau_pendukung_rakor2')
                            <div class="text-xs sm:text-sm text-ink-800">
                                Fiksasi jumlah peserta: <strong class="font-mono">{{ $p->data['fiksasi_peserta'] ?? '-' }} orang</strong>
                            </div>
                        @elseif($p->status === 'tinjau_laporan')
                            @php
                                $lap = $p->data['laporan'] ?? [];
                            @endphp
                            <div class="bg-canvas border border-line-200 rounded-md p-4 space-y-2 text-xs">
                                <div><strong>Catatan pelaksanaan:</strong> {{ $lap['catatan_pelaksanaan'] ?? '-' }}</div>
                                <div><strong>Kendala:</strong> {{ $lap['kendala'] ?? '-' }}</div>
                                <div><strong>Saran:</strong> {{ $lap['saran'] ?? '-' }}</div>
                                <div class="pt-2 border-t border-line-200 flex flex-wrap gap-3 font-semibold">
                                    <span class="{{ $p->sk_kelulusan_berkas_id ? 'text-hmi-700' : 'text-danger-600' }}">
                                        SK Kelulusan MoT: {{ $p->sk_kelulusan_berkas_id ? 'Sudah diunggah' : 'Belum diunggah' }}
                                    </span>
                                    <span class="{{ $p->semuaPesertaLulusBersertifikat() ? 'text-hmi-700' : 'text-danger-600' }}">
                                        Sertifikat LK I peserta lulus: {{ $p->semuaPesertaLulusBersertifikat() ? 'Lengkap' : 'Belum lengkap' }}
                                    </span>
                                </div>
                            </div>
                        @endif

                        {{-- Berkas lampiran tahapan --}}
                        @if($p->dokumenTahap->isNotEmpty())
                            <div>
                                <div class="text-xs font-semibold text-ink-500 mb-1.5">Berkas terlampir:</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($p->dokumenTahap as $dok)
                                        @if($dok->berkas)
                                            <a href="{{ route('berkas.dokumen', $dok->berkas) }}" target="_blank"
                                               class="px-2.5 py-1 rounded border border-line-300 bg-canvas hover:bg-hmi-50 text-xs font-medium text-ink-800">
                                                T{{ $dok->tahap }}: {{ $dok->labelJenis() }} (PDF)
                                            </a>
                                        @endif
                                    @endforeach
                                    @if($p->skKelulusanBerkas)
                                        <a href="{{ route('berkas.dokumen', $p->skKelulusanBerkas) }}" target="_blank"
                                           class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-50 text-xs font-semibold text-hmi-800">
                                            SK Kelulusan LK I (PDF)
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Form Keputusan Admin PA --}}
                        <form method="POST" action="{{ route('lk1.tinjau', $p) }}" class="pt-3 border-t border-line-200 grid sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="sm:col-span-6">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Catatan / Keterangan (wajib jika perbaikan atau tolak)</label>
                                <input name="keterangan" type="text" placeholder="Tuliskan catatan verifikasi..."
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-6 flex flex-wrap justify-end gap-2">
                                <button type="submit" name="keputusan" value="setuju"
                                        class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                    Setujui
                                </button>
                                <button type="submit" name="keputusan" value="revisi"
                                        class="px-3.5 py-2 rounded-md border border-gold-200 bg-gold-50 hover:bg-gold-100 text-gold-700 text-xs font-semibold cursor-pointer">
                                    Minta Perbaikan
                                </button>
                                @if($p->status === 'ajuan')
                                    <button type="submit" name="keputusan" value="tolak"
                                            class="px-3.5 py-2 rounded-md border border-danger-200 bg-danger-50 hover:bg-danger-200/40 text-danger-700 text-xs font-semibold cursor-pointer">
                                        Tolak
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 1b. Pengawasan Rakor Berjalan (Pengaman Flowchart C2: Admin PA dapat menandai Rakor tidak terlaksana) --}}
        @if($rakorBerjalan->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Pengaman Rakor Berjalan ({{ $rakorBerjalan->count() }})</h2>
                @foreach($rakorBerjalan as $rkP)
                    @php
                        $rkKe = $rkP->status === 'rakor1_disetujui' ? 1 : 2;
                        $rkInfo = $rkP->data["rakor{$rkKe}"] ?? [];
                    @endphp
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">
                                    Rakor {{ $rkKe }} Disetujui &mdash; Menunggu Laporan Komisariat
                                </span>
                                <h3 class="mt-1 font-bold text-ink-950">{{ $rkP->komisariat?->nama }}</h3>
                                <div class="text-xs text-ink-600 mt-0.5">
                                    Jadwal: <strong class="font-mono">{{ $rkInfo['tanggal'] ?? '-' }} {{ $rkInfo['waktu'] ?? '' }}</strong> &middot; {{ $rkInfo['tempat'] ?? '-' }}
                                </div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('lk1.tinjau', $rkP) }}" class="pt-3 border-t border-line-200 grid sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="sm:col-span-8">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Keterangan (wajib jika menandai Rakor {{ $rkKe }} tidak terlaksana)</label>
                                <input name="keterangan" type="text" required placeholder="Alasan Rakor tidak terlaksana..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-4 flex justify-end">
                                <button type="submit" name="keputusan" value="tidak_terlaksana"
                                        class="px-3.5 py-2 rounded-md border border-danger-200 bg-danger-50 hover:bg-danger-200/40 text-danger-700 text-xs font-semibold cursor-pointer">
                                    Tandai Rakor Tidak Terlaksana
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 2. Surat Mandat Jenjang Lanjutan (LK II, LK III, LKK, LPP) --}}
        @if($mandatPa->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Permohonan Surat Mandat Training ({{ $mandatPa->count() }})</h2>
                @foreach($mandatPa as $m)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-ink-950">{{ $m->kader?->nama }} <span class="text-xs font-normal text-ink-500">({{ $m->kader?->komisariat?->namaSingkat() }})</span></div>
                                <div class="text-xs text-ink-600 mt-0.5">
                                    Penyelenggara: <strong>{{ $m->penyelenggara }}</strong> &middot;
                                    <span class="font-mono">{{ $m->tanggal_mulai?->format('d/m/Y') }} – {{ $m->tanggal_selesai?->format('d/m/Y') }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id]) }}"
                                   class="px-3 py-1 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">
                                    Buka di Workspace &rarr;
                                </a>
                                <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold w-fit">{{ $m->labelJenjang() }}</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('mandat.putuskan', $m) }}" enctype="multipart/form-data" class="grid sm:grid-cols-12 gap-3 items-end pt-3 border-t border-line-200">
                            @csrf
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Upload PDF Surat Mandat (jika disetujui)</label>
                                <input name="berkas" type="file" accept="application/pdf,.pdf" class="w-full text-xs text-ink-600">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Alasan Penolakan (jika ditolak)</label>
                                <input name="alasan_tolak" type="text" placeholder="Wajib diisi jika menolak..." class="w-full rounded-md border border-line-300 px-3 py-1.5 text-sm">
                            </div>
                            <div class="sm:col-span-4 flex justify-end gap-2">
                                <button type="submit" name="keputusan" value="disetujui" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Setujui &amp; Kirim PDF</button>
                                <button type="submit" name="keputusan" value="ditolak" class="px-3.5 py-2 rounded-md border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Tolak</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 3. Absensi Follow Up / Upgrading (pemateri bukan instruktur) --}}
        @if($absensiAgenda->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Verifikasi Absensi Follow Up / Upgrading (Pemateri Non-Instruktur)</h2>
                @foreach($absensiAgenda as $a)
                    <div class="bg-white border border-line-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-ink-950">{{ $a->judul }}</div>
                            <div class="text-xs text-ink-600 mt-0.5">
                                <span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }}</span> &middot; Pemateri: {{ $a->namaPemateri() }}
                            </div>
                        </div>
                        <a href="{{ route('absensi.index', ['agenda_id' => $a->id]) }}"
                           class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold shrink-0">
                            Verifikasi Absensi &rarr;
                        </a>
                    </div>
                @endforeach
            </section>
        @endif

    {{-- ================= ADMIN BPL ================= --}}
    @else
        {{-- 1. Penerbitan SK MoT & SK Screener --}}
        @if($menungguSk->isNotEmpty())
            <section class="mb-6 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Penerbitan SK MoT &amp; SK Screener LK I ({{ $menungguSk->count() }})</h2>
                @foreach($menungguSk as $p)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                        <div class="pb-3 border-b border-line-200">
                            <h3 class="text-base font-bold text-ink-950">{{ $p->komisariat?->nama }}</h3>
                            <p class="text-xs text-ink-600 mt-0.5">
                                Pelaksanaan: <span class="font-mono">{{ $p->tanggal_mulai?->format('d/m/Y') }}</span> s.d. <span class="font-mono">{{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('lk1.terbitkan-sk', $p) }}" class="space-y-4">
                            @csrf
                            <div class="grid sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-800 mb-1">Nomor SK MoT *</label>
                                    <input name="nomor_sk_mot" type="text" required value="01/KPTS/BPL-HMI/{{ date('Y') }}"
                                           class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-800 mb-1">Nomor SK Screener *</label>
                                    <input name="nomor_sk_screener" type="text" required value="02/KPTS/BPL-HMI/{{ date('Y') }}"
                                           class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Pilih 1 Koordinator MoT *</label>
                                <select name="koordinator_id" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                    <option value="">-- Pilih Instruktur Aktif --</option>
                                    @foreach($instrukturAktif as $ins)
                                        <option value="{{ $ins->id }}">{{ $ins->nama }} ({{ $ins->komisariat?->namaSingkat() }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-800 mb-1.5">Pilih Anggota MoT (Opsional)</label>
                                    <div class="border border-line-200 rounded-md p-3 space-y-1.5 max-h-40 overflow-y-auto bg-canvas">
                                        @foreach($instrukturAktif as $ins)
                                            <label class="flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="checkbox" name="anggota_ids[]" value="{{ $ins->id }}" class="rounded">
                                                <span>{{ $ins->nama }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-800 mb-1.5">Pilih Tim Screener * (Min. 1)</label>
                                    <div class="border border-line-200 rounded-md p-3 space-y-1.5 max-h-40 overflow-y-auto bg-canvas">
                                        @foreach($instrukturAktif as $ins)
                                            <label class="flex items-center gap-2 text-xs cursor-pointer">
                                                <input type="checkbox" name="screener_ids[]" value="{{ $ins->id }}" class="rounded">
                                                <span>{{ $ins->nama }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                    Terbitkan SK MoT &amp; SK Screener (PDF + Word)
                                </button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 2. Surat Mandat SC --}}
        @if($mandatSc->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Permohonan Surat Mandat Senior Course / SC ({{ $mandatSc->count() }})</h2>
                @foreach($mandatSc as $m)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-ink-950">{{ $m->kader?->nama }} <span class="text-xs font-normal text-ink-500">({{ $m->kader?->komisariat?->namaSingkat() }})</span></div>
                                <div class="text-xs text-ink-600 mt-0.5">
                                    Penyelenggara: <strong>{{ $m->penyelenggara }}</strong> &middot;
                                    <span class="font-mono">{{ $m->tanggal_mulai?->format('d/m/Y') }} – {{ $m->tanggal_selesai?->format('d/m/Y') }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id]) }}"
                                   class="px-3 py-1 rounded-md border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">
                                    Buka di Workspace &rarr;
                                </a>
                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold w-fit">SC</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('mandat.putuskan', $m) }}" enctype="multipart/form-data" class="grid sm:grid-cols-12 gap-3 items-end pt-3 border-t border-line-200">
                            @csrf
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Upload PDF Surat Mandat (jika disetujui)</label>
                                <input name="berkas" type="file" accept="application/pdf,.pdf" class="w-full text-xs text-ink-600">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Alasan Penolakan (jika ditolak)</label>
                                <input name="alasan_tolak" type="text" placeholder="Wajib diisi jika menolak..." class="w-full rounded-md border border-line-300 px-3 py-1.5 text-sm">
                            </div>
                            <div class="sm:col-span-4 flex justify-end gap-2">
                                <button type="submit" name="keputusan" value="disetujui" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Setujui &amp; Kirim PDF</button>
                                <button type="submit" name="keputusan" value="ditolak" class="px-3.5 py-2 rounded-md border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Tolak</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 3. Persetujuan Agenda Instruktur --}}
        @if($agendaInstruktur->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Persetujuan Agenda Instruktur ({{ $agendaInstruktur->count() }})</h2>
                @foreach($agendaInstruktur as $a)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">{{ $a->labelJenis() }}</span>
                                <h3 class="mt-1 font-bold text-ink-950">{{ $a->judul }}</h3>
                                <div class="text-xs text-ink-600 mt-0.5">
                                    Pemateri: <strong>{{ $a->pembuat?->nama }}</strong> &middot;
                                    <span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }} ({{ $a->jam_mulai }}–{{ $a->jam_selesai }})</span> &middot; {{ $a->tempat }}
                                </div>
                                @if($a->deskripsi)
                                    <p class="text-xs text-ink-600 mt-1">{{ $a->deskripsi }}</p>
                                @endif
                            </div>
                            @if($a->lampiran)
                                <a href="{{ route('berkas.dokumen', $a->lampiran) }}" target="_blank" class="px-2.5 py-1 rounded border border-line-300 text-xs font-semibold shrink-0">Lihat Lampiran PDF</a>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('agenda.tinjau-bpl', $a) }}" class="pt-3 border-t border-line-200 grid sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="sm:col-span-6">
                                <label class="block text-xs font-semibold text-ink-700 mb-1">Catatan Peninjauan (wajib jika perbaikan / tolak)</label>
                                <input name="catatan" type="text" placeholder="Catatan BPL..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-6 flex justify-end gap-2">
                                <button type="submit" name="keputusan" value="setuju" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Setujui &amp; Terbitkan</button>
                                <button type="submit" name="keputusan" value="revisi" class="px-3.5 py-2 rounded-md border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold cursor-pointer">Perbaikan</button>
                                <button type="submit" name="keputusan" value="tolak" class="px-3.5 py-2 rounded-md border border-danger-200 text-danger-700 text-xs font-semibold cursor-pointer">Tolak</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 4. Verifikasi Riwayat Pengelolaan Instruktur --}}
        @if($riwayatMenunggu->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Verifikasi Riwayat Pengelolaan Instruktur ({{ $riwayatMenunggu->count() }})</h2>
                @foreach($riwayatMenunggu as $rw)
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-ink-950">{{ $rw->kader?->nama }} — {{ $rw->jenjang }} ({{ $rw->peran }})</div>
                                <div class="text-xs text-ink-600 mt-0.5">
                                    Pelaksana: <strong>{{ $rw->pelaksana }}</strong> &middot;
                                    <span class="font-mono">{{ $rw->tanggal_mulai?->format('d/m/Y') }}</span>
                                </div>
                            </div>
                            @if($rw->skBerkas)
                                <a href="{{ route('berkas.dokumen', $rw->skBerkas) }}" target="_blank" class="px-2.5 py-1 rounded border border-line-300 text-xs font-semibold w-fit">Lihat SK / Surat Tugas</a>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('riwayat-pengelolaan.verifikasi', $rw) }}" class="pt-3 border-t border-line-200 grid sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="sm:col-span-7">
                                <input name="keterangan" type="text" placeholder="Keterangan penolakan (wajib jika ditolak)..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-5 flex justify-end gap-2">
                                <button type="submit" name="keputusan" value="diverifikasi" class="px-3.5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Verifikasi</button>
                                <button type="submit" name="keputusan" value="ditolak" class="px-3.5 py-2 rounded-md border border-danger-200 text-danger-700 text-xs font-semibold cursor-pointer">Tolak</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- 5. Absensi Follow Up / Upgrading Non-Instruktur --}}
        @if($absensiAgenda->isNotEmpty())
            <section class="mb-6 space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700">Untuk apa: Verifikasi Absensi Follow Up / Upgrading</h2>
                @foreach($absensiAgenda as $a)
                    <div class="bg-white border border-line-200 rounded-lg p-4 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-ink-950">{{ $a->judul }}</div>
                            <div class="text-xs text-ink-600"><span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }}</span> &middot; {{ $a->namaPemateri() }}</div>
                        </div>
                        <a href="{{ route('absensi.index', ['agenda_id' => $a->id]) }}" class="px-3.5 py-2 rounded-md bg-hmi-700 text-white text-xs font-semibold">Verifikasi Absensi &rarr;</a>
                    </div>
                @endforeach
            </section>
        @endif
    @endif
@endsection
