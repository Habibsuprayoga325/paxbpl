@php
    $kanbanPayload = [
        'endpoint' => route('lk1.checklist.simpan', $aktif),
        'items' => $checklistKesiapan,
        'ringkasan' => $ringkasanKesiapan,
        'divisi' => $daftarDivisiKesiapan,
    ];
@endphp
<script type="application/json" id="lk1-kanban-init">@json($kanbanPayload)</script>

<section id="kanban-kesiapan-lk1"
         class="fg-card mt-6 p-4 sm:p-6"
         aria-label="Kanban Indikator Kesiapan Latihan Kader I"
         x-data="{
             endpoint: '',
             items: [],
             ringkasan: { total: 0, belum: 0, proses: 0, selesai: 0, persen: 0 },
             divisiMap: {},
             filterDivisi: 'semua',
             cari: '',
             terbuka: true,
             statusSimpan: '',
             dragId: null,
             dragOverKolom: '',
             modalTambah: false,
             baruDivisi: 'pengurus_komisariat',
             baruJudul: '',
             baruCatatan: '',
             editCatatanId: null,
             editCatatanTeks: '',
             init() {
                 try {
                     const el = document.getElementById('lk1-kanban-init');
                     const cfg = el ? JSON.parse(el.textContent || '{}') : {};
                     this.endpoint = String(cfg.endpoint || '');
                     this.items = Array.isArray(cfg.items) ? cfg.items : [];
                     this.ringkasan = cfg.ringkasan || this.hitungRingkasan();
                     this.divisiMap = cfg.divisi || {};
                 } catch (_) {}
             },
             csrf() {
                 return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
             },
             hitungRingkasan() {
                 const total = this.items.length;
                 const selesai = this.items.filter(i => i.status === 'selesai').length;
                 const proses = this.items.filter(i => i.status === 'proses').length;
                 const belum = Math.max(0, total - selesai - proses);
                 return { total, belum, proses, selesai, persen: total > 0 ? Math.round((selesai / total) * 100) : 0 };
             },
             itemTersaring(kolom) {
                 const q = this.cari.trim().toLowerCase();
                 return this.items.filter(i => {
                     if (i.status !== kolom) return false;
                     if (this.filterDivisi !== 'semua' && i.divisi !== this.filterDivisi) return false;
                     if (q && !(i.judul || '').toLowerCase().includes(q) && !(i.divisi_label || '').toLowerCase().includes(q) && !(i.catatan || '').toLowerCase().includes(q)) return false;
                     return true;
                 });
             },
             hitungDivisi(kode) {
                 const list = kode === 'semua' ? this.items : this.items.filter(i => i.divisi === kode);
                 const selesai = list.filter(i => i.status === 'selesai').length;
                 return selesai + '/' + list.length;
             },
             async kirimServer(payload) {
                 if (!this.endpoint) return;
                 this.statusSimpan = 'menyimpan';
                 try {
                     const res = await fetch(this.endpoint, {
                         method: 'POST',
                         credentials: 'same-origin',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': this.csrf(),
                         },
                         body: JSON.stringify(payload),
                     });
                     const json = await res.json();
                     if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menyimpan');
                     if (Array.isArray(json.items)) this.items = json.items;
                     this.ringkasan = json.ringkasan || this.hitungRingkasan();
                     this.statusSimpan = 'tersimpan';
                 } catch (e) {
                     this.statusSimpan = 'gagal';
                     window.tampilPesan && window.tampilPesan({
                         judul: 'Gagal Menyimpan Kesiapan LK I',
                         pesan: e?.message || 'Terjadi kendala saat menyimpan status indikator.',
                         tombol: 'Tutup',
                     });
                 }
             },
             ubahStatus(item, statusBaru) {
                 if (!item || item.status === statusBaru) return;
                 item.status = statusBaru;
                 this.ringkasan = this.hitungRingkasan();
                 this.kirimServer({ aksi: 'ubah_status', item_id: item.id, status: statusBaru });
             },
             toggleCeklis(item) {
                 this.ubahStatus(item, item.status === 'selesai' ? 'belum' : 'selesai');
             },
             mulaiSeret(item, ev) {
                 this.dragId = item.id;
                 try { ev.dataTransfer.effectAllowed = 'move'; ev.dataTransfer.setData('text/plain', item.id); } catch (_) {}
             },
             lepasDiKolom(kolom) {
                 this.dragOverKolom = '';
                 if (!this.dragId) return;
                 const target = this.items.find(i => i.id === this.dragId);
                 this.dragId = null;
                 if (target) this.ubahStatus(target, kolom);
             },
             bukaEditCatatan(item) {
                 this.editCatatanId = item.id;
                 this.editCatatanTeks = item.catatan || '';
             },
             simpanCatatan(item) {
                 item.catatan = this.editCatatanTeks.trim();
                 this.editCatatanId = null;
                 this.kirimServer({ aksi: 'ubah_status', item_id: item.id, status: item.status, catatan: item.catatan });
             },
             async tambahItemKustom() {
                 const judul = this.baruJudul.trim();
                 if (!judul) {
                     window.tampilPesan && window.tampilPesan({
                         judul: 'Nama Indikator Kosong',
                         pesan: 'Tuliskan nama hal teknis yang ingin ditambahkan ke daftar kesiapan LK I.',
                         tombol: 'Mengerti',
                     });
                     return;
                 }
                 await this.kirimServer({
                     aksi: 'tambah_kustom',
                     divisi: this.baruDivisi,
                     judul,
                     catatan: this.baruCatatan.trim(),
                 });
                 this.baruJudul = '';
                 this.baruCatatan = '';
                 this.modalTambah = false;
             },
             hapusKustom(item) {
                 this.items = this.items.filter(i => i.id !== item.id);
                 this.ringkasan = this.hitungRingkasan();
                 this.kirimServer({ aksi: 'hapus_kustom', item_id: item.id });
             }
         }">

    {{-- Kepala Papan Kanban & Bilah Progres --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="fg-card-title m-0">Kanban Indikator Kesiapan LK I</h2>
                <span class="fg-status berhasil tabular-nums" x-text="ringkasan.selesai + '/' + ringkasan.total + ' selesai (' + ringkasan.persen + '%)'"></span>
                <span x-show="statusSimpan === 'menyimpan'" x-cloak class="text-xs text-ink-500">Menyimpan…</span>
                <span x-show="statusSimpan === 'tersimpan'" x-cloak class="text-xs font-medium text-hmi-700">Tersimpan</span>
            </div>
            <p class="fg-card-desc mt-1">
                Pengingat kesiapan teknis panitia (9 divisi) yang selalu aktif mulai Tahap 1 hingga Tahap Pelaksanaan LK I. Centang kotak untuk menandai selesai atau geser kartu antar kolom.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" @click="modalTambah = true" class="fg-btn-secondary fg-btn-sm cursor-pointer">+ Tambah indikator</button>
            <button type="button" @click="terbuka = !terbuka" class="fg-btn-ghost fg-btn-sm cursor-pointer" :aria-expanded="terbuka">
                <span x-text="terbuka ? 'Sembunyikan papan' : 'Tampilkan papan'"></span>
            </button>
        </div>
    </div>

    {{-- Bilah Progres Keseluruhan --}}
    <div class="mt-3">
        <div class="h-2.5 w-full rounded-full bg-taupe-200 overflow-hidden" role="progressbar" :aria-valuenow="ringkasan.persen" aria-valuemin="0" aria-valuemax="100" aria-label="Progres kesiapan LK I">
            <div class="h-full rounded-full bg-hmi-700 transition-all duration-200" :style="'width:' + ringkasan.persen + '%'"></div>
        </div>
        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-600 tabular-nums">
            <span>Belum dikerjakan: <strong class="text-ink-950" x-text="ringkasan.belum"></strong></span>
            <span>Sedang diproses: <strong class="text-ink-950" x-text="ringkasan.proses"></strong></span>
            <span>Selesai: <strong class="text-hmi-800" x-text="ringkasan.selesai"></strong></span>
        </div>
    </div>

    {{-- Isi Papan Kanban --}}
    <div x-show="terbuka" x-cloak class="mt-4 space-y-4">
        {{-- Filter Divisi & Pencarian --}}
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="flex-1 min-w-0">
                <label for="kanban-filter-divisi" class="sr-only">Saring berdasarkan divisi</label>
                <select id="kanban-filter-divisi" x-model="filterDivisi" class="fg-input">
                    <option value="semua" x-text="'Semua Divisi (' + hitungDivisi('semua') + ' selesai)'"></option>
                    @foreach($daftarDivisiKesiapan as $kodeDiv => $namaDiv)
                        <option value="{{ $kodeDiv }}" x-text="'{{ $namaDiv }} (' + hitungDivisi('{{ $kodeDiv }}') + ' selesai)'"></option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-0">
                <label for="kanban-cari-item" class="sr-only">Cari indikator kesiapan</label>
                <input id="kanban-cari-item" type="search" x-model="cari" placeholder="Cari indikator atau divisi (mis. Rundown, Pemateri, Banner)..." class="fg-input">
            </div>
        </div>

        {{-- 3 Kolom Kanban: Belum | Proses | Selesai --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            @foreach([
                ['kode' => 'belum', 'judul' => 'Belum dikerjakan', 'ket' => 'Perlu segera disiapkan panitia', 'nada' => ''],
                ['kode' => 'proses', 'judul' => 'Sedang diproses', 'ket' => 'Sedang dikerjakan / menunggu konfirmasi', 'nada' => 'menunggu'],
                ['kode' => 'selesai', 'judul' => 'Selesai', 'ket' => 'Sudah beres dan siap digunakan', 'nada' => 'berhasil'],
            ] as $kol)
                <div class="flex flex-col rounded-2xl border border-line-200 bg-canvas p-3 min-w-0"
                     :class="dragOverKolom === '{{ $kol['kode'] }}' ? 'border-hmi-700 bg-hmi-50' : ''"
                     @dragover.prevent="dragOverKolom = '{{ $kol['kode'] }}'"
                     @dragleave="if ($event.currentTarget === $event.target) dragOverKolom = ''"
                     @drop.prevent="lepasDiKolom('{{ $kol['kode'] }}')">
                    <div class="flex items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-line-200">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-ink-950">{{ $kol['judul'] }}</h3>
                            <p class="text-xs text-ink-500">{{ $kol['ket'] }}</p>
                        </div>
                        <span class="fg-status {{ $kol['nada'] }} tabular-nums shrink-0" x-text="itemTersaring('{{ $kol['kode'] }}').length"></span>
                    </div>

                    <div class="space-y-2.5 max-h-[28rem] overflow-y-auto pr-0.5">
                        <template x-for="item in itemTersaring('{{ $kol['kode'] }}')" :key="item.id">
                            <article draggable="true"
                                     @dragstart="mulaiSeret(item, $event)"
                                     @dragend="dragId = null; dragOverKolom = ''"
                                     class="rounded-xl border border-line-200 bg-white p-3 transition hover:border-line-400 cursor-grab active:cursor-grabbing">
                                <div class="flex items-start gap-2.5">
                                    <input type="checkbox"
                                           class="mt-0.5 h-4 w-4 shrink-0 accent-hmi-700 cursor-pointer"
                                           :aria-label="'Tandai selesai: ' + item.judul"
                                           :checked="item.status === 'selesai'"
                                           @change="toggleCeklis(item)">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-md bg-taupe-100 px-2 py-0.5 text-xs font-medium text-ink-700" x-text="item.divisi_label"></span>
                                            <span x-show="item.opsional" class="text-xs text-ink-500">Opsional</span>
                                        </div>
                                        <div class="mt-1 text-sm font-medium leading-snug"
                                             :class="item.status === 'selesai' ? 'line-through text-ink-500' : 'text-ink-950'"
                                             x-text="item.judul"></div>

                                        <p x-show="item.catatan && editCatatanId !== item.id" class="mt-1 text-xs text-ink-600 break-words" x-text="'Catatan: ' + item.catatan"></p>

                                        {{-- Edit catatan inline --}}
                                        <div x-show="editCatatanId === item.id" x-cloak class="mt-2 space-y-1.5">
                                            <input type="text" x-model="editCatatanTeks" maxlength="300" placeholder="Tulis progres atau PIC singkat..." class="fg-input py-1.5 text-xs" @keydown.enter.prevent="simpanCatatan(item)">
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" @click="simpanCatatan(item)" class="fg-btn-primary fg-btn-sm cursor-pointer">Simpan</button>
                                                <button type="button" @click="editCatatanId = null" class="fg-btn-ghost fg-btn-sm cursor-pointer">Batal</button>
                                            </div>
                                        </div>

                                        {{-- Tombol pindah status cepat (ramah HP & keyboard) --}}
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                            <template x-if="item.status !== 'belum'">
                                                <button type="button" @click="ubahStatus(item, 'belum')" class="rounded-lg border border-line-200 px-2 py-1 text-xs font-medium text-ink-700 hover:bg-canvas cursor-pointer">Belum</button>
                                            </template>
                                            <template x-if="item.status !== 'proses'">
                                                <button type="button" @click="ubahStatus(item, 'proses')" class="rounded-lg border border-line-200 px-2 py-1 text-xs font-medium text-ink-800 hover:bg-canvas cursor-pointer">Proses</button>
                                            </template>
                                            <template x-if="item.status !== 'selesai'">
                                                <button type="button" @click="ubahStatus(item, 'selesai')" class="rounded-lg border border-hmi-200 bg-hmi-50 px-2 py-1 text-xs font-semibold text-hmi-800 hover:bg-hmi-100 cursor-pointer">Selesai</button>
                                            </template>
                                            <button type="button" @click="bukaEditCatatan(item)" class="rounded-lg px-2 py-1 text-xs font-medium text-ink-600 hover:bg-canvas cursor-pointer" x-text="item.catatan ? 'Ubah catatan' : '+ Catatan'"></button>
                                            <template x-if="item.kustom">
                                                <button type="button" @click="hapusKustom(item)" class="rounded-lg px-2 py-1 text-xs font-medium text-danger-700 hover:bg-danger-50 cursor-pointer">Hapus</button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </template>

                        <p x-show="itemTersaring('{{ $kol['kode'] }}').length === 0" class="rounded-xl border border-dashed border-line-300 bg-white/60 px-3 py-5 text-center text-xs text-ink-500">
                            Belum ada indikator di kolom ini.
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Modal Tambah Indikator Kustom --}}
    <x-padat.modal tampil="modalTambah" tutup="modalTambah = false" judul="Tambah Indikator Kesiapan LK I">
        <div class="space-y-4">
            <div>
                <label for="kanban-baru-divisi" class="fg-label">Divisi Panitia</label>
                <select id="kanban-baru-divisi" x-model="baruDivisi" class="fg-input">
                    @foreach($daftarDivisiKesiapan as $kodeDiv => $namaDiv)
                        <option value="{{ $kodeDiv }}">{{ $namaDiv }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kanban-baru-judul" class="fg-label">Nama Indikator / Kebutuhan Teknis *</label>
                <input id="kanban-baru-judul" type="text" x-model="baruJudul" maxlength="180" placeholder="Contoh: Konfirmasi Sound System & Proyektor" class="fg-input">
            </div>
            <div>
                <label for="kanban-baru-catatan" class="fg-label">Catatan / PIC (opsional)</label>
                <input id="kanban-baru-catatan" type="text" x-model="baruCatatan" maxlength="300" placeholder="Contoh: PJ Divisi Perlengkapan, target H-3" class="fg-input">
            </div>
        </div>
        <x-slot:kaki>
            <x-ui.tombol varian="sekunder" @click="modalTambah = false">Batal</x-ui.tombol>
            <x-ui.tombol type="button" @click="tambahItemKustom()">Tambahkan ke Papan</x-ui.tombol>
        </x-slot:kaki>
    </x-padat.modal>
</section>
