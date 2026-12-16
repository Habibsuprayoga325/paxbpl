@extends('layouts.app')

@section('judul', 'Data Kader')

@section('konten')
    <div x-data="{
        modalTambah: {{ old('_form') === 'tambah_kader' && $errors->any() ? 'true' : 'false' }},
        modalImpor: {{ old('_form') === 'impor_kader' && $errors->any() ? 'true' : 'false' }},
        modalEkspor: false
    }">
        <div class="mb-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Data Kader</h1>
                <p class="text-sm text-ink-600 mt-0.5">
                    @if($bolehKelola)
                        Kelola biodata kader lintas komisariat, impor/ekspor Excel, dan kelengkapan sertifikat.
                    @elseif($peran === 'komisariat')
                        Daftar kader {{ auth()->user()->komisariat?->nama }} (mode lihat, NIM disembunyikan).
                    @else
                        Daftar seluruh kader HMI Cabang (P) Kabupaten Bekasi (mode lihat).
                    @endif
                </p>
            </div>

            @if($bolehKelola)
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="modalImpor = true"
                            class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold cursor-pointer">
                        Impor Excel
                    </button>
                    <button type="button" @click="modalEkspor = true"
                            class="px-3.5 py-2 rounded-md bg-white hover:bg-canvas border border-line-300 text-ink-800 text-xs sm:text-sm font-semibold cursor-pointer">
                        Ekspor Excel
                    </button>
                    <button type="button" @click="modalTambah = true"
                            class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                        + Tambah Kader
                    </button>
                </div>
            @endif
        </div>

        {{-- Laporan Hasil Impor Excel --}}
        @if(session('hasil_impor'))
            @php($hasil = session('hasil_impor'))
            <div class="mb-5 bg-white rounded-lg border border-hmi-200 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-base text-hmi-900">Laporan Hasil Impor Excel</h2>
                    <span class="text-xs text-ink-500">Catat kata sandi sementara sebelum menutup halaman</span>
                </div>

                @if(count($hasil['berhasil']) > 0)
                    <div>
                        <div class="text-xs font-bold uppercase text-hmi-700 mb-2">Berhasil Diimpor ({{ count($hasil['berhasil']) }} kader)</div>
                        <div class="overflow-x-auto border border-line-200 rounded-md">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-canvas text-ink-600 border-b border-line-200">
                                    <tr>
                                        <th class="px-3 py-2">Baris</th>
                                        <th class="px-3 py-2">Nama</th>
                                        <th class="px-3 py-2">NIM</th>
                                        <th class="px-3 py-2">Username</th>
                                        <th class="px-3 py-2">Sandi Sementara</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line-200">
                                    @foreach($hasil['berhasil'] as $b)
                                        <tr>
                                            <td class="px-3 py-2 font-mono">{{ $b['baris'] }}</td>
                                            <td class="px-3 py-2 font-semibold">{{ $b['nama'] }}</td>
                                            <td class="px-3 py-2 font-mono">{{ $b['nim'] }}</td>
                                            <td class="px-3 py-2 font-mono font-bold text-hmi-800">{{ $b['username'] }}</td>
                                            <td class="px-3 py-2 font-mono font-bold text-gold-700">{{ $b['sandi'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if(count($hasil['gagal']) > 0)
                    <div>
                        <div class="text-xs font-bold uppercase text-danger-600 mb-2">Baris Dilewati ({{ count($hasil['gagal']) }} baris)</div>
                        <div class="rounded-md border border-danger-200 bg-danger-50 divide-y divide-danger-200 text-xs">
                            @foreach($hasil['gagal'] as $g)
                                <div class="px-3.5 py-2.5">
                                    <span class="font-bold text-danger-700">Baris {{ $g['baris'] }}</span>
                                    @if($g['nama'] || $g['nim'])
                                        <span class="text-ink-700">({{ $g['nama'] ?: '-' }} / {{ $g['nim'] ?: '-' }})</span>
                                    @endif
                                    : {{ implode('; ', $g['errors']) }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Filter --}}
        <form method="GET" action="{{ route('kader.index') }}" class="bg-white rounded-lg border border-line-200 p-4 mb-5 grid sm:grid-cols-12 gap-3 items-center">
            <div class="{{ $peran !== 'komisariat' ? 'sm:col-span-4' : 'sm:col-span-6' }}">
                <input type="text" name="q" value="{{ $q }}"
                       placeholder="{{ $bolehLihatNim ? 'Cari nama, NIM, kampus, atau jurusan...' : 'Cari nama, kampus, atau jurusan...' }}"
                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
            </div>
            @if($peran !== 'komisariat')
                <div class="sm:col-span-3">
                    <select name="komisariat_id" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        <option value="">Semua Komisariat</option>
                        @foreach($komisariatList as $kom)
                            <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="sm:col-span-2">
                <select name="jenjang" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    <option value="">Semua Jenjang</option>
                    @foreach($jenjangList as $j)
                        <option value="{{ $j }}" @selected($jenjang === $j)>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-1">
                <select name="jk" class="w-full rounded-md border border-line-300 px-2.5 py-2 text-sm">
                    <option value="">L/P</option>
                    <option value="L" @selected($jk === 'L')>L</option>
                    <option value="P" @selected($jk === 'P')>P</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Cari</button>
                @if($q !== '' || ($peran !== 'komisariat' && $komisariatId > 0) || $jenjang !== '' || $jk !== '')
                    <a href="{{ route('kader.index') }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold text-ink-600 flex items-center">Reset</a>
                @endif
            </div>
        </form>

        {{-- Tabel Kader --}}
        <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Kader</th>
                            @if($bolehLihatNim)
                                <th class="px-4 py-3 font-semibold">NIM</th>
                            @endif
                            <th class="px-4 py-3 font-semibold">Komisariat &amp; Kampus</th>
                            <th class="px-4 py-3 font-semibold">Jenjang</th>
                            <th class="px-4 py-3 font-semibold text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($kaderList as $k)
                            <tr class="hover:bg-canvas/70">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if($k->foto_berkas_id)
                                            <img src="{{ route('berkas.foto', $k) }}" alt="{{ $k->nama }}"
                                                 class="w-9 h-9 rounded-md object-cover border border-line-200 shrink-0">
                                        @else
                                            <div class="w-9 h-9 rounded-md bg-hmi-100 border border-hmi-200 text-hmi-800 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $k->inisial() }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('kader.show', $k) }}" class="font-semibold text-ink-950 hover:text-hmi-700">
                                                {{ $k->nama }}
                                            </a>
                                            <div class="text-xs text-ink-500">
                                                {{ $k->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}
                                                @if($k->is_instruktur && $k->instruktur_aktif)
                                                    <span class="ml-1 px-1.5 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-semibold">Instruktur</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                @if($bolehLihatNim)
                                    <td class="px-4 py-3 font-mono text-xs text-ink-700">{{ $k->nim ?? '-' }}</td>
                                @endif
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-xs text-hmi-800">{{ $k->komisariat?->namaSingkat() ?? '-' }}</div>
                                    <div class="text-xs text-ink-500 truncate max-w-xs">{{ $k->jurusan }} &middot; {{ $k->kampus }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($k->jenjangUnik() as $j)
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold border
                                                {{ $j === 'SC' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-hmi-50 border-hmi-200 text-hmi-800' }}">
                                                {{ $j }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-ink-500">Belum ada</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('kader.show', $k) }}"
                                       class="px-3 py-1.5 rounded border border-line-300 hover:bg-hmi-700 hover:text-white hover:border-hmi-700 text-xs font-semibold transition">
                                        Buka
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bolehLihatNim ? 5 : 4 }}" class="px-4 py-8 text-center text-ink-500">
                                    Tidak ada data kader yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($kaderList->hasPages())
                <div class="px-4 py-3 border-t border-line-200">{{ $kaderList->links() }}</div>
            @endif
        </div>

        {{-- MODAL KHUSUS ADMIN PA --}}
        @if($bolehKelola)
            {{-- Modal Tambah Kader --}}
            <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
                <div @click.outside="modalTambah = false" class="bg-white rounded-lg border border-line-200 max-w-2xl w-full p-6 shadow-xl my-8">
                    <h2 class="text-lg font-bold text-ink-950">Tambah Kader Baru</h2>
                    <p class="text-xs text-ink-500 mt-0.5">Akun login kader akan dibuat otomatis dan notifikasi dikirim ke Super Admin.</p>

                    <form method="POST" action="{{ route('kader.store') }}" enctype="multipart/form-data" class="mt-4 grid sm:grid-cols-2 gap-3.5">
                        @csrf
                        <input type="hidden" name="_form" value="tambah_kader">
                        @if(old('_form') === 'tambah_kader' && $errors->any())
                            <div class="sm:col-span-2 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3 py-2 text-xs space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <div>- {{ $err }}</div>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Lengkap *</label>
                            <input name="nama" type="text" required value="{{ old('nama') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">NIM *</label>
                            <input name="nim" type="text" required value="{{ old('nim') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Kelamin *</label>
                            <select name="jenis_kelamin" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Komisariat *</label>
                            <select name="komisariat_id" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                @foreach($komisariatList as $kom)
                                    <option value="{{ $kom->id }}" @selected((int) old('komisariat_id') === (int) $kom->id)>{{ $kom->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kampus *</label>
                            <input name="kampus" type="text" required value="{{ old('kampus') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Fakultas *</label>
                            <input name="fakultas" type="text" required value="{{ old('fakultas') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jurusan / Prodi *</label>
                            <input name="jurusan" type="text" required value="{{ old('jurusan') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Angkatan</label>
                            <input name="angkatan" type="number" min="1990" max="{{ date('Y') + 1 }}" value="{{ old('angkatan') }}" placeholder="2024" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">No. HP / WhatsApp</label>
                            <input name="hp" type="text" value="{{ old('hp') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Email</label>
                            <input name="email" type="email" value="{{ old('email') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Alamat Domisili *</label>
                            <textarea name="alamat" rows="2" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('alamat') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Foto Profil (Opsional, JPG/PNG/WEBP maks. 5 MB)</label>
                            <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-ink-600">
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Kader</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Impor Excel --}}
            <div x-show="modalImpor" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
                <div @click.outside="modalImpor = false" class="bg-white rounded-lg border border-line-200 max-w-md w-full p-6 shadow-xl">
                    <h2 class="text-lg font-bold text-ink-950">Impor Data Kader (.xlsx)</h2>
                    <p class="text-xs text-ink-600 mt-1">
                        Gunakan format resmi agar kolom terdeteksi otomatis. Baris yang bermasalah (NIM ganda / komisariat salah) akan dilewati dan dilaporkan rinciannya.
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('kader.template') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-hmi-700 hover:underline">
                            Unduh Format Template Excel (.xlsx) &darr;
                        </a>
                    </div>
                    <form method="POST" action="{{ route('kader.impor') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="_form" value="impor_kader">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Pilih File Excel (.xlsx, maks. 5 MB)</label>
                            <input name="file_excel" type="file" accept=".xlsx,.xls" required
                                   class="w-full rounded-md border border-line-300 p-2 text-xs">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="modalImpor = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Proses Impor</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Ekspor Excel --}}
            <div x-show="modalEkspor" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
                <div @click.outside="modalEkspor = false" class="bg-white rounded-lg border border-line-200 max-w-md w-full p-6 shadow-xl">
                    <h2 class="text-lg font-bold text-ink-950">Ekspor Data Kader (.xlsx)</h2>
                    <p class="text-xs text-ink-600 mt-1">Pilih satu atau lebih komisariat untuk diekspor (tiap komisariat dibuatkan sheet tersendiri).</p>
                    <form method="POST" action="{{ route('kader.ekspor') }}" class="mt-4 space-y-3">
                        @csrf
                        <div class="space-y-2 max-h-60 overflow-y-auto border border-line-200 rounded-md p-3">
                            @foreach($komisariatList as $kom)
                                <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                                    <input type="checkbox" name="komisariat_ids[]" value="{{ $kom->id }}" checked class="rounded text-hmi-700">
                                    <span>{{ $kom->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalEkspor = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Unduh Excel</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
