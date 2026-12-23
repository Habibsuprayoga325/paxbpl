{{-- TAB 3: JENIS SURAT ALA RUANG TULIS (10 STANDAR + SK MoT & SK SCREENER + 5 SUB-TAB + ATUR LANGSUNG) --}}
@php
    $reqJenisId = (string) request()->query('pilih', $daftarJenis[0]['id'] ?? 'surat_keputusan');
    $jenisAwal = collect($daftarJenis)->firstWhere('id', $reqJenisId) ?? $daftarJenis[0];
    $judulTeksAwal = implode("\n", array_column($jenisAwal['judul_baris'] ?? [], 'teks'));
    $tentangTeksAwal = implode("\n", array_column($jenisAwal['tentang_baris'] ?? [], 'teks'));
@endphp

<div x-data="{
        daftar: @js($daftarJenis),
        pejabat: @js($penandaTangan),
        subtab: 'umum',
        perbesar: false,
        form: Object.assign(@js($jenisAwal), {
            judul_teks: @js($judulTeksAwal),
            tentang_teks: @js($tentangTeksAwal)
        }),
        pejabatById(id, idxFallback) {
            return (this.pejabat || []).find(p => String(p.id) === String(id)) || (this.pejabat || [])[idxFallback] || (this.pejabat || [])[0] || { nama: idxFallback === 0 ? 'KETUA UMUM' : 'SEKRETARIS UMUM', jabatan: idxFallback === 0 ? 'KETUA UMUM' : 'SEKRETARIS UMUM' };
        },
        get p1() { return this.pejabatById(this.form.penanda_tangan_1_id, 0); },
        get p2() { return this.pejabatById(this.form.penanda_tangan_2_id, 1); },
        pilih(item) {
            const c = JSON.parse(JSON.stringify(item));
            c.judul_teks = (c.judul_baris || []).map(b => b.teks).join('\n');
            c.tentang_teks = (c.tentang_baris || []).map(b => b.teks).join('\n');
            if (!c.jarak_naskah) c.jarak_naskah = { bismillah: 6, judul: 6, nomor: 6, tentang: 8, garis: 6, isi: 6 };
            this.form = c;
            this.subtab = 'umum';
        },
        buatBaru() {
            this.form = {
                id: '',
                nama: 'Jenis Surat Baru',
                kode: 'SRT',
                keterangan: 'Keterangan singkat jenis surat',
                bentuk: 'surat_bersalam',
                pakai_kop: true,
                sifat: 'Biasa',
                instansi_bawaan: 'internal',
                pedoman_id: @js($pedoman['standar_id']),
                pakai_tentang: false,
                sistem_inti: false,
                judul_teks: 'JUDUL SURAT',
                tentang_teks: '',
                perihal_bawaan: '',
                kepada_bawaan: 'Yth. ...\ndi\nTempat',
                salam_pembuka: 'Assalamu\'alaikum Wr. Wb.',
                salam_penutup: 'Billahittaufiq Wal Hidayah',
                salam_akhir: 'Wassalamu\'alaikum Wr. Wb.',
                baris_kosong_kepada: 2,
                rincian_sejajar: true,
                isi_baku: 'Tulis isi baku surat di sini...',
                tembusan_bawaan: '',
                jumlah_ttd: 2,
                letak_jabatan: 'bawah',
                penanda_tangan_1_id: 'ketua',
                penanda_tangan_2_id: 'sekretaris',
                bubuhkan_ttd_1: true,
                bubuhkan_ttd_2: true,
                bubuhkan_stempel: true,
                pihak_berwenang: 'PENGURUS',
                blok_kanan_cm: 9.8,
                jorok_kiri_cm: 0,
                tinggi_ttd_cm: 2.2,
                spasi_sebelum_pt: 0,
                spasi_sesudah_pt: 6,
                gaya_tanggal: 'kota',
                jarak_naskah: { bismillah: 6, judul: 6, nomor: 6, tentang: 8, garis: 6, isi: 6 },
                pakai_lampiran: false,
                kepala_lampiran: '{judul} Nomor: {nomor} Tentang {tentang}',
                tebal_kepala: true,
                baris_lampiran: '-',
                isi_lampiran: ''
            };
            this.subtab = 'umum';
        },
        geserBlok(delta) {
            this.form.blok_kanan_cm = Math.max(4, Math.min(16, Math.round((Number(this.form.blok_kanan_cm || 9.8) + delta) * 10) / 10));
        },
        ubahSpasi(key, delta) {
            this.form[key] = Math.max(0, Math.min(24, Number(this.form[key] || 0) + delta));
        }
    }" class="space-y-4">

    {{-- Daftar 10+2 Jenis Surat (Grid 4 Kolom) --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <span class="rt-card-title">Daftar jenis surat</span>
                <span class="rt-card-hint">klik untuk mengubah ({{ count($daftarJenis) }} jenis)</span>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('workspace.jenis.reset') }}"
                      data-konfirmasi="Kembalikan daftar jenis surat ke bawaan sistem? Perubahan kustom pada jenis bawaan akan diatur ulang."
                      data-konfirmasi-judul="Kembalikan Jenis Surat Bawaan"
                      data-konfirmasi-tombol="Ya, Kembalikan"
                      data-konfirmasi-jenis="bahaya">
                    @csrf
                    <button type="submit" class="rt-btn rt-btn-sm">Kembalikan jenis bawaan</button>
                </form>
                <button type="button" @click="buatBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Jenis baru</button>
            </div>
        </div>

        <div class="rt-item-grid">
            @foreach($daftarJenis as $dj)
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $dj['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-bold text-xs text-ink-950">{{ $dj['nama'] }}</span>
                        <span class="rt-code-chip">{{ $dj['kode'] }}</span>
                    </div>
                    <div class="text-xs text-ink-500 leading-snug">
                        {{ $dj['bentuk'] === 'surat_bersalam' ? 'Surat dinas bersalam' : ($dj['bentuk'] === 'surat_dinas' ? 'Surat dinas' : 'Naskah berjudul') }}
                        &middot; {{ \Illuminate\Support\Str::limit($dj['keterangan'] ?: '-', 38) }}
                    </div>
                    <div class="mt-auto pt-1 flex items-center justify-between text-xs">
                        @if(! empty($dj['sistem_inti']))
                            <span class="text-hmi-700 font-semibold">Terhubung Sistem</span>
                        @else
                            <span class="text-ink-500">Ruang Tulis</span>
                            <form method="POST" action="{{ route('workspace.jenis.hapus', $dj['id']) }}" @click.stop
                                  data-konfirmasi="Hapus jenis surat '{{ $dj['nama'] }}'?"
                                  data-konfirmasi-judul="Hapus Jenis Surat"
                                  data-konfirmasi-tombol="Ya, Hapus"
                                  data-konfirmasi-jenis="bahaya">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rt-icon-x" title="Hapus jenis surat" aria-label="Hapus jenis surat">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Form Ubah Jenis Surat (5 Sub-Tab) + Pratinjau Sticky dengan Panel ATUR LANGSUNG --}}
    <div class="rt-admin-split">
        <form method="POST" action="{{ route('workspace.jenis.simpan') }}" class="rt-card" novalidate
              @submit="if (!String(form.nama || '').trim() || !String(form.kode || '').trim()) { $event.preventDefault(); subtab = 'umum'; window.tampilPesan?.({ judul: 'Lengkapi Identitas Jenis Surat', pesan: 'Nama jenis surat dan kode nomor pada sub-tab Umum wajib diisi.', tombol: 'Mengerti' }); }">
            @csrf
            <input type="hidden" name="id" x-model="form.id">

            <div class="rt-card-head" style="margin-bottom: 10px;">
                <h2 class="rt-card-title" x-text="form.id ? 'Ubah jenis surat: ' + form.nama : 'Tambah jenis surat baru'"></h2>
            </div>

            {{-- 5 Sub-Tab Pill Ruang Tulis --}}
            <div class="rt-subtabs" role="tablist">
                <button type="button" @click="subtab = 'umum'" :class="subtab === 'umum' ? 'rt-subtab aktif' : 'rt-subtab'">Umum</button>
                <button type="button" @click="subtab = 'isi'" :class="subtab === 'isi' ? 'rt-subtab aktif' : 'rt-subtab'">Isi surat</button>
                <button type="button" @click="subtab = 'ttd'" :class="subtab === 'ttd' ? 'rt-subtab aktif' : 'rt-subtab'">Tanda tangan</button>
                <button type="button" @click="subtab = 'letak'" :class="subtab === 'letak' ? 'rt-subtab aktif' : 'rt-subtab'">Tata letak</button>
                <button type="button" @click="subtab = 'lampiran'" :class="subtab === 'lampiran' ? 'rt-subtab aktif' : 'rt-subtab'">Lampiran</button>
            </div>

            {{-- SUB-TAB 1: UMUM --}}
            <div x-show="subtab === 'umum'" class="space-y-3">
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-nama">Nama jenis surat</label>
                        <input id="partials-tab-jenis-nama" type="text" name="nama" required x-model="form.nama" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-kode">Kode nomor</label>
                        <input id="partials-tab-jenis-kode" type="text" name="kode" required x-model="form.kode" class="rt-input font-mono uppercase">
                    </div>
                </div>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-keterangan">Keterangan singkat</label>
                        <input id="partials-tab-jenis-keterangan" type="text" name="keterangan" x-model="form.keterangan" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-bentuk">Bentuk</label>
                        <select id="partials-tab-jenis-bentuk" name="bentuk" x-model="form.bentuk" class="rt-select">
                            <option value="surat_bersalam">Surat dinas bersalam (Nomor kiri, Kepada kanan)</option>
                            <option value="naskah">Naskah berjudul (Judul tengah, SK / Mandat / BA)</option>
                            <option value="surat_dinas">Surat dinas umum / Kosong</option>
                        </select>
                    </div>
                </div>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-pakai_kop">Kop surat</label>
                        <select id="partials-tab-jenis-pakai_kop" name="pakai_kop" :value="form.pakai_kop ? '1' : '0'" @change="form.pakai_kop = $event.target.value === '1'" class="rt-select">
                            <option value="1">Pakai kop surat</option>
                            <option value="0">Tanpa kop surat</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-sifat">Sifat</label>
                        <input id="partials-tab-jenis-sifat" type="text" name="sifat" x-model="form.sifat" class="rt-input" placeholder="Biasa / Penting">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-instansi_bawaan">Kode instansi bawaan</label>
                        <select id="partials-tab-jenis-instansi_bawaan" name="instansi_bawaan" x-model="form.instansi_bawaan" class="rt-select">
                            <option value="internal">Internal ({{ $penomoran['kode_internal'] }})</option>
                            <option value="eksternal">Eksternal ({{ $penomoran['kode_eksternal'] }})</option>
                        </select>
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-pedoman_id">Pedoman format</label>
                    <select id="partials-tab-jenis-pedoman_id" name="pedoman_id" x-model="form.pedoman_id" class="rt-select">
                        @foreach($pedoman['daftar'] as $pd)
                            <option value="{{ $pd['id'] }}">{{ $pd['nama'] }}</option>
                        @endforeach
                    </select>
                    <span class="text-xs text-ink-500">Kertas, margin, huruf, dan spasi bawaan diambil dari pedoman ini.</span>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="pakai_tentang" value="1" x-model="form.pakai_tentang">
                    <span>Pakai "TENTANG" dan garis pembatas (gaya Surat Keputusan)</span>
                </label>
            </div>

            {{-- SUB-TAB 2: ISI SURAT --}}
            <div x-show="subtab === 'isi'" x-cloak class="space-y-3">
                <div class="rt-row rt-row-2" x-show="form.bentuk === 'naskah'">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-judul_teks">Judul naskah (satu baris per tingkat)</label>
                        <textarea id="partials-tab-jenis-judul_teks" name="judul_teks" rows="3" x-model="form.judul_teks" class="rt-textarea font-semibold"></textarea>
                    </div>
                    <div class="rt-field" x-show="form.pakai_tentang">
                        <label for="partials-tab-jenis-tentang_teks">Tentang / pokok keputusan bawaan</label>
                        <textarea id="partials-tab-jenis-tentang_teks" name="tentang_teks" rows="3" x-model="form.tentang_teks" class="rt-textarea"></textarea>
                    </div>
                </div>
                <div class="rt-row rt-row-2" x-show="form.bentuk !== 'naskah'">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-perihal_bawaan">Perihal bawaan</label>
                        <input id="partials-tab-jenis-perihal_bawaan" type="text" name="perihal_bawaan" x-model="form.perihal_bawaan" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-baris_kosong_kepada">Baris kosong antara Kepada Yth. &amp; salam</label>
                        <input id="partials-tab-jenis-baris_kosong_kepada" type="number" name="baris_kosong_kepada" min="0" max="8" x-model="form.baris_kosong_kepada" class="rt-input">
                    </div>
                </div>
                <div class="rt-field" x-show="form.bentuk !== 'naskah'">
                    <label for="partials-tab-jenis-kepada_bawaan">Kepada Yth. bawaan</label>
                    <textarea id="partials-tab-jenis-kepada_bawaan" name="kepada_bawaan" rows="3" x-model="form.kepada_bawaan" class="rt-textarea"></textarea>
                </div>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_pembuka">Salam pembuka</label>
                        <input id="partials-tab-jenis-salam_pembuka" type="text" name="salam_pembuka" x-model="form.salam_pembuka" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_penutup">Salam penutup</label>
                        <input id="partials-tab-jenis-salam_penutup" type="text" name="salam_penutup" x-model="form.salam_penutup" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-salam_akhir">Salam akhir</label>
                        <input id="partials-tab-jenis-salam_akhir" type="text" name="salam_akhir" x-model="form.salam_akhir" class="rt-input">
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-isi_baku">Isi baku surat (rincian <code>Label : Nilai</code> otomatis sejajar titik duanya)</label>
                    <textarea id="partials-tab-jenis-isi_baku" name="isi_baku" rows="7" x-model="form.isi_baku" class="rt-textarea font-mono text-xs"></textarea>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-tembusan_bawaan">Tembusan bawaan (opsional)</label>
                    <textarea id="partials-tab-jenis-tembusan_bawaan" name="tembusan_bawaan" rows="2" x-model="form.tembusan_bawaan" class="rt-textarea" placeholder="1. Arsip"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="rincian_sejajar" value="1" x-model="form.rincian_sejajar">
                    <span>Rincian sejajar kalimat pembuka</span>
                </label>
            </div>

            {{-- SUB-TAB 3: TANDA TANGAN --}}
            <div x-show="subtab === 'ttd'" x-cloak class="space-y-3">
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-jumlah_ttd">Jumlah penanda tangan</label>
                        <select id="partials-tab-jenis-jumlah_ttd" name="jumlah_ttd" x-model="form.jumlah_ttd" class="rt-select">
                            <option value="2">2 orang (kiri dan kanan)</option>
                            <option value="1">1 orang (kanan saja)</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="partials-tab-jenis-letak_jabatan">Letak jabatan</label>
                        <select id="partials-tab-jenis-letak_jabatan" name="letak_jabatan" x-model="form.letak_jabatan" class="rt-select">
                            <option value="bawah">Di bawah nama</option>
                            <option value="atas">Di atas ruang tanda tangan</option>
                        </select>
                    </div>
                </div>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-penanda_tangan_1_id">Penanda tangan pertama (kiri)</label>
                        <select id="partials-tab-jenis-penanda_tangan_1_id" name="penanda_tangan_1_id" x-model="form.penanda_tangan_1_id" class="rt-select">
                            @foreach($penandaTangan as $pt)
                                <option value="{{ $pt['id'] }}">{{ $pt['nama'] }} ({{ $pt['jabatan'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field" x-show="Number(form.jumlah_ttd) === 2">
                        <label for="partials-tab-jenis-penanda_tangan_2_id">Penanda tangan kedua (kanan)</label>
                        <select id="partials-tab-jenis-penanda_tangan_2_id" name="penanda_tangan_2_id" x-model="form.penanda_tangan_2_id" class="rt-select">
                            @foreach($penandaTangan as $pt)
                                <option value="{{ $pt['id'] }}">{{ $pt['nama'] }} ({{ $pt['jabatan'] }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <fieldset class="rt-fieldset">
                    <legend>Bubuhkan gambar</legend>
                    <div class="flex flex-wrap gap-4 text-xs font-semibold text-ink-800">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_ttd_1" value="1" x-model="form.bubuhkan_ttd_1"> Tanda tangan pertama
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_ttd_2" value="1" x-model="form.bubuhkan_ttd_2"> Tanda tangan kedua
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="bubuhkan_stempel" value="1" x-model="form.bubuhkan_stempel"> Stempel instansi
                        </label>
                    </div>
                </fieldset>
                <div class="rt-field">
                    <label for="partials-tab-jenis-pihak_berwenang">Pihak berwenang (di atas tanda tangan)</label>
                    <input id="partials-tab-jenis-pihak_berwenang" type="text" name="pihak_berwenang" x-model="form.pihak_berwenang" class="rt-input" placeholder="PENGURUS">
                </div>
            </div>

            {{-- SUB-TAB 4: TATA LETAK --}}
            <div x-show="subtab === 'letak'" x-cloak class="space-y-3">
                <fieldset class="rt-fieldset">
                    <legend>Letak blok kanan &amp; tanda tangan (cm)</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field">
                            <label for="partials-tab-jenis-blok_kanan_cm">Blok kanan mulai di</label>
                            <input id="partials-tab-jenis-blok_kanan_cm" type="number" name="blok_kanan_cm" step="any" min="4" max="16" x-model="form.blok_kanan_cm" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-jorok_kiri_cm">Penanda tangan kiri menjorok</label>
                            <input id="partials-tab-jenis-jorok_kiri_cm" type="number" name="jorok_kiri_cm" step="any" min="0" max="8" x-model="form.jorok_kiri_cm" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-tinggi_ttd_cm">Tinggi ruang TTD</label>
                            <input id="partials-tab-jenis-tinggi_ttd_cm" type="number" name="tinggi_ttd_cm" step="any" min="1" max="5" x-model="form.tinggi_ttd_cm" class="rt-input">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="text-xs text-ink-500 mr-1">Geser blok kanan:</span>
                        <button type="button" @click="geserBlok(-1)" class="rt-btn rt-btn-sm">&larr; 1 cm</button>
                        <button type="button" @click="geserBlok(-0.5)" class="rt-btn rt-btn-sm">&larr; 0,5</button>
                        <button type="button" @click="geserBlok(0.5)" class="rt-btn rt-btn-sm">0,5 &rarr;</button>
                        <button type="button" @click="geserBlok(1)" class="rt-btn rt-btn-sm">1 cm &rarr;</button>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset">
                    <legend>Jarak paragraf &amp; gaya tanggal</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field">
                            <label for="partials-tab-jenis-spasi_sebelum_pt">Sebelum paragraf (pt)</label>
                            <input id="partials-tab-jenis-spasi_sebelum_pt" type="number" name="spasi_sebelum_pt" min="0" max="24" x-model="form.spasi_sebelum_pt" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-spasi_sesudah_pt">Sesudah paragraf (pt)</label>
                            <input id="partials-tab-jenis-spasi_sesudah_pt" type="number" name="spasi_sesudah_pt" min="0" max="24" x-model="form.spasi_sesudah_pt" class="rt-input">
                        </div>
                        <div class="rt-field">
                            <label for="partials-tab-jenis-gaya_tanggal">Tempat &amp; tanggal surat</label>
                            <select id="partials-tab-jenis-gaya_tanggal" name="gaya_tanggal" x-model="form.gaya_tanggal" class="rt-select">
                                <option value="kota">Kota, tanggal Hijriah/Masehi</option>
                                <option value="ditetapkan">Ditetapkan di / Pada Tanggal</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rt-fieldset">
                    <legend>Jarak antarbagian naskah (pt)</legend>
                    <div class="rt-row rt-row-3">
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_bismillah">Bismillah dari kop</label><input id="partials-tab-jenis-jarak_bismillah" type="number" name="jarak_bismillah" min="0" max="36" x-model="form.jarak_naskah.bismillah" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_judul">Judul dari Bismillah</label><input id="partials-tab-jenis-jarak_judul" type="number" name="jarak_judul" min="0" max="36" x-model="form.jarak_naskah.judul" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_nomor">Nomor dari judul</label><input id="partials-tab-jenis-jarak_nomor" type="number" name="jarak_nomor" min="0" max="36" x-model="form.jarak_naskah.nomor" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_tentang">TENTANG dari nomor</label><input id="partials-tab-jenis-jarak_tentang" type="number" name="jarak_tentang" min="0" max="36" x-model="form.jarak_naskah.tentang" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_garis">Garis dari Tentang</label><input id="partials-tab-jenis-jarak_garis" type="number" name="jarak_garis" min="0" max="36" x-model="form.jarak_naskah.garis" class="rt-input"></div>
                        <div class="rt-field"><label for="partials-tab-jenis-jarak_isi">Isi dari garis</label><input id="partials-tab-jenis-jarak_isi" type="number" name="jarak_isi" min="0" max="36" x-model="form.jarak_naskah.isi" class="rt-input"></div>
                    </div>
                </fieldset>
            </div>

            {{-- SUB-TAB 5: LAMPIRAN --}}
            <div x-show="subtab === 'lampiran'" x-cloak class="space-y-3">
                <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer">
                    <input type="checkbox" name="pakai_lampiran" value="1" x-model="form.pakai_lampiran">
                    <span>Jenis surat ini memakai halaman lampiran</span>
                </label>
                <div class="rt-row rt-row-2">
                    <div class="rt-field">
                        <label for="partials-tab-jenis-baris_lampiran">Tulisan baris Lampiran (mis. 1 berkas)</label>
                        <input id="partials-tab-jenis-baris_lampiran" type="text" name="baris_lampiran" x-model="form.baris_lampiran" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label class="flex items-center gap-2 mt-5 cursor-pointer">
                            <input type="checkbox" name="tebal_kepala" value="1" x-model="form.tebal_kepala">
                            <span>Kepala lampiran dicetak tebal</span>
                        </label>
                    </div>
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-kepala_lampiran">Kalimat kepala lampiran (token: <code>{judul}</code>, <code>{nomor}</code>, <code>{tentang}</code>, <code>{tanggal}</code>)</label>
                    <input id="partials-tab-jenis-kepala_lampiran" type="text" name="kepala_lampiran" x-model="form.kepala_lampiran" class="rt-input">
                </div>
                <div class="rt-field">
                    <label for="partials-tab-jenis-isi_lampiran">Isi baku lampiran (gunakan <code>....</code> untuk bagian yang diisi penulis)</label>
                    <textarea id="partials-tab-jenis-isi_lampiran" name="isi_lampiran" rows="5" x-model="form.isi_lampiran" class="rt-textarea font-mono text-xs"></textarea>
                </div>
            </div>

            <div class="rt-form-footer">
                <div>
                    <template x-if="form.id && !form.sistem_inti">
                        <button type="button"
                                @click="window.tampilKonfirmasi({ judul: 'Hapus Jenis Surat', pesan: 'Hapus jenis surat ' + form.nama + '?', tombol: 'Ya, Hapus', jenis: 'bahaya', aksi: () => { const f = document.getElementById('formHapusJenis'); f.action = '/workspace/jenis-surat/' + form.id; f.submit(); } })"
                                class="rt-btn rt-btn-sm rt-btn-danger">
                            Hapus jenis
                        </button>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="pilih(daftar[0])" class="rt-btn rt-btn-sm">Batal</button>
                    <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Jenis Surat</button>
                </div>
            </div>
        </form>

        <form id="formHapusJenis" method="POST" action="" class="hidden">@csrf @method('DELETE')</form>

        {{-- Pratinjau Sticky + Panel ATUR LANGSUNG ala Ruang Tulis --}}
        <div class="rt-card rt-sticky">
            <div class="rt-card-head" style="margin-bottom: 10px;">
                <span class="rt-card-title">Pratinjau</span>
                <button type="button" @click="perbesar = true" class="rt-btn rt-btn-sm">Perbesar</button>
            </div>

            <div class="rt-atur-box">
                <div class="text-xs font-bold text-hmi-700 mb-2">Atur Langsung</div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Blok kanan</span>
                        <span class="rt-stepper">
                            <button type="button" @click="geserBlok(-0.5)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="form.blok_kanan_cm + ' cm'"></span>
                            <button type="button" @click="geserBlok(0.5)">+</button>
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Sebelum</span>
                        <span class="rt-stepper">
                            <button type="button" @click="ubahSpasi('spasi_sebelum_pt', -1)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="form.spasi_sebelum_pt + ' pt'"></span>
                            <button type="button" @click="ubahSpasi('spasi_sebelum_pt', 1)">+</button>
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-ink-600 font-medium">Sesudah</span>
                        <span class="rt-stepper">
                            <button type="button" @click="ubahSpasi('spasi_sesudah_pt', -1)">&minus;</button>
                            <span class="px-1.5 font-mono text-xs font-bold" x-text="form.spasi_sesudah_pt + ' pt'"></span>
                            <button type="button" @click="ubahSpasi('spasi_sesudah_pt', 1)">+</button>
                        </span>
                    </div>
                </div>
            </div>

            <div class="rt-preview-stage">
                <div class="rt-mini-paper">
                    <template x-if="form.pakai_kop">
                        <div>
                            @include('workspace.partials.kop-preview', ['hf' => $hf, 'scale' => 0.62, 'denganBismillah' => true])
                        </div>
                    </template>

                    <template x-if="form.bentuk === 'naskah'">
                        <div>
                            <div style="text-align: center; font-weight: 700; white-space: pre-line;" x-text="form.judul_teks || form.nama.toUpperCase()"></div>
                            <div style="text-align: center; margin: 3px 0 6px;" x-text="'Nomor: 001/' + form.kode + '/A/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}'"></div>
                            <template x-if="form.pakai_tentang">
                                <div style="text-align: center; border-bottom: 1.5px solid #000; padding-bottom: 5px; margin-bottom: 8px;">
                                    <div style="font-size: 8.5pt;">TENTANG</div>
                                    <div style="font-weight: 700; white-space: pre-line;" x-text="form.tentang_teks || 'PENETAPAN ...'"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="form.bentuk !== 'naskah'">
                        <div style="display: flex; justify-content: space-between; gap: 8px; margin-bottom: 8px; font-size: 8.5pt;">
                            <div>
                                <div>Nomor : 001/A/<span x-text="form.kode"></span>/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                                <div>Lamp. : <span x-text="form.baris_lampiran || '-'"></span></div>
                                <div>Perihal : <strong x-text="form.perihal_bawaan || form.nama"></strong></div>
                            </div>
                            <div style="max-width: 45%;">
                                <div>Kepada Yth.</div>
                                <div style="font-weight: 700; white-space: pre-line;" x-text="form.kepada_bawaan || 'Tujuan ...'"></div>
                            </div>
                        </div>
                    </template>

                    <div style="white-space: pre-line; font-size: 8.5pt;"
                         :style="{ marginTop: form.spasi_sebelum_pt + 'px', marginBottom: form.spasi_sesudah_pt + 'px' }"
                         x-text="(form.isi_baku || '').slice(0, 360)"></div>

                    <div style="margin-top: 16px; display: flex; align-items: flex-end; gap: 8px; font-size: 8pt;">
                        <div x-show="Number(form.jumlah_ttd) === 2"
                             :style="{ flex: '0 0 ' + Math.min(68, Math.max(24, (Number(form.blok_kanan_cm || 9.8) / 17.6) * 100)) + '%', paddingLeft: (Number(form.jorok_kiri_cm || 0) * 10) + 'px' }">
                            <div x-show="form.letak_jabatan === 'atas'" x-text="p1.jabatan"></div>
                            <div :style="{ height: (Number(form.tinggi_ttd_cm || 2.2) * 16) + 'px' }"></div>
                            <div style="font-weight: 700; text-decoration: underline;" x-text="p1.nama"></div>
                            <div x-show="form.letak_jabatan !== 'atas'" x-text="p1.jabatan"></div>
                        </div>
                        <div :style="{ marginLeft: Number(form.jumlah_ttd) === 1 ? Math.min(68, Math.max(24, (Number(form.blok_kanan_cm || 9.8) / 17.6) * 100)) + '%' : '0', flex: 1 }">
                            <div x-show="form.gaya_tanggal === 'ditetapkan'">Ditetapkan di : {{ $hf['kota'] ?? 'Bekasi' }}<br>Pada Tanggal : <u>{{ $hijriahHariIni['teks'] }}</u></div>
                            <div x-show="form.gaya_tanggal !== 'ditetapkan'">{{ $hf['kota'] ?? 'Bekasi' }}, <u>{{ $hijriahHariIni['teks'] }}</u></div>
                            <div style="font-weight: 700; margin-top: 4px;" x-text="form.pihak_berwenang || 'PENGURUS'"></div>
                            <div x-show="form.letak_jabatan === 'atas'" x-text="Number(form.jumlah_ttd) === 1 ? p1.jabatan : p2.jabatan"></div>
                            <div :style="{ height: (Number(form.tinggi_ttd_cm || 2.2) * 16) + 'px' }"></div>
                            <div style="font-weight: 700; text-decoration: underline;" x-text="Number(form.jumlah_ttd) === 1 ? p1.nama : p2.nama"></div>
                            <div x-show="form.letak_jabatan !== 'atas'" x-text="Number(form.jumlah_ttd) === 1 ? p1.jabatan : p2.jabatan"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Perbesar Pratinjau Jenis Surat --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false">
        <div class="rt-modal rt-modal-lg">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-base m-0" x-text="'Pratinjau Jenis Surat: ' + form.nama"></h3>
                <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
            </div>
            <div class="rt-preview-stage" style="max-height: 75vh;">
                <div class="rt-mini-paper" style="max-width: 640px; font-size: 12px;">
                    <template x-if="form.pakai_kop">
                        <div>
                            @include('workspace.partials.kop-preview', ['hf' => $hf, 'scale' => 0.85, 'denganBismillah' => true])
                        </div>
                    </template>
                    <template x-if="form.bentuk === 'naskah'">
                        <div style="margin-bottom: 10px;">
                            <div style="text-align: center; font-weight: 700; white-space: pre-line;" x-text="form.judul_teks || form.nama.toUpperCase()"></div>
                            <div style="text-align: center; margin: 4px 0 6px;" x-text="'Nomor: 001/' + form.kode + '/A/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}'"></div>
                            <template x-if="form.pakai_tentang">
                                <div style="text-align: center; border-bottom: 1.5px solid #000; padding-bottom: 6px; margin-bottom: 8px;">
                                    <div>TENTANG</div>
                                    <div style="font-weight: 700; white-space: pre-line;" x-text="form.tentang_teks || 'PENETAPAN ...'"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <template x-if="form.bentuk !== 'naskah'">
                        <div style="display: flex; justify-content: space-between; gap: 12px; margin-bottom: 10px;">
                            <div>
                                <div>Nomor : 001/A/<span x-text="form.kode"></span>/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                                <div>Lamp. : <span x-text="form.baris_lampiran || '-'"></span></div>
                                <div>Perihal : <strong x-text="form.perihal_bawaan || form.nama"></strong></div>
                            </div>
                            <div style="max-width: 45%;">
                                <div>Kepada Yth.</div>
                                <div style="font-weight: 700; white-space: pre-line;" x-text="form.kepada_bawaan || 'Tujuan ...'"></div>
                            </div>
                        </div>
                    </template>
                    <div style="white-space: pre-line; line-height: 1.45;"
                         :style="{ marginTop: form.spasi_sebelum_pt + 'px', marginBottom: form.spasi_sesudah_pt + 'px' }"
                         x-text="form.isi_baku"></div>
                    <div style="margin-top: 20px; display: flex; align-items: flex-end; gap: 12px; font-size: 11px;">
                        <div x-show="Number(form.jumlah_ttd) === 2"
                             :style="{ flex: '0 0 ' + Math.min(68, Math.max(24, (Number(form.blok_kanan_cm || 9.8) / 17.6) * 100)) + '%', paddingLeft: (Number(form.jorok_kiri_cm || 0) * 14) + 'px' }">
                            <div x-show="form.letak_jabatan === 'atas'" x-text="p1.jabatan"></div>
                            <div :style="{ height: (Number(form.tinggi_ttd_cm || 2.2) * 20) + 'px' }"></div>
                            <div style="font-weight: 700; text-decoration: underline;" x-text="p1.nama"></div>
                            <div x-show="form.letak_jabatan !== 'atas'" x-text="p1.jabatan"></div>
                        </div>
                        <div :style="{ marginLeft: Number(form.jumlah_ttd) === 1 ? Math.min(68, Math.max(24, (Number(form.blok_kanan_cm || 9.8) / 17.6) * 100)) + '%' : '0', flex: 1 }">
                            <div x-show="form.gaya_tanggal === 'ditetapkan'">Ditetapkan di : {{ $hf['kota'] ?? 'Bekasi' }}<br>Pada Tanggal : <u>{{ $hijriahHariIni['teks'] }}</u></div>
                            <div x-show="form.gaya_tanggal !== 'ditetapkan'">{{ $hf['kota'] ?? 'Bekasi' }}, <u>{{ $hijriahHariIni['teks'] }}</u></div>
                            <div style="font-weight: 700; margin-top: 4px;" x-text="form.pihak_berwenang || 'PENGURUS'"></div>
                            <div x-show="form.letak_jabatan === 'atas'" x-text="Number(form.jumlah_ttd) === 1 ? p1.jabatan : p2.jabatan"></div>
                            <div :style="{ height: (Number(form.tinggi_ttd_cm || 2.2) * 20) + 'px' }"></div>
                            <div style="font-weight: 700; text-decoration: underline;" x-text="Number(form.jumlah_ttd) === 1 ? p1.nama : p2.nama"></div>
                            <div x-show="form.letak_jabatan !== 'atas'" x-text="Number(form.jumlah_ttd) === 1 ? p1.jabatan : p2.jabatan"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
