@extends('layouts.app')

@section('judul', 'Agenda Kegiatan')

@section('konten')
    <div x-data="{
        modalBuat: {{ old('_form') === 'buat_agenda' && $errors->any() ? 'true' : 'false' }},
        jenisBaru: '{{ old('jenis', 'follow_up') }}',
        pemateriTipe: '{{ old('pemateri_tipe', 'instruktur') }}',
        sasaranTipe: '{{ old('sasaran_tipe', 'semua_kader') }}',
        modalEdit: false,
        editAgenda: { id: 0, judul: '', tanggal: '', jam_mulai: '14:00', jam_selesai: '16:30', jmH: '14', jmM: '00', jsH: '16', jsM: '30', tempat: '', deskripsi: '' },
        bukaEdit(a) {
            const [jmH = '14', jmM = '00'] = (a.jam_mulai || '14:00').split(':');
            const [jsH = '16', jsM = '30'] = (a.jam_selesai || '16:30').split(':');
            this.editAgenda = { ...a, jmH, jmM, jsH, jsM };
            this.modalEdit = true;
        },
        modalNotulensi: false,
        notAgenda: { id: 0, judul: '', jenis: '', ringkasan: '', poin_penting: '', tindak_lanjut: '', pimpinan: '', notulis: '', hadir_lainnya: '' },
        bukaNotulensi(a) { this.notAgenda = a; this.modalNotulensi = true; },
        modalKalender: false,
        kalItem: { judul: '', jenis: '', status: '', kategori: '', tanggal: '', jam: '', tempat: '', pemateri: '', ringkasan_hadir: '' },
        bukaKalender(k) { this.kalItem = k; this.modalKalender = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Agenda Kegiatan</h1>
                <p class="text-sm text-ink-600 mt-0.5">Jadwal Follow Up, Upgrading, Diskusi, Kajian, Rapat Harian, dan konfirmasi kehadiran.</p>
            </div>
            @if($bolehBuat)
                <button type="button" @click="modalBuat = true"
                        class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer shrink-0">
                    + Buat Agenda
                </button>
            @endif
        </div>

        {{-- Tab Tampilan: Daftar / Kalender / Riwayat --}}
        <div class="flex flex-wrap gap-2 mb-5 border-b border-line-200 pb-3">
            @foreach(['daftar' => 'Daftar Aktif', 'kalender' => 'Kalender Bulanan', 'riwayat' => 'Riwayat & Selesai'] as $k => $lbl)
                <a href="{{ route('agenda.index', ['tampilan' => $k]) }}"
                   class="px-3.5 py-1.5 rounded-md text-xs sm:text-sm font-semibold {{ $tampilan === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        @if($tampilan === 'kalender')
            @php
                $awalBulan = $bulanCarbon->copy()->startOfMonth();
                $hariKosong = ($awalBulan->dayOfWeekIso - 1);
                $jumlahHari = $awalBulan->daysInMonth;
            @endphp
            <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-line-200 bg-canvas flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ route('agenda.index', ['tampilan' => 'kalender', 'bulan' => $awalBulan->copy()->subMonth()->format('Y-m')]) }}"
                       class="px-3 py-1 rounded border border-line-300 bg-white text-xs font-semibold">&larr; Sebelumnya</a>
                    <div class="font-bold text-sm text-ink-950">{{ $awalBulan->translatedFormat('F Y') }}</div>
                    <a href="{{ route('agenda.index', ['tampilan' => 'kalender', 'bulan' => $awalBulan->copy()->addMonth()->format('Y-m')]) }}"
                       class="px-3 py-1 rounded border border-line-300 bg-white text-xs font-semibold">Berikutnya &rarr;</a>
                </div>
                <div class="px-5 py-2.5 border-b border-line-200 bg-white flex flex-wrap items-center gap-2 text-[11px] text-ink-600">
                    <span class="font-semibold text-ink-700 mr-1">Keterangan warna:</span>
                    <span class="px-2 py-0.5 rounded border bg-hmi-100 border-hmi-600 text-hmi-900 font-semibold">Hijau: Terlaksana</span>
                    <span class="px-2 py-0.5 rounded border bg-gold-100 border-gold-500 text-gold-700 font-semibold">Kuning: Proses</span>
                    <span class="px-2 py-0.5 rounded border bg-danger-50 border-danger-600 text-danger-700 font-semibold">Merah: Batal</span>
                    <span class="px-2 py-0.5 rounded border bg-ink-200 border-line-300 text-ink-800 font-semibold">Abu-abu: Terjadwal</span>
                </div>
                <div class="grid grid-cols-7 border-b border-line-200 bg-canvas/60 text-[11px] font-semibold uppercase text-ink-500 text-center py-2">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)
                        <div>{{ $h }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-line-200">
                    @for($i = 0; $i < $hariKosong; $i++)
                        <div class="min-h-[92px] bg-canvas/40"></div>
                    @endfor
                    @for($d = 1; $d <= $jumlahHari; $d++)
                        @php
                            $tglStr = $awalBulan->copy()->day($d)->format('Y-m-d');
                            $itemsHari = $agendaKalender->get($tglStr, collect());
                        @endphp
                        <div class="min-h-[92px] p-2 bg-white">
                            <div class="font-mono text-xs {{ $tglStr === now()->format('Y-m-d') ? 'font-bold text-hmi-700' : 'text-ink-500' }}">{{ $d }}</div>
                            <div class="mt-1 space-y-1">
                                @foreach($itemsHari as $ag)
                                    @php
                                        $kat = $ag->kategoriKalender();
                                        $rkKal = $ag->ringkasanKehadiran();
                                        $teksHadir = $rkKal['sasaran'] > 0
                                            ? ($rkKal['final']
                                                ? "Sasaran {$rkKal['sasaran']} · Hadir {$rkKal['hadir']} · Tidak Hadir {$rkKal['tidak_hadir']}"
                                                : "Sasaran {$rkKal['sasaran']} · Hadir {$rkKal['hadir']} · Tidak Hadir {$rkKal['tidak_hadir']} · Belum {$rkKal['belum']}")
                                            : '';
                                    @endphp
                                    <button type="button"
                                            @click="bukaKalender({
                                                judul: @js($ag->judul),
                                                jenis: @js($ag->labelJenis()),
                                                status: @js($ag->labelStatus()),
                                                kategori: @js($kat['label']),
                                                tanggal: @js($ag->tanggal?->format('d/m/Y') ?? '-'),
                                                jam: @js($ag->jam_mulai.'–'.$ag->jam_selesai.' WIB'),
                                                tempat: @js($ag->tempat),
                                                pemateri: @js($ag->namaPemateri()),
                                                ringkasan_hadir: @js($teksHadir)
                                            })"
                                            class="w-full text-left px-1.5 py-0.5 rounded border text-[10px] font-semibold truncate cursor-pointer {{ $kat['kelas'] }}"
                                            @if($kat['kode'] === 'batal') style="text-decoration: line-through;" @endif
                                            title="[{{ $kat['label'] }}] {{ $ag->judul }} ({{ $ag->jam_mulai }} WIB)">
                                        {{ $ag->jam_mulai }} {{ $ag->judul }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            {{-- Modal Detail Agenda dari Kalender --}}
            <div x-show="modalKalender" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60" @click.self="modalKalender = false">
                <div class="bg-white rounded-lg border border-line-200 max-w-md w-full p-5 shadow-xl space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-500" x-text="kalItem.jenis + ' · ' + kalItem.kategori"></div>
                            <h3 class="text-base font-bold text-ink-950 mt-0.5" x-text="kalItem.judul"></h3>
                        </div>
                        <button type="button" @click="modalKalender = false" class="text-xs text-ink-500 hover:text-ink-950 cursor-pointer">Tutup</button>
                    </div>
                    <dl class="text-xs space-y-1.5 border-t border-line-200 pt-3">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Status</dt><dd class="font-semibold text-ink-950" x-text="kalItem.status"></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Tanggal &amp; Jam</dt><dd class="font-mono text-ink-800" x-text="kalItem.tanggal + ' · ' + kalItem.jam"></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Tempat</dt><dd class="text-ink-800 text-right" x-text="kalItem.tempat"></dd></div>
                        <div class="flex justify-between gap-3" x-show="kalItem.pemateri !== '-'"><dt class="text-ink-500">Pemateri</dt><dd class="font-semibold text-ink-950 text-right" x-text="kalItem.pemateri"></dd></div>
                        <div class="pt-1.5 border-t border-line-200 text-ink-700" x-show="kalItem.ringkasan_hadir !== ''" x-text="kalItem.ringkasan_hadir"></div>
                    </dl>
                </div>
            </div>
        @else
            {{-- Daftar Agenda (Aktif atau Riwayat) --}}
            <div class="space-y-4">
                @forelse($agendaList as $a)
                    @php
                        $user = auth()->user();
                        $penerimaSaya = $peran === 'komisariat'
                            ? $a->penerima->firstWhere('penerima_key', 'kom:'.$user->komisariat_id)
                            : $a->penerima->firstWhere('kader_id', $user->kader_id);
                        $adalahPembuat = (int) $a->pembuat_id === (int) $user->id;
                        $adalahPemateri = $a->pemateri_kader_id && $user->kader_id && (int) $a->pemateri_kader_id === (int) $user->kader_id;
                        $bolehNotulensi = $a->status === 'terbit' && ($adalahPembuat || $adalahPemateri);
                        $bolehLihatRekap = $adalahPembuat || $adalahPemateri || in_array($peran, ['admin_pa', 'admin_bpl'], true);
                        $rekap = $a->ringkasanKehadiran();
                        $bolehKonfirmasiSaya = in_array($peran, ['kader', 'komisariat'], true)
                            && $a->status === 'terbit'
                            && $a->minta_konfirmasi
                            && $penerimaSaya
                            && ! $adalahPembuat
                            && ! $adalahPemateri;
                    @endphp
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">{{ $a->labelJenis() }}</span>
                                    <span class="px-2 py-0.5 rounded border border-line-200 bg-canvas text-ink-700 text-[11px] font-medium">{{ $a->labelStatus() }}</span>
                                    @if($a->absensi_disahkan_at)
                                        <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">Absensi Disahkan</span>
                                    @endif
                                </div>
                                <h2 class="mt-1.5 text-base font-bold text-ink-950">{{ $a->judul }}</h2>
                                <div class="text-xs text-ink-600 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                    <span class="font-mono">{{ $a->tanggal?->format('d/m/Y') }} &middot; {{ $a->jam_mulai }}–{{ $a->jam_selesai }} WIB</span>
                                    <span>Tempat: <strong>{{ $a->tempat }}</strong></span>
                                    @if($a->namaPemateri() !== '-')
                                        <span>Pemateri: <strong>{{ $a->namaPemateri() }}</strong></span>
                                    @endif
                                </div>
                                @if($a->deskripsi)
                                    <p class="text-xs text-ink-600 mt-1.5">{{ $a->deskripsi }}</p>
                                @endif
                                @if($a->catatan_tinjau)
                                    <div class="mt-2 px-3 py-1.5 rounded bg-gold-50 border border-gold-200 text-xs text-gold-700">
                                        Catatan BPL: {{ $a->catatan_tinjau }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($a->lampiran)
                                    <a href="{{ route('berkas.dokumen', $a->lampiran) }}" target="_blank" class="px-2.5 py-1.5 rounded border border-line-300 text-xs font-semibold">Lampiran PDF</a>
                                @endif
                                @if($a->beritaAcara)
                                    <a href="{{ route('berkas.dokumen', [$a->beritaAcara, 'unduh' => 1]) }}" class="px-2.5 py-1.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-900 text-xs font-semibold">Unduh Berita Acara PDF</a>
                                @endif
                                @if(in_array($peran, ['admin_pa', 'admin_bpl'], true) && ($a->beritaAcara || $a->status === \App\Models\Agenda::STATUS_SELESAI))
                                    <a href="{{ route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'agenda', 'id' => $a->id]) }}" class="px-2.5 py-1.5 rounded border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">Buka di Workspace</a>
                                @endif
                                @if($bolehLihatRekap)
                                    <a href="{{ route('agenda.ekspor', $a) }}" class="px-2.5 py-1.5 rounded border border-line-300 text-xs font-semibold">Unduh Rekap (.xlsx)</a>
                                @endif
                                @if($bolehNotulensi)
                                    <button type="button"
                                            @click="bukaNotulensi({
                                                id: {{ $a->id }},
                                                judul: @js($a->judul),
                                                jenis: @js($a->jenis),
                                                ringkasan: @js($a->notulensi['ringkasan'] ?? ''),
                                                poin_penting: @js($a->notulensi['poin_penting'] ?? ''),
                                                tindak_lanjut: @js($a->notulensi['tindak_lanjut'] ?? ''),
                                                pimpinan: @js($a->notulensi['pimpinan'] ?? ''),
                                                notulis: @js($a->notulensi['notulis'] ?? ''),
                                                hadir_lainnya: @js($a->notulensi['hadir_lainnya'] ?? '')
                                            })"
                                            class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                        Notulensi &amp; Selesaikan
                                    </button>
                                @endif
                                @if($adalahPembuat && in_array($a->status, ['terbit', 'menunggu_bpl', 'revisi'], true))
                                    <button type="button"
                                            @click="bukaEdit({
                                                id: {{ $a->id }},
                                                judul: @js($a->judul),
                                                tanggal: @js($a->tanggal?->format('Y-m-d') ?? ''),
                                                jam_mulai: @js($a->jam_mulai),
                                                jam_selesai: @js($a->jam_selesai),
                                                tempat: @js($a->tempat),
                                                deskripsi: @js($a->deskripsi ?? '')
                                            })"
                                            class="px-2.5 py-1.5 rounded border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('agenda.batalkan', $a) }}"
                                          data-konfirmasi="Batalkan agenda '{{ $a->judul }}'? Peserta yang diundang akan menerima pemberitahuan pembatalan."
                                          data-konfirmasi-judul="Batalkan Agenda"
                                          data-konfirmasi-tombol="Ya, Batalkan Agenda"
                                          data-konfirmasi-jenis="bahaya">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        {{-- Rekap Singkat Kehadiran untuk Pembuat / Pemateri / Admin --}}
                        @if($rekap['sasaran'] > 0 && $bolehLihatRekap)
                            <div class="pt-2.5 border-t border-line-200 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-600">
                                <div>
                                    Sasaran: <strong class="font-mono">{{ $rekap['sasaran'] }}</strong> &middot;
                                    @if($rekap['final'])
                                        Hadir: <strong class="font-mono text-hmi-700">{{ $rekap['hadir'] }}</strong> &middot;
                                        Tidak Hadir: <strong class="font-mono text-danger-600">{{ $rekap['tidak_hadir'] }}</strong>
                                        @if($rekap['tanpa_kabar'] > 0)
                                            <span class="text-ink-500">(termasuk <strong class="font-mono">{{ $rekap['tanpa_kabar'] }}</strong> tanpa kabar)</span>
                                        @endif
                                    @else
                                        Konfirmasi Hadir: <strong class="font-mono text-hmi-700">{{ $rekap['hadir'] }}</strong> &middot;
                                        Tidak Hadir: <strong class="font-mono text-danger-600">{{ $rekap['tidak_hadir'] }}</strong> &middot;
                                        Belum Konfirmasi: <strong class="font-mono text-gold-700">{{ $rekap['belum'] }}</strong>
                                    @endif
                                </div>
                                @if($a->adalahFollowUpAtauUpgrading() && $a->status === 'terbit' && ($peran === 'instruktur' || ! $a->pemateri_kader_id))
                                    <a href="{{ route('absensi.index', ['agenda_id' => $a->id]) }}" class="font-semibold text-hmi-700 hover:underline">Buka Verifikasi Absensi &rarr;</a>
                                @endif
                            </div>
                        @endif

                        {{-- Form Konfirmasi Kehadiran (HANYA Mode Kader / Komisariat, BUKAN Pembuat/Pemateri, dan hilang permanen jika sudah Hadir) --}}
                        @if($bolehKonfirmasiSaya)
                            <div class="pt-3 border-t border-line-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3" x-data="{ formTidak: false }">
                                <div class="text-xs">
                                    Status konfirmasi Anda:
                                    @if($penerimaSaya->konfirmasi === 'hadir')
                                        <span class="font-semibold text-hmi-700">Hadir (Terkonfirmasi)</span>
                                    @elseif($penerimaSaya->konfirmasi === 'tidak_hadir')
                                        <span class="font-semibold text-danger-700">Tidak hadir ({{ $penerimaSaya->alasan }})</span>
                                    @else
                                        <span class="font-semibold text-gold-700">Belum konfirmasi{{ $a->adalahFollowUpAtauUpgrading() ? ' (wajib untuk Follow Up/Upgrading)' : '' }}</span>
                                    @endif
                                    @if($penerimaSaya->status_verifikasi)
                                        &middot; Verifikasi lapangan: <strong class="text-ink-950">{{ ucfirst(str_replace('_', ' ', $penerimaSaya->status_verifikasi)) }}</strong>
                                    @endif
                                </div>

                                @if(! $a->absensi_disahkan_at && $penerimaSaya->konfirmasi !== 'hadir')
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('agenda.konfirmasi', $a) }}"
                                              data-konfirmasi="Apakah kamu yakin akan hadir?"
                                              data-konfirmasi-judul="Konfirmasi Kehadiran"
                                              data-konfirmasi-tombol="Ya, Hadir"
                                              data-konfirmasi-jenis="utama">
                                            @csrf
                                            <input type="hidden" name="konfirmasi" value="hadir">
                                            <button type="submit" class="px-3 py-1.5 rounded bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                                Konfirmasi Hadir
                                            </button>
                                        </form>

                                        <button type="button" @click="formTidak = !formTidak"
                                                class="px-3 py-1.5 rounded border border-line-300 text-ink-800 text-xs font-semibold cursor-pointer">
                                            Tidak Hadir
                                        </button>

                                        <form x-show="formTidak" x-cloak method="POST" action="{{ route('agenda.konfirmasi', $a) }}"
                                              class="w-full sm:w-auto flex gap-1.5"
                                              data-konfirmasi="Apakah kamu yakin tidak hadir?"
                                              data-konfirmasi-judul="Konfirmasi Tidak Hadir"
                                              data-konfirmasi-tombol="Ya, Tidak Hadir"
                                              data-konfirmasi-jenis="bahaya">
                                            @csrf
                                            <input type="hidden" name="konfirmasi" value="tidak_hadir">
                                            <input name="alasan" type="text" required placeholder="Tuliskan alasan..." class="rounded border border-line-300 px-2.5 py-1 text-xs">
                                            <button type="submit" class="px-2.5 py-1 rounded bg-danger-600 hover:bg-danger-700 text-white text-xs font-semibold cursor-pointer">Kirim</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Form Kirim Ulang jika Agenda Instruktur berstatus Revisi --}}
                        @if($adalahPembuat && $a->status === 'revisi')
                            @php
                                [$revJmH, $revJmM] = array_pad(explode(':', (string) $a->jam_mulai), 2, '00');
                                [$revJsH, $revJsM] = array_pad(explode(':', (string) $a->jam_selesai), 2, '00');
                            @endphp
                            <form method="POST" action="{{ route('agenda.kirim-ulang', $a) }}"
                                  x-data="{ jmH: @js($revJmH), jmM: @js($revJmM), jsH: @js($revJsH), jsM: @js($revJsM) }"
                                  class="pt-3 border-t border-line-200 grid sm:grid-cols-4 gap-2 items-end">
                                @csrf
                                <div><label class="block text-[11px] font-semibold mb-1">Tanggal</label><input name="tanggal" type="date" value="{{ $a->tanggal?->format('Y-m-d') }}" required class="w-full rounded border border-line-300 px-2 py-1.5 text-xs"></div>
                                <div>
                                    <label class="block text-[11px] font-semibold mb-1">Jam Mulai (WIB)</label>
                                    <input type="hidden" name="jam_mulai" :value="jmH + ':' + jmM">
                                    <div class="flex items-center gap-1">
                                        <select x-model="jmH" class="w-full rounded border border-line-300 px-1.5 py-1.5 text-xs font-mono">
                                            @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                        </select>
                                        <span class="font-mono text-xs">:</span>
                                        <select x-model="jmM" class="w-full rounded border border-line-300 px-1.5 py-1.5 text-xs font-mono">
                                            @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold mb-1">Jam Selesai (WIB)</label>
                                    <input type="hidden" name="jam_selesai" :value="jsH + ':' + jsM">
                                    <div class="flex items-center gap-1">
                                        <select x-model="jsH" class="w-full rounded border border-line-300 px-1.5 py-1.5 text-xs font-mono">
                                            @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                        </select>
                                        <span class="font-mono text-xs">:</span>
                                        <select x-model="jsM" class="w-full rounded border border-line-300 px-1.5 py-1.5 text-xs font-mono">
                                            @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                        </select>
                                    </div>
                                </div>
                                <div><label class="block text-[11px] font-semibold mb-1">Tempat</label><input name="tempat" type="text" value="{{ $a->tempat }}" required class="w-full rounded border border-line-300 px-2 py-1.5 text-xs"></div>
                                <div class="sm:col-span-4 flex justify-end"><button type="submit" class="px-3.5 py-1.5 rounded bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Kirim Ulang ke Admin BPL</button></div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
                        Belum ada agenda pada tampilan ini.
                    </div>
                @endforelse
            </div>
        @endif

        {{-- MODAL BUAT AGENDA --}}
        @if($bolehBuat)
            <div x-show="modalBuat" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
                <div @click.outside="modalBuat = false" class="bg-white rounded-lg border border-line-200 max-w-2xl w-full p-6 shadow-xl my-8">
                    <h2 class="text-lg font-bold text-ink-950">Buat Agenda Kegiatan</h2>
                    @if($peran === 'instruktur')
                        <p class="text-xs text-ink-600 mt-0.5">Agenda buatan Instruktur akan dikirim ke Admin BPL untuk disetujui sebelum tampil di Jadwal Kegiatan.</p>
                    @endif

                    <form method="POST" action="{{ route('agenda.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                        @csrf
                        <input type="hidden" name="_form" value="buat_agenda">
                        @if(old('_form') === 'buat_agenda' && $errors->any())
                            <div class="rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3 py-2 text-xs space-y-0.5">
                                @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                            </div>
                        @endif

                        <div class="grid sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Kegiatan *</label>
                                <select name="jenis" x-model="jenisBaru" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                    <option value="follow_up">Follow Up</option>
                                    <option value="upgrading">Upgrading</option>
                                    <option value="diskusi">Diskusi</option>
                                    <option value="kajian">Kajian</option>
                                    @if($peran === 'admin_pa')
                                        <option value="rapat_koordinasi">Rapat Koordinasi</option>
                                    @elseif($peran === 'admin_bpl')
                                        <option value="rapat_harian">Rapat Harian (Format Berita Acara)</option>
                                    @endif
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div x-show="jenisBaru === 'follow_up'">
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Materi Follow Up *</label>
                                <select :name="jenisBaru === 'follow_up' ? 'sub' : ''" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                    <option value="">-- Pilih Materi --</option>
                                    @foreach($materiFollowUp as $m)
                                        <option value="{{ $m->nama }}" @selected(old('sub') === $m->nama)>{{ $m->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="jenisBaru === 'upgrading'" x-cloak>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Materi Upgrading *</label>
                                <select :name="jenisBaru === 'upgrading' ? 'sub' : ''" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                    <option value="">-- Pilih Materi --</option>
                                    @foreach($materiUpgrading as $m)
                                        <option value="{{ $m->nama }}" @selected(old('sub') === $m->nama)>{{ $m->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="!['follow_up', 'upgrading'].includes(jenisBaru)" x-cloak>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Judul / Tema Kegiatan *</label>
                                <input name="judul" type="text" value="{{ old('_form') === 'buat_agenda' ? old('judul') : '' }}" placeholder="Judul kegiatan..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            </div>
                        </div>

                        @php
                            [$oldJmH, $oldJmM] = array_pad(explode(':', (string) old('jam_mulai', '14:00')), 2, '00');
                            [$oldJsH, $oldJsM] = array_pad(explode(':', (string) old('jam_selesai', '16:30')), 2, '30');
                        @endphp
                        <div class="grid sm:grid-cols-3 gap-3" x-data="{ jmH: @js($oldJmH), jmM: @js($oldJmM), jsH: @js($oldJsH), jsM: @js($oldJsM) }">
                            <div><label class="block text-xs font-semibold mb-1">Tanggal *</label><input name="tanggal" type="date" required value="{{ old('tanggal', now()->format('Y-m-d')) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Jam Mulai (WIB) *</label>
                                <input type="hidden" name="jam_mulai" :value="jmH + ':' + jmM">
                                <div class="flex items-center gap-1">
                                    <select x-model="jmH" aria-label="Jam mulai" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                        @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                    </select>
                                    <span class="font-mono text-sm font-semibold text-ink-600">:</span>
                                    <select x-model="jmM" aria-label="Menit mulai" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                        @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                    </select>
                                    <span class="text-[11px] font-semibold text-ink-500 pl-0.5">WIB</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Jam Selesai (WIB) *</label>
                                <input type="hidden" name="jam_selesai" :value="jsH + ':' + jsM">
                                <div class="flex items-center gap-1">
                                    <select x-model="jsH" aria-label="Jam selesai" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                        @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                    </select>
                                    <span class="font-mono text-sm font-semibold text-ink-600">:</span>
                                    <select x-model="jsM" aria-label="Menit selesai" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                        @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                    </select>
                                    <span class="text-[11px] font-semibold text-ink-500 pl-0.5">WIB</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Tempat / Tautan Rapat *</label>
                            <input name="tempat" type="text" required value="{{ old('_form') === 'buat_agenda' ? old('tempat') : '' }}" placeholder="Sekretariat Cabang / Google Meet" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>

                        {{-- Pemateri (hanya Admin PA & Admin BPL non-Rahar) --}}
                        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                            <div x-show="!(jenisBaru === 'rapat_harian' && '{{ $peran }}' === 'admin_bpl')" class="p-3.5 rounded-md bg-canvas border border-line-200 space-y-2.5">
                                <label class="block text-xs font-semibold text-ink-800">Pemateri</label>
                                <div class="flex flex-wrap gap-3 text-xs">
                                    <label class="flex items-center gap-1.5"><input type="radio" name="pemateri_tipe" value="instruktur" x-model="pemateriTipe"> Instruktur BPL</label>
                                    <label class="flex items-center gap-1.5"><input type="radio" name="pemateri_tipe" value="lain" x-model="pemateriTipe"> Pemateri Luar</label>
                                    <label class="flex items-center gap-1.5"><input type="radio" name="pemateri_tipe" value="tanpa" x-model="pemateriTipe"> Tanpa pemateri</label>
                                </div>
                                <div x-show="pemateriTipe === 'instruktur'">
                                    <select name="pemateri_kader_id" class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm">
                                        <option value="">-- Pilih Instruktur Aktif --</option>
                                        @foreach($instrukturAktif as $ins)
                                            <option value="{{ $ins->id }}">{{ $ins->nama }} ({{ $ins->komisariat?->namaSingkat() }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div x-show="pemateriTipe === 'lain'" x-cloak class="grid sm:grid-cols-2 gap-2">
                                    <input name="pemateri_lain_nama" type="text" placeholder="Nama pemateri" class="rounded-md border border-line-300 bg-white px-3 py-1.5 text-sm">
                                    <input name="pemateri_lain_asal" type="text" placeholder="Asal / Instansi" class="rounded-md border border-line-300 bg-white px-3 py-1.5 text-sm">
                                </div>
                            </div>
                        @endif

                        {{-- Sasaran Peserta --}}
                        @if($peran !== 'komisariat')
                            <div x-show="!(jenisBaru === 'rapat_harian' && '{{ $peran }}' === 'admin_bpl')" class="space-y-2">
                                <label class="block text-xs font-semibold text-ink-800">Sasaran Peserta</label>
                                <select name="sasaran_tipe" x-model="sasaranTipe" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                    <option value="semua_kader">Seluruh Kader Aktif</option>
                                    <option value="semua_instruktur">Seluruh Instruktur BPL Aktif</option>
                                    <option value="komisariat">Kader Komisariat Tertentu</option>
                                    <option value="pengurus_komisariat">Pengurus Komisariat</option>
                                </select>
                                <div x-show="['komisariat', 'pengurus_komisariat'].includes(sasaranTipe)" x-cloak class="border border-line-200 rounded-md p-2.5 grid sm:grid-cols-2 gap-1.5 bg-canvas">
                                    @foreach($komisariatList as $kom)
                                        <label class="flex items-center gap-2 text-xs">
                                            <input type="checkbox" name="sasaran_komisariat_ids[]" value="{{ $kom->id }}" class="rounded">
                                            <span>{{ $kom->namaSingkat() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Deskripsi (Opsional)</label>
                            <textarea name="deskripsi" rows="2" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('_form') === 'buat_agenda' ? old('deskripsi') : '' }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Lampiran PDF (Opsional, maks. 5 MB)</label>
                            <input name="lampiran" type="file" accept="application/pdf,.pdf" class="w-full text-xs text-ink-600">
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalBuat = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Agenda</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- MODAL UBAH AGENDA AKTIF (E1) --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
            <div @click.outside="modalEdit = false" class="bg-white rounded-lg border border-line-200 max-w-xl w-full p-6 shadow-xl my-8">
                <h2 class="text-lg font-bold text-ink-950">Ubah Rincian Agenda</h2>
                <p class="text-xs text-ink-600 mt-0.5">Perubahan jadwal akan mengirimkan notifikasi pembaruan ke seluruh penerima.</p>

                <form method="POST" :action="'/agenda/' + editAgenda.id" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Judul Agenda *</label>
                        <input name="judul" type="text" required x-model="editAgenda.judul" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div><label class="block text-xs font-semibold mb-1">Tanggal *</label><input name="tanggal" type="date" required x-model="editAgenda.tanggal" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jam Mulai (WIB) *</label>
                            <input type="hidden" name="jam_mulai" :value="editAgenda.jmH + ':' + editAgenda.jmM">
                            <div class="flex items-center gap-1">
                                <select x-model="editAgenda.jmH" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                    @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                </select>
                                <span class="font-mono text-sm font-semibold text-ink-600">:</span>
                                <select x-model="editAgenda.jmM" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                    @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                </select>
                                <span class="text-[11px] font-semibold text-ink-500 pl-0.5">WIB</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jam Selesai (WIB) *</label>
                            <input type="hidden" name="jam_selesai" :value="editAgenda.jsH + ':' + editAgenda.jsM">
                            <div class="flex items-center gap-1">
                                <select x-model="editAgenda.jsH" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                    @for($h = 0; $h < 24; $h++)<option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                </select>
                                <span class="font-mono text-sm font-semibold text-ink-600">:</span>
                                <select x-model="editAgenda.jsM" class="flex-1 rounded-md border border-line-300 px-2 py-2 text-sm font-mono">
                                    @for($m = 0; $m < 60; $m += 5)<option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>@endfor
                                </select>
                                <span class="text-[11px] font-semibold text-ink-500 pl-0.5">WIB</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tempat / Tautan *</label>
                        <input name="tempat" type="text" required x-model="editAgenda.tempat" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Deskripsi (Opsional)</label>
                        <textarea name="deskripsi" rows="2" x-model="editAgenda.deskripsi" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL NOTULENSI & TERBITKAN BERITA ACARA --}}
        <div x-show="modalNotulensi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
            <div @click.outside="modalNotulensi = false" class="bg-white rounded-lg border border-line-200 max-w-2xl w-full p-6 shadow-xl my-8">
                <h2 class="text-lg font-bold text-ink-950">Notulensi &amp; Berita Acara</h2>
                <p class="text-xs text-ink-600 mt-0.5" x-text="notAgenda.judul"></p>

                <form method="POST" :action="'/agenda/' + notAgenda.id + '/notulensi'" class="mt-4 space-y-3.5">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3" x-show="['rapat_harian', 'rapat_koordinasi'].includes(notAgenda.jenis)">
                        <div><label class="block text-xs font-semibold mb-1">Pimpinan Rapat</label><input name="pimpinan" type="text" x-model="notAgenda.pimpinan" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Notulis</label><input name="notulis" type="text" x-model="notAgenda.notulis" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Ringkasan / Pembahasan *</label>
                        <textarea name="ringkasan" rows="3" @if($peran === 'instruktur') required @endif x-model="notAgenda.ringkasan" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Poin Penting *</label>
                        <textarea name="poin_penting" rows="2" @if($peran === 'instruktur') required @endif x-model="notAgenda.poin_penting" placeholder="Tuliskan poin-poin penting pembahasan..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tindak Lanjut *</label>
                        <textarea name="tindak_lanjut" rows="2" @if($peran === 'instruktur') required @endif x-model="notAgenda.tindak_lanjut" placeholder="Tuliskan rencana tindak lanjut kegiatan..." class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div x-show="notAgenda.jenis === 'rapat_harian'">
                        <label class="block text-xs font-semibold mb-1">Peserta Hadir Lainnya (di luar daftar sistem)</label>
                        <input name="hadir_lainnya" type="text" x-model="notAgenda.hadir_lainnya" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-2">
                        <button type="button" @click="modalNotulensi = false" class="px-3.5 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" name="mode" value="simpan" class="px-3.5 py-2 rounded-md border border-hmi-200 bg-hmi-50 text-hmi-900 text-xs font-semibold cursor-pointer">Simpan Draf</button>
                        <button type="submit" name="mode" value="terbitkan" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Selesaikan &amp; Terbitkan Berita Acara PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
