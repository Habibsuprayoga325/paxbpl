@extends('layouts.app')

@section('judul', 'Profil & Struktur '.($bidang === 'bpl' ? 'BPL' : 'Bidang Pembinaan Anggota'))

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/megafon.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Profil &amp; Struktur {{ $bidang === 'bpl' ? 'Badan Pengelola Latihan (BPL)' : 'Bidang Pembinaan Anggota' }}</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Perubahan profil, struktur kepengurusan, dan galeri kegiatan di sini langsung tampil di Halaman Publik (<code class="font-mono">/</code>).</p>
            </div>
        </div>
    </div>

    <div class="fg-tabs mb-5">
        @php
            $daftarTab = $bidang === 'bpl'
                ? ['profil' => 'Profil & Struktur', 'direktori' => 'Direktori & Bagan BPL', 'galeri' => 'Galeri Kegiatan Publik']
                : ['profil' => 'Profil & Struktur', 'galeri' => 'Galeri Kegiatan Publik'];
        @endphp
        @foreach($daftarTab as $kodeTab => $labelTab)
            <a href="{{ route('profil-bidang.index', ['tab' => $kodeTab]) }}"
               class="fg-tab {{ ($tab ?? 'profil') === $kodeTab ? 'aktif' : '' }}"
               @if(($tab ?? 'profil') === $kodeTab) aria-current="page" @endif>
                {{ $labelTab }}
            </a>
        @endforeach
    </div>

    @if(($tab ?? 'profil') === 'galeri')
        <x-galeri-cms :items="$galeriItems ?? []" />
    @elseif($bidang === 'bpl' && ($tab ?? 'profil') === 'direktori')
        @include('profil_bidang.partials.tab-direktori-bpl')
    @else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Profil & Informasi Publik --}}
        <div class="fg-card lg:col-span-6 p-4 sm:p-6">
            <h2 class="fg-card-title mb-4">Profil Bidang &amp; Periode</h2>
            <form method="POST" action="{{ route('profil-bidang.update') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="profil_bidang-periode" class="fg-label">Periode Kepengurusan *</label>
                    <input id="profil_bidang-periode" name="periode" type="text" required value="{{ old('periode', $profil->periode) }}" placeholder="2026–2027"
                           class="fg-input">
                </div>
                <div>
                    <label for="profil_bidang-profil" class="fg-label">Deskripsi Profil Bidang *</label>
                    <textarea id="profil_bidang-profil" name="profil" rows="4" required class="fg-input">{{ old('profil', $profil->profil) }}</textarea>
                </div>

                @if($bidang === 'pa')
                    <div class="pt-4 border-t border-line-200 space-y-3">
                        <div class="text-sm font-semibold text-ink-800">Sambutan &amp; Kontak Halaman Publik</div>
                        <div>
                            <label for="profil_bidang-nama_ketum" class="fg-label">Nama / Jabatan Pemberi Sambutan</label>
                            <input id="profil_bidang-nama_ketum" name="nama_ketum" type="text" value="{{ old('nama_ketum', $kontakPublik['nama_ketum'] ?? 'Ketua Umum Cabang') }}" class="fg-input">
                        </div>
                        <div>
                            <label for="profil_bidang-sambutan_ketum" class="fg-label">Teks Sambutan</label>
                            <textarea id="profil_bidang-sambutan_ketum" name="sambutan_ketum" rows="3" class="fg-input">{{ old('sambutan_ketum', $kontakPublik['sambutan_ketum'] ?? '') }}</textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div><label for="profil_bidang-kontak_email" class="fg-label">Email Resmi</label><input id="profil_bidang-kontak_email" name="kontak_email" type="email" value="{{ old('kontak_email', $kontakPublik['email'] ?? '') }}" class="fg-input"></div>
                            <div><label for="profil_bidang-kontak_wa" class="fg-label">WhatsApp Sekretariat</label><input id="profil_bidang-kontak_wa" name="kontak_wa" type="text" value="{{ old('kontak_wa', $kontakPublik['wa'] ?? '') }}" class="fg-input"></div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div><label for="profil_bidang-instagram" class="fg-label">Instagram</label><input id="profil_bidang-instagram" name="instagram" type="text" value="{{ old('instagram', $kontakPublik['instagram'] ?? '') }}" placeholder="@hmikabbekasi" class="fg-input"></div>
                            <div><label for="profil_bidang-alamat_sekretariat" class="fg-label">Alamat Sekretariat</label><input id="profil_bidang-alamat_sekretariat" name="alamat_sekretariat" type="text" value="{{ old('alamat_sekretariat', $kontakPublik['alamat'] ?? '') }}" class="fg-input"></div>
                        </div>
                    </div>
                @endif

                <button type="submit" class="fg-btn-primary">
                    Simpan Perubahan
                </button>
            </form>
        </div>

        {{-- Struktur Pengurus --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="fg-card p-4 sm:p-6">
                <h2 class="fg-card-title mb-3">Tambah Pengurus {{ strtoupper($bidang) }}</h2>
                <form method="POST" action="{{ route('profil-bidang.pengurus.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="profil_bidang-jabatan" class="fg-label">Jabatan *</label>
                            <input id="profil_bidang-jabatan" name="jabatan" type="text" required value="{{ old('jabatan') }}" placeholder="contoh: Ketua Bidang Pembinaan Anggota / Ketua Umum BPL" class="fg-input">
                        </div>
                        <div>
                            <label for="profil_bidang-urutan" class="fg-label">Urutan</label>
                            <input id="profil_bidang-urutan" name="urutan" type="number" min="1" max="99" value="{{ old('urutan') }}" placeholder="1" class="fg-input">
                        </div>
                    </div>
                    <div>
                        <label for="profil_bidang-kader_id" class="fg-label">
                            Pilih dari {{ $bidang === 'bpl' ? 'Data Instruktur *' : 'Data Kader' }}
                        </label>
                        <select id="profil_bidang-kader_id" name="kader_id" @required($bidang === 'bpl') class="fg-input">
                            <option value="">{{ $bidang === 'bpl' ? '-- Pilih Instruktur BPL --' : '-- Atau ketik nama manual di bawah --' }}</option>
                            @foreach($kandidat as $k)
                                <option value="{{ $k->id }}" @selected((int) old('kader_id') === (int) $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                        @if($bidang === 'bpl')
                            <p class="text-[13px] text-ink-500 mt-1">Sesuai Flowchart, pengurus BPL wajib diambil dari data instruktur yang terdaftar.</p>
                        @endif
                    </div>
                    @if($bidang !== 'bpl')
                        <div>
                            <label for="profil_bidang-nama" class="fg-label">Nama Manual (jika tidak memilih dari daftar)</label>
                            <input id="profil_bidang-nama" name="nama" type="text" value="{{ old('nama') }}" class="fg-input">
                        </div>
                    @endif
                    <div>
                        <label for="profil_bidang-foto" class="fg-label">Foto Profil Pengurus (Opsional, maks. 5 MB)</label>
                        <input id="profil_bidang-foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="fg-input">
                    </div>
                    <button type="submit" class="fg-btn-primary">
                        + Tambah ke Struktur
                    </button>
                </form>
            </div>

            <div class="fg-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-line-200 bg-canvas text-sm font-semibold text-ink-800">
                    Daftar Pengurus Tampil di Halaman Publik
                </div>
                <div class="divide-y divide-line-200">
                    @forelse($pengurusList as $p)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                                    <img src="{{ route('publik.pengurus.foto', $p) }}" alt="{{ $p->namaTampil() }}" class="w-9 h-9 rounded-xl object-cover border border-line-200 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-xl bg-hmi-100 text-hmi-800 font-bold text-xs flex items-center justify-center shrink-0">{{ $p->inisial() }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-ink-950 truncate">{{ $p->namaTampil() }}</div>
                                    <div class="text-[13px] text-ink-500 truncate">{{ $p->jabatan }} &middot; Urutan #{{ $p->urutan }}</div>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('profil-bidang.pengurus.destroy', $p) }}"
                                  data-konfirmasi="Hapus {{ $p->namaTampil() }} dari struktur pengurus publik?"
                                  data-konfirmasi-judul="Hapus Pengurus"
                                  data-konfirmasi-tombol="Ya, Hapus Pengurus"
                                  data-konfirmasi-jenis="bahaya">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="fg-btn-secondary text-danger-700 fg-btn-sm">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-sm text-ink-500">Belum ada pengurus yang ditambahkan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection
