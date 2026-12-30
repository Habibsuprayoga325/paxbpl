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
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Data Instruktur BPL</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Kelola spesialisasi materi dan status aktif instruktur (otomatis terisi dari kader lulus Senior Course).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="px-2.5 py-1 rounded-lg border border-hmi-200 bg-hmi-50 text-hmi-800">Aktif: {{ $ringkasan['aktif'] }}</span>
                <span class="px-2.5 py-1 rounded-lg border border-danger-200 bg-danger-50 text-danger-700">Nonaktif: {{ $ringkasan['nonaktif'] }}</span>
                <a href="{{ route('profil-bidang.index', ['tab' => 'direktori']) }}"
                   class="fg-btn-secondary">
                    Direktori &amp; Bagan Publik
                </a>
                <a href="{{ route('instruktur.ekspor', $tahun ? ['tahun' => $tahun] : []) }}"
                   class="fg-btn-primary">
                    Unduh Laporan (.xlsx)
                </a>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('instruktur.index') }}" class="fg-card p-4 mb-5 grid grid-cols-2 sm:grid-cols-12 gap-3 items-center">
            <div class="col-span-2 sm:col-span-4">
                <input aria-label="Cari nama instruktur atau spesialisasi materi" type="text" name="q" value="{{ $q }}" placeholder="Cari nama instruktur atau spesialisasi materi..."
                       class="fg-input">
            </div>
            <div class="col-span-2 sm:col-span-3">
                <select aria-label="Komisariat" name="komisariat_id" class="fg-input">
                    <option value="">Semua Komisariat</option>
                    @foreach($komisariatList as $kom)
                        <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select aria-label="Status" name="status" class="fg-input">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-1">
                <select aria-label="Tahun" name="tahun" class="fg-input">
                    <option value="">Thn</option>
                    @foreach($daftarTahun as $th)
                        <option value="{{ $th }}" @selected((int) $tahun === (int) $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 sm:col-span-2 flex gap-2">
                <button type="submit" class="fg-btn-primary flex-1">Filter</button>
                @if($q !== '' || $komisariatId > 0 || $status !== '' || $tahun > 0)
                    <a href="{{ route('instruktur.index') }}" class="fg-btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        {{-- Daftar Instruktur --}}
        <div class="fg-card p-3 sm:p-4">
            <div class="fg-table-wrap">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Nama Instruktur</th>
                            <th scope="col">Spesialisasi Materi</th>
                            <th scope="col">Rekap Pengelolaan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($instrukturList as $item)
                            @php($sc = $item->sertifikatSc())
                            @php($rwVerif = $item->riwayatPengelolaan->where('status', 'diverifikasi')->filter(fn ($r) => ! $tahun || (int) $r->tanggal_mulai?->year === (int) $tahun))
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink-950">{{ $item->nama }}</div>
                                    <div class="text-[13px] text-ink-500">
                                        {{ $item->komisariat?->namaSingkat() }}
                                        @if($sc) &middot; SC {{ $sc->pelaksana }} ({{ $sc->tahun }}) @endif
                                    </div>
                                </td>
                                <td data-label="Spesialisasi Materi"><div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($item->spesialisasi as $m)
                                            <span class="fg-status khusus">
                                                {{ $m->nama }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-ink-500">Belum diatur</span>
                                        @endforelse
                                    </div></div></td>
                                <td data-label="Rekap Pengelolaan"><div>
                                    <div class="tabular-nums font-semibold text-ink-950">{{ $rwVerif->count() }} pelatihan</div>
                                    @if($rwVerif->isNotEmpty())
                                        <div class="text-[13px] text-ink-500 mt-0.5">
                                            {{ $rwVerif->groupBy('jenjang')->map(fn ($g, $k) => "{$k}: ".$g->count())->implode(', ') }}
                                        </div>
                                    @endif</div></td>
                                <td data-label="Status"><div>
                                    @if($item->instruktur_aktif)
                                        <span class="fg-status berhasil">Aktif</span>
                                    @else
                                        <span class="fg-status bahaya">Nonaktif</span>
                                        @if($item->instruktur_keterangan)
                                            <div class="text-[13px] text-ink-500 mt-1 max-w-xs">{{ $item->instruktur_keterangan }}</div>
                                        @endif
                                    @endif</div></td>
                                <td class="sm:text-right">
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
                                            class="fg-btn-primary fg-btn-sm">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Belum ada instruktur yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($instrukturList->hasPages())
                <div class="px-4 py-3 border-t border-line-200">{{ $instrukturList->links() }}</div>
            @endif
        </div>

        {{-- Modal Edit Instruktur (Biodata + Spesialisasi + Aktif/Nonaktif) --}}
        <div x-show="modalEdit" x-cloak class="fg-modal" @keydown.escape.window="modalEdit = false">
            <div @click.outside="modalEdit = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-2xl space-y-5" role="dialog" aria-modal="true" aria-label="Ubah data instruktur">
                <div class="flex items-start justify-between gap-3 border-b border-line-200 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-ink-950" x-text="ins.nama"></h2>
                        <p class="text-[13px] text-ink-500 mt-0.5" x-text="ins.komisariat + ' · ' + ins.kampus"></p>
                    </div>
                    <button type="button" @click="modalEdit = false" class="fg-btn-ghost fg-btn-sm shrink-0">Tutup</button>
                </div>

                {{-- Ringkasan Biodata --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-hmi-50 rounded-xl p-3.5 text-xs">
                    <div>
                        <span class="text-ink-500 block">NIM</span>
                        <strong class="tabular-nums text-ink-950" x-text="ins.nim"></strong>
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
                        <div class="text-sm font-semibold text-hmi-800 mb-2">Spesialisasi Materi Follow Up</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($materiFollowUp as $m)
                                <label class="flex items-center gap-2 rounded-xl border border-line-200 px-3 py-2 text-xs font-medium cursor-pointer hover:bg-hmi-50">
                                    <input type="checkbox" name="materi_ids[]" value="{{ $m->id }}"
                                           :checked="ins.materiIds.includes({{ $m->id }})" class="w-4 h-4 shrink-0 accent-hmi-700">
                                    <span>{{ $m->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-sm font-semibold text-peach-700 mb-2">Spesialisasi Materi Upgrading</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($materiUpgrading as $m)
                                <label class="flex items-center gap-2 rounded-xl border border-line-200 px-3 py-2 text-xs font-medium cursor-pointer hover:bg-peach-50">
                                    <input type="checkbox" name="materi_ids[]" value="{{ $m->id }}"
                                           :checked="ins.materiIds.includes({{ $m->id }})" class="w-4 h-4 shrink-0 accent-hmi-700">
                                    <span>{{ $m->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="fg-btn-primary">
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
                    <div class="text-sm font-semibold text-ink-700 mb-2">Input Riwayat Pengelolaan Langsung (Otomatis Terverifikasi)</div>
                    <form method="POST" :action="'/instruktur/' + ins.id + '/riwayat'" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        @csrf
                        <select aria-label="Jenis pelatihan" name="jenjang" x-model="rwJenjang" required class="fg-input">
                            @foreach($jenjangList as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach
                        </select>
                        <select aria-label="Peran" name="peran" required class="fg-input">
                            <option value="Koordinator">Koordinator MoT</option>
                            <option value="Anggota">Anggota MoT</option>
                            <option value="Screener">Screener</option>
                            <option value="Pemateri">Pemateri</option>
                        </select>
                        <div class="flex rounded-xl border border-line-400 bg-white overflow-hidden focus-within:border-hmi-700 focus-within:ring-2 focus-within:ring-hmi-200">
                            <span class="inline-flex items-center px-3 bg-taupe-100 text-ink-800 font-semibold text-sm border-r border-line-300 shrink-0 select-none" x-text="rwPrefiks"></span>
                            <input aria-label="Pelaksana Latihan" name="pelaksana" type="text" required placeholder="Pelaksana Latihan" class="flex-1 min-w-0 min-h-11 px-3 text-base sm:text-sm outline-none">
                        </div>
                        <input aria-label="Tanggal mulai" name="tanggal_mulai" type="date" required class="fg-input">
                        <div class="sm:col-span-2 flex flex-col sm:flex-row sm:items-center gap-2">
                            <input aria-label="Berkas SK (PDF)" name="sk_berkas" type="file" accept="application/pdf,.pdf" class="fg-input min-w-0 flex-1">
                            <button type="submit" class="fg-btn-primary shrink-0">+ Simpan Riwayat</button>
                        </div>
                    </form>
                </div>

                {{-- Form Aktifkan / Nonaktifkan Peran Instruktur --}}
                <div class="pt-4 border-t border-line-200">
                    <form method="POST" :action="'/instruktur/' + ins.id + '/toggle-status'" class="space-y-3">
                        @csrf
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm font-bold text-ink-950" x-text="ins.aktif ? 'Nonaktifkan Peran Instruktur' : 'Aktifkan Kembali Peran Instruktur'"></div>
                                <p class="text-[13px] text-ink-500">Akun kader tetap aktif, namun akses beralih ke mode Instruktur akan dikunci/dibuka.</p>
                            </div>
                        </div>

                        <div x-show="ins.aktif">
                            <label for="instruktur-keterangan" class="fg-label">Alasan Penonaktifan *</label>
                            <input id="instruktur-keterangan" name="keterangan" type="text" :required="ins.aktif"
                                   placeholder="contoh: Sedang cuti studi / bertugas di luar daerah"
                                   class="fg-input">
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="fg-btn"
                                    :class="ins.aktif ? 'bg-danger-600 hover:bg-danger-700 text-white' : 'bg-hmi-700 hover:bg-hmi-800 text-white'"
                                    x-text="ins.aktif ? 'Nonaktifkan Instruktur' : 'Aktifkan Kembali'">
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
