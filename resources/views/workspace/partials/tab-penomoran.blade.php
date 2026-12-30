{{-- TAB 6: PENOMORAN OTOMATIS PER UNIT (POLA NOMOR + TOKEN HIJRIAH + NOMOR TERAKHIR) --}}
@php
    $labelUnit = \App\Models\WorkspaceDokumen::labelUnit($unitAktif);
    $kodeUnitAktif = ($unitAktif === 'pa' ? $kopPa['kode_unit'] : ($unitAktif === 'komisariat' ? $kopKom['kode_unit'] : $kopBpl['kode_unit'])) ?? strtoupper($unitAktif);
@endphp

<div x-data="{
        pola: @js($penomoran['pola_umum']),
        digit: @js($penomoran['digit']),
        kodeInt: @js($penomoran['kode_internal']),
        kodeEks: @js($penomoran['kode_eksternal']),
        hijBulan: @js($hijriahHariIni['bulan_romawi']),
        hijBlnAngka: @js(str_pad((string) $hijriahHariIni['bulan'], 2, '0', STR_PAD_LEFT)),
        hijTahun: @js((string) $hijriahHariIni['tahun']),
        masBulan: @js(\App\Services\WorkspaceRuangTulisService::BULAN_ROMAWI[(int) now()->month] ?? 'I'),
        masBlnAngka: @js(now()->format('m')),
        masTahun: @js((string) now()->year),
        kodeUnit: @js($kodeUnitAktif),
        renderContoh(polaStr, kodeJenis, isEks) {
            const urut = String(7).padStart(Number(this.digit || 3), '0');
            return String(polaStr || this.pola)
                .replaceAll('{urut}', urut)
                .replaceAll('{kode}', kodeJenis)
                .replaceAll('{instansi}', isEks ? this.kodeEks : this.kodeInt)
                .replaceAll('{unit}', this.kodeUnit)
                .replaceAll('{bulan}', this.hijBulan)
                .replaceAll('{blnH}', this.hijBlnAngka)
                .replaceAll('{tahunH}', this.hijTahun)
                .replaceAll('{tahun}', this.hijTahun)
                .replaceAll('{bulanM}', this.masBulan)
                .replaceAll('{bln}', this.masBlnAngka)
                .replaceAll('{tahunM}', this.masTahun);
        }
    }" class="rt-grid-2">

    {{-- KIRI: POLA NOMOR SURAT --}}
    <form method="POST" action="{{ route('workspace.penomoran.pola') }}" data-admin-simpan="Pola Nomor Surat" class="rt-card">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">

        <div class="rt-card-head">
            <h2 class="rt-card-title">Pola nomor surat — {{ $labelUnit }}</h2>
        </div>

        <div class="rt-field">
            <label for="polaUmum">Pola umum &middot; semua jenis surat</label>
            <input id="polaUmum" type="text" name="pola_umum" required x-model="pola" class="rt-input font-mono">
        </div>

        <div class="p-3 rounded-xl bg-canvas border border-line-200 mb-3 text-xs space-y-1">
            <div class="text-xs font-semibold text-ink-600">Contoh hasil</div>
            <div><strong class="font-mono text-ink-950" x-text="renderContoh(pola, 'UND', false)"></strong> <span class="text-ink-500">(internal)</span></div>
            <div><strong class="font-mono text-ink-950" x-text="renderContoh(pola, 'UND', true)"></strong> <span class="text-ink-500">(eksternal)</span></div>
        </div>

        <div class="rt-row rt-row-3">
            <div class="rt-field">
                <label for="pnDigit">Jumlah digit nomor urut</label>
                <select id="pnDigit" name="digit" x-model="digit" class="rt-select">
                    <option value="2">2 (07)</option>
                    <option value="3">3 (007)</option>
                    <option value="4">4 (0007)</option>
                    <option value="5">5 (00007)</option>
                </select>
            </div>
            <div class="rt-field">
                <label for="pnInt">Kode <code>{instansi}</code> internal</label>
                <input id="pnInt" type="text" name="kode_internal" required x-model="kodeInt" class="rt-input font-mono">
            </div>
            <div class="rt-field">
                <label for="pnEks">Kode <code>{instansi}</code> eksternal</label>
                <input id="pnEks" type="text" name="kode_eksternal" required x-model="kodeEks" class="rt-input font-mono">
            </div>
        </div>

        <div class="rt-row rt-row-2">
            <div class="rt-field">
                <label for="pnReset">Nomor urut mulai dari 1 tiap</label>
                <select id="pnReset" name="reset_tahunan" class="rt-select">
                    <option value="hijriah" @selected($penomoran['reset_tahunan'] === 'hijriah')>Tahun Hijriah ({{ $hijriahHariIni['tahun'] }} H)</option>
                    <option value="masehi" @selected($penomoran['reset_tahunan'] === 'masehi')>Tahun Masehi ({{ now()->year }} M)</option>
                </select>
            </div>
            <div class="rt-field">
                <label for="pnKoreksi">Koreksi tanggal Hijriah</label>
                <select id="pnKoreksi" name="koreksi_hijriah" class="rt-select">
                    @foreach([-2 => '−2 hari', -1 => '−1 hari', 0 => 'Tidak ada', 1 => '+1 hari', 2 => '+2 hari'] as $kv => $kl)
                        <option value="{{ $kv }}" @selected((int) $penomoran['koreksi_hijriah'] === $kv)>{{ $kl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-ink-800 cursor-pointer my-2">
            <input type="checkbox" name="tampilkan_hijriah" value="1" @checked($penomoran['tampilkan_hijriah'])>
            <span>Tampilkan tanggal Hijriah di "Pada Tanggal" (naskah berjudul)</span>
        </label>

        <div class="text-xs text-ink-600 mb-3">
            Hari ini: <strong>{{ now()->translatedFormat('d F Y') }}</strong> = <strong>{{ $hijriahHariIni['teks'] }}</strong>.<br>
            Token: <code>{urut}</code>, <code>{kode}</code>, <code>{instansi}</code>, <code>{unit}</code>, <code>{bulan}</code> (Romawi H), <code>{tahun}</code> (H), <code>{bulanM}</code>, <code>{tahunM}</code>.
        </div>

        {{-- Pola Khusus per Jenis Surat --}}
        <fieldset class="rt-fieldset">
            <legend>Pola khusus per jenis surat (kosongkan = ikut pola umum)</legend>
            <div class="space-y-2.5">
                @foreach($daftarJenis as $dj)
                    @php $pkVal = (string) ($penomoran['pola_khusus'][$dj['id']] ?? ''); @endphp
                    <div x-data="{ pk: @js($pkVal) }" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                        <div class="sm:col-span-5 text-xs font-semibold text-ink-800 truncate">
                            {{ $dj['nama'] }} <span class="rt-code-chip">{{ $dj['kode'] }}</span>
                        </div>
                        <div class="sm:col-span-7 space-y-0.5">
                            <input aria-label="Ikut pola umum" type="text" name="pola_khusus[{{ $dj['id'] }}]" x-model="pk"
                                   placeholder="Ikut pola umum" class="rt-input font-mono text-xs" style="padding: 6px 9px;">
                            <div class="text-xs font-mono text-ink-500 truncate" x-text="'Contoh: ' + renderContoh(pk || pola, '{{ $dj['kode'] }}', false)"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <div class="rt-form-footer">
            <span class="text-xs text-ink-500">Nomor urut tiap unit terpisah dan aman dari duplikasi.</span>
            <button type="submit" class="rt-btn rt-btn-primary">Simpan Pola</button>
        </div>
    </form>

    {{-- KANAN: NOMOR TERAKHIR PER KODE JENIS SURAT --}}
    <form method="POST" action="{{ route('workspace.penomoran.terakhir') }}" data-admin-simpan="Nomor Terakhir" class="rt-card">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">

        <div class="rt-card-head">
            <div>
                <h2 class="rt-card-title">Nomor terakhir &middot; {{ $penomoran['tahun_aktif'] }}{{ $penomoran['reset_tahunan'] === 'hijriah' ? ' H' : ' M' }}</h2>
                <p class="text-xs text-ink-500 mt-0.5">Ubah bila sudah ada surat yang dinomori di luar aplikasi ini. Tombol <strong>Ambil nomor</strong> memakai angka ini + 1.</p>
            </div>
        </div>

        <div class="space-y-2">
            @foreach($daftarKodeNomor as $dk)
                @php $valNum = (int) ($penomoran['nomor_terakhir'][$dk['kode']] ?? 0); @endphp
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl border border-line-200 bg-canvas">
                    <div class="min-w-0">
                        <span class="rt-code-chip">{{ $dk['kode'] }}</span>
                        <span class="text-xs font-semibold text-ink-800 ml-2">{{ $dk['nama'] }}</span>
                    </div>
                    <input aria-label="Nomor terakhir kode {{ $dk['kode'] }}" type="number" name="counters[{{ $dk['kode'] }}]" min="0" max="999999" value="{{ $valNum }}"
                           class="rt-input font-mono text-right font-bold" style="width: 96px; padding: 5px 9px;">
                </div>
            @endforeach
        </div>

        <div class="rt-form-footer">
            <span class="text-xs text-ink-500">Unit: <strong>{{ $labelUnit }}</strong></span>
            <button type="submit" class="rt-btn rt-btn-primary">Simpan Nomor Terakhir</button>
        </div>
    </form>
</div>
