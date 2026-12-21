{{-- TAB 1: DASHBOARD WORKSPACE & BUKU AGENDA ALA RUANG TULIS --}}
<div x-data="{
        modalBaru: false,
        jenisPilih: @js($daftarJenis[0]['id'] ?? 'undangan'),
        perihal: '',
        kepada: '',
        tanggal: @js(now()->format('Y-m-d')),
        daftarJenis: @js($daftarJenis),
        get jenisAktif() {
            return this.daftarJenis.find(j => j.id === this.jenisPilih) || this.daftarJenis[0] || {};
        }
    }"
    @buka-modal-surat-baru.window="modalBaru = true"
    @keydown.escape.window="modalBaru = false"
    class="space-y-4">

    {{-- Kartu Kondisional: Perlu Diselesaikan (Draf belum bernomor / masih ada titik-titik) --}}
    @if($perluDiselesaikan->isNotEmpty())
        <div class="rt-card">
            <div class="rt-card-head" style="margin-bottom: 10px;">
                <h2 class="rt-card-title">
                    Perlu diselesaikan: {{ $perluDiselesaikan->count() }} draf belum bernomor
                </h2>
                <span class="text-xs text-ink-500">Klik Lanjutkan untuk melengkapi isi &amp; mengambil nomor surat</span>
            </div>
            <div class="rt-pending-grid">
                @foreach($perluDiselesaikan as $item)
                    <div class="rt-pending-item">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-ink-950 truncate">{{ $item['perihal'] }}</div>
                            <div class="text-xs text-ink-500 mt-0.5 truncate">
                                {{ $item['label_jenis'] }} &middot; diubah {{ $item['diubah_relatif'] }}
                                @if($item['ada_titik'])
                                    &middot; <span style="color: #B45309; font-weight: 600;">masih ada titik-titik</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ $item['url'] }}" class="rt-btn rt-btn-sm shrink-0">Lanjutkan</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Grid Utama 2 Kolom (Kiri 65%: Buku Agenda | Kanan 35%: Nomor Terakhir, Surat per Bulan, Pengaturan) --}}
    <div class="rt-dash-grid">
        {{-- KOLOM KIRI: BUKU AGENDA --}}
        <div class="rt-card min-w-0">
            <div class="rt-card-head">
                <div>
                    <h2 class="rt-card-title">Buku agenda</h2>
                    @if($filterKode !== '')
                        <span class="rt-code-chip" style="margin-top: 4px;">
                            Saringan kode: {{ $filterKode }}
                            <a href="{{ route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unitAktif]) }}" style="margin-left: 6px; color: #C45B3B; text-decoration: none;">&times;</a>
                        </span>
                    @endif
                </div>
                <button type="button" @click="modalBaru = true" class="rt-btn rt-btn-sm rt-btn-primary">+ Surat baru</button>
            </div>

            {{-- Filter Toolbar Responsif --}}
            <form method="GET" action="{{ route('workspace.index') }}" class="rt-filter-bar">
                <input type="hidden" name="tampilan" value="dashboard">
                <input type="hidden" name="unit" value="{{ $unitAktif }}">
                <input type="text" name="q" value="{{ $filterQ }}" placeholder="Cari perihal, nomor, tujuan..." class="rt-input rt-filter-search">
                <select name="jenis" class="rt-select rt-filter-select" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach($daftarJenis as $j)
                        <option value="{{ $j['id'] }}" @selected($filterJenis === $j['id'])>{{ $j['nama'] }}</option>
                    @endforeach
                </select>
                <select name="status" class="rt-select rt-filter-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="bernomor" @selected($filterStatus === 'bernomor')>Bernomor</option>
                    <option value="draf" @selected($filterStatus === 'draf')>Draf</option>
                </select>
                <select name="periode" class="rt-select rt-filter-select" onchange="this.form.submit()">
                    <option value="">Semua periode</option>
                    <option value="bulan_ini" @selected($filterPeriode === 'bulan_ini')>Bulan ini ({{ now()->translatedFormat('F') }})</option>
                    <option value="tahun_hijriah" @selected($filterPeriode === 'tahun_hijriah')>Tahun {{ $hijriahHariIni['tahun'] }} H</option>
                    <option value="tahun_masehi" @selected($filterPeriode === 'tahun_masehi')>Tahun {{ now()->year }} M</option>
                </select>
                <button type="submit" class="rt-btn rt-btn-sm shrink-0">Saring</button>
            </form>

            {{-- Tabel Buku Agenda --}}
            <div class="rt-table-wrap">
                <table class="rt-table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Perihal</th>
                            <th>Penanda tangan</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bukuAgenda as $row)
                            <tr>
                                <td style="white-space: nowrap;">
                                    @if($row['nomor'] !== '')
                                        <span class="font-mono text-xs font-semibold text-ink-950">{{ $row['nomor'] }}</span>
                                    @else
                                        <span class="text-xs italic text-ink-500">belum bernomor</span>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    <div class="font-medium text-xs text-ink-950">{{ $row['tanggal'] ? $row['tanggal']->translatedFormat('d F Y') : '-' }}</div>
                                    <div class="text-[11px] text-ink-500">{{ $row['tanggal_hijriah'] }}</div>
                                </td>
                                <td>
                                    <a href="{{ $row['url'] }}" class="font-bold text-xs text-ink-950 hover:text-hmi-700 hover:underline block">
                                        {{ $row['perihal'] }}
                                    </a>
                                    <div class="text-[11px] text-ink-500 mt-0.5">
                                        <span class="rt-code-chip" style="padding: 1px 5px; font-size: 9.5px;">{{ $row['kode'] }}</span>
                                        {{ $row['label_jenis'] }}
                                        @if($row['sub'] !== '')
                                            &middot; {{ \Illuminate\Support\Str::limit($row['sub'], 48) }}
                                        @endif
                                    </div>
                                </td>
                                <td class="text-xs text-ink-700">{{ $row['penanda_tangan'] }}</td>
                                <td>
                                    @if($row['status'] === 'bernomor')
                                        <span class="rt-status-bernomor">&bull; Bernomor</span>
                                    @else
                                        <span class="rt-status-draf">&bull; Draf</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ $row['url'] }}" class="rt-btn rt-btn-sm">Buka</a>
                                        @if($row['bisa_salin'] && $row['doc_id'])
                                            <form method="POST" action="{{ route('workspace.salin', $row['doc_id']) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="rt-btn rt-btn-sm" title="Salin jadi draf baru">Salin</button>
                                            </form>
                                        @endif
                                        @if($row['bisa_hapus'] && $row['doc_id'])
                                            <form method="POST" action="{{ route('workspace.hapus', $row['doc_id']) }}" class="inline"
                                                  onsubmit="return confirm('Hapus draf surat ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rt-btn rt-btn-sm rt-btn-danger" title="Hapus draf">&times;</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 34px 16px;">
                                    <div class="font-bold text-sm text-ink-800">Belum ada surat</div>
                                    <p class="text-xs text-ink-500 mt-1">Klik tombol <strong>+ Surat baru</strong> atau pilih jenis di kanan atas untuk mulai menulis.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Ringkasan & Unduh CSV --}}
            @php
                $jmlBernomor = $bukuAgenda->where('status', 'bernomor')->count();
                $jmlDraf = $bukuAgenda->where('status', 'draf')->count();
            @endphp
            <div class="rt-form-footer">
                <span class="text-xs text-ink-600">
                    <strong>{{ $bukuAgenda->count() }}</strong> surat &middot; {{ $jmlBernomor }} bernomor &middot; {{ $jmlDraf }} draf
                </span>
                <a href="{{ route('workspace.agenda-csv', ['unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                    Unduh agenda (.csv)
                </a>
            </div>
        </div>

        {{-- KOLOM KANAN: NOMOR TERAKHIR, SURAT PER BULAN, & PENGATURAN CEPAT --}}
        <div class="space-y-4 min-w-0">
            {{-- Kartu 1: Nomor Terakhir --}}
            <div class="rt-card">
                <div class="rt-card-head" style="margin-bottom: 10px;">
                    <h2 class="rt-card-title">Nomor terakhir &middot; {{ $penomoran['tahun_aktif'] }}{{ $penomoran['reset_tahunan'] === 'hijriah' ? ' H' : ' M' }}</h2>
                </div>
                <div class="rt-table-wrap">
                    <table class="rt-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Jenis</th>
                                <th style="text-align: right;">Terakhir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($daftarKodeNomor as $dk)
                                @php $lastNum = (int) ($penomoran['nomor_terakhir'][$dk['kode']] ?? 0); @endphp
                                <tr style="cursor: pointer;" onclick="window.location='{{ route('workspace.index', ['tampilan' => 'dashboard', 'unit' => $unitAktif, 'kode' => $dk['kode']]) }}'">
                                    <td><span class="rt-code-chip">{{ $dk['kode'] }}</span></td>
                                    <td class="text-xs">{{ $dk['nama'] }}</td>
                                    <td style="text-align: right;" class="font-mono text-xs font-bold">
                                        {{ $lastNum > 0 ? str_pad((string) $lastNum, $penomoran['digit'], '0', STR_PAD_LEFT) : '–' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-[11px] text-ink-500 mt-2.5">Klik baris untuk menyaring buku agenda berdasarkan kode surat.</p>
            </div>

            {{-- Kartu 2: Surat per Bulan --}}
            <div class="rt-card">
                <div class="rt-card-head" style="margin-bottom: 10px;">
                    <h2 class="rt-card-title">Surat per bulan</h2>
                </div>
                @php $maksBln = max(1, collect($suratPerBulan)->max('total') ?? 1); @endphp
                <table class="rt-table">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th style="width: 45%;">Sebaran</th>
                            <th style="text-align: right;">Surat</th>
                            <th style="text-align: right;">Draf</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($suratPerBulan as $sb)
                            <tr>
                                <td class="text-xs font-medium" style="white-space: nowrap;">{{ $sb['label'] }}</td>
                                <td style="vertical-align: middle;">
                                    <div style="width: 100%; height: 7px; background: #EFEAE8; border-radius: 9999px; overflow: hidden;">
                                        <div style="width: {{ round(($sb['total'] / $maksBln) * 100) }}%; height: 100%; background: #456086; border-radius: 9999px;"></div>
                                    </div>
                                </td>
                                <td style="text-align: right;" class="font-mono text-xs font-bold">{{ $sb['total'] }}</td>
                                <td style="text-align: right;" class="font-mono text-xs text-ink-500">{{ $sb['draf'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu 3: Pengaturan Cepat & Format Baku Inti (Untuk Super Admin, Admin PA, & Admin BPL) --}}
            @if($bolehAdminWs)
                <div class="rt-card">
                    <div class="rt-card-head" style="margin-bottom: 10px;">
                        <h2 class="rt-card-title">Pengaturan &amp; Format Baku</h2>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <a href="{{ route('workspace.index', ['tampilan' => 'kop_surat', 'unit' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-canvas font-semibold text-ink-800">
                            <span>Kop surat &amp; Bismillah ({{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }})</span>
                            <span class="text-hmi-700">&rarr;</span>
                        </a>
                        <a href="{{ route('workspace.index', ['tampilan' => 'pedoman', 'unit' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-canvas font-semibold text-ink-800">
                            <span>Pedoman format &amp; kunci format</span>
                            <span class="text-hmi-700">&rarr;</span>
                        </a>
                        <a href="{{ route('workspace.index', ['tampilan' => 'jenis', 'unit' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-canvas font-semibold text-ink-800">
                            <span>Kelola {{ count($daftarJenis) }} jenis surat</span>
                            <span class="text-hmi-700">&rarr;</span>
                        </a>
                        <a href="{{ route('workspace.index', ['tampilan' => 'pejabat', 'unit' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-canvas font-semibold text-ink-800">
                            <span>Penanda tangan &amp; gambar TTD</span>
                            <span class="text-hmi-700">&rarr;</span>
                        </a>
                        <a href="{{ route('workspace.index', ['tampilan' => 'penomoran', 'unit' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-canvas font-semibold text-ink-800">
                            <span>Pola penomoran otomatis</span>
                            <span class="text-hmi-700">&rarr;</span>
                        </a>
                        <a href="{{ route('workspace.index', ['tampilan' => 'header_footer', 'kop' => $unitAktif]) }}" class="flex items-center justify-between px-3 py-2 rounded-lg bg-hmi-50 border border-hmi-200 font-semibold text-hmi-900">
                            <span>Studio Header &amp; Garis Kop Bebas</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                    <div class="mt-3 pt-3 border-t border-line-200">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-ink-500 mb-2">Editor Template Master Sistem</div>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach($kartuDokumen as $kd)
                                <a href="{{ route('workspace.editor', ['jenis' => $kd['jenis']]) }}"
                                   class="px-2.5 py-1.5 rounded-lg border border-line-200 bg-canvas hover:border-hmi-700 text-[11.5px] font-semibold text-ink-800 truncate">
                                    {{ $kd['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL SURAT BARU ALA RUANG TULIS (10 JENIS STANDAR + SK MoT & SK SCREENER) --}}
    <div x-show="modalBaru" x-cloak class="rt-modal-back" @click.self="modalBaru = false">
        <div class="rt-modal" role="dialog" aria-labelledby="modalSuratBaruTitle">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="modalSuratBaruTitle" class="text-lg font-bold text-ink-950 m-0">Surat Baru</h2>
                    <p class="text-xs text-ink-500 mt-0.5">
                        Pilih jenis surat. Susunan, kop unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong>, dan kalimat bakunya disiapkan otomatis.
                    </p>
                </div>
                <button type="button" @click="modalBaru = false" class="rt-btn rt-btn-sm">&times; Tutup</button>
            </div>

            <form method="POST" action="{{ route('workspace.surat-baru') }}" class="mt-3">
                @csrf
                <input type="hidden" name="unit" value="{{ $unitAktif }}">
                <input type="hidden" name="jenis" :value="jenisPilih">

                <div class="rt-surat-grid">
                    <template x-for="j in daftarJenis" :key="j.id">
                        <button type="button"
                                @click="jenisPilih = j.id"
                                :class="jenisPilih === j.id ? 'rt-surat-opt aktif' : 'rt-surat-opt'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-xs text-ink-950" x-text="j.nama"></span>
                                <span class="rt-code-chip" x-text="j.kode"></span>
                            </div>
                            <div class="text-[11px] text-ink-500 mt-0.5" x-text="j.keterangan || 'Format surat resmi'"></div>
                        </button>
                    </template>
                </div>

                <div class="rt-row rt-row-2 mt-3">
                    <div class="rt-field">
                        <label x-text="jenisAktif.pakai_tentang ? 'Tentang / Pokok Keputusan' : 'Perihal / Judul Surat'"></label>
                        <input type="text" name="perihal" x-model="perihal" class="rt-input"
                               :placeholder="jenisAktif.pakai_tentang ? 'Contoh: PENETAPAN TIM PANITIA ...' : 'Contoh: Undangan Rapat Koordinasi'">
                    </div>
                    <div class="rt-field">
                        <label>Tanggal surat</label>
                        <input type="date" name="tanggal" x-model="tanggal" class="rt-input">
                    </div>
                </div>

                <div class="rt-field" x-show="jenisAktif.bentuk === 'surat_bersalam' || jenisAktif.bentuk === 'surat_dinas'">
                    <label>Kepada Yth.</label>
                    <textarea name="kepada" x-model="kepada" rows="2" class="rt-textarea" placeholder="Ketua Umum Komisariat ...&#10;di Tempat"></textarea>
                </div>

                <div class="text-[11.5px] text-ink-600 bg-canvas border border-line-200 rounded-xl px-3.5 py-2.5 mt-2">
                    Penanda tangan: <strong>{{ $penandaTangan[0]['nama'] ?? $hf['ketua_nama'] }}</strong>.
                    Kop surat, tanda tangan, stempel, dan pedoman format mengikuti pengaturan admin unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong>.
                </div>

                <div class="rt-form-footer">
                    <button type="button" @click="modalBaru = false" class="rt-btn">Batal</button>
                    <button type="submit" class="rt-btn rt-btn-primary">Buat &amp; Mulai Menulis &rarr;</button>
                </div>
            </form>
        </div>
    </div>
</div>
