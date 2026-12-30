@props(['items' => []])

@php
    $awal = array_values(array_map(fn ($m, $i) => [
        'id' => (string) ($m['id'] ?? ('media-'.($i + 1))),
        'urutan' => (int) ($m['urutan'] ?? ($i + 1)),
        'publish' => (bool) ($m['publish'] ?? true),
        'tipe' => in_array(($m['tipe'] ?? 'image'), ['image', 'video'], true) ? $m['tipe'] : 'image',
        'judul' => (string) ($m['judul'] ?? ''),
        'url' => (string) ($m['url'] ?? ''),
    ], $items, array_keys($items)));
@endphp

<div x-data="{
        items: @js($awal),
        terpilihIdx: 0,
        mengunggahIdx: null,
        pesanUnggah: '',
        galatUnggah: '',
        unggahUrl: @js(route('galeri-publik.unggah-gambar')),
        csrfToken: @js(csrf_token()),
        tambah() {
            const nextUrutan = this.items.reduce((mx, it) => Math.max(mx, Number(it.urutan) || 0), 0) + 1;
            this.items.push({
                id: 'media-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
                urutan: nextUrutan,
                publish: true,
                tipe: 'image',
                judul: '',
                url: ''
            });
            this.terpilihIdx = this.items.length - 1;
        },
        tambahDanPilihBerkas() {
            this.tambah();
            const idxBaru = this.items.length - 1;
            this.$nextTick(() => this.bukaPemilihBerkas(idxBaru));
        },
        bukaPemilihBerkas(idx) {
            this.terpilihIdx = idx;
            const inp = this.$refs.pemilihGambar;
            if (!inp) return;
            inp.dataset.idx = String(idx);
            inp.value = '';
            inp.click();
        },
        async unggahDariPerangkat(ev) {
            const file = ev.target.files?.[0];
            const idx = Number(ev.target.dataset.idx ?? -1);
            if (!file || idx < 0 || !this.items[idx]) return;

            this.pesanUnggah = '';
            this.galatUnggah = '';

            if (file.size > 5 * 1024 * 1024) {
                this.galatUnggah = 'Ukuran gambar melebihi 5 MB. Pilih gambar yang lebih kecil.';
                return;
            }

            this.mengunggahIdx = idx;
            window.tampilMemuat?.('Mengunggah foto galeri…', 'Mohon tunggu hingga gambar selesai tersimpan di server.');
            try {
                const fd = new FormData();
                fd.append('gambar', file);
                fd.append('_token', this.csrfToken);

                const res = await fetch(this.unggahUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.url) {
                    const errMsg = data?.errors?.gambar?.[0] || data?.message || 'Gagal mengunggah gambar dari perangkat.';
                    this.galatUnggah = errMsg;
                    return;
                }
                this.items[idx].tipe = 'image';
                this.items[idx].url = data.url;
                if (!String(this.items[idx].judul || '').trim() && data.nama) {
                    this.items[idx].judul = String(data.nama).replace(/[_-]+/g, ' ').trim().slice(0, 140);
                }
                this.terpilihIdx = idx;
                this.pesanUnggah = 'Foto berhasil diunggah dari perangkat. Klik Simpan Pengaturan agar tampil di halaman publik.';
            } catch (_) {
                this.galatUnggah = 'Koneksi terputus saat mengunggah gambar. Coba lagi.';
            } finally {
                this.mengunggahIdx = null;
                ev.target.value = '';
                window.tutupMemuat?.();
            }
        },
        hapus(idx) {
            this.items.splice(idx, 1);
            if (this.terpilihIdx >= this.items.length) {
                this.terpilihIdx = Math.max(0, this.items.length - 1);
            }
        },
        pratinjauAktif() {
            if (this.items[this.terpilihIdx] && this.items[this.terpilihIdx].url) {
                return this.items[this.terpilihIdx];
            }
            const aktif = this.items
                .filter(it => it.publish && String(it.url || '').trim() !== '')
                .sort((a, b) => (Number(a.urutan) || 0) - (Number(b.urutan) || 0));
            return aktif[0] || null;
        },
        embedYoutube(url) {
            const s = String(url || '').trim();
            const m = s.match(/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/|v\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
            return m ? 'https://www.youtube-nocookie.com/embed/' + m[1] + '?rel=0' : null;
        },
        isVideoLangsung(url) {
            return /\.(mp4|webm|ogg)(\?.*)?$/i.test(String(url || '').trim());
        }
    }"
     class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

    {{-- Input file tersembunyi untuk Choose from Device (JPG, PNG, WEBP maks 5 MB) --}}
    <input type="file" x-ref="pemilihGambar" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" class="hidden" @change="unggahDariPerangkat($event)">

    {{-- Panel Kiri: Daftar Media URL & Unggah Perangkat --}}
    <form method="POST" action="{{ route('galeri-publik.simpan') }}" class="fg-card p-4 sm:p-5 xl:col-span-8 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-line-200">
            <div>
                <h2 class="fg-card-title">Galeri Foto &amp; Video Kegiatan Publik</h2>
                <p class="text-[13px] text-ink-600 mt-0.5">
                    Tempel tautan (URL) gambar/video YouTube, atau unggah foto langsung dari perangkat Anda (JPG/PNG/WEBP, maks. 5 MB).
                    Total: <strong class="tabular-nums" x-text="items.length"></strong> item &middot;
                    Dipublikasikan: <strong class="tabular-nums text-hmi-700" x-text="items.filter(i => i.publish && i.url.trim()).length"></strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="tambahDanPilihBerkas()" class="fg-btn-secondary fg-btn-sm">Pilih dari Perangkat</button>
                <button type="button" @click="tambah()" class="fg-btn-secondary fg-btn-sm">+ Tambah URL</button>
                <button type="submit" class="fg-btn-primary fg-btn-sm" :disabled="mengunggahIdx !== null">Simpan Pengaturan</button>
            </div>
        </div>

        <div x-show="pesanUnggah" x-cloak class="fg-alert berhasil text-xs" role="status" x-text="pesanUnggah"></div>
        <div x-show="galatUnggah" x-cloak class="fg-alert bahaya text-xs" role="alert" x-text="galatUnggah"></div>

        <div class="fg-table-wrap">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col" class="w-20">Urutan</th>
                        <th scope="col" class="w-20 text-center">Publish</th>
                        <th scope="col" class="w-32">Tipe</th>
                        <th scope="col">Judul Kegiatan</th>
                        <th scope="col">Sumber Konten (URL / Perangkat)</th>
                        <th scope="col" class="text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(item, idx) in items" :key="item.id">
                        <tr @click="terpilihIdx = idx" :class="terpilihIdx === idx ? 'bg-hmi-50/50' : ''">
                            <td data-label="Urutan">
                                <input type="hidden" :name="'items[' + idx + '][id]'" :value="item.id">
                                <input type="number" min="1" max="999" :name="'items[' + idx + '][urutan]'" x-model.number="item.urutan"
                                       aria-label="Urutan media" class="fg-input py-1.5! px-2! w-16 text-center tabular-nums">
                            </td>
                            <td data-label="Publish" class="sm:text-center">
                                <input type="hidden" :name="'items[' + idx + '][publish]'" :value="item.publish ? '1' : '0'">
                                <input type="checkbox" x-model="item.publish" aria-label="Publikasikan media"
                                       class="w-5 h-5 accent-hmi-700 cursor-pointer align-middle">
                            </td>
                            <td data-label="Tipe">
                                <select :name="'items[' + idx + '][tipe]'" x-model="item.tipe" aria-label="Tipe media"
                                        class="fg-input py-1.5! px-2.5! min-w-28">
                                    <option value="image">Gambar</option>
                                    <option value="video">Video</option>
                                </select>
                            </td>
                            <td data-label="Judul Kegiatan">
                                <input type="text" :name="'items[' + idx + '][judul]'" x-model="item.judul" maxlength="140"
                                       placeholder="Nama kegiatan..." aria-label="Judul kegiatan"
                                       class="fg-input py-1.5! px-2.5! min-w-40">
                            </td>
                            <td data-label="Sumber Konten">
                                <div class="flex flex-col gap-1.5 min-w-44">
                                    <input type="text" :name="'items[' + idx + '][url]'" x-model="item.url" maxlength="600"
                                           :placeholder="item.tipe === 'video' ? 'https://www.youtube.com/watch?v=...' : 'https://... atau pilih dari perangkat'"
                                           aria-label="URL atau path gambar media"
                                           class="fg-input py-1.5! px-2.5! w-full font-mono text-xs!">
                                    <button type="button"
                                            x-show="item.tipe === 'image'"
                                            @click.stop="bukaPemilihBerkas(idx)"
                                            :disabled="mengunggahIdx === idx"
                                            class="fg-btn-secondary py-1! px-2.5! text-xs! w-fit whitespace-nowrap"
                                            x-text="mengunggahIdx === idx ? 'Mengunggah...' : 'Pilih dari Perangkat'"></button>
                                </div>
                            </td>
                            <td data-label="Aksi" class="sm:text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click.stop="terpilihIdx = idx" class="fg-btn-ghost fg-btn-sm text-hmi-700">Lihat</button>
                                    <button type="button" @click.stop="hapus(idx)" class="fg-btn-ghost fg-btn-sm text-danger-700" aria-label="Hapus media">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="items.length === 0">
                        <td colspan="6" class="text-center py-8 text-sm text-ink-500">
                            Belum ada media. Klik <strong>Pilih dari Perangkat</strong> atau <strong>+ Tambah URL</strong> untuk menambahkan foto/video kegiatan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-xs text-ink-500">
            Tips: Untuk foto, Anda bisa klik <strong>Pilih dari Perangkat</strong> / <strong>Pilih File</strong> (JPG, PNG, WEBP maks. 5 MB) maupun menempelkan tautan URL. Untuk video, tempelkan tautan YouTube (<code>youtube.com/watch?v=...</code>, <code>youtu.be/...</code>, atau Shorts) atau <code>.mp4</code>. Jangan lupa klik <strong>Simpan Pengaturan</strong> setelah mengunggah foto.
        </p>
    </form>

    {{-- Panel Kanan: Pratinjau Media --}}
    <aside class="fg-card p-4 sm:p-5 xl:col-span-4 space-y-3 xl:sticky xl:top-20">
        <div class="flex items-center justify-between gap-2">
            <h3 class="fg-card-title text-base">Pratinjau Media</h3>
            <span class="fg-status berhasil" x-show="pratinjauAktif()" x-text="pratinjauAktif()?.tipe === 'video' ? 'Video' : 'Gambar'"></span>
        </div>

        <template x-if="pratinjauAktif()">
            <div class="space-y-2.5">
                <div class="aspect-video w-full rounded-xl overflow-hidden bg-hmi-900 border border-line-200 flex items-center justify-center">
                    <template x-if="pratinjauAktif().tipe === 'image'">
                        <img :src="pratinjauAktif().url" :alt="pratinjauAktif().judul || 'Pratinjau gambar'" class="w-full h-full object-cover">
                    </template>
                    <template x-if="pratinjauAktif().tipe === 'video' && embedYoutube(pratinjauAktif().url)">
                        <iframe :src="embedYoutube(pratinjauAktif().url)" class="w-full h-full border-0" allowfullscreen loading="lazy" title="Pratinjau video YouTube"></iframe>
                    </template>
                    <template x-if="pratinjauAktif().tipe === 'video' && !embedYoutube(pratinjauAktif().url) && isVideoLangsung(pratinjauAktif().url)">
                        <video :src="pratinjauAktif().url" controls class="w-full h-full object-cover"></video>
                    </template>
                    <template x-if="pratinjauAktif().tipe === 'video' && !embedYoutube(pratinjauAktif().url) && !isVideoLangsung(pratinjauAktif().url)">
                        <div class="p-4 text-center text-xs text-white/80">Format video belum dikenali. Gunakan tautan YouTube atau file .mp4/.webm.</div>
                    </template>
                </div>
                <div class="text-sm font-semibold text-ink-950" x-text="pratinjauAktif().judul || 'Dokumentasi Kegiatan'"></div>
                <div class="text-xs text-ink-500 break-all" x-text="pratinjauAktif().url"></div>
            </div>
        </template>
        <template x-if="!pratinjauAktif()">
            <div class="aspect-video w-full rounded-xl bg-canvas border border-dashed border-line-300 flex items-center justify-center p-4 text-center text-xs text-ink-500">
                Pilih baris media atau masukkan URL gambar/video untuk melihat pratinjau langsung.
            </div>
        </template>
    </aside>
</div>
