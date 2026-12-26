@php
    $undanganPayload = [
        'simpanUrl' => route('lk1.materi-konsep.simpan', $aktif),
        'buatUndanganUrl' => route('lk1.undangan-pemateri.buat', $aktif),
        'materi' => $materiKonsepList,
        'undanganMap' => $undanganMateriMap,
    ];
    $slotKonsepId = \App\Models\WorkspaceDokumen::encodeSlotLk1($aktif->id, 'konsep_lk1');
@endphp
<script type="application/json" id="lk1-undangan-materi-init">@json($undanganPayload)</script>

<section id="undangan-pemateri-lk1"
         class="fg-card mt-6 p-4 sm:p-6"
         aria-label="Surat Undangan Pemateri sinkron dari Konsep Pelaksanaan LK I"
         x-data="{
             simpanUrl: '',
             buatUndanganUrl: '',
             materi: [],
             undanganMap: {},
             modalTor: false,
             torItem: { key: '', judul: '', kategori: 'wajib', sub_bahasan: '', tujuan: '', alokasi_waktu: '', hari_tanggal: '', nama_pemateri: '' },
             menyimpanTor: false,
             init() {
                 try {
                     const el = document.getElementById('lk1-undangan-materi-init');
                     const cfg = el ? JSON.parse(el.textContent || '{}') : {};
                     this.simpanUrl = String(cfg.simpanUrl || '');
                     this.buatUndanganUrl = String(cfg.buatUndanganUrl || '');
                     this.materi = Array.isArray(cfg.materi) ? cfg.materi : [];
                     this.undanganMap = cfg.undanganMap || {};
                 } catch (_) {}
             },
             csrf() {
                 return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
             },
             bukaModalTor(item) {
                 this.torItem = {
                     key: item.key || '',
                     judul: item.judul || '',
                     kategori: item.kategori || 'wajib',
                     sub_bahasan: item.sub_bahasan || '',
                     tujuan: item.tujuan || '',
                     alokasi_waktu: item.alokasi_waktu || '',
                     hari_tanggal: item.hari_tanggal || '',
                     nama_pemateri: item.nama_pemateri || '',
                 };
                 this.modalTor = true;
             },
             async simpanTor() {
                 if (!this.simpanUrl || !this.torItem.key) return;
                 this.menyimpanTor = true;
                 try {
                     const res = await fetch(this.simpanUrl, {
                         method: 'POST',
                         credentials: 'same-origin',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': this.csrf(),
                         },
                         body: JSON.stringify({
                             materi_key: this.torItem.key,
                             kategori: this.torItem.kategori,
                             sub_bahasan: this.torItem.sub_bahasan,
                             tujuan: this.torItem.tujuan,
                             alokasi_waktu: this.torItem.alokasi_waktu,
                             hari_tanggal: this.torItem.hari_tanggal,
                             nama_pemateri: this.torItem.nama_pemateri,
                         }),
                     });
                     const json = await res.json();
                     if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menyimpan detail TOR');
                     if (Array.isArray(json.daftar)) this.materi = json.daftar;
                     this.modalTor = false;
                 } catch (e) {
                     window.tampilPesan && window.tampilPesan({
                         judul: 'Gagal Menyimpan Detail Materi',
                         pesan: e?.message || 'Periksa isian TOR lalu coba lagi.',
                         tombol: 'Tutup',
                     });
                 } finally {
                     this.menyimpanTor = false;
                 }
             }
         }">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="fg-card-title m-0">Surat Undangan Pemateri (Sinkron Konsep Pelaksanaan)</h2>
                <span class="fg-status berhasil tabular-nums" x-show="materi.length > 0" x-text="materi.length + ' materi terbaca'"></span>
            </div>
            <p class="fg-card-desc mt-1">
                Daftar <strong>Materi Wajib</strong> dan <strong>Materi Muatan Lokal</strong> ditarik otomatis dari Bagian A <em>Konsep Pelaksanaan LK I</em> untuk menjadi Lampiran (TOR) pada Surat Undangan. Setelah disusun di Workspace, unduh PDF/Word dan kirimkan secara pribadi ke masing-masing pemateri.
            </p>
        </div>
        <a href="{{ route('workspace.editor', ['jenis' => \App\Models\WorkspaceDokumen::JENIS_LK1_KONSEP, 'sumber' => \App\Models\WorkspaceDokumen::SUMBER_DOKUMEN_LK1, 'id' => $slotKonsepId, 'kembali' => route('lk1.index', [], false)]) }}"
           class="fg-btn-secondary fg-btn-sm shrink-0">
            Edit Konsep Pelaksanaan
        </a>
    </div>

    <div class="mt-4" x-show="materi.length === 0" x-cloak>
        <div class="fg-tile p-4 text-sm text-ink-700">
            Belum ada daftar materi yang tersinkron. Tulis daftar <strong>Materi Wajib</strong> dan <strong>Materi Muatan Lokal</strong> pada <em>Bagian A — Konsep Umum &amp; Kurikulum</em> di dokumen <strong>Konsep Pelaksanaan LK I</strong> (Workspace), lalu klik simpan agar daftar materi otomatis muncul di sini.
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2" x-show="materi.length > 0" x-cloak>
        <template x-for="item in materi" :key="item.key">
            <div class="fg-tile p-4 flex flex-col justify-between gap-3">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="fg-status" :class="item.kategori === 'muatan_lokal' ? 'khusus' : 'berhasil'" x-text="item.kategori_label || (item.kategori === 'muatan_lokal' ? 'Materi Muatan Lokal' : 'Materi Wajib')"></span>
                        <template x-if="undanganMap[item.key]">
                            <span class="fg-status menunggu" x-text="undanganMap[item.key].nomor ? ('Bernomor: ' + undanganMap[item.key].nomor) : 'Draf di Workspace'"></span>
                        </template>
                    </div>
                    <h3 class="text-sm font-semibold text-ink-950 leading-snug" x-text="item.judul"></h3>
                    <div class="text-xs text-ink-600 space-y-0.5">
                        <div x-show="item.nama_pemateri">Pemateri: <strong class="text-ink-900" x-text="item.nama_pemateri"></strong></div>
                        <div x-show="item.hari_tanggal || item.alokasi_waktu">
                            Jadwal: <span x-text="[item.hari_tanggal, item.alokasi_waktu].filter(Boolean).join(' · ')"></span>
                        </div>
                        <div x-show="item.sub_bahasan" class="line-clamp-2 text-ink-600" x-text="'Pokok bahasan: ' + item.sub_bahasan"></div>
                        <div x-show="!item.sub_bahasan" class="text-ink-500">Lampiran TOR bawaan siap dipakai; klik Atur TOR bila ingin menambah sub-bahasan khusus.</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-line-200">
                    <button type="button" @click="bukaModalTor(item)" class="fg-btn-secondary fg-btn-sm cursor-pointer">
                        Atur TOR &amp; Detail
                    </button>

                    <form method="POST" :action="buatUndanganUrl" class="inline">
                        @csrf
                        <input type="hidden" name="materi_key" :value="item.key">
                        <button type="submit" class="fg-btn-primary fg-btn-sm cursor-pointer" x-text="undanganMap[item.key] ? 'Buka Surat Undangan' : 'Buat Surat Undangan'"></button>
                    </form>

                    <template x-if="undanganMap[item.key]">
                        <form method="POST" :action="buatUndanganUrl" class="inline">
                            @csrf
                            <input type="hidden" name="materi_key" :value="item.key">
                            <input type="hidden" name="sinkron_ulang" value="1">
                            <button type="submit" class="fg-btn-ghost fg-btn-sm cursor-pointer" title="Perbarui halaman Lampiran TOR di Surat Undangan dengan data terbaru">Sinkron Lampiran</button>
                        </form>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal Atur Detail TOR / Sub-Bahasan Materi untuk Lampiran Surat Undangan --}}
    <x-padat.modal tampil="modalTor" tutup="modalTor = false" judul="Atur Detail TOR &amp; Lampiran Materi" class="sm:max-w-xl">
        <div class="space-y-3.5">
            <div class="fg-tile p-3">
                <div class="text-xs text-ink-500">Materi dari Konsep Pelaksanaan LK I</div>
                <div class="text-sm font-semibold text-ink-950 mt-0.5" x-text="torItem.judul"></div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="tor-kategori" class="fg-label">Kategori Kurikulum</label>
                    <select id="tor-kategori" x-model="torItem.kategori" class="fg-input">
                        <option value="wajib">Materi Wajib</option>
                        <option value="muatan_lokal">Materi Muatan Lokal</option>
                    </select>
                </div>
                <div>
                    <label for="tor-pemateri" class="fg-label">Nama Pemateri (opsional)</label>
                    <input id="tor-pemateri" type="text" x-model="torItem.nama_pemateri" maxlength="160" placeholder="Contoh: Kakanda Ahmad Fauzi" class="fg-input">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="tor-jadwal" class="fg-label">Hari / Tanggal Penyampaian</label>
                    <input id="tor-jadwal" type="text" x-model="torItem.hari_tanggal" maxlength="120" placeholder="Contoh: Sabtu, 16 Januari 2027" class="fg-input">
                </div>
                <div>
                    <label for="tor-waktu" class="fg-label">Waktu / Durasi</label>
                    <input id="tor-waktu" type="text" x-model="torItem.alokasi_waktu" maxlength="120" placeholder="Contoh: 13.00–15.00 WIB (120 Menit)" class="fg-input">
                </div>
            </div>

            <div>
                <label for="tor-sub" class="fg-label">Pokok Bahasan / Sub-Materi (masuk ke Lampiran Surat Undangan)</label>
                <textarea id="tor-sub" rows="4" x-model="torItem.sub_bahasan" maxlength="2500" placeholder="Contoh:&#10;1. Sejarah lahirnya NDP HMI&#10;2. Dasar-dasar kepercayaan &amp; kemanusiaan&#10;3. Implementasi nilai keislaman dan keindonesiaan" class="fg-input"></textarea>
            </div>

            <div>
                <label for="tor-tujuan" class="fg-label">Tujuan / Capaian Pembelajaran (opsional)</label>
                <textarea id="tor-tujuan" rows="2" x-model="torItem.tujuan" maxlength="1200" placeholder="Contoh: Peserta mampu memahami landasan ideologis HMI secara utuh." class="fg-input"></textarea>
            </div>
        </div>

        <x-slot:kaki>
            <x-ui.tombol varian="sekunder" @click="modalTor = false">Batal</x-ui.tombol>
            <x-ui.tombol type="button" @click="simpanTor()" x-bind:disabled="menyimpanTor">
                <span x-text="menyimpanTor ? 'Menyimpan…' : 'Simpan Detail TOR'"></span>
            </x-ui.tombol>
        </x-slot:kaki>
    </x-padat.modal>
</section>
