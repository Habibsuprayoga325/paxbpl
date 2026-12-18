@extends('layouts.app')

@section('judul', 'Data Instruktur BPL')

@section('konten')
    <div x-data="{
        modalEdit: false,
        ins: { id: 0, nama: '', nim: '', komisariat: '', kampus: '', hp: '', sc: '', aktif: true, keterangan: '', materiIds: [] },
        bukaModal(data) { this.ins = data; this.modalEdit = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Data Instruktur BPL</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola spesialisasi materi dan status aktif instruktur (otomatis terisi dari kader lulus Senior Course).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="px-2.5 py-1 rounded border border-hmi-200 bg-hmi-50 text-hmi-800">Aktif: {{ $ringkasan['aktif'] }}</span>
                <span class="px-2.5 py-1 rounded border border-danger-200 bg-danger-50 text-danger-700">Nonaktif: {{ $ringkasan['nonaktif'] }}</span>
                <a href="{{ route('instruktur.ekspor', $tahun ? ['tahun' => $tahun] : []) }}"
                   class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white font-semibold">
                    Unduh Laporan (.xlsx)
                </a>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('instruktur.index') }}" class="bg-white rounded-lg border border-line-200 p-4 mb-5 grid sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-4">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama instruktur atau spesialisasi materi..."
                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
            </div>
            <div class="sm:col-span-3">
                <select name="komisariat_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    <option value="">Semua Komisariat</option>
                    @foreach($komisariatList as $kom)
                        <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-1">
                <select name="tahun" class="w-full rounded-md border border-line-300 px-2 py-2 text-xs font-mono">
                    <option value="">Thn</option>
                    @foreach($daftarTahun as $th)
                        <option value="{{ $th }}" @selected((int) $tahun === (int) $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
                @if($q !== '' || $komisariatId > 0 || $status !== '' || $tahun > 0)
                    <a href="{{ route('instruktur.index') }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold text-ink-600 flex items-center">Reset</a>
                @endif
            </div>
        </form>

        {{-- Daftar Instruktur --}}
        <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Nama Instruktur</th>
                            <th class="px-4 py-3 font-semibold">Spesialisasi Materi</th>
                            <th class="px-4 py-3 font-semibold">Rekap Pengelolaan</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($instrukturList as $item)
                            @php($sc = $item->sertifikatSc())
                            @php($rwVerif = $item->riwayatPengelolaan->where('status', 'diverifikasi')->filter(fn ($r) => ! $tahun || (int) $r->tanggal_mulai?->year === (int) $tahun))
                            <tr class="hover:bg-canvas/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-ink-950">{{ $item->nama }}</div>
                                    <div class="text-xs text-ink-500">
                                        {{ $item->komisariat?->namaSingkat() }}
                                        @if($sc) &middot; SC {{ $sc->pelaksana }} ({{ $sc->tahun }}) @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($item->spesialisasi as $m)
                                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-medium">
                                                {{ $m->nama }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-ink-500">Belum diatur</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-mono font-semibold text-ink-950">{{ $rwVerif->count() }} pelatihan</div>
                                    @if($rwVerif->isNotEmpty())
                                        <div class="text-[11px] text-ink-500 mt-0.5">
                                            {{ $rwVerif->groupBy('jenjang')->map(fn ($g, $k) => "{$k}: ".$g->count())->implode(', ') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($item->instruktur_aktif)
                                        <span class="inline-block px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Aktif</span>
                                    @else
                                        <span class="inline-block px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">Nonaktif</span>
                                        @if($item->instruktur_keterangan)
                                            <div class="text-[11px] text-ink-500 mt-1 max-w-xs">{{ $item->instruktur_keterangan }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <button type="button"
                                            @click="bukaModal({
                                                id: {{ $item->id }},
                                                nama: @js($item->nama),
                                                nim: @js($item->nim ?? '-'),
                                                komisariat: @js($item->komisariat?->nama ?? '-'),
                                                kampus: @js(($item->jurusan ?? '').' — '.($item->kampus ?? '')),
                                                hp: @js($item->hp ?? '-'),
                                                sc: @js($sc ? $sc->pelaksana.' ('.$sc->tahun.')' : '-'),
                                                aktif: {{ $item->instruktur_aktif ? 'true' : 'false' }},
                                                keterangan: @js($item->instruktur_keterangan ?? ''),
                                                materiIds: @js($item->spesialisasi->pluck('id')->map(fn ($id) => (int) $id)->values())
                                            })"
                                            class="px-3 py-1.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-ink-500">Belum ada instruktur yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($instrukturList->hasPages())
                <div class="px-4 py-3 border-t border-ink-200">{{ $instrukturList->links() }}</div>
            @endif
        </div>

        {{-- Modal Edit Instruktur (Biodata + Spesialisasi + Aktif/Nonaktif) --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
            <div @click.outside="modalEdit = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl my-8 space-y-5">
                <div class="flex items-start justify-between gap-3 border-b border-ink-200 pb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-ink-950" x-text="ins.nama"></h2>
                        <p class="text-xs text-ink-500 mt-0.5" x-text="ins.komisariat + ' · ' + ins.kampus"></p>
                    </div>
                    <button type="button" @click="modalEdit = false" class="text-xs font-bold text-ink-500 hover:text-ink-950 cursor-pointer">Tutup ✕</button>
                </div>

                {{-- Ringkasan Biodata --}}
                <div class="grid sm:grid-cols-3 gap-3 bg-hmi-50 rounded-xl p-3.5 text-xs">
                    <div>
                        <span class="text-ink-500 block">NIM</span>
                        <strong class="font-mono text-ink-950" x-text="ins.nim"></strong>
                    </div>
                    <div>
                        <span class="text-ink-500 block">No. HP</span>
                        <strong class="text-ink-950" x-text="ins.hp"></strong>
                    </div>
                    <div>
                        <span class="text-ink-500 block">Lulus SC</span>
                        <strong class="text-hmi-800" x-text="ins.sc"></strong>
                    </div>
                </div>

                {{-- Form Spesialisasi Materi --}}
                <form method="POST" :action="'/instruktur/' + ins.id + '/spesialisasi'" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-hmi-800 mb-2">Spesialisasi Materi Follow Up</div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            @foreach($materiFollowUp as $m)
                                <label class="flex items-center gap-2 rounded-xl border border-ink-200 px-3 py-2 text-xs font-medium cursor-pointer hover:bg-hmi-50">
                                    <input type="checkbox" name="materi_ids[]" value="{{ $m->id }}"
                                           :checked="ins.materiIds.includes({{ $m->id }})" class="rounded text-hmi-700">
                                    <span>{{ $m->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-gold-700 mb-2">Spesialisasi Materi Upgrading</div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            @foreach($materiUpgrading as $m)
                                <label class="flex items-center gap-2 rounded-xl border border-ink-200 px-3 py-2 text-xs font-medium cursor-pointer hover:bg-gold-50">
                                    <input type="checkbox" name="materi_ids[]" value="{{ $m->id }}"
                                           :checked="ins.materiIds.includes({{ $m->id }})" class="rounded text-hmi-700">
                                    <span>{{ $m->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-bold cursor-pointer">
                            Simpan Spesialisasi
                        </button>
                    </div>
                </form>

                {{-- Input Riwayat Pengelolaan Langsung oleh Admin BPL (Alur G5) --}}
                <div class="pt-4 border-t border-line-200"
                     x-data="{
                        rwJenjang: '{{ $jenjangList[0] ?? 'LK I' }}',
                        get rwPrefiks() {
                            if (this.rwJenjang === 'LK I') return 'Kom.';
                            if (this.rwJenjang === 'LK III') return 'Badko';
                            return 'Cab.';
                        }
                     }">
                    <div class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-2">Input Riwayat Pengelolaan Langsung (Otomatis Terverifikasi)</div>
                    <form method="POST" :action="'/instruktur/' + ins.id + '/riwayat'" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-2.5 text-xs">
                        @csrf
                        <select name="jenjang" x-model="rwJenjang" required class="rounded-md border border-line-300 px-2.5 py-1.5">
                            @foreach($jenjangList as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                        </select>
                        <select name="peran" required class="rounded-md border border-line-300 px-2.5 py-1.5">
                            <option value="Koordinator">Koordinator MoT</option>
                            <option value="Anggota">Anggota MoT</option>
                            <option value="Screener">Screener</option>
                            <option value="Pemateri">Pemateri</option>
                        </select>
                        <div class="flex rounded-md border border-line-300 overflow-hidden">
                            <span class="px-2.5 py-1.5 bg-hmi-100 text-hmi-900 font-bold border-r border-line-300 shrink-0 select-none" x-text="rwPrefiks"></span>
                            <input name="pelaksana" type="text" required placeholder="Pelaksana Latihan" class="flex-1 px-2.5 py-1.5 outline-none min-w-0">
                        </div>
                        <input name="tanggal_mulai" type="date" required class="rounded-md border border-line-300 px-2.5 py-1.5">
                        <div class="sm:col-span-2 flex items-center justify-between gap-2">
                            <input name="sk_berkas" type="file" accept="application/pdf,.pdf" class="text-[11px] text-ink-600">
                            <button type="submit" class="px-3.5 py-1.5 rounded-md bg-hmi-700 text-white font-semibold cursor-pointer shrink-0">+ Simpan Riwayat</button>
                        </div>
                    </form>
                </div>

                {{-- Form Aktifkan / Nonaktifkan Peran Instruktur --}}
                <div class="pt-4 border-t border-ink-200">
                    <form method="POST" :action="'/instruktur/' + ins.id + '/toggle-status'" class="space-y-3">
                        @csrf
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm font-bold text-ink-950" x-text="ins.aktif ? 'Nonaktifkan Peran Instruktur' : 'Aktifkan Kembali Peran Instruktur'"></div>
                                <p class="text-xs text-ink-500">Akun kader tetap aktif, namun akses beralih ke mode Instruktur akan dikunci/dibuka.</p>
                            </div>
                        </div>

                        <div x-show="ins.aktif">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Alasan Penonaktifan *</label>
                            <input name="keterangan" type="text" :required="ins.aktif"
                                   placeholder="contoh: Sedang cuti studi / bertugas di luar daerah"
                                   class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer"
                                    :class="ins.aktif ? 'bg-danger-600 hover:bg-danger-700 text-white' : 'bg-gold-500 hover:bg-gold-600 text-ink-950'"
                                    x-text="ins.aktif ? 'Nonaktifkan Instruktur' : 'Aktifkan Kembali'">
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
