@extends('layouts.app')

@section('judul', 'Tugas Verifikasi')

@section('konten')
    @php
        // Urutan jangkar mengikuti urutan kelompok dari TugasService::ringkasan()
        $jangkar = $peran === 'admin_pa'
            ? ['tahapan-lk1', 'surat-mandat', 'absensi']
            : ['penerbitan-sk', 'surat-mandat', 'agenda-instruktur', 'riwayat-pengelolaan', 'absensi'];
    @endphp

    <x-ui.kepala-halaman judul="Tugas Menunggu Verifikasi" gambar="papan-klip" :keterangan="$ringkasan['total'] > 0
        ? $ringkasan['total'].' keputusan menunggu '.\App\Models\User::labelPeran($peran).'. Yang paling lama menunggu ada di urutan atas.'
        : 'Semua keputusan '.\App\Models\User::labelPeran($peran).' sudah selesai.'" />

    {{-- Ringkasan per kelompok: di HP berupa daftar ringkas, di layar lebar berjajar --}}
    <nav aria-label="Kelompok tugas" class="fg-card mb-7 grid grid-cols-1 divide-y divide-line-200 overflow-hidden md:divide-x md:divide-y-0 {{ $peran === 'admin_bpl' ? 'md:grid-cols-5' : 'md:grid-cols-3' }}">
        @foreach($ringkasan['kelompok'] as $label => $jml)
            @if($jml > 0)
                <a href="#{{ $jangkar[$loop->index] ?? '' }}" class="flex min-h-12 items-center justify-between gap-3 px-4 py-2.5 hover:bg-canvas md:flex-col-reverse md:items-start md:justify-end md:gap-1 md:py-4">
                    <span class="text-[13px] font-semibold leading-snug text-ink-800">{{ $label }}</span>
                    <span class="font-mono text-lg font-semibold tabular-nums text-hmi-700 md:text-2xl">{{ $jml }}</span>
                </a>
            @else
                <div class="flex min-h-12 items-center justify-between gap-3 px-4 py-2.5 md:flex-col-reverse md:items-start md:justify-end md:gap-1 md:py-4">
                    <span class="text-[13px] leading-snug text-ink-600">{{ $label }}</span>
                    <span class="font-mono text-lg tabular-nums text-ink-600 md:text-2xl">0</span>
                </div>
            @endif
        @endforeach
    </nav>

    @if($ringkasan['total'] === 0 && ($peran !== 'admin_pa' || $rakorBerjalan->isEmpty()))
        <div class="fg-card"><x-ui.kosong judul="Tidak ada tugas yang menunggu" gambar="lonceng">Pengajuan baru akan muncul di sini dan di notifikasi Anda.</x-ui.kosong></div>
    @endif

    <div class="space-y-9">
    {{-- ================= ADMIN PA ================= --}}
    @if($peran === 'admin_pa')
        {{-- 1. Tahapan LK I --}}
        @if($pengajuanLk1->isNotEmpty())
            <section id="tahapan-lk1" aria-labelledby="tahapan-lk1-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'tahapan-lk1', 'judul' => 'Tahapan LK I', 'jumlah' => $pengajuanLk1->count(), 'untuk' => 'memeriksa dokumen komisariat sebelum lanjut ke tahap berikutnya.'])
                <div class="space-y-4">
                    @foreach($pengajuanLk1 as $p)
                        <article class="fg-card p-4 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
                                <x-ui.status nada="menunggu">Tahap {{ $p->nomorTahap() }} dari 8</x-ui.status>
                                <span class="text-xs tabular-nums text-ink-600">Diperbarui {{ $p->updated_at?->format('d/m/Y H:i') }} WIB</span>
                            </div>
                            <h3 class="mt-2 text-base font-bold leading-snug text-ink-950">{{ $p->komisariat?->nama }}</h3>
                            <p class="mt-0.5 text-[13px] text-ink-800">{{ $p->labelStatus() }}</p>
                            @if($p->tanggal_mulai)
                                <p class="mt-1 text-[13px] text-ink-600">
                                    Jadwal LK I: <span class="tabular-nums">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                                </p>
                            @endif

                            {{-- Detail spesifik tahap --}}
                            @if(in_array($p->status, ['tinjau_rakor1', 'tinjau_rakor2'], true))
                                @php
                                    $rk = $p->data[$p->status === 'tinjau_rakor1' ? 'rakor1' : 'rakor2'] ?? [];
                                @endphp
                                <dl class="fg-tile mt-4 grid grid-cols-2 gap-x-4 gap-y-3 p-3.5 text-sm sm:grid-cols-3">
                                    <div><dt class="text-xs text-ink-600">Tanggal</dt><dd class="font-semibold tabular-nums">{{ $rk['tanggal'] ?? '-' }}</dd></div>
                                    <div><dt class="text-xs text-ink-600">Waktu</dt><dd class="font-semibold tabular-nums">{{ $rk['waktu'] ?? '-' }}</dd></div>
                                    <div class="col-span-2 sm:col-span-1"><dt class="text-xs text-ink-600">Tempat</dt><dd class="font-semibold break-words">{{ $rk['tempat'] ?? '-' }}</dd></div>
                                    @if(! empty($rk['alasan_pengganti']))
                                        <div class="col-span-2 border-t border-line-300 pt-3 sm:col-span-3"><dt class="text-xs text-ink-600">Alasan jadwal pengganti</dt><dd>{{ $rk['alasan_pengganti'] }}</dd></div>
                                    @endif
                                </dl>
                            @elseif($p->status === 'tinjau_pendukung_rakor2')
                                @php
                                    $mentorTerpilih = (array) ($p->data['mentor_list'] ?? []);
                                @endphp
                                <div class="fg-tile mt-4 p-3.5 text-sm text-ink-800 space-y-1.5">
                                    <div>Fiksasi jumlah peserta: <strong class="tabular-nums">{{ $p->data['fiksasi_peserta'] ?? '-' }} orang</strong></div>
                                    @if(count($mentorTerpilih) > 0)
                                        <div>Daftar Mentor ({{ count($mentorTerpilih) }} orang): <span class="font-medium text-ink-950">{{ collect($mentorTerpilih)->pluck('nama')->implode(', ') }}</span></div>
                                    @endif
                                </div>
                            @elseif($p->status === 'tinjau_laporan')
                                @php
                                    $lap = $p->data['laporan'] ?? [];
                                    $adaSk = (bool) $p->sk_kelulusan_berkas_id;
                                    $sertifikatLengkap = $p->semuaPesertaLulusBersertifikat();
                                @endphp
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <x-ui.status :nada="$adaSk ? 'berhasil' : 'bahaya'">SK Kelulusan MoT: {{ $adaSk ? 'Sudah tersedia' : 'Belum tersedia' }}</x-ui.status>
                                    <x-ui.status :nada="$sertifikatLengkap ? 'berhasil' : 'bahaya'">Sertifikat peserta lulus: {{ $sertifikatLengkap ? 'Lengkap' : 'Belum lengkap' }}</x-ui.status>
                                </div>
                                @if(! empty($lap['catatan_pelaksanaan']) || ! empty($lap['kendala']) || ! empty($lap['saran']))
                                    <dl class="fg-tile mt-3 space-y-3 p-3.5 text-sm leading-relaxed">
                                        @if(! empty($lap['catatan_pelaksanaan']))<div><dt class="text-xs font-semibold text-ink-600">Catatan pelaksanaan</dt><dd class="whitespace-pre-line">{{ $lap['catatan_pelaksanaan'] }}</dd></div>@endif
                                        @if(! empty($lap['kendala']))<div><dt class="text-xs font-semibold text-ink-600">Kendala</dt><dd class="whitespace-pre-line">{{ $lap['kendala'] }}</dd></div>@endif
                                        @if(! empty($lap['saran']))<div><dt class="text-xs font-semibold text-ink-600">Saran</dt><dd class="whitespace-pre-line">{{ $lap['saran'] }}</dd></div>@endif
                                    </dl>
                                @endif
                            @endif

                            {{-- Berkas lampiran tahapan --}}
                            @if($p->dokumenTahap->isNotEmpty() || $p->skKelulusanBerkas)
                                <h4 class="mt-4 text-[13px] font-semibold text-ink-800">Berkas terlampir (PDF)</h4>
                                <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                                    @foreach($p->dokumenTahap as $dok)
                                        @if($dok->berkas)
                                            <x-ui.tombol varian="sekunder" kecil ikon="dokumen" class="max-sm:min-h-11 max-sm:justify-start max-sm:text-left" :href="route('berkas.dokumen', $dok->berkas)" data-pdf-preview data-pdf-judul="Tahap {{ $dok->tahap }}: {{ $dok->labelJenis() }} — {{ $p->komisariat?->nama }}">Tahap {{ $dok->tahap }}: {{ $dok->labelJenis() }}</x-ui.tombol>
                                        @endif
                                    @endforeach
                                    @if($p->skKelulusanBerkas)
                                        <x-ui.tombol varian="sekunder" kecil ikon="dokumen" class="max-sm:min-h-11 max-sm:justify-start max-sm:text-left" :href="route('berkas.dokumen', $p->skKelulusanBerkas)" data-pdf-preview data-pdf-judul="SK Kelulusan LK I — {{ $p->komisariat?->nama }}">SK Kelulusan LK I</x-ui.tombol>
                                    @endif
                                </div>
                            @endif

                            {{-- Form Keputusan Admin PA --}}
                            <form method="POST" action="{{ route('lk1.tinjau', $p) }}" class="mt-4 border-t border-line-200 pt-4"
                                  x-data @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                                @csrf
                                <x-padat.kolom label="Catatan untuk komisariat" name="keterangan" maxlength="500"
                                               :petunjuk="$p->status === 'ajuan' ? 'Wajib jika meminta perbaikan atau menolak.' : 'Wajib jika meminta perbaikan.'" />
                                <div class="mt-4 flex flex-col gap-2 sm:flex-row-reverse">
                                    <x-ui.tombol type="submit" name="keputusan" value="setuju" @click="$el.form.keterangan.required = false">Setujui</x-ui.tombol>
                                    <x-ui.tombol varian="sekunder" type="submit" name="keputusan" value="revisi" @click="$el.form.keterangan.required = true">Minta perbaikan</x-ui.tombol>
                                    @if($p->status === 'ajuan')
                                        <x-ui.tombol varian="sekunder" type="submit" name="keputusan" value="tolak" class="text-danger-700" @click="$el.form.keterangan.required = true">Tolak</x-ui.tombol>
                                    @endif
                                </div>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 1b. Pengawasan Rakor Berjalan (Pengaman Flowchart C2: Admin PA dapat menandai Rakor tidak terlaksana) --}}
        @if($rakorBerjalan->isNotEmpty())
            <section id="rakor-berjalan" aria-labelledby="rakor-berjalan-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'rakor-berjalan', 'judul' => 'Rakor berjalan', 'jumlah' => $rakorBerjalan->count(), 'untuk' => 'memantau Rakor yang sudah disetujui. Isi hanya jika Rakor ternyata tidak terlaksana.'])
                <div class="space-y-4">
                    @foreach($rakorBerjalan as $rkP)
                        @php
                            $rkKe = $rkP->status === 'rakor1_disetujui' ? 1 : 2;
                            $rkInfo = $rkP->data["rakor{$rkKe}"] ?? [];
                        @endphp
                        <article class="fg-card p-4 sm:p-5">
                            <x-ui.status nada="menunggu">Rakor {{ $rkKe }} disetujui, menunggu laporan komisariat</x-ui.status>
                            <h3 class="mt-2 text-base font-bold leading-snug text-ink-950">{{ $rkP->komisariat?->nama }}</h3>
                            <p class="mt-0.5 text-[13px] text-ink-600"><span class="tabular-nums">{{ $rkInfo['tanggal'] ?? '-' }} {{ $rkInfo['waktu'] ?? '' }}</span> &middot; {{ $rkInfo['tempat'] ?? '-' }}</p>

                            <details class="mt-3 border-t border-line-200 pt-1">
                                <summary class="flex min-h-11 cursor-pointer items-center text-[13px] font-semibold text-danger-700">Rakor {{ $rkKe }} tidak terlaksana?</summary>
                                <form method="POST" action="{{ route('lk1.tinjau', $rkP) }}" class="flex flex-col gap-3 pb-1 pt-1 sm:flex-row sm:items-end">
                                    @csrf
                                    <x-padat.kolom label="Alasan Rakor tidak terlaksana" name="keterangan" maxlength="500" wajib pembungkus="flex-1" />
                                    <x-ui.tombol class="text-danger-700" varian="sekunder" type="submit" name="keputusan" value="tidak_terlaksana">Tandai tidak terlaksana</x-ui.tombol>
                                </form>
                            </details>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Surat Mandat Jenjang Lanjutan (LK II, LK III, LKK, LPP) --}}
        @if($mandatPa->isNotEmpty())
            <section id="surat-mandat" aria-labelledby="surat-mandat-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'surat-mandat', 'judul' => 'Surat mandat training', 'jumlah' => $mandatPa->count(), 'untuk' => 'mengirim surat mandat kepada kader yang akan ikut LK II, LK III, LKK, atau LPP.'])
                <div class="space-y-4">
                    @foreach($mandatPa as $m)
                        @include('tugas.partials.mandat')
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. Absensi Follow Up / Upgrading (pemateri bukan instruktur) --}}
        @if($absensiAgenda->isNotEmpty())
            <section id="absensi" aria-labelledby="absensi-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'absensi', 'judul' => 'Absensi Follow Up / Upgrading', 'jumlah' => $absensiAgenda->count(), 'untuk' => 'mengesahkan kehadiran pada kegiatan yang pematerinya bukan instruktur.'])
                @include('tugas.partials.absensi')
            </section>
        @endif

    {{-- ================= ADMIN BPL ================= --}}
    @else
        {{-- 1. Penerbitan SK MoT & SK Screener --}}
        @if($menungguSk->isNotEmpty())
            <section id="penerbitan-sk" aria-labelledby="penerbitan-sk-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'penerbitan-sk', 'judul' => 'Penerbitan SK MoT dan SK Screener', 'jumlah' => $menungguSk->count(), 'untuk' => 'menugaskan instruktur pada LK I, lalu menyusun naskah & lampiran SK langsung di Workspace.'])
                <div class="space-y-4">
                    @foreach($menungguSk as $p)
                        @php
                            $skMotDraf = $p->skMot();
                            $skScrDraf = $p->skScreener();
                            $koordInit = (string) old('koordinator_id', $skMotDraf?->anggota['koordinator_id'] ?? '');
                            $angInit = array_map('strval', (array) old('anggota_ids', $skMotDraf?->anggota['anggota_ids'] ?? []));
                            $scrInit = array_map('strval', (array) old('screener_ids', $skScrDraf?->anggota['screener_ids'] ?? []));
                            $noMotInit = (string) old('nomor_sk_mot', $skMotDraf?->nomor ?? ('01/KPTS/BPL-HMI/'.date('Y')));
                            $noScrInit = (string) old('nomor_sk_screener', $skScrDraf?->nomor ?? ('02/KPTS/BPL-HMI/'.date('Y')));
                        @endphp
                        <article class="fg-card p-4 sm:p-5"
                                 x-data="{
                                     koordinatorId: @js($koordInit),
                                     anggotaIds: @js($angInit),
                                     screenerIds: @js($scrInit),
                                     bersihkanAnggotaSama() {
                                         if (!this.koordinatorId) return;
                                         this.anggotaIds = this.anggotaIds.filter(id => String(id) !== String(this.koordinatorId));
                                     }
                                 }"
                                 x-init="bersihkanAnggotaSama()">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-bold leading-snug text-ink-950">{{ $p->komisariat?->nama }}</h3>
                                    <p class="mt-0.5 text-[13px] text-ink-600">
                                        Pelaksanaan: <span class="tabular-nums">{{ $p->tanggal_mulai?->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $p->tempat }}
                                    </p>
                                </div>
                                @if($skMotDraf && $skScrDraf)
                                    <x-ui.status nada="berhasil">Draf SK Workspace Siap</x-ui.status>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('lk1.siapkan-sk', $p) }}" class="mt-4 space-y-5 border-t border-line-200 pt-4">
                                @csrf
                                <div class="grid gap-4 md:grid-cols-2">
                                    <x-padat.kolom label="Nomor SK MoT" name="nomor_sk_mot" wajib maxlength="80" class="font-mono" :nilai="$noMotInit" />
                                    <x-padat.kolom label="Nomor SK Screener" name="nomor_sk_screener" wajib maxlength="80" class="font-mono" :nilai="$noScrInit" />
                                </div>

                                <div>
                                    <label for="koord-mot-{{ $p->id }}" class="fg-label">Koordinator MoT (1 orang) *</label>
                                    <select id="koord-mot-{{ $p->id }}" name="koordinator_id" required
                                            x-model="koordinatorId"
                                            @change="bersihkanAnggotaSama()"
                                            class="fg-input">
                                        <option value="">Pilih instruktur aktif</option>
                                        @foreach($instrukturAktif as $ins)
                                            <option value="{{ $ins->id }}">{{ $ins->nama }} ({{ $ins->komisariat?->namaSingkat() }})</option>
                                        @endforeach
                                    </select>
                                    <p class="fg-hint">Instruktur yang dipilih sebagai Koordinator MoT otomatis tidak dapat dipilih di daftar Anggota MoT.</p>
                                </div>

                                <div class="grid gap-5 md:grid-cols-2">
                                    {{-- Anggota MoT (menyembunyikan & menonaktifkan Koordinator MoT terpilih) --}}
                                    <fieldset class="min-w-0">
                                        <legend class="text-[13px] font-semibold text-ink-800">Anggota MoT</legend>
                                        <p class="mb-1.5 flex justify-between text-xs text-ink-600">
                                            <span>Boleh dikosongkan. Tidak boleh sama dengan Koordinator.</span>
                                            <span x-text="anggotaIds.length + ' dipilih'" aria-live="polite"></span>
                                        </p>
                                        <div class="max-h-56 divide-y divide-line-200 overflow-y-auto rounded-[10px] border border-line-300">
                                            @foreach($instrukturAktif as $ins)
                                                <label x-show="String(koordinatorId) !== '{{ $ins->id }}'"
                                                       class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-canvas sm:min-h-10">
                                                    <input type="checkbox"
                                                           name="anggota_ids[]"
                                                           value="{{ $ins->id }}"
                                                           x-model="anggotaIds"
                                                           :disabled="String(koordinatorId) === '{{ $ins->id }}'"
                                                           class="h-4 w-4 shrink-0 accent-hmi-700">
                                                    <span>{{ $ins->nama }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>

                                    {{-- Tim Screener --}}
                                    <fieldset class="min-w-0">
                                        <legend class="text-[13px] font-semibold text-ink-800">Tim Screener<span class="text-danger-700" aria-hidden="true"> *</span></legend>
                                        <p class="mb-1.5 flex justify-between text-xs text-ink-600">
                                            <span>Pilih minimal 1 orang.</span>
                                            <span x-text="screenerIds.length + ' dipilih'" aria-live="polite"></span>
                                        </p>
                                        <div class="max-h-56 divide-y divide-line-200 overflow-y-auto rounded-[10px] border border-line-300">
                                            @foreach($instrukturAktif as $ins)
                                                <label class="flex min-h-11 cursor-pointer items-center gap-3 px-3 py-2 text-sm hover:bg-canvas sm:min-h-10">
                                                    <input type="checkbox"
                                                           name="screener_ids[]"
                                                           value="{{ $ins->id }}"
                                                           x-model="screenerIds"
                                                           class="h-4 w-4 shrink-0 accent-hmi-700">
                                                    <span>{{ $ins->nama }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <x-ui.tombol type="submit" name="buka_sk" value="screener" varian="sekunder" class="max-sm:w-full">
                                        Workspace SK Screener
                                    </x-ui.tombol>
                                    <x-ui.tombol type="submit" name="buka_sk" value="mot" class="max-sm:w-full">
                                        Workspace SK MoT
                                    </x-ui.tombol>
                                </div>
                            </form>

                            {{-- Setelah draf SK MoT & SK Screener tersusun di Workspace: pratinjau & sahkan penerbitan --}}
                            @if($skMotDraf && $skScrDraf)
                                <div class="mt-4 pt-4 border-t border-line-200 fg-tile p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 text-xs text-ink-700 space-y-1">
                                        <div class="text-sm font-semibold text-ink-950">Naskah SK di Workspace Siap Disahkan</div>
                                        <div>Susunan tim dan lampiran SK MoT &amp; SK Screener sudah terhubung ke Workspace. Tinjau PDF lalu sahkan agar akses MoT aktif.</div>
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            @if($skMotDraf->pdfBerkas)
                                                <a href="{{ route('berkas.dokumen', $skMotDraf->pdfBerkas) }}" data-pdf-preview data-pdf-judul="Draf SK MoT — {{ $p->komisariat?->namaSingkat() }}" class="fg-btn-secondary fg-btn-sm">Pratinjau SK MoT</a>
                                            @endif
                                            @if($skScrDraf->pdfBerkas)
                                                <a href="{{ route('berkas.dokumen', $skScrDraf->pdfBerkas) }}" data-pdf-preview data-pdf-judul="Draf SK Screener — {{ $p->komisariat?->namaSingkat() }}" class="fg-btn-secondary fg-btn-sm">Pratinjau SK Screener</a>
                                            @endif
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('lk1.terbitkan-sk', $p) }}" class="shrink-0"
                                          data-konfirmasi="Sahkan & kirim SK MoT serta SK Screener hasil Workspace ini ke Komisariat dan seluruh Tim Instruktur? Akses menu Peserta LK I untuk MoT akan langsung aktif."
                                          data-konfirmasi-judul="Sahkan & Terbitkan SK"
                                          data-konfirmasi-tombol="Ya, Sahkan SK"
                                          data-konfirmasi-jenis="utama">
                                        @csrf
                                        <input type="hidden" name="dari_workspace" value="1">
                                        <x-ui.tombol type="submit" class="max-sm:w-full">Sahkan &amp; Kirim SK</x-ui.tombol>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Surat Mandat SC --}}
        @if($mandatSc->isNotEmpty())
            <section id="surat-mandat" aria-labelledby="surat-mandat-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'surat-mandat', 'judul' => 'Surat mandat Senior Course (SC)', 'jumlah' => $mandatSc->count(), 'untuk' => 'mengirim surat mandat kepada kader yang akan ikut SC.'])
                <div class="space-y-4">
                    @foreach($mandatSc as $m)
                        @include('tugas.partials.mandat')
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3. Persetujuan Agenda Instruktur --}}
        @if($agendaInstruktur->isNotEmpty())
            <section id="agenda-instruktur" aria-labelledby="agenda-instruktur-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'agenda-instruktur', 'judul' => 'Agenda instruktur', 'jumlah' => $agendaInstruktur->count(), 'untuk' => 'memeriksa agenda sebelum tampil ke peserta dan halaman publik.'])
                <div class="space-y-4">
                    @foreach($agendaInstruktur as $a)
                        <article class="fg-card p-4 sm:p-5">
                            <x-ui.status nada="khusus">{{ $a->labelJenis() }}</x-ui.status>
                            <h3 class="mt-2 text-base font-bold leading-snug text-ink-950">{{ $a->judul }}</h3>
                            <dl class="mt-2 grid gap-x-6 gap-y-1.5 text-[13px] sm:grid-cols-3">
                                <div><dt class="text-xs text-ink-600">Pemateri</dt><dd class="font-semibold text-ink-950">{{ $a->pembuat?->nama }}</dd></div>
                                <div><dt class="text-xs text-ink-600">Waktu</dt><dd class="font-semibold tabular-nums text-ink-950">{{ $a->tanggal?->format('d/m/Y') }}, {{ $a->jam_mulai }}–{{ $a->jam_selesai }}</dd></div>
                                <div><dt class="text-xs text-ink-600">Tempat</dt><dd class="font-semibold break-words text-ink-950">{{ $a->tempat }}</dd></div>
                            </dl>
                            @if($a->deskripsi)
                                <p class="mt-3 text-sm leading-relaxed text-ink-800">{{ $a->deskripsi }}</p>
                            @endif
                            @if($a->lampiran)
                                <x-ui.tombol varian="sekunder" kecil ikon="dokumen" :href="route('berkas.dokumen', $a->lampiran)" data-pdf-preview data-pdf-judul="Lampiran Agenda — {{ $a->judul }}" class="max-sm:min-h-11 max-sm:justify-start max-sm:text-left mt-3">Lihat lampiran PDF</x-ui.tombol>
                            @endif

                            <form method="POST" action="{{ route('agenda.tinjau-bpl', $a) }}" class="mt-4 border-t border-line-200 pt-4"
                                  x-data @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                                @csrf
                                <x-padat.kolom label="Catatan untuk instruktur" name="catatan" maxlength="500" petunjuk="Wajib jika meminta perbaikan atau menolak." />
                                <div class="mt-4 flex flex-col gap-2 sm:flex-row-reverse">
                                    <x-ui.tombol type="submit" name="keputusan" value="setuju" @click="$el.form.catatan.required = false">Setujui dan terbitkan</x-ui.tombol>
                                    <x-ui.tombol varian="sekunder" type="submit" name="keputusan" value="revisi" @click="$el.form.catatan.required = true">Minta perbaikan</x-ui.tombol>
                                    <x-ui.tombol varian="sekunder" type="submit" name="keputusan" value="tolak" class="text-danger-700" @click="$el.form.catatan.required = true">Tolak</x-ui.tombol>
                                </div>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4. Verifikasi Riwayat Pengelolaan Instruktur --}}
        @if($riwayatMenunggu->isNotEmpty())
            <section id="riwayat-pengelolaan" aria-labelledby="riwayat-pengelolaan-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'riwayat-pengelolaan', 'judul' => 'Riwayat pengelolaan instruktur', 'jumlah' => $riwayatMenunggu->count(), 'untuk' => 'mencocokkan pengalaman instruktur dengan SK atau surat tugasnya.'])
                <div class="space-y-4">
                    @foreach($riwayatMenunggu as $rw)
                        <article class="fg-card p-4 sm:p-5">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold leading-snug text-ink-950">{{ $rw->kader?->nama }}</h3>
                                    <p class="mt-0.5 text-[13px] text-ink-800">{{ $rw->jenjang }} sebagai {{ $rw->peran }}</p>
                                    <p class="mt-0.5 text-[13px] text-ink-600">{{ $rw->pelaksana }} &middot; <span class="tabular-nums">{{ $rw->tanggal_mulai?->format('d/m/Y') }}</span></p>
                                </div>
                                @if($rw->skBerkas)
                                    <x-ui.tombol varian="sekunder" kecil ikon="dokumen" :href="route('berkas.dokumen', $rw->skBerkas)" data-pdf-preview data-pdf-judul="SK / Surat Tugas — {{ $rw->kader?->nama }}" class="max-sm:min-h-11 max-sm:justify-start max-sm:text-left shrink-0">Lihat SK / surat tugas</x-ui.tombol>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('riwayat-pengelolaan.verifikasi', $rw) }}" class="mt-4 border-t border-line-200 pt-4"
                                  x-data @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                                @csrf
                                <x-padat.kolom label="Keterangan penolakan" name="keterangan" maxlength="400" petunjuk="Wajib jika ditolak." />
                                <div class="mt-4 flex flex-col gap-2 sm:flex-row-reverse">
                                    <x-ui.tombol type="submit" name="keputusan" value="diverifikasi" @click="$el.form.keterangan.required = false">Verifikasi</x-ui.tombol>
                                    <x-ui.tombol varian="sekunder" type="submit" name="keputusan" value="ditolak" class="text-danger-700" @click="$el.form.keterangan.required = true">Tolak</x-ui.tombol>
                                </div>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 5. Absensi Follow Up / Upgrading Non-Instruktur --}}
        @if($absensiAgenda->isNotEmpty())
            <section id="absensi" aria-labelledby="absensi-judul" class="scroll-mt-24">
                @include('tugas.partials.bagian', ['id' => 'absensi', 'judul' => 'Absensi Follow Up / Upgrading', 'jumlah' => $absensiAgenda->count(), 'untuk' => 'mengesahkan kehadiran pada kegiatan yang pematerinya bukan instruktur.'])
                @include('tugas.partials.absensi')
            </section>
        @endif
    @endif
    </div>
@endsection
