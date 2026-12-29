@extends('layouts.app')

@section('judul', 'Master Data')

@section('konten')
    <div class="mb-5">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Master Data Sistem</h1>
        <p class="mt-1 text-sm text-ink-600 max-w-3xl">Kelola daftar komisariat, referensi jenjang pelatihan HMI, serta materi Follow Up &amp; Upgrading BPL.</p>
    </div>

    {{-- Tab Navigasi --}}
    <div class="fg-tabs mb-5">
        @foreach(['komisariat' => 'Komisariat', 'pelatihan' => 'Jenis Pelatihan', 'materi' => 'Materi Follow Up & Upgrading', 'galeri' => 'Galeri Kegiatan Publik'] as $kodeTab => $labelTab)
            <a href="{{ route('master.index', ['tab' => $kodeTab]) }}"
               class="fg-tab {{ $tab === $kodeTab ? 'aktif' : '' }}" @if($tab === $kodeTab) aria-current="page" @endif>
                {{ $labelTab }}
            </a>
        @endforeach
    </div>

    {{-- ================= TAB KOMISARIAT ================= --}}
    @if($tab === 'komisariat')
        {{-- Sakelar Kunci Sementara Fitur Tambah & Impor Data Kader oleh Komisariat --}}
        <div class="fg-card mb-5 p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="fg-card-title">Akses Tambah &amp; Impor Data Kader oleh Komisariat (Sementara)</h2>
                    <span class="fg-status {{ $komisariatBolehKelolaKader ? 'berhasil' : 'netral' }}">
                        {{ $komisariatBolehKelolaKader ? 'Aktif (Terbuka)' : 'Nonaktif (Dikunci)' }}
                    </span>
                </div>
                <p class="text-[13px] text-ink-600 max-w-3xl">
                    Aktifkan sementara agar admin komisariat dapat membantu input dan impor data kader awal komisariatnya sendiri.
                    Saat dinonaktifkan, fitur <strong>Tambah Kader</strong> &amp; <strong>Impor Excel</strong> di dashboard Komisariat otomatis dikunci,
                    sedangkan <strong>Ekspor PDF</strong> tetap selalu aktif.
                </p>
            </div>
            <form method="POST" action="{{ route('master.komisariat-kelola-kader.toggle') }}" class="shrink-0">
                @csrf
                <button type="submit" class="{{ $komisariatBolehKelolaKader ? 'fg-btn-secondary text-danger-700' : 'fg-btn-primary' }} w-full md:w-auto">
                    {{ $komisariatBolehKelolaKader ? 'Nonaktifkan Akses Input Komisariat' : 'Aktifkan Akses Input Komisariat' }}
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6" x-data="{ modalEdit: false, editKom: { id: 0, nama: '', kampus: '' } }">
            <div class="fg-card lg:col-span-4 p-4 sm:p-5 h-fit">
                <h2 class="fg-card-title">Tambah Komisariat Baru</h2>
                <p class="text-[13px] text-ink-500 mt-1">Akun komisariat (<code class="font-mono">kom[nomor].bekasi</code>) dan kata sandi sementara akan dibuat otomatis.</p>
                <form method="POST" action="{{ route('master.komisariat.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="master-nama" class="fg-label">Nama Komisariat *</label>
                        <input id="master-nama" name="nama" type="text" required value="{{ old('nama') }}" placeholder="KOMISARIAT ..." class="fg-input">
                    </div>
                    <div>
                        <label for="master-kampus" class="fg-label">Asal Kampus</label>
                        <input id="master-kampus" name="kampus" type="text" value="{{ old('kampus') }}" placeholder="Nama perguruan tinggi" class="fg-input">
                    </div>
                    <button type="submit" class="fg-btn-primary w-full">
                        + Tambah Komisariat
                    </button>
                </form>
            </div>

            <div class="fg-card lg:col-span-8 p-3 sm:p-4">
                <div class="fg-table-wrap">
                    <table class="fg-table bertumpuk">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Komisariat & Kampus</th>
                                <th scope="col">Akun</th>
                                <th scope="col">Kader</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($komisariatList as $kom)
                                <tr>
                                    <td class="font-bold text-hmi-800">#{{ $kom->nomor }}</td>
                                    <td data-label="Komisariat & Kampus"><div>
                                        <div class="font-bold text-ink-950">{{ $kom->nama }}</div>
                                        <div class="text-[13px] text-ink-500">{{ $kom->kampus ?? '-' }}</div></div></td>
                                    <td data-label="Akun"><div>
                                        <div class="font-mono text-xs text-ink-800">{{ $kom->akun?->username ?? 'Belum ada' }}</div>
                                        <div class="text-xs font-semibold {{ $kom->aktif ? 'text-hmi-700' : 'text-danger-600' }}">
                                            {{ $kom->aktif ? 'Aktif' : 'Nonaktif' }}
                                        </div></div></td>
                                    <td data-label="Kader" class="font-semibold"><div>{{ $kom->kader_count }}</div></td>
                                    <td class="sm:text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button type="button"
                                                    @click="editKom = { id: {{ $kom->id }}, nama: @js($kom->nama), kampus: @js($kom->kampus ?? '') }; modalEdit = true"
                                                    class="fg-btn-secondary fg-btn-sm">
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('master.komisariat.toggle', $kom) }}">
                                                @csrf
                                                <button type="submit" class="fg-btn-sm {{ $kom->aktif ? 'fg-btn-secondary text-danger-700' : 'fg-btn-primary' }}">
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
            <div x-show="modalEdit" x-cloak class="fg-modal" @keydown.escape.window="modalEdit = false">
                <div @click.outside="modalEdit = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-md" role="dialog" aria-modal="true" aria-label="Ubah Data Komisariat">
                    <h3 class="text-lg font-semibold text-ink-950">Ubah Data Komisariat</h3>
                    <form method="POST" :action="'/master/komisariat/' + editKom.id" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="master-nama-2" class="fg-label">Nama Komisariat</label>
                            <input id="master-nama-2" name="nama" type="text" required x-model="editKom.nama" class="fg-input">
                        </div>
                        <div>
                            <label for="master-kampus-2" class="fg-label">Kampus</label>
                            <input id="master-kampus-2" name="kampus" type="text" x-model="editKom.kampus" class="fg-input">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalEdit = false" class="fg-btn-secondary">Batal</button>
                            <button type="submit" class="fg-btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    {{-- ================= TAB JENIS PELATIHAN ================= --}}
    @elseif($tab === 'pelatihan')
        <div class="fg-card divide-y divide-ink-200/70">
            @foreach($pelatihanList as $p)
                <form method="POST" action="{{ route('master.pelatihan.update', $p) }}" class="p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    @csrf
                    @method('PUT')
                    <div class="md:col-span-2">
                        <span class="fg-status berhasil">{{ $p->kode }}</span>
                        <div class="text-[13px] text-ink-500 mt-1">Prefiks: <strong>{{ \App\Models\JenisPelatihan::prefiksPelaksana($p->kode) }}</strong></div>
                    </div>
                    <div class="md:col-span-4">
                        <label for="master-nama-3-{{ $loop->index }}" class="fg-label">Nama Resmi Pelatihan</label>
                        <input id="master-nama-3-{{ $loop->index }}" name="nama" type="text" required value="{{ $p->nama }}" class="fg-input">
                    </div>
                    <div class="md:col-span-4">
                        <label for="master-keterangan-{{ $loop->index }}" class="fg-label">Keterangan</label>
                        <input id="master-keterangan-{{ $loop->index }}" name="keterangan" type="text" value="{{ $p->keterangan }}" class="fg-input">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="fg-btn-primary w-full">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>

    {{-- ================= TAB GALERI KEGIATAN PUBLIK ================= --}}
    @elseif($tab === 'galeri')
        <x-galeri-cms :items="$galeriItems" />

    {{-- ================= TAB MATERI ================= --}}
    @else
        <div class="fg-card mb-5 p-4 sm:p-5">
            <h2 class="fg-card-title">Tambah Materi Baru</h2>
            <p class="text-[13px] text-ink-500 mt-0.5">Mengubah nama materi di sini otomatis ikut memperbarui label spesialisasi seluruh instruktur BPL.</p>
            <form method="POST" action="{{ route('master.materi.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-4">
                    <label for="master-kategori" class="fg-label">Kategori</label>
                    <select id="master-kategori" name="kategori" required class="fg-input">
                        <option value="follow_up" @selected(old('kategori', 'follow_up') === 'follow_up')>Follow Up (Materi Dasar HMI)</option>
                        <option value="upgrading" @selected(old('kategori') === 'upgrading')>Upgrading (Keterampilan)</option>
                    </select>
                </div>
                <div class="sm:col-span-6">
                    <label for="master-nama-4" class="fg-label">Nama Materi</label>
                    <input id="master-nama-4" name="nama" type="text" required value="{{ old('nama') }}" placeholder="contoh: Filsafat Ilmu" class="fg-input">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="fg-btn-primary w-full">+ Tambah</button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach([['judul' => 'Materi Follow Up', 'list' => $materiFollowUp], ['judul' => 'Materi Upgrading', 'list' => $materiUpgrading]] as $grup)
                <div class="fg-card p-4 sm:p-5">
                    <h3 class="fg-card-title mb-3">{{ $grup['judul'] }}</h3>
                    <div class="space-y-2.5">
                        @foreach($grup['list'] as $m)
                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                <form method="POST" action="{{ route('master.materi.update', $m) }}" class="flex-1 min-w-0 flex flex-wrap sm:flex-nowrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input aria-label="Nama" name="nama" type="text" required value="{{ $m->nama }}"
                                           class="fg-input flex-1 min-w-0">
                                    <span class="text-xs text-ink-500 shrink-0" title="Dipakai oleh instruktur">{{ $m->instruktur_count }} ins.</span>
                                    <button type="submit" class="fg-btn-secondary text-hmi-800 fg-btn-sm shrink-0">
                                        Simpan
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('master.materi.destroy', $m) }}" class="shrink-0"
                                      data-konfirmasi="Hapus materi {{ $m->nama }} dari daftar master?"
                                      data-konfirmasi-judul="Hapus Materi"
                                      data-konfirmasi-tombol="Ya, Hapus Materi"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="fg-btn-secondary text-danger-700 fg-btn-sm">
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
