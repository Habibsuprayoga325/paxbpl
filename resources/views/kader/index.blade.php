@extends('layouts.app')

@section('judul', 'Data Kader')

@section('konten')
    @php
        $adaSaring = ($peran !== 'komisariat' && $komisariatId > 0) || $jenjang !== '' || $jk !== '';
        $keteranganHalaman = $bolehKelola
            ? 'Biodata (termasuk NIK), sertifikat, serta impor dan ekspor Excel/CSV untuk semua komisariat.'
            : ($peran === 'komisariat'
                ? ($bolehTambahImpor
                    ? 'Kader '.auth()->user()->komisariat?->nama.'. Akses sementara Tambah & Impor Kader sedang dibuka oleh Super Admin; Ekspor CSV selalu aktif.'
                    : 'Kader '.auth()->user()->komisariat?->nama.'. Akses Tambah & Impor sementara dikunci Super Admin; Anda tetap dapat mengekspor CSV.')
                : 'Seluruh kader HMI Cabang (P) Kabupaten Bekasi. Hanya bisa dilihat.');
    @endphp
    <div x-data="{
        modalTambah: {{ old('_form') === 'tambah_kader' && $errors->any() ? 'true' : 'false' }},
        modalImpor: {{ old('_form') === 'impor_kader' && $errors->any() ? 'true' : 'false' }},
        modalEkspor: false,
        sedangEkspor: false,
        sedangEksporCsv: false,
        sedangImpor: false,
        async unduhBerkas(url, formEl, mode) {
            if (mode === 'csv' ? this.sedangEksporCsv : this.sedangEkspor) return;
            if (mode === 'csv') this.sedangEksporCsv = true; else this.sedangEkspor = true;
            try {
                const body = formEl ? new FormData(formEl) : (() => {
                    const fd = new FormData();
                    fd.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
                    return fd;
                })();
                const res = await fetch(url, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    throw new Error('Gagal mengekspor data kader (HTTP ' + res.status + ').');
                }
                const blob = await res.blob();
                const disp = res.headers.get('Content-Disposition') || '';
                const m = disp.match(/filename\*?=(?:UTF-8''|\x22)?([^\x22;\r\n]+)/i);
                const namaFile = m ? decodeURIComponent(m[1].replace(/\x22$/g, '')) : (mode === 'csv' ? 'Data_Kader.csv' : 'Data_Kader.xlsx');
                const objUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = objUrl;
                a.download = namaFile;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(objUrl), 4000);
                if (mode !== 'csv') this.modalEkspor = false;
            } catch (err) {
                if (window.tampilPesan) {
                    window.tampilPesan({ judul: 'Ekspor Gagal', pesan: err?.message || 'Tidak dapat mengunduh file data kader. Coba lagi.', tombol: 'Mengerti' });
                }
            } finally {
                if (mode === 'csv') this.sedangEksporCsv = false; else this.sedangEkspor = false;
            }
        }
    }">
        <x-ui.kepala-halaman judul="Data Kader" gambar="toga" :keterangan="$keteranganHalaman">
            @if($bolehTambahImpor || $bolehEkspor)
                <x-slot:aksi>
                    @if($bolehTambahImpor)
                        <x-ui.tombol ikon="tambah" class="max-sm:w-full sm:order-4" @click="modalTambah = true">Tambah kader</x-ui.tombol>
                        <x-ui.tombol varian="sekunder" class="max-sm:flex-1" @click="modalImpor = true">Impor Excel</x-ui.tombol>
                    @endif
                    @if($bolehEkspor)
                        @if($peran === 'komisariat')
                            @if($bolehTambahImpor)
                                <x-ui.tombol varian="sekunder" class="max-sm:flex-1" ::disabled="sedangEkspor" @click="unduhBerkas('{{ route('kader.ekspor') }}', null, 'xlsx')">
                                    <span x-show="!sedangEkspor">Ekspor Excel</span>
                                    <span x-show="sedangEkspor" x-cloak>Menyiapkan…</span>
                                </x-ui.tombol>
                            @endif
                            <x-ui.tombol varian="sekunder" class="max-sm:flex-1" ::disabled="sedangEksporCsv" @click="unduhBerkas('{{ route('kader.ekspor-csv') }}', null, 'csv')">
                                <span x-show="!sedangEksporCsv">Ekspor CSV</span>
                                <span x-show="sedangEksporCsv" x-cloak>Menyiapkan…</span>
                            </x-ui.tombol>
                        @else
                            <x-ui.tombol varian="sekunder" class="max-sm:flex-1" @click="modalEkspor = true">Ekspor Excel</x-ui.tombol>
                            <x-ui.tombol varian="sekunder" class="max-sm:flex-1" ::disabled="sedangEksporCsv" @click="unduhBerkas('{{ route('kader.ekspor-csv') }}', null, 'csv')">
                                <span x-show="!sedangEksporCsv">Ekspor CSV</span>
                                <span x-show="sedangEksporCsv" x-cloak>Menyiapkan…</span>
                            </x-ui.tombol>
                        @endif
                    @endif
                </x-slot:aksi>
            @endif
        </x-ui.kepala-halaman>

        {{-- Laporan Hasil Impor Excel --}}
        @if(session('hasil_impor'))
            @php($hasil = session('hasil_impor'))
            <x-ui.kartu judul="Laporan hasil impor Excel" class="mb-5">
                @if(count($hasil['berhasil']) > 0)
                    <x-ui.pemberitahuan nada="menunggu" class="mb-4">Catat kata sandi sementara di bawah ini sebelum meninggalkan halaman. Kata sandi hanya ditampilkan sekali.</x-ui.pemberitahuan>
                    <h3 class="mb-2 text-sm font-semibold text-ink-950">{{ count($hasil['berhasil']) }} kader berhasil diimpor</h3>
                    <x-ui.tabel :kolom="['Nama', 'NIM', 'Username', 'Sandi sementara', 'Baris']" keterangan="Kader yang berhasil diimpor">
                        @foreach($hasil['berhasil'] as $b)
                            <tr>
                                <td class="font-semibold">{{ $b['nama'] }}</td>
                                <td data-label="NIM">{{ $b['nim'] }}</td>
                                <td data-label="Username"><span class="font-mono font-semibold">{{ $b['username'] }}</span></td>
                                <td data-label="Sandi sementara"><span class="font-mono font-semibold text-peach-700">{{ $b['sandi'] }}</span></td>
                                <td data-label="Baris">{{ $b['baris'] }}</td>
                            </tr>
                        @endforeach
                    </x-ui.tabel>
                @endif

                @if(count($hasil['gagal']) > 0)
                    <h3 class="mb-2 mt-5 text-sm font-semibold text-danger-700">{{ count($hasil['gagal']) }} baris dilewati</h3>
                    <ul class="fg-list text-sm">
                        @foreach($hasil['gagal'] as $g)
                            <li>
                                <div class="font-semibold text-ink-950">Baris {{ $g['baris'] }}@if($g['nama'] || $g['nim'])<span class="font-normal text-ink-700"> &middot; {{ $g['nama'] ?: '-' }} / {{ $g['nim'] ?: '-' }}</span>@endif</div>
                                <div class="mt-0.5 text-danger-700">{{ implode('; ', $g['errors']) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.kartu>
        @endif

        <section class="fg-card" aria-label="Daftar kader">
            {{-- Pencarian dan saringan --}}
            <form method="GET" action="{{ route('kader.index') }}" role="search" class="p-4 sm:p-5" x-data="{ saring: {{ $adaSaring ? 'true' : 'false' }} }">
                <div class="flex gap-2">
                    <div class="relative min-w-0 flex-1">
                        <label for="cari-kader" class="sr-only">Cari kader</label>
                        <x-ui.ikon nama="cari" class="pointer-events-none absolute left-3.5 top-1/2 w-4 h-4 -translate-y-1/2 text-ink-500" />
                        <input id="cari-kader" type="search" name="q" value="{{ $q }}" class="fg-input pl-10!"
                               placeholder="{{ $bolehLihatNim ? 'Nama, NIK, NIM, kampus, atau jurusan' : 'Nama, NIK, kampus, atau jurusan' }}">
                    </div>
                    <x-ui.tombol type="submit" class="shrink-0">Cari</x-ui.tombol>
                </div>
                <button type="button" class="mt-1 flex min-h-11 cursor-pointer items-center gap-1.5 text-[13px] font-semibold text-hmi-700 md:hidden" @click="saring = !saring" x-bind:aria-expanded="saring" aria-controls="saringan-kader">
                    <span x-text="saring ? 'Sembunyikan saringan' : 'Saring hasil'">Saring hasil</span>
                </button>
                <div id="saringan-kader" class="grid gap-3 md:mt-3 md:grid-cols-3" x-bind:class="saring || 'max-md:hidden'">
                    @if($peran !== 'komisariat')
                        <div>
                            <label for="saring-komisariat" class="fg-label">Komisariat</label>
                            <select id="saring-komisariat" name="komisariat_id" class="fg-input">
                                <option value="">Semua komisariat</option>
                                @foreach($komisariatList as $kom)
                                    <option value="{{ $kom->id }}" @selected((int) $komisariatId === (int) $kom->id)>{{ $kom->namaSingkat() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="saring-jenjang" class="fg-label">Jenjang</label>
                        <select id="saring-jenjang" name="jenjang" class="fg-input">
                            <option value="">Semua jenjang</option>
                            @foreach($jenjangList as $j)
                                <option value="{{ $j }}" @selected($jenjang === $j)>{{ $j }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="saring-jk" class="fg-label">Jenis kelamin</label>
                        <select id="saring-jk" name="jk" class="fg-input">
                            <option value="">Semua</option>
                            <option value="L" @selected($jk === 'L')>Laki-laki</option>
                            <option value="P" @selected($jk === 'P')>Perempuan</option>
                        </select>
                    </div>
                </div>
            </form>

            <div class="flex items-center justify-between gap-3 border-t border-line-200 px-4 py-3 text-[13px] text-ink-600 sm:px-5">
                <span aria-live="polite"><strong class="font-semibold tabular-nums text-ink-950">{{ $kaderList->total() }}</strong> kader{{ $q !== '' || $adaSaring ? ' cocok' : '' }}</span>
                @if($q !== '' || $adaSaring)
                    <a href="{{ route('kader.index') }}" class="fg-link py-2.5">Hapus pencarian</a>
                @endif
            </div>

            @if($kaderList->isEmpty())
                <x-ui.kosong judul="Tidak ada kader yang cocok" gambar="kaca-pembesar" class="border-t border-line-200">Coba kata kunci lain atau hapus pencarian.</x-ui.kosong>
            @else
                {{-- HP: daftar yang seluruh barisnya bisa diketuk --}}
                <ul class="divide-y divide-line-200 border-t border-line-200 md:hidden">
                    @foreach($kaderList as $k)
                        <li>
                            <a href="{{ route('kader.show', $k) }}" class="flex items-start gap-3 px-4 py-3.5 active:bg-canvas">
                                @include('kader.partials.foto', ['ukuran' => 'w-11! h-11!'])
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold leading-snug text-ink-950">{{ $k->nama }}</span>
                                    <span class="mt-0.5 block text-[13px] text-ink-600">
                                        {{ $k->komisariat?->namaSingkat() ?? '-' }}
                                        &middot; NIK: <span class="tabular-nums">{{ $k->nik ?: '-' }}</span>
                                        @if($bolehLihatNim) &middot; NIM: <span class="tabular-nums">{{ $k->nim ?? '-' }}</span>@endif
                                    </span>
                                    <span class="mt-2 flex flex-wrap gap-1.5">@include('kader.partials.jenjang')</span>
                                </span>
                                <x-ui.ikon nama="bawah" class="mt-1 w-4 h-4 -rotate-90 text-ink-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Layar lebar: tabel --}}
                <div class="px-5 pb-2 max-md:hidden">
                    <x-ui.tabel :kolom="$bolehLihatNim ? ['Kader', 'NIK', 'NIM', 'Komisariat dan kampus', 'Jenjang', ''] : ['Kader', 'NIK', 'Komisariat dan kampus', 'Jenjang', '']" keterangan="Daftar kader" :bertumpuk="false">
                        @foreach($kaderList as $k)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        @include('kader.partials.foto', ['ukuran' => ''])
                                        <div class="min-w-0">
                                            <a href="{{ route('kader.show', $k) }}" class="font-semibold text-ink-950 hover:text-hmi-700 hover:underline">{{ $k->nama }}</a>
                                            <div class="text-[13px] text-ink-600">{{ $k->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="tabular-nums text-[13px] text-ink-800">{{ $k->nik ?: '-' }}</td>
                                @if($bolehLihatNim)
                                    <td class="tabular-nums">{{ $k->nim ?? '-' }}</td>
                                @endif
                                <td>
                                    <div class="font-medium text-ink-950">{{ $k->komisariat?->namaSingkat() ?? '-' }}</div>
                                    <div class="text-[13px] text-ink-600">{{ $k->jurusan }} &middot; {{ $k->kampus }}</div>
                                </td>
                                <td><div class="flex flex-wrap gap-1.5">@include('kader.partials.jenjang')</div></td>
                                <td class="text-right"><x-ui.tombol varian="sekunder" kecil :href="route('kader.show', $k)" aria-label="Buka data {{ $k->nama }}">Buka</x-ui.tombol></td>
                            </tr>
                        @endforeach
                    </x-ui.tabel>
                </div>
            @endif

            @if($kaderList->hasPages())
                <div class="border-t border-line-200 px-4 py-3 sm:px-5">{{ $kaderList->links('kader.partials.halaman') }}</div>
            @endif
        </section>

        {{-- DIALOG TAMBAH & IMPOR (ADMIN PA & KOMISARIAT SAAT DIAKTIFKAN SUPER ADMIN) --}}
        @if($bolehTambahImpor)
            <x-padat.modal tampil="modalTambah" tutup="modalTambah = false" judul="Tambah kader" keterangan="Akun login dibuat otomatis dan Super Admin mendapat notifikasi." class="sm:max-w-2xl">
                <form id="form-tambah-kader" method="POST" action="{{ route('kader.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_form" value="tambah_kader">
                    @if(old('_form') === 'tambah_kader' && $errors->any())
                        <x-ui.pemberitahuan nada="bahaya" class="mb-4">
                            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                        </x-ui.pemberitahuan>
                    @endif
                    @include('kader.partials.formulir', ['kader' => null, 'pakaiOld' => old('_form') === 'tambah_kader', 'peran' => $peran])
                </form>
                <x-slot:kaki>
                    <x-ui.tombol varian="sekunder" @click="modalTambah = false">Batal</x-ui.tombol>
                    <x-ui.tombol type="submit" form="form-tambah-kader">Simpan kader</x-ui.tombol>
                </x-slot:kaki>
            </x-padat.modal>

            <x-padat.modal tampil="modalImpor" tutup="modalImpor = false" judul="Impor data kader" class="sm:max-w-md">
                <form id="form-impor-kader" method="POST" action="{{ route('kader.impor') }}" enctype="multipart/form-data" class="space-y-4" @submit="sedangImpor = true">
                    @csrf
                    <input type="hidden" name="_form" value="impor_kader">
                    @if(old('_form') === 'impor_kader' && $errors->any())
                        <x-ui.pemberitahuan nada="bahaya">
                            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
                        </x-ui.pemberitahuan>
                    @endif
                    <div class="fg-tile p-3.5 text-sm leading-relaxed text-ink-700">
                        Isi data pada format resmi (sudah termasuk kolom <strong>NIK</strong>) supaya kolomnya terbaca. Data ganda (NIK, NIM, email, atau nama di komisariat yang sama) otomatis dilewati agar tidak terjadi duplikasi.
                        @if($peran === 'komisariat')
                            <span class="block mt-1 text-xs text-hmi-800 font-medium">Seluruh baris yang diimpor otomatis tercatat di {{ auth()->user()->komisariat?->nama }}.</span>
                        @endif
                        <x-ui.tombol varian="sekunder" kecil ikon="dokumen" class="mt-3 max-sm:min-h-11" :href="route('kader.template')">Unduh format Excel</x-ui.tombol>
                    </div>
                    <x-padat.kolom label="File Excel" name="file_excel" jenis="file" accept=".xlsx,.xls" petunjuk="Maksimal 5 MB." wajib />
                </form>
                <x-slot:kaki>
                    <x-ui.tombol varian="sekunder" @click="modalImpor = false" ::disabled="sedangImpor">Batal</x-ui.tombol>
                    <x-ui.tombol type="submit" form="form-impor-kader" ::disabled="sedangImpor">
                        <span x-show="!sedangImpor">Proses impor</span>
                        <span x-show="sedangImpor" x-cloak class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                            Memproses impor…
                        </span>
                    </x-ui.tombol>
                </x-slot:kaki>
            </x-padat.modal>
        @endif

        {{-- DIALOG EKSPOR EXCEL MULTI-KOMISARIAT (ADMIN PA) --}}
        @if($bolehKelola)
            <x-padat.modal tampil="modalEkspor" tutup="if (!sedangEkspor) modalEkspor = false" judul="Ekspor data kader" keterangan="Setiap komisariat menjadi satu sheet Excel." class="sm:max-w-md">
                <form id="form-ekspor-kader" method="POST" action="{{ route('kader.ekspor') }}" @submit.prevent="unduhBerkas($event.target.action, $event.target, 'xlsx')">
                    @csrf
                    <fieldset>
                        <legend class="fg-label">Komisariat</legend>
                        <div class="divide-y divide-line-200 rounded-xl border border-line-300">
                            @foreach($komisariatList as $kom)
                                <label class="flex min-h-11 cursor-pointer items-center gap-3 px-3.5 py-2 text-sm hover:bg-canvas">
                                    <input type="checkbox" name="komisariat_ids[]" value="{{ $kom->id }}" checked class="h-4 w-4 shrink-0 accent-hmi-700">
                                    <span>{{ $kom->nama }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </form>
                <x-slot:kaki>
                    <x-ui.tombol varian="sekunder" @click="if (!sedangEkspor) modalEkspor = false" ::disabled="sedangEkspor">Batal</x-ui.tombol>
                    <x-ui.tombol type="submit" form="form-ekspor-kader" ::disabled="sedangEkspor">
                        <span x-show="!sedangEkspor">Unduh Excel</span>
                        <span x-show="sedangEkspor" x-cloak class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                            Menyiapkan Excel…
                        </span>
                    </x-ui.tombol>
                </x-slot:kaki>
            </x-padat.modal>
        @endif
    </div>
@endsection
