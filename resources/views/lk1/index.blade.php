@extends('layouts.app')

@section('judul', 'Pengajuan & Pelaksanaan LK I')

@section('konten')
    <x-ui.kepala-halaman judul="Pengajuan & Pelaksanaan LK I" gambar="map" :keterangan="auth()->user()->komisariat?->nama.' · 8 tahap dari ajuan awal hingga berita acara pelaksanaan.'" />

    <nav class="fg-tabs mb-6" aria-label="Tampilan LK I">
        <x-ui.tab :href="route('lk1.index', ['tab' => 'pengajuan'])" :aktif="$tab === 'pengajuan'">Pengajuan aktif</x-ui.tab>
        <x-ui.tab :href="route('lk1.index', ['tab' => 'delegasi'])" :aktif="$tab === 'delegasi'">Pengajuan Delegasi ({{ $delegasiMasuk->count() + $balasanDelegasiMasuk->count() }})</x-ui.tab>
        <x-ui.tab :href="route('lk1.index', ['tab' => 'arsip'])" :aktif="$tab === 'arsip'">Arsip ({{ $pengajuanList->count() }})</x-ui.tab>
    </nav>

    @if($tab === 'pengajuan')
        @if(! $aktif)
            {{-- Belum ada pengajuan berjalan: Mulai draf agar 3 dokumen awal disusun langsung di Workspace --}}
            <x-ui.kartu judul="Ajukan LK I baru" keterangan="Ketiga dokumen awal disusun langsung di Workspace menggunakan format resmi — tanpa unggah PDF manual." class="max-w-2xl">
                <div class="space-y-3 mb-5">
                    <div class="fg-tile p-3.5 text-sm text-ink-800">1. Surat Pemberitahuan Cabang</div>
                    <div class="fg-tile p-3.5 text-sm text-ink-800">2. Berita Acara Pengenalan HMI <span class="text-xs text-ink-500">(Format Berita Acara)</span></div>
                    <div class="fg-tile p-3.5 text-sm text-ink-800">3. Berita Acara Rapat Harian LK I <span class="text-xs text-ink-500">(Format Berita Acara)</span></div>
                </div>
                <form method="POST" action="{{ route('lk1.mulai-draf') }}">
                    @csrf
                    <x-ui.tombol type="submit" class="max-sm:w-full">Mulai susun pengajuan di Workspace</x-ui.tombol>
                </form>
            </x-ui.kartu>
        @else
            @php
                $tahapList = [
                    1 => 'Ajuan Awal',
                    2 => 'Pendukung Rakor 1',
                    3 => 'Rakor 1',
                    4 => 'Pendukung Rakor 2',
                    5 => 'Rakor 2',
                    6 => 'SK BPL',
                    7 => 'Pelaksanaan',
                    8 => 'Berita Acara Akhir',
                ];
                $tahapNow = $aktif->nomorTahap();

                $menungguSiapa = match (true) {
                    $aktif->status === 'menunggu_sk' => 'Admin BPL',
                    $aktif->status === 'ajuan', str_starts_with($aktif->status, 'tinjau_') => 'Admin Pembinaan Anggota',
                    default => null,
                };
                $perluPerbaikan = str_starts_with($aktif->status, 'revisi_');
                $catatanPerbaikan = $perluPerbaikan ? $aktif->riwayat->first()?->keterangan : null;
            @endphp

            {{-- Posisi pengajuan saat ini (8 Tahap) --}}
            <section class="fg-card mb-5 p-4 sm:p-5" aria-label="Posisi pengajuan">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[13px] font-semibold text-ink-600">Tahap {{ $tahapNow }} dari 8: {{ $tahapList[$tahapNow] }}</span>
                    @if($menungguSiapa)
                        <x-ui.status>Menunggu {{ $menungguSiapa }}</x-ui.status>
                    @else
                        <x-ui.status :nada="$perluPerbaikan ? 'bahaya' : 'menunggu'">{{ $perluPerbaikan ? 'Perlu Anda perbaiki' : 'Giliran Anda' }}</x-ui.status>
                    @endif
                </div>
                <h2 class="mt-1.5 text-lg font-semibold leading-snug text-ink-950">{{ $aktif->labelStatus() }}</h2>
                @if($aktif->tanggal_mulai)
                    <p class="mt-1 text-[13px] text-ink-600">
                        Pelaksanaan LK I: <span class="tabular-nums">{{ $aktif->tanggal_mulai->format('d/m/Y') }} – {{ $aktif->tanggal_selesai?->format('d/m/Y') }}</span>, {{ $aktif->tempat }}
                    </p>
                @endif

                {{-- HP: bilah ringkas --}}
                <div class="fg-steps mt-4 md:hidden" aria-hidden="true">
                    @foreach($tahapList as $no => $lbl)
                        <span class="{{ $no < $tahapNow ? 'lewat' : ($no === $tahapNow ? 'kini' : '') }}"></span>
                    @endforeach
                </div>
                @if($tahapNow < 8)
                    <p class="mt-2 text-[13px] text-ink-600 md:hidden">Berikutnya: {{ $tahapList[$tahapNow + 1] }}</p>
                @endif

                {{-- Layar lebar: kedelapan tahap --}}
                <ol class="fg-path mt-6 max-md:hidden">
                    @foreach($tahapList as $no => $lbl)
                        <li class="{{ $no < $tahapNow ? 'lulus' : ($no === $tahapNow ? 'berikut' : '') }}" @if($no === $tahapNow) aria-current="step" @endif>
                            <span class="titik text-sm font-semibold">
                                @if($no < $tahapNow)<x-ui.ikon nama="centang" class="w-4 h-4" :tebal="2.4" /><span class="sr-only">Selesai</span>@else{{ $no }}@endif
                            </span>
                            <span class="px-1 {{ $no === $tahapNow ? 'font-semibold' : '' }}">{{ $lbl }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="grid items-start gap-5 lg:grid-cols-12">
                <div class="min-w-0 space-y-5 lg:col-span-7">
                    @if($catatanPerbaikan)
                        <x-ui.pemberitahuan nada="bahaya">
                            <strong class="font-semibold">{{ $aktif->riwayat->first()->aksi }}</strong>
                            <div class="mt-0.5 break-words">{{ $catatanPerbaikan }}</div>
                        </x-ui.pemberitahuan>
                    @endif

                    {{-- TAHAP 1: AJUAN AWAL --}}
                    @if(in_array($aktif->status, ['draf', 'revisi_ajuan'], true))
                        <x-ui.kartu :judul="$aktif->status === 'revisi_ajuan' ? 'Perbaiki & kirim ulang pengajuan awal' : 'Susun 3 dokumen pengajuan awal di Workspace'"
                                    keterangan="Buka masing-masing dokumen di Workspace, sesuaikan isinya, lalu klik Simpan & Lampirkan. Setelah ketiganya Siap, kirim ke Admin Pembinaan Anggota.">
                            @error('dokumen')<x-ui.pemberitahuan nada="bahaya" class="mb-4">{{ $message }}</x-ui.pemberitahuan>@enderror
                            <form method="POST" action="{{ route('lk1.ajuan') }}" enctype="multipart/form-data" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="pengajuan_id" value="{{ $aktif->id }}">
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'surat_pengajuan', 'label' => '1. Surat Pemberitahuan Cabang'])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'ba_pengenalan_hmi', 'label' => '2. Berita Acara Pengenalan HMI'])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'ba_rapat_harian_lk1', 'label' => '3. Berita Acara Rapat Harian LK I'])
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <x-ui.tombol type="submit" class="max-sm:w-full">{{ $aktif->status === 'revisi_ajuan' ? 'Kirim ulang pengajuan' : 'Kirim pengajuan LK I' }}</x-ui.tombol>
                                    @if($aktif->status === 'draf')
                                        <x-ui.tombol type="submit" form="form-batal-draf-lk1" varian="sekunder" class="text-danger-700 max-sm:w-full">Batalkan draf</x-ui.tombol>
                                    @endif
                                </div>
                            </form>
                            @if($aktif->status === 'draf')
                                <form id="form-batal-draf-lk1" method="POST" action="{{ route('lk1.batal-draf', $aktif) }}" class="hidden"
                                      data-konfirmasi="Batalkan draf pengajuan LK I ini? Seluruh dokumen draf yang belum dikirim akan dihapus."
                                      data-konfirmasi-judul="Batalkan Draf LK I"
                                      data-konfirmasi-tombol="Ya, Batalkan Draf"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                        </x-ui.kartu>

                    {{-- TAHAP 2: PENDUKUNG RAKOR 1 --}}
                    @elseif(in_array($aktif->status, ['isi_pendukung_rakor1', 'revisi_pendukung_rakor1'], true))
                        <x-ui.kartu judul="Dokumen Pendukung Rakor 1" keterangan="Unggah PDF Proposal Kegiatan dan susun 3 surat lainnya langsung di Workspace. Khusus Pengajuan Delegasi akan diteruskan ke seluruh Komisariat.">
                            @error('dokumen')<x-ui.pemberitahuan nada="bahaya" class="mb-4">{{ $message }}</x-ui.pemberitahuan>@enderror
                            <form method="POST" action="{{ route('lk1.pendukung-rakor1', $aktif) }}" enctype="multipart/form-data" class="space-y-3.5">
                                @csrf
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'proposal_lk1', 'label' => '1. Proposal Kegiatan LK I', 'pdfOnly' => true])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'susunan_panitia', 'label' => '2. Susunan Panitia LK I'])
                                @include('lk1.partials.slot-workspace', [
                                    'pengajuan' => $aktif,
                                    'slot' => 'pengajuan_delegasi',
                                    'label' => '3. Pengajuan Delegasi',
                                    'infoKhusus' => 'Khusus surat Pengajuan Delegasi akan dikirimkan otomatis ke seluruh Komisariat. Berkas lain dikirim ke Admin Pembinaan Anggota.',
                                ])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'permohonan_sk_sc_oc', 'label' => '4. Permohonan SK SC/OC'])
                                <x-ui.tombol type="submit" class="max-sm:w-full">Kirim Pendukung Rakor 1</x-ui.tombol>
                            </form>
                        </x-ui.kartu>

                    {{-- TAHAP 3 & 5: RENCANA RAKOR 1 / RAKOR 2 --}}
                    @elseif(in_array($aktif->status, ['isi_rakor1', 'revisi_rakor1', 'isi_rakor2', 'revisi_rakor2'], true))
                        @php
                            $rkKe = str_contains($aktif->status, 'rakor1') ? 1 : 2;
                            $revisi = str_starts_with($aktif->status, 'revisi_');
                        @endphp
                        <x-ui.kartu :judul="$revisi ? 'Jadwal pengganti atau perbaikan Rakor '.$rkKe : 'Rencana Rapat Koordinasi '.$rkKe">
                            <form method="POST" action="{{ route('lk1.rakor.rencana', [$aktif, $rkKe]) }}" class="space-y-4">
                                @csrf
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <x-ui.isian nama="tanggal" type="date" label="Tanggal Rakor" required />
                                    <x-ui.isian nama="waktu" label="Waktu" placeholder="14:00 WIB" maxlength="30" required />
                                </div>
                                <x-ui.isian nama="tempat" label="Tempat atau tautan rapat" placeholder="Sekretariat Cabang / Google Meet" maxlength="200" required />
                                @if($revisi)
                                    <x-ui.isian nama="alasan_pengganti" type="textarea" label="Alasan jadwal pengganti" rows="2" maxlength="400" required />
                                @endif
                                <x-ui.tombol type="submit" class="max-sm:w-full">Kirim rencana Rakor {{ $rkKe }}</x-ui.tombol>
                            </form>
                        </x-ui.kartu>

                    {{-- TAHAP 3 & 5: LAPORKAN PELAKSANAAN RAKOR 1 / RAKOR 2 --}}
                    @elseif(in_array($aktif->status, ['rakor1_disetujui', 'revisi_hasil_rakor1', 'rakor2_disetujui', 'revisi_hasil_rakor2'], true))
                        @php
                            $rkKe = str_contains($aktif->status, 'rakor1') ? 1 : 2;
                            $dokRakorSiap = $aktif->dokumenTahap->contains(fn ($d) => $d->jenis === 'hasil_rakor'.$rkKe && $d->berkas);
                        @endphp
                        <x-ui.kartu judul="Laporkan pelaksanaan Rakor {{ $rkKe }}">
                            <div x-data="{
                                    hasil: 'terlaksana',
                                    ubahAgenda: false,
                                    dokSiap: false,
                                    sedangKirim: false,
                                    tglMulai: '',
                                    tglSelesai: '',
                                    tempatLk1: '',
                                    tglMulaiAsli: '',
                                    tglSelesaiAsli: '',
                                    tempatAsli: '',
                                    init() {
                                        this.hasil = this.$el.dataset.hasil || 'terlaksana';
                                        this.ubahAgenda = this.$el.dataset.ubah === '1';
                                        this.dokSiap = this.$el.dataset.dokSiap === '1';
                                        this.tglMulaiAsli = this.$el.dataset.tglMulaiAsli || '';
                                        this.tglSelesaiAsli = this.$el.dataset.tglSelesaiAsli || '';
                                        this.tempatAsli = this.$el.dataset.tempatAsli || '';
                                        this.tglMulai = this.$el.dataset.tglMulai || this.tglMulaiAsli;
                                        this.tglSelesai = this.$el.dataset.tglSelesai || this.tglSelesaiAsli;
                                        this.tempatLk1 = this.$el.dataset.tempat || this.tempatAsli;
                                    },
                                    konfirmasiKirimRakor2(ev) {
                                        if (this.sedangKirim) return;
                                        const targetForm = document.getElementById('form-lapor-rakor-2')
                                            || this.$refs.formRakor2
                                            || (ev && ev.currentTarget && ev.currentTarget.tagName === 'FORM' ? ev.currentTarget : null);
                                        if (!targetForm) return;
                                        if (!this.dokSiap) {
                                            window.tampilPesan && window.tampilPesan({
                                                judul: 'Berita Acara Rakor 2 Belum Dibuat',
                                                pesan: 'Susun Berita Acara Rakor 2 terlebih dahulu di Workspace (klik Tulis di Workspace lalu Simpan & Lampirkan) sebelum mengirim.',
                                                tombol: 'Mengerti',
                                                jenis: 'bahaya'
                                            });
                                            return;
                                        }
                                        if (this.ubahAgenda && (!this.tglMulai || !this.tglSelesai || !this.tempatLk1.trim())) {
                                            window.tampilPesan && window.tampilPesan({
                                                judul: 'Jadwal Perubahan Belum Lengkap',
                                                pesan: 'Lengkapi tanggal mulai, tanggal selesai, dan tempat pelaksanaan LK I jika agenda diubah.',
                                                tombol: 'Mengerti'
                                            });
                                            return;
                                        }
                                        if (this.ubahAgenda && this.tglSelesai < this.tglMulai) {
                                            window.tampilPesan && window.tampilPesan({
                                                judul: 'Tanggal Tidak Valid',
                                                pesan: 'Tanggal selesai pelaksanaan LK I tidak boleh lebih awal dari tanggal mulai.',
                                                tombol: 'Mengerti'
                                            });
                                            return;
                                        }
                                        const pesan = this.ubahAgenda
                                            ? 'Anda memilih MENGUBAH jadwal pelaksanaan LK I menjadi ' + this.tglMulai + ' s.d. ' + this.tglSelesai + ' (' + this.tempatLk1 + '). Kalender & Agenda publik akan ikut diperbarui. Lanjutkan kirim Berita Acara Rakor 2?'
                                            : 'Apakah agenda pelaksanaan LK I TIDAK diubah dan tetap pada jadwal ' + (this.tglMulaiAsli || '-') + ' s.d. ' + (this.tglSelesaiAsli || '-') + (this.tempatAsli ? ' (' + this.tempatAsli + ')' : '') + '? Klik Ya, Kirim Berita Acara jika jadwal tetap, atau klik Batal untuk mengubah agenda.';
                                        const kirimAsli = () => {
                                            this.sedangKirim = true;
                                            targetForm.dataset.konfirmasiLolos = '1';
                                            HTMLFormElement.prototype.submit.call(targetForm);
                                        };
                                        if (typeof window.tampilKonfirmasi === 'function') {
                                            window.tampilKonfirmasi({
                                                judul: this.ubahAgenda ? 'Konfirmasi Perubahan Agenda LK I' : 'Konfirmasi Agenda Pelaksanaan LK I',
                                                pesan: pesan,
                                                tombol: 'Ya, Kirim Berita Acara',
                                                jenis: 'utama',
                                                aksi: kirimAsli,
                                            });
                                        } else {
                                            kirimAsli();
                                        }
                                    }
                                }"
                                data-hasil="{{ old('hasil') === 'tidak_terlaksana' ? 'tidak_terlaksana' : 'terlaksana' }}"
                                data-ubah="{{ old('ubah_agenda') ? '1' : '0' }}"
                                data-dok-siap="{{ $dokRakorSiap ? '1' : '0' }}"
                                data-tgl-mulai-asli="{{ $aktif->tanggal_mulai?->format('Y-m-d') ?? '' }}"
                                data-tgl-selesai-asli="{{ $aktif->tanggal_selesai?->format('Y-m-d') ?? '' }}"
                                data-tempat-asli="{{ $aktif->tempat ?? '' }}"
                                data-tgl-mulai="{{ old('tanggal_mulai', $aktif->tanggal_mulai?->format('Y-m-d') ?? '') }}"
                                data-tgl-selesai="{{ old('tanggal_selesai', $aktif->tanggal_selesai?->format('Y-m-d') ?? '') }}"
                                data-tempat="{{ old('tempat', $aktif->tempat ?? '') }}">
                                <div class="fg-tabs mb-5" role="group" aria-label="Hasil Rakor">
                                    <button type="button" class="fg-tab" @click="hasil = 'terlaksana'" x-bind:class="hasil === 'terlaksana' && 'aktif'" x-bind:aria-pressed="hasil === 'terlaksana'">Terlaksana</button>
                                    <button type="button" class="fg-tab" @click="hasil = 'tidak_terlaksana'" x-bind:class="hasil === 'tidak_terlaksana' && 'aktif'" x-bind:aria-pressed="hasil === 'tidak_terlaksana'">Tidak terlaksana</button>
                                </div>

                                <form id="form-lapor-rakor-{{ $rkKe }}" x-ref="formRakor{{ $rkKe }}" x-show="hasil === 'terlaksana'" method="POST" action="{{ route('lk1.rakor.lapor', [$aktif, $rkKe]) }}" enctype="multipart/form-data" class="space-y-4"
                                      @if($rkKe === 2) novalidate @submit.prevent="konfirmasiKirimRakor2($event)" @endif>
                                    @csrf
                                    <input type="hidden" name="hasil" value="terlaksana">
                                    @error('dokumen_hasil')<x-ui.pemberitahuan nada="bahaya">{{ $message }}</x-ui.pemberitahuan>@enderror
                                    @include('lk1.partials.slot-workspace', [
                                        'pengajuan' => $aktif,
                                        'slot' => 'hasil_rakor'.$rkKe,
                                        'inputName' => 'dokumen_hasil',
                                        'label' => 'Berita Acara Rakor '.$rkKe,
                                    ])
                                    @if($rkKe === 1)
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <x-ui.isian nama="tanggal_mulai" type="date" label="Tanggal mulai LK I" :nilai="$aktif->tanggal_mulai?->format('Y-m-d')" required />
                                            <x-ui.isian nama="tanggal_selesai" type="date" label="Tanggal selesai LK I" :nilai="$aktif->tanggal_selesai?->format('Y-m-d')" required />
                                        </div>
                                        <x-ui.isian nama="tempat" label="Tempat pelaksanaan LK I" :nilai="$aktif->tempat" required />
                                    @else
                                        {{-- Fitur Kalender Opsional Ubah Agenda LK I di Rakor 2 --}}
                                        <div class="fg-tile p-4 space-y-3">
                                            <label class="flex items-start gap-3 cursor-pointer">
                                                <input type="checkbox" name="ubah_agenda" value="1" x-model="ubahAgenda" class="mt-0.5 h-4 w-4 accent-hmi-700 shrink-0">
                                                <span class="min-w-0">
                                                    <span class="block text-sm font-semibold text-ink-950">Ubah agenda / jadwal pelaksanaan LK I (opsional)</span>
                                                    <span class="block text-xs text-ink-600 mt-0.5">
                                                        Jadwal saat ini: <strong class="tabular-nums">{{ $aktif->tanggal_mulai?->format('d/m/Y') ?? '-' }} – {{ $aktif->tanggal_selesai?->format('d/m/Y') ?? '-' }}</strong> ({{ $aktif->tempat ?? '-' }}). Centang hanya jika Rakor 2 memutuskan perubahan tanggal/tempat.
                                                    </span>
                                                </span>
                                            </label>
                                            <div x-show="ubahAgenda" x-cloak class="space-y-3 pt-2 border-t border-line-200">
                                                <div class="grid gap-3 sm:grid-cols-2">
                                                    <div>
                                                        <label for="rk2-tanggal_mulai" class="fg-label">Tanggal mulai baru (Kalender)</label>
                                                        <input id="rk2-tanggal_mulai" name="tanggal_mulai" type="date" x-model="tglMulai" class="fg-input">
                                                    </div>
                                                    <div>
                                                        <label for="rk2-tanggal_selesai" class="fg-label">Tanggal selesai baru (Kalender)</label>
                                                        <input id="rk2-tanggal_selesai" name="tanggal_selesai" type="date" x-model="tglSelesai" class="fg-input">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label for="rk2-tempat" class="fg-label">Tempat pelaksanaan LK I</label>
                                                    <input id="rk2-tempat" name="tempat" type="text" x-model="tempatLk1" maxlength="200" class="fg-input">
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                    <x-ui.tombol type="submit" class="max-sm:w-full" x-bind:disabled="sedangKirim">
                                        <span x-show="!sedangKirim">Kirim Berita Acara Rakor {{ $rkKe }}</span>
                                        <span x-show="sedangKirim" x-cloak>Mengirim Berita Acara…</span>
                                    </x-ui.tombol>
                                </form>

                                <form x-show="hasil === 'tidak_terlaksana'" x-cloak method="POST" action="{{ route('lk1.rakor.lapor', [$aktif, $rkKe]) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="hasil" value="tidak_terlaksana">
                                    <x-ui.isian nama="alasan_tidak_terlaksana" type="textarea" label="Alasan tidak terlaksana" rows="3" minlength="5" maxlength="400" bantuan="Setelah dikirim, Anda diminta mengisi jadwal pengganti." required />
                                    <x-ui.tombol type="submit" varian="bahaya" class="max-sm:w-full">Laporkan tidak terlaksana</x-ui.tombol>
                                </form>
                            </div>
                        </x-ui.kartu>

                    {{-- TAHAP 4: PENDUKUNG RAKOR 2 --}}
                    @elseif(in_array($aktif->status, ['isi_pendukung_rakor2', 'revisi_pendukung_rakor2'], true))
                        @php
                            $mentorTersimpan = array_values(array_unique(array_filter(array_map('intval', (array) old('mentor_ids', $aktif->data['mentor_ids'] ?? [])))));
                            $dokMentorAda = $aktif->dokumenTahap->first(fn ($d) => $d->jenis === 'daftar_mentor' && $d->berkas);
                            $kaderJson = $kaderMentorList->map(fn ($k) => [
                                'id' => (int) $k->id,
                                'nama' => (string) $k->nama,
                                'komisariat' => (string) ($k->komisariat?->namaSingkat() ?? '-'),
                                'jenjang' => implode(', ', $k->jenjangUnik()) ?: 'Kader',
                            ])->values();
                            $rakor2Init = [
                                'pengajuanId' => (int) $aktif->id,
                                'fiksasi' => (string) old('fiksasi_peserta', $aktif->data['fiksasi_peserta'] ?? ''),
                                'mentorTerpilih' => $mentorTersimpan,
                                'drafUrl' => route('lk1.pendukung-rakor2.draf', $aktif),
                                'semuaKader' => $kaderJson,
                            ];
                        @endphp
                        <script type="application/json" id="lk1-rakor2-init">@json($rakor2Init)</script>

                        <x-ui.pemberitahuan>
                            Pendaftaran peserta LK I sudah dibuka untuk umum. Periksa pendaftar di menu
                            <a href="{{ route('pendaftar-lk1.index') }}" class="font-semibold underline">Pendaftar LK I</a>.
                        </x-ui.pemberitahuan>

                        <x-ui.kartu judul="Data Pendukung Rakor 2" keterangan="Isi jumlah peserta pasti, pilih daftar mentor (bisa lebih dari 1) dari data Kader, dan lengkapi 3 dokumen di Workspace. Isian tersimpan otomatis agar tidak hilang saat membuka Workspace.">
                            @error('dokumen')<x-ui.pemberitahuan nada="bahaya" class="mb-4">{{ $message }}</x-ui.pemberitahuan>@enderror
                            @error('fiksasi_peserta')<x-ui.pemberitahuan nada="bahaya" class="mb-4">{{ $message }}</x-ui.pemberitahuan>@enderror

                            <form method="POST" action="{{ route('lk1.pendukung-rakor2', $aktif) }}" enctype="multipart/form-data" novalidate class="space-y-4"
                                  x-data="{
                                      pengajuanId: 0,
                                      fiksasi: '',
                                      semuaKader: [],
                                      mentorTerpilih: [],
                                      pilihId: '',
                                      drafUrl: '',
                                      statusSimpan: '',
                                      _timerDraf: null,
                                      init() {
                                          let cfg = {};
                                          try {
                                              const el = document.getElementById('lk1-rakor2-init');
                                              cfg = el ? JSON.parse(el.textContent || '{}') : {};
                                          } catch (_) {}
                                          this.pengajuanId = Number(cfg.pengajuanId || 0);
                                          this.drafUrl = String(cfg.drafUrl || '');
                                          this.semuaKader = Array.isArray(cfg.semuaKader) ? cfg.semuaKader : [];
                                          this.fiksasi = String(cfg.fiksasi || '');
                                          this.mentorTerpilih = Array.isArray(cfg.mentorTerpilih) ? cfg.mentorTerpilih.map(Number).filter(Boolean) : [];

                                          // Pulihkan cadangan lokal bila server belum sempat menerima draf
                                          try {
                                              const raw = localStorage.getItem(this.storageKey());
                                              if (raw) {
                                                  const cached = JSON.parse(raw);
                                                  let perluSinkron = false;
                                                  if (!this.fiksasi && cached.fiksasi) {
                                                      this.fiksasi = String(cached.fiksasi);
                                                      perluSinkron = true;
                                                  }
                                                  if (this.mentorTerpilih.length === 0 && Array.isArray(cached.mentorTerpilih) && cached.mentorTerpilih.length > 0) {
                                                      const validIds = new Set(this.semuaKader.map(k => Number(k.id)));
                                                      this.mentorTerpilih = cached.mentorTerpilih.map(Number).filter(id => validIds.has(id));
                                                      if (this.mentorTerpilih.length > 0) perluSinkron = true;
                                                  }
                                                  if (perluSinkron) this.simpanDraf(true);
                                              }
                                          } catch (_) {}
                                      },
                                      storageKey() {
                                          return 'pabpl_lk1_rakor2_draf_' + this.pengajuanId;
                                      },
                                      simpanCadanganLokal() {
                                          try {
                                              localStorage.setItem(this.storageKey(), JSON.stringify({
                                                  fiksasi: this.fiksasi,
                                                  mentorTerpilih: this.mentorTerpilih,
                                              }));
                                          } catch (_) {}
                                      },
                                      jadwalkanSimpanDraf() {
                                          this.simpanCadanganLokal();
                                          clearTimeout(this._timerDraf);
                                          this._timerDraf = setTimeout(() => this.simpanDraf(true), 350);
                                      },
                                      simpanDraf(segera = false) {
                                          clearTimeout(this._timerDraf);
                                          this.simpanCadanganLokal();
                                          if (!this.drafUrl) return;
                                          const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content')
                                              || this.$el.querySelector('input[name=_token]')?.value
                                              || '';
                                          this.statusSimpan = 'menyimpan';
                                          const payload = {
                                              fiksasi_peserta: this.fiksasi === '' ? null : Number(this.fiksasi),
                                              mentor_ids: this.mentorTerpilih,
                                          };
                                          fetch(this.drafUrl, {
                                              method: 'POST',
                                              credentials: 'same-origin',
                                              keepalive: true,
                                              headers: {
                                                  'Content-Type': 'application/json',
                                                  'Accept': 'application/json',
                                                  'X-CSRF-TOKEN': csrf,
                                              },
                                              body: JSON.stringify(payload),
                                          })
                                              .then(r => r.ok ? r.json() : Promise.reject())
                                              .then(() => { this.statusSimpan = 'tersimpan'; })
                                              .catch(() => { this.statusSimpan = 'gagal'; });
                                      },
                                      tambahMentor() {
                                          const rawVal = this.pilihId || this.$refs.selectMentor?.value || '';
                                          const id = Number(rawVal);
                                          if (!id) return;
                                          if (!this.mentorTerpilih.includes(id)) {
                                              this.mentorTerpilih = [...this.mentorTerpilih, id];
                                          }
                                          this.pilihId = '';
                                          if (this.$refs.selectMentor) this.$refs.selectMentor.value = '';
                                          this.simpanDraf(true);
                                      },
                                      hapusMentor(id) {
                                          const target = Number(id);
                                          this.mentorTerpilih = this.mentorTerpilih.filter(x => Number(x) !== target);
                                          this.simpanDraf(true);
                                      },
                                      infoKader(id) {
                                          return this.semuaKader.find(k => Number(k.id) === Number(id)) || { nama: 'Kader #' + id, komisariat: '-', jenjang: '-' };
                                      },
                                      validasiDanKirim(form) {
                                          const raw = String(this.fiksasi || '').trim();
                                          const n = Number(raw);
                                          if (!raw || !/^\d+$/.test(raw) || !Number.isInteger(n) || n < 1 || n > 500) {
                                              window.tampilPesan && window.tampilPesan({
                                                  judul: 'Jumlah Peserta Belum Valid',
                                                  pesan: 'Isi kolom Jumlah peserta LK I yang sudah pasti dengan angka bulat antara 1 sampai 500 orang.',
                                                  tombol: 'Perbaiki'
                                              });
                                              return;
                                          }
                                          try { localStorage.removeItem(this.storageKey()); } catch (_) {}
                                          form.submit();
                                      }
                                  }"
                                  @click="if ($event.target.closest('a[href*=\'/workspace/editor\']')) simpanDraf(true)"
                                  @submit.prevent="validasiDanKirim($el)">
                                @csrf
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                        <label for="fiksasi_peserta" class="fg-label mb-0">Jumlah peserta LK I yang sudah pasti *</label>
                                        <span x-show="statusSimpan === 'menyimpan'" x-cloak class="text-xs text-ink-500">Menyimpan draf…</span>
                                        <span x-show="statusSimpan === 'tersimpan'" x-cloak class="text-xs font-medium text-hmi-700">Draf tersimpan otomatis</span>
                                    </div>
                                    <input id="fiksasi_peserta"
                                           name="fiksasi_peserta"
                                           type="text"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           x-model="fiksasi"
                                           @input="fiksasi = String($event.target.value || '').replace(/[^0-9]/g, '').slice(0, 3); jadwalkanSimpanDraf()"
                                           @blur="simpanDraf(true)"
                                           @wheel.prevent
                                           @keydown.up.prevent
                                           @keydown.down.prevent
                                           placeholder="Contoh: 35"
                                           class="fg-input tabular-nums">
                                    <p class="fg-hint">Masukkan angka 1–500. Otomatis tersimpan &amp; terkunci dari perubahan saat layar digeser/scroll.</p>
                                </div>

                                {{-- Kolom Baru: File List Mentor (Dropdown multi-pilihan dari Data Kader + autosave) --}}
                                <div class="fg-tile p-3.5 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-sm font-semibold text-ink-950">1. File List Mentor</span>
                                                <span x-show="mentorTerpilih.length > 0" x-cloak class="inline-flex items-center rounded-full bg-hmi-100 px-2.5 py-0.5 text-xs font-semibold text-hmi-800 tabular-nums" x-text="mentorTerpilih.length + ' mentor terpilih'"></span>
                                            </div>
                                            <p class="text-xs text-ink-600 mt-0.5">Pilih satu per satu kader dari dropdown di bawah (bisa memilih lebih dari 1 mentor). Daftar otomatis tersimpan dan dibuat menjadi PDF lampiran.</p>
                                        </div>
                                        @if($dokMentorAda)
                                            <x-ui.tombol varian="sekunder" kecil ikon="dokumen" :href="route('berkas.dokumen', $dokMentorAda->berkas)" data-pdf-preview data-pdf-judul="Daftar Mentor LK I">Lihat PDF Mentor</x-ui.tombol>
                                        @endif
                                    </div>
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <select x-ref="selectMentor"
                                                aria-label="Pilih kader sebagai mentor"
                                                x-model="pilihId"
                                                @change="tambahMentor()"
                                                class="fg-input flex-1">
                                            <option value="">— Pilih kader untuk ditambahkan ke daftar mentor —</option>
                                            @foreach($kaderMentorList as $km)
                                                @php
                                                    $kmKom = $km->komisariat?->namaSingkat() ?? '-';
                                                    $kmJenjang = implode(', ', $km->jenjangUnik()) ?: 'Kader';
                                                @endphp
                                                <option value="{{ (int) $km->id }}" :disabled="mentorTerpilih.includes({{ (int) $km->id }})">
                                                    {{ $km->nama }} ({{ $kmKom }} · {{ $kmJenjang }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="button" @click="tambahMentor()" class="fg-btn-secondary shrink-0 cursor-pointer">+ Tambah Mentor</button>
                                    </div>
                                    <div x-show="mentorTerpilih.length > 0" x-cloak class="flex flex-wrap gap-2">
                                        <template x-for="(mid, idx) in mentorTerpilih" :key="'mentor-' + mid">
                                            <span class="inline-flex items-center gap-1.5 rounded-xl border border-hmi-200 bg-hmi-50 px-3 py-1.5 text-xs font-medium text-hmi-900">
                                                <input type="hidden" name="mentor_ids[]" :value="mid">
                                                <span class="font-semibold tabular-nums text-hmi-700" x-text="(idx + 1) + '.'"></span>
                                                <span x-text="infoKader(mid).nama + ' (' + infoKader(mid).komisariat + ')'"></span>
                                                <button type="button" @click="hapusMentor(mid)" class="ml-0.5 text-ink-500 hover:text-danger-700 font-bold cursor-pointer" aria-label="Hapus mentor">&times;</button>
                                            </span>
                                        </template>
                                    </div>
                                    <p x-show="mentorTerpilih.length === 0" class="text-xs text-ink-500">Belum ada mentor dipilih. Anda dapat memilih beberapa kader sekaligus dari dropdown di atas.</p>
                                </div>

                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'konsep_lk1', 'label' => '2. Konsep Pelaksanaan LK I'])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'surat_permohonan_mot', 'label' => '3. Surat Permohonan Master of Training (MoT)'])
                                @include('lk1.partials.slot-workspace', ['pengajuan' => $aktif, 'slot' => 'surat_permohonan_screener', 'label' => '4. Surat Permohonan Screener'])
                                <x-ui.tombol type="submit" class="max-sm:w-full">Kirim data Pendukung Rakor 2</x-ui.tombol>
                            </form>
                        </x-ui.kartu>

                    {{-- TAHAP 7 & 8: PELAKSANAAN & BERITA ACARA PELAKSANAAN LK I --}}
                    @elseif(in_array($aktif->status, ['berjalan', 'tinjau_laporan', 'revisi_laporan'], true))
                        @php
                            $jmlPeserta = $aktif->penilaian->count();
                            $namaKoordMot = $aktif->skMot()?->anggota['koordinator_nama'] ?? 'Koordinator MoT';
                            $sudahKunci = $aktif->penilaian_dikunci_at !== null;
                            $sudahSkLulus = $aktif->sk_kelulusan_berkas_id !== null;
                            $sertifikatLengkap = $aktif->semuaPesertaLulusBersertifikat();
                            $syarat = [
                                [$jmlPeserta > 0, 'Peserta LK I terverifikasi', 'Komisariat', $jmlPeserta.' peserta'],
                                [$sudahKunci, 'Penilaian dan kunci kelulusan', 'Koordinator MoT', $sudahKunci ? 'Sudah dikunci' : 'Belum dikunci'],
                                [$sudahSkLulus, 'SK Kelulusan LK I (PDF)', 'Koordinator MoT', $sudahSkLulus ? 'Sudah tersedia' : 'Belum tersedia'],
                                [$sertifikatLengkap, 'Sertifikat LK I seluruh peserta lulus', 'Komisariat', $sertifikatLengkap ? 'Lengkap' : ($menungguSertifikat->count() > 0 ? $menungguSertifikat->count().' menunggu unggah' : 'Menunggu kunci MoT')],
                            ];
                            $syaratSelesai = collect($syarat)->filter(fn ($s) => $s[0])->count();
                            $semuaSyaratTerpenuhi = $syaratSelesai === 4;
                        @endphp

                        {{-- Syarat penyelesaian LK I --}}
                        <x-ui.kartu judul="Syarat penyelesaian LK I" :keterangan="$syaratSelesai.' dari 4 selesai · Koordinator MoT: '.$namaKoordMot">
                            <ul class="fg-list">
                                @foreach($syarat as [$beres, $judulSyarat, $penanggung, $ket])
                                    <li class="flex items-start gap-3">
                                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $beres ? 'bg-hmi-700 text-white' : 'border-2 border-line-400' }}">
                                            @if($beres)<x-ui.ikon nama="centang" class="w-3.5 h-3.5" :tebal="3" />@endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm font-medium leading-snug text-ink-950">{{ $judulSyarat }}</div>
                                            <div class="mt-0.5 text-[13px] text-ink-600">{{ $penanggung }}</div>
                                        </div>
                                        <div class="max-w-[45%] shrink-0 text-right text-[13px] font-semibold {{ $beres ? 'text-hmi-700' : 'text-peach-700' }}">
                                            @if($loop->first && ! $beres)
                                                <a href="{{ route('pendaftar-lk1.index') }}" class="underline">Tambah peserta</a>
                                            @else
                                                {{ $ket }}
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.kartu>

                        {{-- Upload Sertifikat LK I peserta lulus (M3) --}}
                        @if($menungguSertifikat->isNotEmpty())
                            <x-ui.kartu judul="Unggah Sertifikat LK I Peserta Lulus ({{ $menungguSertifikat->count() }})" keterangan="Berita Acara Pelaksanaan LK I baru terbuka setelah semua peserta lulus memiliki sertifikat resmi.">
                                <div class="fg-list">
                                    @foreach($menungguSertifikat as $s)
                                        <form method="POST" action="{{ route('lk1.sertifikat-peserta', $s) }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                            @csrf
                                            <x-padat.kolom :label="$s->kader?->nama ?? 'Peserta'" name="berkas" jenis="file" accept="application/pdf,.pdf" wajib pembungkus="flex-1" />
                                            <x-ui.tombol type="submit" varian="sekunder" class="shrink-0 sm:min-h-11">Unggah PDF</x-ui.tombol>
                                        </form>
                                    @endforeach
                                </div>
                            </x-ui.kartu>
                        @endif

                        @if($aktif->status === 'tinjau_laporan')
                            <x-ui.pemberitahuan nada="menunggu">
                                <strong class="font-semibold">Berita Acara Pelaksanaan LK I sedang ditinjau Admin Pembinaan Anggota.</strong>
                                Setelah disetujui, siklus LK I dinyatakan selesai dan seluruh berkas tersimpan di Arsip Dokumen.
                            </x-ui.pemberitahuan>
                        @else
                            {{-- Berita Acara Pelaksanaan LK I (terkunci sampai keempat syarat penyelesaian terpenuhi) --}}
                            <x-ui.kartu judul="Berita Acara Pelaksanaan LK I"
                                        :keterangan="$semuaSyaratTerpenuhi
                                            ? 'Seluruh syarat penyelesaian telah terpenuhi. Susun Berita Acara Pelaksanaan LK I di Workspace lalu kirim ke Admin Pembinaan Anggota.'
                                            : 'Terkunci — lengkapi seluruh 4 syarat penyelesaian LK I di atas terlebih dahulu untuk mengakses Berita Acara Pelaksanaan LK I.'">
                                <form method="POST" action="{{ route('lk1.laporan', $aktif) }}" enctype="multipart/form-data" class="space-y-4">
                                    @csrf
                                    @error('dokumen_laporan')<x-ui.pemberitahuan nada="bahaya">{{ $message }}</x-ui.pemberitahuan>@enderror
                                    @include('lk1.partials.slot-workspace', [
                                        'pengajuan' => $aktif,
                                        'slot' => 'laporan_pelaksanaan',
                                        'inputName' => 'dokumen_laporan',
                                        'label' => 'Berita Acara Pelaksanaan LK I',
                                        'dikunci' => ! $semuaSyaratTerpenuhi,
                                        'pesanKunci' => 'Terkunci hingga ke-4 syarat penyelesaian LK I selesai (' . $syaratSelesai . '/4 terpenuhi).',
                                    ])
                                    @if($semuaSyaratTerpenuhi)
                                        <x-ui.tombol type="submit" class="max-sm:w-full">Kirim Berita Acara Pelaksanaan LK I ke Admin Pembinaan Anggota</x-ui.tombol>
                                    @else
                                        <button type="button" disabled class="fg-btn-secondary w-full opacity-60 cursor-not-allowed">
                                            Lengkapi Syarat Penyelesaian LK I Terlebih Dahulu ({{ $syaratSelesai }}/4)
                                        </button>
                                    @endif
                                </form>
                            </x-ui.kartu>
                        @endif

                    @else
                        <x-ui.kartu judul="Belum ada yang perlu Anda kerjakan">
                            <p class="text-sm leading-relaxed text-ink-700">
                                Pengajuan sedang diperiksa oleh <strong class="text-ink-950">{{ $aktif->status === 'menunggu_sk' ? 'Admin BPL' : 'Admin Pembinaan Anggota' }}</strong>. Anda akan menerima notifikasi begitu ada keputusan.
                            </p>
                        </x-ui.kartu>
                    @endif
                </div>

                {{-- Riwayat Tahap di Kolom Kanan --}}
                <x-ui.kartu judul="Riwayat proses" class="lg:col-span-5">
                    <ol class="pl-1">
                        @foreach($aktif->riwayat->take(5) as $r)
                            @include('lk1.partials.riwayat')
                        @endforeach
                    </ol>
                    @if($aktif->riwayat->count() > 5)
                        <details class="mt-2">
                            <summary class="flex min-h-11 cursor-pointer items-center text-[13px] font-semibold text-hmi-700">Tampilkan {{ $aktif->riwayat->count() - 5 }} riwayat sebelumnya</summary>
                            <ol class="mt-2 pl-1">
                                @foreach($aktif->riwayat->skip(5) as $r)
                                    @include('lk1.partials.riwayat')
                                @endforeach
                            </ol>
                        </details>
                    @endif
                </x-ui.kartu>
            </div>

            {{-- Panel Surat Undangan Pemateri (sinkron otomatis dari Bagian A Konsep Pelaksanaan LK I mulai Tahap 4 s.d. Pelaksanaan) --}}
            @if($aktif->nomorTahap() >= 4 && $aktif->nomorTahap() <= 7)
                @include('lk1.partials.undangan-materi')
            @endif

            {{-- Papan Kanban 3 Kolom Indikator Kesiapan LK I (47 item / 9 divisi — selalu tampil mulai Tahap 1 hingga Tahap 7 Pelaksanaan) --}}
            @if($aktif->tampilkanKanbanKesiapan())
                @include('lk1.partials.kanban-kesiapan')
            @endif
        @endif

    @elseif($tab === 'delegasi')
        {{-- TAB PENGAJUAN DELEGASI MASUK & BALASAN DELEGASI ANTAR KOMISARIAT --}}
        @php
            $kaderKomJson = $kaderKomisariatList->map(fn ($k) => [
                'id' => (int) $k->id,
                'nama' => (string) $k->nama,
                'kampus' => (string) ($k->kampus ?? '-'),
                'jurusan' => (string) ($k->jurusan ?? '-'),
                'jenjang' => implode(', ', $k->jenjangUnik()) ?: 'Kader',
            ])->values();
        @endphp
        <script type="application/json" id="lk1-kader-komisariat-json">@json($kaderKomJson)</script>

        <div class="space-y-6"
             x-data="{
                 modalBalas: false,
                 targetAction: '',
                 targetKomisariat: '',
                 cariKader: '',
                 kaderList: [],
                 kaderDipilih: [],
                 catatanBalas: '',
                 init() {
                     try {
                         const el = document.getElementById('lk1-kader-komisariat-json');
                         this.kaderList = el ? JSON.parse(el.textContent || '[]') : [];
                     } catch (_) {
                         this.kaderList = [];
                     }
                 },
                 bukaModalBalas(btn) {
                     this.targetAction = btn.dataset.action || '';
                     this.targetKomisariat = btn.dataset.komisariat || 'Komisariat Penyelenggara';
                     this.cariKader = '';
                     this.catatanBalas = btn.dataset.catatan || '';
                     try {
                         const arr = JSON.parse(btn.dataset.terpilih || '[]');
                         this.kaderDipilih = Array.isArray(arr) ? arr.map(Number) : [];
                     } catch (_) {
                         this.kaderDipilih = [];
                     }
                     this.modalBalas = true;
                 },
                 kaderTersaring() {
                     const q = this.cariKader.trim().toLowerCase();
                     if (!q) return this.kaderList;
                     return this.kaderList.filter(k =>
                         (k.nama || '').toLowerCase().includes(q)
                         || (k.kampus || '').toLowerCase().includes(q)
                         || (k.jurusan || '').toLowerCase().includes(q)
                     );
                 },
                 toggleKader(id) {
                     const n = Number(id);
                     if (this.kaderDipilih.includes(n)) {
                         this.kaderDipilih = this.kaderDipilih.filter(x => x !== n);
                     } else {
                         this.kaderDipilih.push(n);
                     }
                 },
                 pilihSemuaTersaring() {
                     const ids = this.kaderTersaring().map(k => Number(k.id));
                     const gabung = new Set([...this.kaderDipilih, ...ids]);
                     this.kaderDipilih = Array.from(gabung);
                 },
                 kirimBalasan(form) {
                     if (this.kaderDipilih.length === 0) {
                         window.tampilPesan && window.tampilPesan({
                             judul: 'Pilih Kader Delegasi',
                             pesan: 'Pilih minimal satu kader dari Data Kader komisariat Anda sebelum menyusun surat balasan di Workspace.',
                             tombol: 'Mengerti'
                         });
                         return;
                     }
                     form.submit();
                 }
             }">
            {{-- 1. Permohonan Pengajuan Delegasi dari Komisariat Lain --}}
            <section class="space-y-3" aria-label="Permohonan Pengajuan Delegasi dari Komisariat Lain">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-ink-950">Permohonan Delegasi dari Komisariat Lain ({{ $delegasiMasuk->count() }})</h2>
                        <p class="text-xs text-ink-600 mt-0.5">Balas permohonan melalui Workspace dengan menarik langsung data kader komisariat Anda.</p>
                    </div>
                </div>

                @forelse($delegasiMasuk as $dokDel)
                    @php
                        $balasanSaya = $balasanSayaMap->get($dokDel->pengajuan_id);
                        $jmlBalasanKader = is_array($balasanSaya?->kader_ids) ? count($balasanSaya->kader_ids) : 0;
                    @endphp
                    <x-ui.kartu>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.status nada="berhasil">Pengajuan Delegasi LK I</x-ui.status>
                                    @if($balasanSaya?->berkas)
                                        <x-ui.status nada="khusus">Balasan Terkirim ({{ $jmlBalasanKader }} kader)</x-ui.status>
                                    @elseif($balasanSaya)
                                        <x-ui.status nada="menunggu">Draf Balasan ({{ $jmlBalasanKader }} kader)</x-ui.status>
                                    @endif
                                    <span class="text-xs tabular-nums text-ink-500">{{ $dokDel->updated_at?->format('d/m/Y H:i') }} WIB</span>
                                </div>
                                <h3 class="fg-card-title mt-1.5">{{ $dokDel->pengajuan?->komisariat?->nama ?? 'Komisariat' }}</h3>
                                <p class="fg-card-desc">
                                    @if($dokDel->pengajuan?->tanggal_mulai)
                                        Jadwal LK I: <span class="tabular-nums">{{ $dokDel->pengajuan->tanggal_mulai->format('d/m/Y') }} – {{ $dokDel->pengajuan->tanggal_selesai?->format('d/m/Y') }}</span> &middot; {{ $dokDel->pengajuan->tempat ?? '-' }}
                                    @else
                                        Permohonan delegasi calon peserta LK I dari komisariat penyelenggara.
                                    @endif
                                </p>
                            </div>
                            @if($dokDel->berkas)
                                <div class="flex flex-wrap gap-2 shrink-0">
                                    <a href="{{ route('berkas.dokumen', $dokDel->berkas) }}" data-pdf-preview data-pdf-judul="Pengajuan Delegasi — {{ $dokDel->pengajuan?->komisariat?->namaSingkat() }}" class="fg-btn-secondary fg-btn-sm">Pratinjau Surat</a>
                                    <a href="{{ route('berkas.dokumen', [$dokDel->berkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh PDF</a>
                                    <button type="button"
                                            class="fg-btn-primary fg-btn-sm cursor-pointer"
                                            data-action="{{ route('lk1.delegasi.balas', $dokDel->pengajuan_id) }}"
                                            data-komisariat="{{ $dokDel->pengajuan?->komisariat?->nama ?? 'Komisariat Penyelenggara' }}"
                                            data-terpilih="{{ json_encode($balasanSaya?->kader_ids ?? []) }}"
                                            data-catatan="{{ $balasanSaya?->catatan ?? '' }}"
                                            @click="bukaModalBalas($el)">
                                        {{ $balasanSaya?->berkas ? 'Ubah Balasan di Workspace' : 'Balas di Workspace' }}
                                    </button>
                                    @if($balasanSaya?->berkas)
                                        <a href="{{ route('berkas.dokumen', $balasanSaya->berkas) }}" data-pdf-preview data-pdf-judul="Balasan Delegasi — {{ $dokDel->pengajuan?->komisariat?->namaSingkat() }}" class="fg-btn-secondary fg-btn-sm text-hmi-800">Lihat Balasan</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-ui.kartu>
                @empty
                    <div class="fg-card">
                        <x-ui.kosong judul="Belum ada Pengajuan Delegasi masuk" gambar="amplop">
                            Surat Pengajuan Delegasi LK I dari komisariat lain akan tampil otomatis di sini.
                        </x-ui.kosong>
                    </div>
                @endforelse
            </section>

            {{-- 2. Balasan Delegasi Masuk untuk LK I Milik Komisariat Ini --}}
            @if($balasanDelegasiMasuk->isNotEmpty() || $aktif)
                <section class="space-y-3 pt-2 border-t border-line-200" aria-label="Balasan Delegasi Masuk untuk LK I Anda">
                    <div>
                        <h2 class="text-base font-semibold text-ink-950">Balasan Delegasi Masuk untuk LK I Anda ({{ $balasanDelegasiMasuk->count() }})</h2>
                        <p class="text-xs text-ink-600 mt-0.5">Daftar surat balasan delegasi kader dari komisariat lain untuk agenda LK I komisariat Anda.</p>
                    </div>

                    @forelse($balasanDelegasiMasuk as $balasan)
                        @php $kaderDel = $balasan->kaderDelegasi(); @endphp
                        <x-ui.kartu>
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.status nada="berhasil">Balasan Delegasi</x-ui.status>
                                        <span class="text-xs font-semibold text-hmi-800">{{ $kaderDel->count() }} kader didelegasikan</span>
                                        <span class="text-xs tabular-nums text-ink-500">{{ ($balasan->dikirim_at ?? $balasan->updated_at)?->format('d/m/Y H:i') }} WIB</span>
                                    </div>
                                    <h3 class="fg-card-title">{{ $balasan->komisariatPengirim?->nama ?? 'Komisariat Pengirim' }}</h3>
                                    @if($kaderDel->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($kaderDel as $kd)
                                                <span class="inline-flex items-center rounded-lg border border-hmi-200 bg-hmi-50 px-2.5 py-1 text-xs font-medium text-hmi-900">
                                                    {{ $kd->nama }}@if($kd->kampus) <span class="text-ink-500 ml-1">({{ $kd->kampus }})</span>@endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($balasan->catatan)
                                        <p class="text-xs text-ink-600">Catatan: {{ $balasan->catatan }}</p>
                                    @endif
                                </div>
                                @if($balasan->berkas)
                                    <div class="flex flex-wrap gap-2 shrink-0">
                                        <a href="{{ route('berkas.dokumen', $balasan->berkas) }}" data-pdf-preview data-pdf-judul="Balasan Delegasi — {{ $balasan->komisariatPengirim?->namaSingkat() }}" class="fg-btn-primary fg-btn-sm">Pratinjau Balasan</a>
                                        <a href="{{ route('berkas.dokumen', [$balasan->berkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh PDF</a>
                                    </div>
                                @endif
                            </div>
                        </x-ui.kartu>
                    @empty
                        <div class="fg-card p-5 text-sm text-ink-600">
                            Belum ada komisariat lain yang mengirimkan surat balasan delegasi untuk LK I Anda.
                        </div>
                    @endforelse
                </section>
            @endif

            {{-- Modal Pilih Kader untuk Balasan Delegasi di Workspace --}}
            <x-padat.modal tampil="modalBalas" tutup="modalBalas = false" judul="Balas Pengajuan Delegasi di Workspace" class="sm:max-w-2xl">
                <form id="form-balas-delegasi-lk1" method="POST" :action="targetAction" class="space-y-4" novalidate @submit.prevent="kirimBalasan($el)">
                    @csrf
                    <div class="fg-tile p-3.5 text-sm text-ink-800">
                        <div class="text-xs text-ink-500">Tujuan Surat Balasan</div>
                        <div class="font-semibold text-ink-950 mt-0.5" x-text="targetKomisariat"></div>
                        <p class="text-xs text-ink-600 mt-1">Pilih kader dari Data Kader komisariat Anda. Daftar kader yang dipilih akan otomatis masuk ke isi surat balasan di Workspace.</p>
                    </div>

                    @if($kaderKomisariatList->isEmpty())
                        <x-ui.pemberitahuan nada="bahaya">
                            Belum ada data kader aktif di komisariat Anda. Pastikan kader tercatat di menu <strong>Data Kader</strong> terlebih dahulu.
                        </x-ui.pemberitahuan>
                    @else
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="cari-kader-delegasi" class="fg-label mb-0">Pilih Kader yang Didelegasikan (<span class="tabular-nums font-semibold text-hmi-800" x-text="kaderDipilih.length"></span> dipilih)</label>
                                <div class="flex items-center gap-2 text-xs">
                                    <button type="button" @click="pilihSemuaTersaring()" class="font-semibold text-hmi-700 hover:underline cursor-pointer">Pilih semua</button>
                                    <span class="text-ink-400">&middot;</span>
                                    <button type="button" @click="kaderDipilih = []" class="font-semibold text-ink-600 hover:underline cursor-pointer">Kosongkan</button>
                                </div>
                            </div>

                            <input id="cari-kader-delegasi" type="search" x-model="cariKader" placeholder="Cari nama kader, kampus, atau jurusan..." class="fg-input">

                            <div class="max-h-60 overflow-y-auto rounded-xl border border-line-200 divide-y divide-line-100 bg-white">
                                <template x-for="k in kaderTersaring()" :key="k.id">
                                    <label class="flex items-start gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-canvas transition">
                                        <input type="checkbox"
                                               class="mt-0.5 h-4 w-4 accent-hmi-700 shrink-0"
                                               :checked="kaderDipilih.includes(Number(k.id))"
                                               @change="toggleKader(k.id)">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-medium text-ink-950" x-text="k.nama"></span>
                                            <span class="block text-xs text-ink-600" x-text="k.kampus + ' · ' + k.jurusan + ' (' + k.jenjang + ')'"></span>
                                        </span>
                                    </label>
                                </template>
                                <p x-show="kaderTersaring().length === 0" class="p-4 text-xs text-ink-500 text-center">Tidak ada kader yang cocok dengan pencarian.</p>
                            </div>

                            <template x-for="kid in kaderDipilih" :key="'hid-' + kid">
                                <input type="hidden" name="kader_ids[]" :value="kid">
                            </template>
                        </div>

                        <div>
                            <label for="catatan-balas-delegasi" class="fg-label">Catatan pengantar (opsional)</label>
                            <textarea id="catatan-balas-delegasi" name="catatan" rows="2" maxlength="500" x-model="catatanBalas" placeholder="Contoh: Seluruh delegasi siap mengikuti screening dan forum LK I sesuai jadwal." class="fg-input"></textarea>
                        </div>
                    @endif
                </form>

                <x-slot:kaki>
                    <x-ui.tombol varian="sekunder" @click="modalBalas = false">Batal</x-ui.tombol>
                    @if($kaderKomisariatList->isNotEmpty())
                        <x-ui.tombol type="submit" form="form-balas-delegasi-lk1">Buka Workspace &amp; Susun Balasan</x-ui.tombol>
                    @endif
                </x-slot:kaki>
            </x-padat.modal>
        </div>

    @else
        {{-- TAB DOKUMEN & ARSIP LK I --}}
        <div class="space-y-4">
            @forelse($pengajuanList as $p)
                <x-ui.kartu>
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2 pb-3 border-b border-line-200">
                        <div class="min-w-0">
                            <h2 class="fg-card-title">Pengajuan LK I #{{ $p->id }}</h2>
                            <p class="fg-card-desc">
                                @if($p->tanggal_mulai)Pelaksanaan <span class="tabular-nums">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai?->format('d/m/Y') }}</span> &middot; @endif
                                Dibuat <span class="tabular-nums">{{ $p->created_at?->format('d/m/Y') }}</span>
                            </p>
                        </div>
                        <x-ui.status :nada="['selesai' => 'berhasil', 'ditolak' => 'bahaya'][$p->status] ?? 'menunggu'">{{ $p->labelStatus() }}</x-ui.status>
                    </div>

                    @if($p->sk->isNotEmpty())
                        <h3 class="mt-4 text-xs font-semibold text-ink-600">SK resmi dari BPL</h3>
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach($p->sk as $sk)
                                <div class="fg-tile p-3 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-ink-950 truncate">{{ $sk->labelJenis() }}</div>
                                        <div class="text-xs text-ink-500 font-mono truncate">{{ $sk->nomor }}</div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($sk->pdfBerkas)
                                            <a href="{{ route('berkas.dokumen', $sk->pdfBerkas) }}" data-pdf-preview data-pdf-judul="{{ $sk->labelJenis() }} (PDF)" class="fg-btn-secondary fg-btn-sm">PDF</a>
                                        @endif
                                        @if($sk->docxBerkas)
                                            <a href="{{ route('berkas.dokumen', [$sk->docxBerkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Word</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($p->dokumenTahap->isNotEmpty() || $p->skKelulusanBerkas || $p->beritaAcaraBerkas)
                        <h3 class="mt-4 text-xs font-semibold text-ink-600">Dokumen tahapan dan kelulusan</h3>
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach($p->dokumenTahap as $dok)
                                @if($dok->berkas)
                                    <div class="fg-tile p-3 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-ink-950 truncate">{{ $dok->labelJenis() }}</div>
                                            <div class="text-xs text-ink-500">Tahap {{ $dok->tahap }} &middot; {{ $dok->berkas->ukuranTerbaca() }}</div>
                                        </div>
                                        <a href="{{ route('berkas.dokumen', $dok->berkas) }}" data-pdf-preview data-pdf-judul="{{ $dok->labelJenis() }}" class="fg-btn-secondary fg-btn-sm shrink-0">Lihat</a>
                                    </div>
                                @endif
                            @endforeach
                            @if($p->skKelulusanBerkas)
                                <div class="fg-tile p-3 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-hmi-800 truncate">SK Kelulusan LK I</div>
                                        <div class="text-xs text-ink-500">Kelulusan &middot; {{ $p->skKelulusanBerkas->ukuranTerbaca() }}</div>
                                    </div>
                                    <a href="{{ route('berkas.dokumen', $p->skKelulusanBerkas) }}" data-pdf-preview data-pdf-judul="SK Kelulusan LK I" class="fg-btn-secondary fg-btn-sm shrink-0">Lihat</a>
                                </div>
                            @endif
                            @if($p->beritaAcaraBerkas)
                                <div class="fg-tile p-3 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-hmi-800 truncate">Berita Acara LK I (PA)</div>
                                        <div class="text-xs text-ink-500">Dokumen Akhir &middot; {{ $p->beritaAcaraBerkas->ukuranTerbaca() }}</div>
                                    </div>
                                    <a href="{{ route('berkas.dokumen', $p->beritaAcaraBerkas) }}" data-pdf-preview data-pdf-judul="Berita Acara LK I (PDF)" class="fg-btn-secondary fg-btn-sm shrink-0">Lihat</a>
                                </div>
                            @endif
                        </div>
                    @endif
                </x-ui.kartu>
            @empty
                <div class="fg-card">
                    <x-ui.kosong judul="Belum ada pengajuan LK I" gambar="pena">
                        Dokumen dan SK akan tersimpan di sini setelah Anda mengajukan LK I.
                        <x-slot:aksi><x-ui.tombol :href="route('lk1.index', ['tab' => 'pengajuan'])">Ajukan LK I</x-ui.tombol></x-slot:aksi>
                    </x-ui.kosong>
                </div>
            @endforelse
        </div>
    @endif
@endsection
