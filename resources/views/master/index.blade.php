@extends('layouts.app')

@section('judul', 'Master Data')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Master Data Sistem</h1>
        <p class="text-sm text-ink-600 mt-0.5">Kelola daftar komisariat, referensi jenjang pelatihan HMI, serta materi Follow Up &amp; Upgrading BPL.</p>
    </div>

    {{-- Tab Navigasi --}}
    <div class="flex flex-wrap gap-2 mb-5 border-b border-line-200 pb-3">
        @foreach(['komisariat' => 'Komisariat', 'pelatihan' => 'Jenis Pelatihan', 'materi' => 'Materi Follow Up & Upgrading'] as $kodeTab => $labelTab)
            <a href="{{ route('master.index', ['tab' => $kodeTab]) }}"
               class="px-3.5 py-2 rounded-md text-sm font-semibold transition
               {{ $tab === $kodeTab ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700 hover:bg-canvas' }}">
                {{ $labelTab }}
            </a>
        @endforeach
    </div>

    {{-- ================= TAB KOMISARIAT ================= --}}
    @if($tab === 'komisariat')
        <div class="grid lg:grid-cols-12 gap-6" x-data="{ modalEdit: false, editKom: { id: 0, nama: '', kampus: '' } }">
            <div class="lg:col-span-4 bg-white rounded-2xl border border-ink-200 p-5 h-fit">
                <h2 class="font-bold text-ink-950 text-base">Tambah Komisariat Baru</h2>
                <p class="text-xs text-ink-500 mt-1">Akun komisariat (<code class="font-mono">kom[nomor].bekasi</code>) dan kata sandi sementara akan dibuat otomatis.</p>
                <form method="POST" action="{{ route('master.komisariat.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Komisariat *</label>
                        <input name="nama" type="text" required placeholder="KOMISARIAT ..." class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Asal Kampus</label>
                        <input name="kampus" type="text" placeholder="Nama perguruan tinggi" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-bold cursor-pointer">
                        + Tambah Komisariat
                    </button>
                </form>
            </div>

            <div class="lg:col-span-8 bg-white rounded-2xl border border-ink-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-hmi-50 border-b border-ink-200 text-xs uppercase text-ink-600">
                            <tr>
                                <th class="px-4 py-3 font-bold">No</th>
                                <th class="px-4 py-3 font-bold">Komisariat & Kampus</th>
                                <th class="px-4 py-3 font-bold">Akun</th>
                                <th class="px-4 py-3 font-bold">Kader</th>
                                <th class="px-4 py-3 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-200/70">
                            @foreach($komisariatList as $kom)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-hmi-800">#{{ $kom->nomor }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-ink-950">{{ $kom->nama }}</div>
                                        <div class="text-xs text-ink-500">{{ $kom->kampus ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-mono text-xs text-ink-800">{{ $kom->akun?->username ?? 'Belum ada' }}</div>
                                        <div class="text-[11px] {{ $kom->aktif ? 'text-hmi-700' : 'text-danger-600' }} font-semibold">
                                            {{ $kom->aktif ? 'Aktif' : 'Nonaktif' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-ink-800">{{ $kom->kader_count }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button type="button"
                                                    @click="editKom = { id: {{ $kom->id }}, nama: @js($kom->nama), kampus: @js($kom->kampus ?? '') }; modalEdit = true"
                                                    class="px-2.5 py-1 rounded-lg border border-ink-200 hover:bg-hmi-50 text-xs font-semibold cursor-pointer">
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('master.komisariat.toggle', $kom) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer
                                                    {{ $kom->aktif ? 'border border-danger-600/30 text-danger-700 hover:bg-danger-50' : 'bg-hmi-700 text-white' }}">
                                                    {{ $kom->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Modal Ubah Komisariat --}}
            <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
                <div @click.outside="modalEdit = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-ink-950">Ubah Data Komisariat</h3>
                    <form method="POST" :action="'/master/komisariat/' + editKom.id" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Komisariat</label>
                            <input name="nama" type="text" required x-model="editKom.nama" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kampus</label>
                            <input name="kampus" type="text" x-model="editKom.kampus" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-xl border border-ink-200 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-hmi-700 text-white text-xs font-bold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    {{-- ================= TAB JENIS PELATIHAN ================= --}}
    @elseif($tab === 'pelatihan')
        <div class="bg-white rounded-2xl border border-ink-200 divide-y divide-ink-200/70">
            @foreach($pelatihanList as $p)
                <form method="POST" action="{{ route('master.pelatihan.update', $p) }}" class="p-5 grid md:grid-cols-12 gap-4 items-end">
                    @csrf
                    @method('PUT')
                    <div class="md:col-span-2">
                        <span class="inline-flex px-3 py-1.5 rounded-xl bg-hmi-100 text-hmi-900 font-extrabold text-sm">{{ $p->kode }}</span>
                        <div class="text-[11px] text-ink-500 mt-1">Prefiks: <strong>{{ \App\Models\JenisPelatihan::prefiksPelaksana($p->kode) }}</strong></div>
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-ink-700 mb-1">Nama Resmi Pelatihan</label>
                        <input name="nama" type="text" required value="{{ $p->nama }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-ink-700 mb-1">Keterangan</label>
                        <input name="keterangan" type="text" value="{{ $p->keterangan }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="w-full py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-bold cursor-pointer">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>

    {{-- ================= TAB MATERI ================= --}}
    @else
        <div class="mb-5 bg-white rounded-2xl border border-ink-200 p-5">
            <h2 class="font-bold text-ink-950 text-base">Tambah Materi Baru</h2>
            <p class="text-xs text-ink-500 mt-0.5">Mengubah nama materi di sini otomatis ikut memperbarui label spesialisasi seluruh instruktur BPL.</p>
            <form method="POST" action="{{ route('master.materi.store') }}" class="mt-4 grid sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Kategori</label>
                    <select name="kategori" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        <option value="follow_up">Follow Up (Materi Dasar HMI)</option>
                        <option value="upgrading">Upgrading (Keterampilan)</option>
                    </select>
                </div>
                <div class="sm:col-span-6">
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Materi</label>
                    <input name="nama" type="text" required placeholder="contoh: Filsafat Ilmu" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-bold cursor-pointer">+ Tambah</button>
                </div>
            </form>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            @foreach([['judul' => 'Materi Follow Up', 'list' => $materiFollowUp], ['judul' => 'Materi Upgrading', 'list' => $materiUpgrading]] as $grup)
                <div class="bg-white rounded-2xl border border-ink-200 p-5">
                    <h3 class="font-bold text-ink-950 text-base mb-3">{{ $grup['judul'] }}</h3>
                    <div class="space-y-2.5">
                        @foreach($grup['list'] as $m)
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('master.materi.update', $m) }}" class="flex-1 flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="nama" type="text" required value="{{ $m->nama }}"
                                           class="flex-1 rounded-xl border border-ink-200 px-3 py-1.5 text-sm">
                                    <span class="text-[11px] text-ink-500 shrink-0" title="Dipakai oleh instruktur">{{ $m->instruktur_count }} ins.</span>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-hmi-100 hover:bg-hmi-700 hover:text-white text-hmi-900 text-xs font-bold transition cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('master.materi.destroy', $m) }}"
                                      data-konfirmasi="Hapus materi {{ $m->nama }} dari daftar master?"
                                      data-konfirmasi-judul="Hapus Materi"
                                      data-konfirmasi-tombol="Ya, Hapus Materi"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-danger-600/30 text-danger-600 hover:bg-danger-50 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
