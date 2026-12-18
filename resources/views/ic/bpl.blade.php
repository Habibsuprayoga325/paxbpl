@extends('layouts.app')

@section('judul', 'Internship Course — Konfigurasi BPL')

@section('konten')
    <div x-data="{
        modalEdit: false,
        editInd: { id: 0, kategori: '', judul: '', rincian: '', metode_uji: '', urutan: 1, materi_id: '' },
        bukaEdit(i) { this.editInd = i; this.modalEdit = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Internship Course (Persiapan Senior Course)</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola status fitur, daftar instruktur BTQ &amp; Pedoman Perkaderan, opsi materi Sindikat Pilihan, indikator penilaian, dan progres peserta.</p>
            </div>
            <span class="px-3 py-1.5 rounded-md border text-xs font-semibold w-fit {{ $pengaturan['aktif'] ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : 'bg-danger-50 border-danger-200 text-danger-700' }}">
                Status Fitur: {{ $pengaturan['aktif'] ? 'Aktif di Dashboard Kader' : 'Nonaktif' }}
            </span>
        </div>

        {{-- Ringkasan KPI --}}
        <div class="bg-white border border-line-200 rounded-lg grid sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-line-200 mb-6">
            <div class="p-4">
                <div class="text-xs text-ink-500">Status di Dashboard Kader</div>
                <div class="mt-1 text-base font-bold {{ $pengaturan['aktif'] ? 'text-hmi-700' : 'text-danger-600' }}">{{ $pengaturan['aktif'] ? 'Aktif (LK II & LK III)' : 'Dinonaktifkan' }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Total Peserta Terdaftar</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-ink-950">{{ $ringkasan['peserta'] }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Status Lulus / Proses</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-hmi-700">{{ $ringkasan['lulus'] }} <span class="text-sm font-normal text-ink-500">/ {{ $ringkasan['proses'] }} proses</span></div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Total Indikator Aktif</div>
                <div class="mt-1 font-mono tabular-nums text-2xl font-semibold text-gold-700">{{ $ringkasan['indikator'] }}</div>
            </div>
        </div>

        {{-- Tab Utama BPL --}}
        <div class="flex flex-wrap gap-2 mb-6 border-b border-line-200 pb-3">
            @foreach(['pengaturan' => 'Pengaturan & Opsi Instruktur', 'indikator' => 'Indikator Penilaian', 'peserta' => 'Monitoring Progres Peserta ('.$ringkasan['peserta'].')'] as $k => $lbl)
                <a href="{{ route('ic.bpl.index', ['tab' => $k]) }}"
                   class="px-3.5 py-2 rounded-md text-xs sm:text-sm font-semibold {{ $tab === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        {{-- ================= TAB 1: PENGATURAN & OPSI INSTRUKTUR ================= --}}
        @if($tab === 'pengaturan')
            <form method="POST" action="{{ route('ic.bpl.pengaturan') }}" class="space-y-6">
                @csrf

                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">Aktivasi Fitur &amp; Informasi Umum</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Bila dinonaktifkan, menu Internship Course otomatis disembunyikan dari seluruh dashboard Kader. Menu hanya tampil bagi kader yang sudah lulus <strong>LK II</strong> atau <strong>LK III</strong>.</p>
                        </div>
                        <label class="flex items-center gap-2 px-3.5 py-2 rounded-md border border-line-300 bg-canvas text-xs font-semibold text-ink-950 cursor-pointer shrink-0">
                            <input type="checkbox" name="aktif" value="1" @checked($pengaturan['aktif']) class="rounded">
                            <span>Aktifkan Fitur Internship Course</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Deskripsi / Catatan Program (tampil di Dashboard Kader)</label>
                        <input name="catatan" type="text" value="{{ old('catatan', $pengaturan['catatan']) }}"
                               placeholder="Program Persiapan Senior Course HMI Cabang (P) Kabupaten Bekasi"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid lg:grid-cols-2 gap-6">
                    {{-- Opsi Instruktur BTQ --}}
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">1. Opsi Instruktur BTQ</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Centang instruktur aktif yang dapat dipilih kader pada bidang BTQ.</p>
                        </div>
                        <div class="divide-y divide-line-200 border border-line-200 rounded-md">
                            @forelse($instrukturAktif as $ins)
                                <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs hover:bg-canvas cursor-pointer">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <input type="checkbox" name="instruktur_btq_ids[]" value="{{ $ins->id }}"
                                               @checked(in_array($ins->id, $pengaturan['instruktur_btq_ids'], true)) class="rounded">
                                        <span class="font-semibold text-ink-950 truncate">{{ $ins->nama }}</span>
                                    </span>
                                    <span class="text-ink-500 shrink-0">{{ $ins->komisariat?->namaSingkat() }}</span>
                                </label>
                            @empty
                                <div class="p-4 text-xs text-ink-500 text-center">Belum ada instruktur aktif.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Opsi Instruktur Pedoman Perkaderan --}}
                    <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">2. Opsi Instruktur Pedoman Perkaderan</h2>
                            <p class="text-xs text-ink-600 mt-0.5">Centang instruktur aktif yang dapat dipilih kader pada bidang Pedoman Perkaderan.</p>
                        </div>
                        <div class="divide-y divide-line-200 border border-line-200 rounded-md">
                            @forelse($instrukturAktif as $ins)
                                <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs hover:bg-canvas cursor-pointer">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <input type="checkbox" name="instruktur_pedoman_ids[]" value="{{ $ins->id }}"
                                               @checked(in_array($ins->id, $pengaturan['instruktur_pedoman_ids'], true)) class="rounded">
                                        <span class="font-semibold text-ink-950 truncate">{{ $ins->nama }}</span>
                                    </span>
                                    <span class="text-ink-500 shrink-0">{{ $ins->komisariat?->namaSingkat() }}</span>
                                </label>
                            @empty
                                <div class="p-4 text-xs text-ink-500 text-center">Belum ada instruktur aktif.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Opsi Materi Sindikat Pilihan / 5 Materi Wajib --}}
                <div class="bg-white border border-line-200 rounded-lg p-5 space-y-3">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800">3. Opsi Materi Sindikat Pilihan / 5 Materi Wajib</h2>
                        <p class="text-xs text-ink-600 mt-0.5">
                            Saat kader memilih materi di bawah, sistem otomatis menarik instruktur aktif yang memegang spesialisasi materi tersebut (diatur di menu <a href="{{ route('instruktur.index') }}" class="text-hmi-700 font-semibold underline">Data Instruktur</a>).
                        </p>
                    </div>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($semuaMateri as $m)
                            @php
                                $pemegang = $m->instruktur->pluck('nama')->all();
                            @endphp
                            <label class="p-3 rounded-md border border-line-200 hover:bg-canvas flex items-start gap-2.5 text-xs cursor-pointer">
                                <input type="checkbox" name="materi_sindikat_ids[]" value="{{ $m->id }}"
                                       @checked(in_array($m->id, $pengaturan['materi_sindikat_ids'], true)) class="rounded mt-0.5">
                                <div class="min-w-0">
                                    <div class="font-semibold text-ink-950">{{ $m->nama }}</div>
                                    <div class="text-[11px] text-ink-500 mt-0.5">
                                        @if(count($pemegang) > 0)
                                            Pemegang: <strong class="text-hmi-800">{{ implode(', ', $pemegang) }}</strong>
                                        @else
                                            <span class="text-gold-700">Belum ada instruktur spesialisasi</span>
                                        @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                        Simpan Pengaturan Internship Course
                    </button>
                </div>
            </form>

        {{-- ================= TAB 2: KELOLA INDIKATOR PENILAIAN ================= --}}
        @elseif($tab === 'indikator')
            <div class="flex flex-wrap gap-2 mb-5">
                @foreach(['btq' => 'BTQ', 'pedoman' => 'Pedoman Perkaderan', 'sindikat' => 'Sindikat Pilihan / 5 Materi Wajib'] as $kb => $lb)
                    <a href="{{ route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => $kb]) }}"
                       class="px-3.5 py-1.5 rounded-md text-xs font-semibold {{ $bidangAktif === $kb ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700' }}">
                        {{ $lb }}
                    </a>
                @endforeach
            </div>

            <div class="grid lg:grid-cols-12 gap-6">
                {{-- Form Tambah Indikator --}}
                <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-ink-800 mb-3">Tambah Indikator Baru</h2>
                    <form method="POST" action="{{ route('ic.bpl.indikator.store') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="bidang" value="{{ $bidangAktif }}">

                        @if($bidangAktif === 'sindikat')
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Berlaku untuk Materi (Opsional)</label>
                                <select name="materi_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                                    <option value="">Semua Materi Sindikat (Umum)</option>
                                    @foreach($semuaMateri as $m)
                                        <option value="{{ $m->id }}">{{ $m->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kategori / Bab *</label>
                            <input name="kategori" type="text" required placeholder="contoh: Bagian I: Makharijul Huruf"
                                   class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Judul / Pokok Bahasan *</label>
                            <input name="judul" type="text" required placeholder="contoh: Definisi & Asal Kata..."
                                   class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Rincian &amp; Indikator Capaian</label>
                            <textarea name="rincian" rows="3" placeholder="Uraikan target capaian peserta..."
                                      class="w-full rounded-md border border-line-300 px-3 py-2 text-xs"></textarea>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Metode Uji</label>
                                <input name="metode_uji" type="text" placeholder="Tanya jawab / talaqqi"
                                       class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Urutan</label>
                                <input name="urutan" type="number" min="1" value="{{ ($indikatorList->max('urutan') ?? 0) + 1 }}"
                                       class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs font-mono">
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                            + Simpan Indikator
                        </button>
                    </form>
                </div>

                {{-- Daftar Indikator per Kategori --}}
                <div class="lg:col-span-8 space-y-4">
                    @forelse($indikatorPerKategori as $kategori => $items)
                        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                            <div class="px-4 py-3 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-hmi-900">{{ $kategori }}</h3>
                                <span class="font-mono text-[11px] text-ink-500">{{ $items->count() }} indikator</span>
                            </div>
                            <div class="divide-y divide-line-200">
                                @foreach($items as $ind)
                                    <div class="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-mono text-[11px] text-ink-500">#{{ $ind->urutan }}</span>
                                                <span class="font-semibold text-sm text-ink-950">{{ $ind->judul }}</span>
                                                @if($ind->materi)
                                                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-semibold">Khusus: {{ $ind->materi->nama }}</span>
                                                @endif
                                            </div>
                                            @if($ind->rincian)
                                                <p class="text-xs text-ink-600 mt-1 leading-relaxed">{{ $ind->rincian }}</p>
                                            @endif
                                            @if($ind->metode_uji)
                                                <div class="text-[11px] text-hmi-800 mt-1">Metode uji: <strong>{{ $ind->metode_uji }}</strong></div>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button"
                                                    @click="bukaEdit({
                                                        id: {{ $ind->id }},
                                                        kategori: @js($ind->kategori),
                                                        judul: @js($ind->judul),
                                                        rincian: @js($ind->rincian ?? ''),
                                                        metode_uji: @js($ind->metode_uji ?? ''),
                                                        urutan: {{ $ind->urutan }},
                                                        materi_id: '{{ $ind->materi_id ?? '' }}'
                                                    })"
                                                    class="px-2.5 py-1 rounded border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold cursor-pointer">
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('ic.bpl.indikator.destroy', $ind) }}"
                                                  data-konfirmasi="Hapus indikator '{{ $ind->judul }}'? Data penilaian indikator ini pada peserta juga akan ikut terhapus."
                                                  data-konfirmasi-judul="Hapus Indikator"
                                                  data-konfirmasi-tombol="Ya, Hapus"
                                                  data-konfirmasi-jenis="bahaya">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
                            Belum ada indikator untuk bidang ini. Tambahkan melalui formulir di samping.
                        </div>
                    @endforelse
                </div>
            </div>

        {{-- ================= TAB 3: MONITORING PROGRES PESERTA ================= --}}
        @else
            <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Kader Peserta</th>
                                <th class="px-4 py-3 font-semibold">BTQ</th>
                                <th class="px-4 py-3 font-semibold">Pedoman Perkaderan</th>
                                <th class="px-4 py-3 font-semibold">Sindikat Pilihan</th>
                                <th class="px-4 py-3 font-semibold text-right">Progres &amp; Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-200 text-xs">
                            @forelse($pendaftaranList as $pd)
                                @php
                                    $pr = $progresMap[$pd->id];
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-sm text-ink-950">{{ $pd->kader?->nama }}</div>
                                        <div class="text-ink-500">{{ $pd->kader?->komisariat?->namaSingkat() }} &middot; Daftar {{ $pd->created_at?->format('d/m/Y') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ink-950">{{ $pd->btqInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['btq']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_btq) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ink-950">{{ $pd->pedomanInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['pedoman']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_pedoman) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-hmi-800">{{ $pd->sindikatMateri?->nama }}</div>
                                        <div class="text-ink-700">{{ $pd->sindikatInstruktur?->nama }}</div>
                                        <div class="font-mono text-[11px] text-ink-600">{{ $pr['per_bidang']['sindikat']['persen'] }}% &middot; {{ \App\Models\IcPendaftaran::labelStatus($pd->status_sindikat) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="font-mono font-bold text-sm text-ink-950">{{ $pr['persen'] }}%</div>
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded border text-[11px] font-semibold
                                            {{ $pd->status_keseluruhan === 'lulus' ? 'bg-hmi-50 border-hmi-200 text-hmi-800' : ($pd->status_keseluruhan === 'proses' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-canvas border-line-200 text-ink-600') }}">
                                            {{ \App\Models\IcPendaftaran::labelStatus($pd->status_keseluruhan) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-ink-500">Belum ada kader yang mendaftar Internship Course.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- MODAL UBAH INDIKATOR --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto" @click.self="modalEdit = false">
            <div class="bg-white rounded-lg border border-line-200 max-w-lg w-full p-6 shadow-xl my-8">
                <h2 class="text-base font-bold text-ink-950">Ubah Indikator Penilaian</h2>
                <form method="POST" :action="'/bpl/internship-course/indikator/' + editInd.id" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kategori / Bab *</label>
                        <input name="kategori" type="text" required x-model="editInd.kategori" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Judul / Pokok Bahasan *</label>
                        <input name="judul" type="text" required x-model="editInd.judul" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Rincian &amp; Indikator Capaian</label>
                        <textarea name="rincian" rows="3" x-model="editInd.rincian" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs"></textarea>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold mb-1">Metode Uji</label>
                            <input name="metode_uji" type="text" x-model="editInd.metode_uji" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Urutan *</label>
                            <input name="urutan" type="number" min="1" required x-model="editInd.urutan" class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs font-mono">
                        </div>
                    </div>
                    @if($bidangAktif === 'sindikat')
                        <div>
                            <label class="block text-xs font-semibold mb-1">Berlaku untuk Materi</label>
                            <select name="materi_id" x-model="editInd.materi_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-xs">
                                <option value="">Semua Materi Sindikat (Umum)</option>
                                @foreach($semuaMateri as $m)
                                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
