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

    {{-- Panel Kiri: Daftar Media URL (referensi CMS LED TV) --}}
    <form method="POST" action="{{ route('galeri-publik.simpan') }}" class="fg-card p-4 sm:p-5 xl:col-span-8 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-line-200">
            <div>
                <h2 class="fg-card-title">Galeri Foto &amp; Video Kegiatan Publik</h2>
                <p class="text-[13px] text-ink-600 mt-0.5">
                    Cukup tempelkan tautan (URL) gambar atau video YouTube/MP4 tanpa mengunggah berkas berat ke server.
                    Total: <strong class="tabular-nums" x-text="items.length"></strong> item &middot;
                    Dipublikasikan: <strong class="tabular-nums text-hmi-700" x-text="items.filter(i => i.publish && i.url.trim()).length"></strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="tambah()" class="fg-btn-secondary fg-btn-sm">+ Tambah Media</button>
                <button type="submit" class="fg-btn-primary fg-btn-sm">Simpan Pengaturan</button>
            </div>
        </div>

        <div class="fg-table-wrap">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col" class="w-20">Urutan</th>
                        <th scope="col" class="w-20 text-center">Publish</th>
                        <th scope="col" class="w-32">Tipe</th>
                        <th scope="col">Judul Kegiatan</th>
                        <th scope="col">URL Konten (Gambar / Video)</th>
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
                            <td data-label="URL Konten">
                                <input type="url" :name="'items[' + idx + '][url]'" x-model="item.url" maxlength="600"
                                       :placeholder="item.tipe === 'video' ? 'https://www.youtube.com/watch?v=...' : 'https://.../foto-kegiatan.jpg'"
                                       aria-label="URL konten media"
                                       class="fg-input py-1.5! px-2.5! min-w-52 font-mono text-xs!">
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
                            Belum ada tautan media. Klik <strong>+ Tambah Media</strong> untuk menambahkan foto atau video kegiatan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-xs text-ink-500">
            Tips: Untuk video, Anda dapat menempelkan langsung tautan YouTube (<code>youtube.com/watch?v=...</code>, <code>youtu.be/...</code>, atau YouTube Shorts) maupun tautan <code>.mp4</code>. Media yang dicentang <strong>Publish</strong> langsung tampil di bagian <strong>Galeri Kegiatan</strong> halaman publik.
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
