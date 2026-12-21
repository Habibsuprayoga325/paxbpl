{{-- TAB 2: PEDOMAN FORMAT ALA RUANG TULIS (BEBAS PILIH FONT & SPASI + KUNCI FORMAT + PRATINJAU STICKY) --}}
@php
    $pedomanList = $pedoman['daftar'];
    $reqPedomanId = (string) request()->query('pedoman', $pedoman['standar_id']);
    $pedomanAwal = collect($pedomanList)->firstWhere('id', $reqPedomanId) ?? $pedomanList[0];

    // Peta pemakai tiap pedoman
    $pemakaiPerPedoman = [];
    foreach ($daftarJenis as $dj) {
        $pid = $dj['pedoman_id'] ?: $pedoman['standar_id'];
        $pemakaiPerPedoman[$pid][] = $dj['nama'];
    }
@endphp

<div x-data="{
        daftar: @js($pedomanList),
        standarId: @js($pedoman['standar_id']),
        form: @js($pedomanAwal),
        perbesar: false,
        pilih(item) {
            this.form = JSON.parse(JSON.stringify(item));
        },
        buatBaru() {
            this.form = {
                id: '',
                nama: 'Pedoman Baru',
                font_family: 'bookman',
                font_size: 11,
                judul_size: 13,
                line_height: 1.15,
                align: 'justify',
                indent_cm: 0,
                gap_pt: 6,
                paper_size: 'legal',
                margin_top_cm: 1.8,
                margin_right_cm: 2.0,
                margin_bottom_cm: 1.8,
                margin_left_cm: 2.0
            };
        },
        cssFont(f) {
            const m = {
                bookman: '\'Bookman Old Style\', Georgia, serif',
                tahoma: 'Tahoma, sans-serif',
                serif: 'Georgia, serif',
                times: '\'Times New Roman\', serif',
                arial: 'Arial, sans-serif',
                calibri: 'Calibri, sans-serif',
                sans: '\'Poppins\', sans-serif'
            };
            return m[f] || 'Tahoma, sans-serif';
        }
    }" class="space-y-4">

    {{-- Toggle Kunci Format untuk Semua Pengguna --}}
    <form method="POST" action="{{ route('workspace.pedoman.kunci') }}" class="rt-lock-card">
        @csrf
        <input type="hidden" name="kunci_format" value="{{ $pedoman['kunci_format'] ? '0' : '1' }}">
        <label class="rt-switch" title="Aktifkan/matikan kunci format">
            <input type="checkbox" @checked($pedoman['kunci_format']) onchange="this.form.submit()">
            <span class="rt-switch-track"></span>
        </label>
        <div class="min-w-0">
            <div class="font-bold text-sm text-ink-950">Kunci format untuk semua pengguna</div>
            <p class="text-xs text-ink-600 mt-0.5">
                @if($pedoman['kunci_format'])
                    <strong>Terkunci:</strong> Pengguna non-admin (Komisariat, Instruktur, Kader) otomatis mengikuti pedoman jenis suratnya dan tidak bisa mengubah ukuran kertas/margin/font sendiri.
                @else
                    Pengguna masih bisa mengubah format suratnya sendiri. Surat baru otomatis memakai pedoman jenisnya; jenis tanpa pedoman memakai pedoman berlabel <strong>Standar</strong>.
                @endif
            </p>
        </div>
    </form>

    {{-- Daftar Kartu Pedoman --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <span class="rt-card-title">Daftar pedoman</span>
                <span class="rt-card-hint">klik untuk mengubah</span>
            </div>
            <button type="button" @click="buatBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Pedoman baru</button>
        </div>

        <div class="rt-item-grid">
            @foreach($pedomanList as $p)
                @php
                    $isStandar = $p['id'] === $pedoman['standar_id'];
                    $pemakai = $pemakaiPerPedoman[$p['id']] ?? [];
                    $labelFont = $pilihanFont[$p['font_family']] ?? ucfirst($p['font_family']);
                @endphp
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $p['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-bold text-xs text-ink-950 leading-snug">{{ $p['nama'] }}</div>
                        @if($isStandar)
                            <span class="rt-badge-standar shrink-0">Standar</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-ink-600 leading-relaxed">
                        {{ $labelFont }} {{ $p['font_size'] }} pt &middot; spasi {{ str_replace('.', ',', (string) $p['line_height']) }} &middot;
                        {{ strtoupper($p['paper_size']) }} &middot; margin {{ $p['margin_top_cm'] }}-{{ $p['margin_right_cm'] }}-{{ $p['margin_bottom_cm'] }}-{{ $p['margin_left_cm'] }} cm
                    </div>
                    <div class="text-[11px] text-ink-500 mt-1">
                        Dipakai: {{ $pemakai !== [] ? implode(', ', $pemakai) : 'Belum ada jenis khusus' }}
                    </div>

                    <div class="mt-auto pt-2 flex items-center justify-between gap-2 border-t border-line-200" @click.stop>
                        @if(! $isStandar)
                            <form method="POST" action="{{ route('workspace.pedoman.standar', $p['id']) }}">
                                @csrf
                                <button type="submit" class="text-[11px] font-semibold text-hmi-700 hover:underline cursor-pointer bg-transparent border-0 p-0" style="white-space: nowrap;">Jadikan standar</button>
                            </form>
                        @else
                            <span class="text-[11px] text-ink-500">Standar jenis tanpa pedoman</span>
                        @endif
                        <div class="inline-flex items-center gap-1">
                            <form method="POST" action="{{ route('workspace.pedoman.duplikat', $p['id']) }}">
                                @csrf
                                <button type="submit" class="rt-btn rt-btn-sm" style="padding: 3px 7px; font-size: 11px;" title="Duplikat pedoman">Salin</button>
                            </form>
                            @if(count($pedomanList) > 1)
                                <form method="POST" action="{{ route('workspace.pedoman.hapus', $p['id']) }}"
                                      data-konfirmasi="Hapus pedoman format '{{ $p['nama'] }}'?"
                                      data-konfirmasi-judul="Hapus Pedoman Format"
                                      data-konfirmasi-tombol="Ya, Hapus"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rt-icon-x" title="Hapus pedoman" aria-label="Hapus pedoman">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Form Ubah Pedoman (Kiri) + Pratinjau Sticky (Kanan) --}}
    <div class="rt-admin-split">
        <form method="POST" action="{{ route('workspace.pedoman.simpan') }}" class="rt-card">
            @csrf
            <input type="hidden" name="id" x-model="form.id">
            <div class="rt-card-head">
                <h2 class="rt-card-title" x-text="form.id ? 'Ubah pedoman' : 'Buat pedoman baru'"></h2>
            </div>

            <div class="rt-field">
                <label for="pedNama">Nama pedoman</label>
                <input id="pedNama" name="nama" type="text" required x-model="form.nama" class="rt-input" placeholder="Contoh: Tata Naskah Dinas 2026">
            </div>

            <fieldset class="rt-fieldset">
                <legend>Huruf (Bebas Pilih)</legend>
                <div class="rt-row rt-row-3">
                    <div class="rt-field">
                        <label for="pedFont">Jenis huruf</label>
                        <select id="pedFont" name="font_family" x-model="form.font_family" class="rt-select">
                            @foreach($pilihanFont as $kf => $lf)
                                <option value="{{ $kf }}">{{ $lf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedSize">Ukuran isi (pt)</label>
                        <input id="pedSize" name="font_size" type="number" min="8" max="16" step="0.5" x-model="form.font_size" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedJudulSize">Judul naskah (pt)</label>
                        <input id="pedJudulSize" name="judul_size" type="number" min="10" max="20" step="0.5" x-model="form.judul_size" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <fieldset class="rt-fieldset">
                <legend>Paragraf</legend>
                <div class="rt-row rt-row-4">
                    <div class="rt-field">
                        <label for="pedSpasi">Spasi baris</label>
                        <select id="pedSpasi" name="line_height" x-model="form.line_height" class="rt-select">
                            @foreach($pilihanSpasi as $sp)
                                <option value="{{ $sp }}">{{ str_replace('.', ',', (string) $sp) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedAlign">Perataan</label>
                        <select id="pedAlign" name="align" x-model="form.align" class="rt-select">
                            <option value="justify">Rata kiri-kanan</option>
                            <option value="left">Rata kiri</option>
                        </select>
                    </div>
                    <div class="rt-field">
                        <label for="pedIndent">Jorok (cm)</label>
                        <input id="pedIndent" name="indent_cm" type="number" min="0" max="3" step="0.25" x-model="form.indent_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedGap">Jarak paragraf (pt)</label>
                        <input id="pedGap" name="gap_pt" type="number" min="0" max="24" step="1" x-model="form.gap_pt" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <fieldset class="rt-fieldset">
                <legend>Kertas dan margin (cm)</legend>
                <div class="rt-field">
                    <label for="pedPaper">Ukuran kertas</label>
                    <select id="pedPaper" name="paper_size" x-model="form.paper_size" class="rt-select">
                        <option value="legal">Legal (21,59 × 35,56 cm / 8,5 × 14 inci)</option>
                        <option value="a4">A4 (21 × 29,7 cm)</option>
                        <option value="f4">F4 / Folio (21,5 × 33 cm)</option>
                    </select>
                </div>
                <div class="rt-row rt-row-4">
                    <div class="rt-field">
                        <label for="pedTop">Atas</label>
                        <input id="pedTop" name="margin_top_cm" type="number" min="0.5" max="6" step="0.1" x-model="form.margin_top_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedRight">Kanan</label>
                        <input id="pedRight" name="margin_right_cm" type="number" min="0.5" max="6" step="0.1" x-model="form.margin_right_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedBottom">Bawah</label>
                        <input id="pedBottom" name="margin_bottom_cm" type="number" min="0.5" max="6" step="0.1" x-model="form.margin_bottom_cm" class="rt-input">
                    </div>
                    <div class="rt-field">
                        <label for="pedLeft">Kiri</label>
                        <input id="pedLeft" name="margin_left_cm" type="number" min="0.5" max="6" step="0.1" x-model="form.margin_left_cm" class="rt-input">
                    </div>
                </div>
            </fieldset>

            <div class="rt-form-footer">
                <div>
                    <template x-if="form.id">
                        <button type="button"
                                @click="window.tampilKonfirmasi({ judul: 'Terapkan Pedoman Format', pesan: 'Timpa pengaturan kertas, margin, & huruf seluruh surat yang memakai pedoman ' + form.nama + '?', tombol: 'Ya, Terapkan', jenis: 'utama', aksi: () => { const f = document.getElementById('formTerapkanPedoman'); f.action = '/workspace/pedoman/' + form.id + '/terapkan'; f.submit(); } })"
                                class="rt-btn rt-btn-sm rt-btn-ghost">
                            Terapkan ke surat jenis ini
                        </button>
                    </template>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="pilih(daftar[0])" class="rt-btn rt-btn-sm">Batal</button>
                    <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan Pedoman</button>
                </div>
            </div>
        </form>

        <form id="formTerapkanPedoman" method="POST" action="" class="hidden">@csrf</form>

        {{-- Pratinjau Sticky --}}
        <div class="rt-card rt-sticky">
            <div class="rt-card-head">
                <span class="rt-card-title">Pratinjau</span>
                <button type="button" @click="perbesar = true" class="rt-btn rt-btn-sm">Perbesar</button>
            </div>
            <div class="rt-preview-stage">
                <div class="rt-mini-paper"
                     :style="{
                        fontFamily: cssFont(form.font_family),
                        fontSize: (Number(form.font_size) * 0.85) + 'pt',
                        lineHeight: form.line_height,
                        padding: (Number(form.margin_top_cm) * 11) + 'px ' + (Number(form.margin_right_cm) * 11) + 'px ' + (Number(form.margin_bottom_cm) * 11) + 'px ' + (Number(form.margin_left_cm) * 11) + 'px'
                     }">
                    <div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 8px;">
                        <div style="font-weight: 700; font-size: 10.5pt; color: #0B3B21;">{{ $hf['baris1'] }}</div>
                        <div style="font-weight: 700; font-size: 9pt;">{{ $hf['baris2'] }}</div>
                        <div style="font-weight: 700; font-size: 8.5pt;">{{ $hf['baris3'] }}</div>
                        <div style="font-size: 7.5pt; color: #555;">{{ $hf['alamat'] }}</div>
                    </div>
                    <div style="text-align: center; font-weight: 700; text-decoration: underline; margin: 8px 0 3px;"
                         :style="{ fontSize: (Number(form.judul_size) * 0.85) + 'pt' }">
                        CONTOH SURAT RESMI
                    </div>
                    <div style="text-align: center; margin-bottom: 10px;">Nomor: 007/A/UND/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                    <p :style="{ textAlign: form.align, textIndent: (Number(form.indent_cm) * 14) + 'px', marginBottom: form.gap_pt + 'px' }">
                        Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan taufik-Nya kepada kita semua dalam menjalankan amanah perkaderan.
                    </p>
                    <p :style="{ textAlign: form.align, textIndent: (Number(form.indent_cm) * 14) + 'px', marginBottom: form.gap_pt + 'px' }">
                        Pratinjau ini menampilkan kombinasi huruf, spasi baris, perataan, ukuran kertas (<strong x-text="String(form.paper_size).toUpperCase()"></strong>), dan margin yang akan diterapkan pada seluruh surat baru.
                    </p>
                    <div style="margin-top: 24px; margin-left: 52%; font-size: 8.5pt;">
                        <div>{{ $hf['kota'] ?? 'Kabupaten Bekasi' }}, <u>{{ $hijriahHariIni['teks'] }}</u></div>
                        <div>{{ now()->translatedFormat('d F Y') }} M</div>
                        <div style="font-weight: 700; margin-top: 10px;">PENGURUS</div>
                        <div style="margin-top: 26px; font-weight: 700; text-decoration: underline;">{{ $hf['ketua_nama'] }}</div>
                        <div>{{ $hf['ketua_jabatan'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Perbesar Pratinjau --}}
    <div x-show="perbesar" x-cloak class="rt-modal-back" @click.self="perbesar = false">
        <div class="rt-modal rt-modal-lg">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-base m-0" x-text="'Pratinjau Pedoman: ' + form.nama"></h3>
                <button type="button" @click="perbesar = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
            </div>
            <div class="rt-preview-stage" style="max-height: 75vh;">
                <div class="rt-mini-paper" style="max-width: 660px;"
                     :style="{
                        fontFamily: cssFont(form.font_family),
                        fontSize: form.font_size + 'pt',
                        lineHeight: form.line_height,
                        padding: (Number(form.margin_top_cm) * 16) + 'px ' + (Number(form.margin_right_cm) * 16) + 'px ' + (Number(form.margin_bottom_cm) * 16) + 'px ' + (Number(form.margin_left_cm) * 16) + 'px'
                     }">
                    <div style="text-align: center; border-bottom: 2.5px solid #000; padding-bottom: 8px; margin-bottom: 12px;">
                        <div style="font-weight: 700; font-size: 13pt; color: #0B3B21;">{{ $hf['baris1'] }}</div>
                        <div style="font-weight: 700; font-size: 11pt;">{{ $hf['baris2'] }}</div>
                        <div style="font-weight: 700; font-size: 10pt;">{{ $hf['baris3'] }}</div>
                        <div style="font-size: 8.5pt; color: #555;">{{ $hf['alamat'] }} &middot; {{ $hf['kontak'] }}</div>
                    </div>
                    <div style="text-align: center; font-weight: 700; text-decoration: underline; margin: 12px 0 4px;"
                         :style="{ fontSize: form.judul_size + 'pt' }">CONTOH NASKAH SURAT RESMI</div>
                    <div style="text-align: center; margin-bottom: 14px;">Nomor: 007/A/UND/{{ $hijriahHariIni['bulan_romawi'] }}/{{ $hijriahHariIni['tahun'] }}</div>
                    <p :style="{ textAlign: form.align, textIndent: (Number(form.indent_cm) * 20) + 'px', marginBottom: form.gap_pt + 'px' }">
                        Teriring salam dan doa semoga Allah SWT senantiasa melimpahkan rahmat dan hidayah-Nya kepada kita semua dalam menjalankan amanah organisasi.
                    </p>
                    <p :style="{ textAlign: form.align, textIndent: (Number(form.indent_cm) * 20) + 'px', marginBottom: form.gap_pt + 'px' }">
                        Format kertas aktif: <strong x-text="String(form.paper_size).toUpperCase()"></strong> · Margin (Atas/Kanan/Bawah/Kiri):
                        <span x-text="form.margin_top_cm + ' / ' + form.margin_right_cm + ' / ' + form.margin_bottom_cm + ' / ' + form.margin_left_cm + ' cm'"></span>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
