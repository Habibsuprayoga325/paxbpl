@extends('layouts.app')

@section('judul', 'Profil & Struktur Bidang '.strtoupper($bidang))

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Profil &amp; Struktur {{ $bidang === 'bpl' ? 'Badan Pengelola Latihan (BPL)' : 'Bidang Pembinaan Anggota (PA)' }}</h1>
        <p class="text-sm text-ink-600 mt-0.5">Perubahan profil dan struktur kepengurusan di sini langsung tampil di Halaman Publik (<code class="font-mono">/</code>).</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Profil & Informasi Publik --}}
        <div class="lg:col-span-6 bg-white border border-line-200 rounded-lg p-6">
            <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700 mb-4">Profil Bidang &amp; Periode</h2>
            <form method="POST" action="{{ route('profil-bidang.update') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Periode Kepengurusan *</label>
                    <input name="periode" type="text" required value="{{ old('periode', $profil->periode) }}" placeholder="2026–2027"
                           class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Deskripsi Profil Bidang *</label>
                    <textarea name="profil" rows="4" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('profil', $profil->profil) }}</textarea>
                </div>

                @if($bidang === 'pa')
                    <div class="pt-4 border-t border-line-200 space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-ink-500">Sambutan &amp; Kontak Halaman Publik</div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Nama / Jabatan Pemberi Sambutan</label>
                            <input name="nama_ketum" type="text" value="{{ old('nama_ketum', $kontakPublik['nama_ketum'] ?? 'Ketua Umum Cabang') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Teks Sambutan</label>
                            <textarea name="sambutan_ketum" rows="3" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('sambutan_ketum', $kontakPublik['sambutan_ketum'] ?? '') }}</textarea>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div><label class="block text-xs font-semibold mb-1">Email Resmi</label><input name="kontak_email" type="email" value="{{ old('kontak_email', $kontakPublik['email'] ?? '') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-semibold mb-1">WhatsApp Sekretariat</label><input name="kontak_wa" type="text" value="{{ old('kontak_wa', $kontakPublik['wa'] ?? '') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div><label class="block text-xs font-semibold mb-1">Instagram</label><input name="instagram" type="text" value="{{ old('instagram', $kontakPublik['instagram'] ?? '') }}" placeholder="@hmikabbekasi" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                            <div><label class="block text-xs font-semibold mb-1">Alamat Sekretariat</label><input name="alamat_sekretariat" type="text" value="{{ old('alamat_sekretariat', $kontakPublik['alamat'] ?? '') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        </div>
                    </div>
                @endif

                <button type="submit" class="px-5 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                    Simpan Perubahan
                </button>
            </form>
        </div>

        {{-- Struktur Pengurus --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="bg-white border border-line-200 rounded-lg p-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700 mb-3">Tambah Pengurus {{ strtoupper($bidang) }}</h2>
                <form method="POST" action="{{ route('profil-bidang.pengurus.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold mb-1">Jabatan *</label>
                            <input name="jabatan" type="text" required placeholder="contoh: Ketua Bidang PA / Ketua Umum BPL" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Urutan</label>
                            <input name="urutan" type="number" min="1" placeholder="1" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">
                            Pilih dari {{ $bidang === 'bpl' ? 'Data Instruktur *' : 'Data Kader' }}
                        </label>
                        <select name="kader_id" @required($bidang === 'bpl') class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            <option value="">{{ $bidang === 'bpl' ? '-- Pilih Instruktur BPL --' : '-- Atau ketik nama manual di bawah --' }}</option>
                            @foreach($kandidat as $k)
                                <option value="{{ $k->id }}" @selected((int) old('kader_id') === (int) $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                        @if($bidang === 'bpl')
                            <p class="text-[11px] text-ink-500 mt-1">Sesuai Flowchart, pengurus BPL wajib diambil dari data instruktur yang terdaftar.</p>
                        @endif
                    </div>
                    @if($bidang !== 'bpl')
                        <div>
                            <label class="block text-xs font-semibold mb-1">Nama Manual (jika tidak memilih dari daftar)</label>
                            <input name="nama" type="text" value="{{ old('nama') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold mb-1">Foto Profil Pengurus (Opsional, maks. 5 MB)</label>
                        <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-ink-600">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                        + Tambah ke Struktur
                    </button>
                </form>
            </div>

            <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 border-b border-line-200 bg-canvas text-xs font-bold uppercase tracking-wider text-ink-700">
                    Daftar Pengurus Tampil di Halaman Publik
                </div>
                <div class="divide-y divide-line-200">
                    @forelse($pengurusList as $p)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                                    <img src="{{ route('publik.pengurus.foto', $p) }}" alt="{{ $p->namaTampil() }}" class="w-9 h-9 rounded-md object-cover border border-line-200 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-md bg-hmi-100 text-hmi-800 font-bold text-xs flex items-center justify-center shrink-0">{{ $p->inisial() }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-ink-950 truncate">{{ $p->namaTampil() }}</div>
                                    <div class="text-xs text-ink-500 truncate">{{ $p->jabatan }} &middot; Urutan #{{ $p->urutan }}</div>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('profil-bidang.pengurus.destroy', $p) }}"
                                  data-konfirmasi="Hapus {{ $p->namaTampil() }} dari struktur pengurus publik?"
                                  data-konfirmasi-judul="Hapus Pengurus"
                                  data-konfirmasi-tombol="Ya, Hapus Pengurus"
                                  data-konfirmasi-jenis="bahaya">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-ink-500">Belum ada pengurus yang ditambahkan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
