{{-- TAB 4: KOP SURAT PER UNIT (BPL, BIDANG PA, KOMISARIAT) ALA RUANG TULIS + TAUTAN STUDIO HEADER BEBAS --}}
@php
    $kopData = match ($unitAktif) {
        'pa' => $kopPa,
        'komisariat' => $kopKom,
        default => $kopBpl,
    };
    $labelUnit = \App\Models\WorkspaceDokumen::labelUnit($unitAktif);
    $fontKopList = ['Bookman Old Style', 'Tahoma', 'Georgia', 'Times New Roman', 'Arial', 'Calibri', 'Verdana'];
@endphp

<div x-data="{
        baris: @js($kopData['baris_instansi'] ?? []),
        alamat: @js($kopData['alamat'] ?? ''),
        kontak: @js($kopData['kontak'] ?? ''),
        kota: @js($kopData['kota'] ?? 'Kabupaten Bekasi'),
        kodeUnit: @js($kopData['kode_unit'] ?? strtoupper($unitAktif)),
        logoW: @js($kopData['logo_width'] ?? 58),
        logoH: @js($kopData['logo_height'] ?? 58),
        perbesar: false,
        tambahBaris() {
            this.baris.push({ teks: 'BARIS BARU', font: 'Bookman Old Style', ukuran: 11, warna: '#141A17', bold: true, italic: false, underline: false });
        },
        hapusBaris(i) {
            if (this.baris.length > 1) this.baris.splice(i, 1);
        },
        naikBaris(i) {
            if (i > 0) {
                const tmp = this.baris[i - 1];
                this.baris[i - 1] = this.baris[i];
                this.baris[i] = tmp;
            }
        }
    }" class="rt-admin-split">

    {{-- FORM KOP SURAT KIRI --}}
    <form method="POST" action="{{ route('workspace.kop-surat') }}" enctype="multipart/form-data" class="rt-card">
        @csrf
        <input type="hidden" name="bidang" value="{{ $unitAktif }}">
        <input type="hidden" name="baris_instansi_json" :value="JSON.stringify(baris)">
        <input type="hidden" name="baris1" :value="baris[0]?.teks || 'HIMPUNAN MAHASISWA ISLAM (HMI)'">
        <input type="hidden" name="baris2" :value="baris[1]?.teks || 'CABANG (P) KABUPATEN BEKASI'">
        <input type="hidden" name="baris3" :value="baris[2]?.teks || '{{ $labelUnit }}'">

        <div class="rt-card-head">
            <div>
                <h2 class="rt-card-title">Kop Surat — {{ $labelUnit }}</h2>
                <span class="text-xs text-ink-500">Berlaku otomatis untuk seluruh surat &amp; dokumen unit {{ $labelUnit }}</span>
            </div>
            <a href="{{ route('workspace.admin', ['tab' => 'header_footer', 'kop' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                Buka Studio Header &amp; Garis Bebas &rarr;
            </a>
        </div>

        {{-- Nama Instansi per Baris (Gaya Ruang Tulis) --}}
        <fieldset class="rt-fieldset">
            <legend>Nama instansi (satu baris satu tingkat)</legend>
            <div class="space-y-2.5">
                <template x-for="(b, idx) in baris" :key="idx">
                    <div class="p-2.5 rounded-xl bg-white border border-line-200 space-y-2">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="b.teks" class="rt-input font-semibold" placeholder="Nama instansi / lembaga">
                            <button type="button" @click="naikBaris(idx)" class="rt-btn rt-btn-sm" title="Naikkan">&uarr;</button>
                            <button type="button" @click="hapusBaris(idx)" class="rt-icon-x" title="Hapus baris" aria-label="Hapus baris">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <select x-model="b.font" class="rt-select" style="width: auto; padding: 4px 8px;">
                                @foreach($fontKopList as $fk)
                                    <option value="{{ $fk }}">{{ $fk }}</option>
                                @endforeach
                            </select>
                            <input type="number" x-model.number="b.ukuran" min="9" max="26" class="rt-input" style="width: 64px; padding: 4px 7px;" title="Ukuran (px)">
                            <input type="color" x-model="b.warna" style="width: 30px; height: 28px; border: 1px solid #D7CECA; border-radius: 6px; padding: 1px;">
                            <button type="button" @click="b.bold = !b.bold" :class="b.bold ? 'rt-btn rt-btn-sm rt-btn-primary' : 'rt-btn rt-btn-sm'" style="padding: 3px 9px;"><strong>B</strong></button>
                            <button type="button" @click="b.italic = !b.italic" :class="b.italic ? 'rt-btn rt-btn-sm rt-btn-primary' : 'rt-btn rt-btn-sm'" style="padding: 3px 9px;"><em>I</em></button>
                            <button type="button" @click="b.underline = !b.underline" :class="b.underline ? 'rt-btn rt-btn-sm rt-btn-primary' : 'rt-btn rt-btn-sm'" style="padding: 3px 9px;"><u>U</u></button>
                        </div>
                    </div>
                </template>
            </div>
            <button type="button" @click="tambahBaris()" class="rt-btn rt-btn-sm mt-2.5">+ Tambah baris</button>
        </fieldset>

        {{-- Alamat, Kontak, Kota, Kode Unit --}}
        <div class="rt-field">
            <label>Alamat sekretariat</label>
            <textarea name="alamat" rows="2" required x-model="alamat" class="rt-textarea"></textarea>
        </div>
        <div class="rt-field">
            <label>Telepon, email, &amp; kontak</label>
            <input type="text" name="kontak" required x-model="kontak" class="rt-input">
        </div>
        <div class="rt-row rt-row-2">
            <div class="rt-field">
                <label>Kota (tempat surat)</label>
                <input type="text" name="kota" x-model="kota" class="rt-input" placeholder="Kabupaten Bekasi">
            </div>
            <div class="rt-field">
                <label>Kode unit <code>{unit}</code> (opsional)</label>
                <input type="text" name="kode_unit" x-model="kodeUnit" class="rt-input font-mono uppercase" placeholder="BPL / PA / KOM">
            </div>
        </div>

        {{-- Logo Kiri, Logo Kanan, & Stempel Unit --}}
        <fieldset class="rt-fieldset">
            <legend>Logo kiri, logo kanan, &amp; stempel unit</legend>
            <div class="rt-row rt-row-2">
                <div class="rt-field">
                    <label>Logo kiri (PNG / JPG)</label>
                    @if(! empty($kopData['logo_base64']))
                        <div class="flex items-center gap-3 mb-1.5">
                            <img src="{{ $kopData['logo_base64'] }}" alt="Logo Kiri" style="height: 46px; width: 46px; object-fit: contain; background: #FFF; border: 1px solid #ECE6E3; border-radius: 8px; padding: 3px;">
                            @if(! empty($kopData['logo_berkas_id']))
                                <label class="text-[11px] text-danger-600 font-semibold flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" name="hapus_logo" value="1"> Hapus logo kustom
                                </label>
                            @endif
                        </div>
                    @endif
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="rt-input text-xs">
                    <div class="rt-row rt-row-2 mt-1.5">
                        <input type="number" name="logo_width" min="28" max="180" x-model="logoW" class="rt-input text-xs" placeholder="Lebar px">
                        <input type="number" name="logo_height" min="28" max="180" x-model="logoH" class="rt-input text-xs" placeholder="Tinggi px">
                    </div>
                </div>
                <div class="rt-field">
                    <label>Logo kanan (opsional)</label>
                    @if(! empty($kopData['logo_kanan_base64']))
                        <div class="flex items-center gap-3 mb-1.5">
                            <img src="{{ $kopData['logo_kanan_base64'] }}" alt="Logo Kanan" style="height: 46px; width: 46px; object-fit: contain; background: #FFF; border: 1px solid #ECE6E3; border-radius: 8px; padding: 3px;">
                            <label class="text-[11px] text-danger-600 font-semibold flex items-center gap-1 cursor-pointer">
                                <input type="checkbox" name="hapus_logo_kanan" value="1"> Hapus
                            </label>
                        </div>
                    @endif
                    <input type="file" name="logo_kanan" accept="image/png,image/jpeg,image/webp" class="rt-input text-xs">
                </div>
            </div>

            <div class="rt-field mt-2">
                <label>Stempel instansi khusus unit {{ $labelUnit }} (PNG transparan disarankan)</label>
                @if(! empty($kopData['stempel_base64']))
                    <div class="flex items-center gap-3 mb-1.5">
                        <img src="{{ $kopData['stempel_base64'] }}" alt="Stempel Unit" style="height: 52px; width: 52px; object-fit: contain; background: #FFF; border: 1px solid #ECE6E3; border-radius: 8px; padding: 3px;">
                        <label class="text-[11px] text-danger-600 font-semibold flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="hapus_stempel_unit" value="1"> Hapus stempel unit
                        </label>
                    </div>
                @endif
                <input type="file" name="stempel_unit" accept="image/png,image/jpeg,image/webp" class="rt-input text-xs">
                <span class="text-[11px] text-ink-500">Jika dikosongkan, surat memakai stempel bawaan dari Studio Header &amp; Footer.</span>
            </div>
        </fieldset>

        <div class="rt-form-footer">
            <span class="text-xs text-ink-500">Perubahan langsung sinkron ke pratinjau, PDF, &amp; Word.</span>
            <button type="submit" class="rt-btn rt-btn-primary">Simpan Kop Surat</button>
        </div>
    </form>

    {{-- PRATINJAU STICKY KANAN --}}
    <div class="rt-card rt-sticky">
        <div class="rt-card-head">
            <span class="rt-card-title">Pratinjau Kop — {{ $labelUnit }}</span>
            <button type="button" @click="perbesar = true" class="rt-btn rt-btn-sm">Perbesar</button>
        </div>
        <div class="rt-preview-stage">
            <div class="rt-mini-paper">
                <div style="display: flex; align-items: center; gap: 10px; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 10px;">
                    @if(! empty($kopData['logo_base64']))
                        <img src="{{ $kopData['logo_base64'] }}" alt="Logo" style="object-fit: contain; flex-shrink: 0;" :style="{ width: Math.min(72, Math.max(30, logoW * 0.72)) + 'px', height: Math.min(72, Math.max(30, logoH * 0.72)) + 'px' }">
                    @endif
                    <div style="flex: 1; text-align: center;">
                        <template x-for="(b, idx) in baris" :key="idx">
                            <div :style="{
                                fontFamily: b.font + ', serif',
                                fontSize: (b.ukuran * 0.75) + 'px',
                                color: b.warna,
                                fontWeight: b.bold ? '700' : '400',
                                fontStyle: b.italic ? 'italic' : 'normal',
                                textDecoration: b.underline ? 'underline' : 'none',
                                lineHeight: 1.2
                            }" x-text="b.teks"></div>
                        </template>
                        <div style="font-size: 7.5px; color: #555; margin-top: 3px;" x-text="alamat + ' · ' + kontak"></div>
                    </div>
                    @if(! empty($kopData['logo_kanan_base64']))
                        <img src="{{ $kopData['logo_kanan_base64'] }}" alt="Logo Kanan" style="width: 44px; height: 44px; object-fit: contain; flex-shrink: 0;">
                    @endif
                </div>

                @if(! empty($hf['bismillah_base64']))
                    <div style="text-align: center; margin-bottom: 8px;">
                        <img src="{{ $hf['bismillah_base64'] }}" alt="Bismillah" style="max-width: 140px; height: auto; margin: 0 auto;">
                    </div>
                @elseif($hf['tampilkan_bismillah'])
                    <div style="text-align: center; font-size: 13pt; margin-bottom: 8px;">بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</div>
                @endif

                <div style="text-align: center; font-weight: 700; text-decoration: underline; font-size: 10pt;">SURAT KEPUTUSAN</div>
                <div style="text-align: center; font-size: 8.5pt; margin-bottom: 10px;">Nomor : 001/SK/A/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                <p style="text-align: justify; font-size: 8.5pt; color: #444;">
                    Contoh naskah menggunakan Kop Surat resmi unit <strong>{{ $labelUnit }}</strong>. Atur posisi bebas logo, Bismillah, &amp; gaya garis kop secara langsung di <em>Studio Header &amp; Garis Bebas</em>.
                </p>
            </div>
        </div>
    </div>

    {{-- Modal Perbesar Pratinjau Kop --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false">
        <div class="rt-modal rt-modal-lg">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-base m-0">Pratinjau Kop Surat — {{ $labelUnit }}</h3>
                <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
            </div>
            <div class="rt-preview-stage" style="max-height: 75vh;">
                <div class="rt-mini-paper" style="max-width: 660px;">
                    <div style="display: flex; align-items: center; gap: 12px; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 12px;">
                        @if(! empty($kopData['logo_base64']))
                            <img src="{{ $kopData['logo_base64'] }}" alt="Logo" style="object-fit: contain; flex-shrink: 0;" :style="{ width: Math.min(96, Math.max(40, logoW)) + 'px', height: Math.min(96, Math.max(40, logoH)) + 'px' }">
                        @endif
                        <div style="flex: 1; text-align: center;">
                            <template x-for="(b, idx) in baris" :key="idx">
                                <div :style="{
                                    fontFamily: b.font + ', serif',
                                    fontSize: b.ukuran + 'px',
                                    color: b.warna,
                                    fontWeight: b.bold ? '700' : '400',
                                    fontStyle: b.italic ? 'italic' : 'normal',
                                    textDecoration: b.underline ? 'underline' : 'none',
                                    lineHeight: 1.25
                                }" x-text="b.teks"></div>
                            </template>
                            <div style="font-size: 9.5px; color: #555; margin-top: 4px;" x-text="alamat + ' · ' + kontak"></div>
                        </div>
                        @if(! empty($kopData['logo_kanan_base64']))
                            <img src="{{ $kopData['logo_kanan_base64'] }}" alt="Logo Kanan" style="width: 58px; height: 58px; object-fit: contain; flex-shrink: 0;">
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
