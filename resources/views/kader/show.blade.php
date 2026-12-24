@extends('layouts.app')

@section('judul', $kader->nama.' — Detail Kader')

@section('konten')
    @php
        $biodata = array_filter([
            'NIK' => $kader->nik ?: '-',
            'NIM' => $bolehLihatNim ? ($kader->nim ?? '-') : null,
            'Jenis kelamin' => $kader->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
            'Kampus' => $kader->kampus ?? '-',
            'Fakultas' => $kader->fakultas ?? '-',
            'Jurusan' => $kader->jurusan ?? '-',
            'Angkatan' => $kader->angkatan ?? '-',
            'No. HP' => $kader->hp ?? '-',
            'Email' => $kader->email ?? '-',
            'Alamat' => $kader->alamat ?? '-',
            'Username akun' => $kader->akun && $bolehKelola ? $kader->akun->username : null,
        ], fn ($v) => $v !== null);
        $tombolKecil = 'max-sm:min-h-11';
    @endphp
    <div x-data="{ modalEdit: {{ $bolehKelola && $errors->any() ? 'true' : 'false' }}, pdfUrl: null, pdfJudul: '' }">
        <a href="{{ route('kader.index') }}" class="fg-link inline-flex min-h-11 items-center">&larr;&nbsp;Kembali ke Data Kader</a>

        {{-- Identitas dan tindakan --}}
        <header class="fg-card mb-5 mt-1 flex flex-col gap-4 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                @if($kader->foto_berkas_id)
                    <img src="{{ route('berkas.foto', $kader) }}" alt="Foto {{ $kader->nama }}" class="h-18 w-18 shrink-0 rounded-2xl object-cover">
                @else
                    <span class="inline-flex h-18 w-18 shrink-0 items-center justify-center rounded-2xl bg-hmi-100 text-2xl font-semibold text-hmi-800" aria-hidden="true">{{ $kader->inisial() }}</span>
                @endif
                <div class="min-w-0">
                    <h1 class="break-words text-xl font-semibold leading-tight tracking-tight text-ink-950 sm:text-2xl">{{ $kader->nama }}</h1>
                    <p class="mt-1 text-sm text-ink-700">{{ $kader->komisariat?->nama ?? '-' }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <x-ui.status :nada="$kader->status === 'aktif' ? 'berhasil' : 'netral'">{{ ucfirst($kader->status) }}</x-ui.status>
                        @if($kader->is_instruktur)
                            <x-ui.status :nada="$kader->instruktur_aktif ? 'khusus' : 'bahaya'">Instruktur {{ $kader->instruktur_aktif ? 'aktif' : 'nonaktif' }}</x-ui.status>
                        @endif
                    </div>
                </div>
            </div>

            @if($bolehKelola)
                <div class="flex flex-wrap gap-2 lg:justify-end">
                    <x-ui.tombol ikon="tambah" class="max-sm:w-full" :href="route('sertifikat.create', ['kader_id' => $kader->id])">Tambah sertifikat</x-ui.tombol>
                    <x-ui.tombol varian="sekunder" class="max-sm:flex-1" @click="modalEdit = true">Ubah biodata</x-ui.tombol>
                    <form method="POST" action="{{ route('kader.destroy', $kader) }}" class="flex max-sm:flex-1"
                          data-konfirmasi="Hapus kader {{ $kader->nama }} beserta seluruh akun dan PDF sertifikatnya? Tindakan ini tidak bisa dibatalkan."
                          data-konfirmasi-judul="Hapus Data Kader"
                          data-konfirmasi-tombol="Ya, Hapus Kader"
                          data-konfirmasi-jenis="bahaya">
                        @csrf
                        @method('DELETE')
                        <x-ui.tombol type="submit" varian="sekunder" class="grow text-danger-700">Hapus kader</x-ui.tombol>
                    </form>
                </div>
            @endif
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-12">
            {{-- Sertifikat dan penilaian --}}
            <div class="min-w-0 space-y-5 lg:order-2 lg:col-span-8">
                <x-ui.kartu judul="Sertifikat jenjang pelatihan" :keterangan="$sertifikatList->count().' sertifikat, urut dari LK I, LK II, LK III, LKK, SC, lalu LPP.'">
                    @if($sertifikatList->isEmpty())
                        <x-ui.kosong judul="Belum ada sertifikat" gambar="piagam">Sertifikat kader ini akan tampil di sini setelah dicatat.</x-ui.kosong>
                    @else
                        <ul class="fg-list">
                            @foreach($sertifikatList as $s)
                                <li class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-ui.status :nada="$s->jenjang === 'SC' ? 'khusus' : 'berhasil'">{{ $s->labelLengkap() }}</x-ui.status>
                                            <span class="text-sm font-semibold tabular-nums text-ink-700">{{ $s->tahun }}</span>
                                            @if($s->status === 'sk_kelulusan')
                                                <x-ui.status nada="menunggu">SK Kelulusan</x-ui.status>
                                            @endif
                                        </div>
                                        <div class="mt-1.5 text-sm font-semibold leading-snug text-ink-950">{{ $s->pelaksana }}</div>
                                        <div class="mt-0.5 text-[13px] {{ $s->berkas ? 'text-ink-600' : 'text-peach-700' }}">
                                            {{ $s->berkas ? 'PDF terverifikasi, '.$s->berkas->ukuranTerbaca() : 'PDF belum diunggah' }}
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 md:shrink-0 md:justify-end">
                                        @if($s->berkas)
                                            @php
                                                $urlPdf = \Illuminate\Support\Js::from(route('berkas.sertifikat', $s));
                                                $judulPdf = \Illuminate\Support\Js::from($s->labelLengkap().' — '.$kader->nama);
                                            @endphp
                                            <x-ui.tombol varian="sekunder" kecil :class="$tombolKecil" @click="pdfUrl = {{ $urlPdf }}; pdfJudul = {{ $judulPdf }}">Lihat PDF</x-ui.tombol>
                                            <x-ui.tombol varian="sekunder" kecil :class="$tombolKecil" :href="route('berkas.sertifikat', [$s, 'unduh' => 1])">Unduh</x-ui.tombol>
                                        @endif
                                        @if($bolehKelola)
                                            <form method="POST" action="{{ route('sertifikat.destroy', $s) }}"
                                                  data-konfirmasi="Hapus sertifikat {{ $s->labelLengkap() }} beserta file PDF-nya?"
                                                  data-konfirmasi-judul="Hapus Sertifikat"
                                                  data-konfirmasi-tombol="Ya, Hapus Sertifikat"
                                                  data-konfirmasi-jenis="bahaya">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.tombol type="submit" varian="sekunder" kecil class="text-danger-700 max-sm:min-h-11">Hapus</x-ui.tombol>
                                            </form>
                                        @endif
                                    </div>
                                    @if(($bolehUploadSertifikatLk1 ?? false) && $s->jenjang === 'LK I' && $s->status === 'sk_kelulusan')
                                        <form method="POST" action="{{ route('lk1.sertifikat-peserta', $s) }}" enctype="multipart/form-data" class="flex flex-col gap-2 md:w-72">
                                            @csrf
                                            <x-padat.kolom label="Sertifikat LK I resmi (PDF)" name="berkas" jenis="file" accept="application/pdf,.pdf" wajib />
                                            <x-ui.tombol type="submit" kecil :class="$tombolKecil">Unggah Sertifikat LK I</x-ui.tombol>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.kartu>

                {{-- Arsip Penilaian (HANYA untuk Admin PA, Admin BPL, dan Instruktur sesuai Flowchart) --}}
                @if($bolehLihatPenilaian ?? false)
                    <x-ui.kartu judul="Arsip penilaian" keterangan="Nilai LK I dan catatan Follow Up / Upgrading.">
                        @if($kader->penilaianLk1->isEmpty() && $kader->agendaPenerima->isEmpty())
                            <p class="text-sm text-ink-600">Belum ada nilai LK I maupun catatan Follow Up / Upgrading.</p>
                        @endif

                        @foreach($kader->penilaianLk1 as $pen)
                            @php
                                $n = $pen->nilai ?? [];
                                $kl = $pen->kualitatif ?? [];
                            @endphp
                            <div class="{{ $loop->first ? '' : 'mt-5 border-t border-line-200 pt-5' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-sm font-semibold text-ink-950">LK I {{ $pen->pengajuan?->komisariat?->namaSingkat() }}</h3>
                                    <div class="flex items-center gap-2">
                                        <span class="text-lg font-semibold tabular-nums text-ink-950">{{ number_format((float) $pen->total_nilai, 2) }}</span>
                                        <x-ui.status :nada="$pen->lulus ? 'berhasil' : 'bahaya'">{{ $pen->lulus ? 'Lulus' : 'Tidak lulus' }}</x-ui.status>
                                    </div>
                                </div>
                                <dl class="fg-tile mt-3 grid grid-cols-2 gap-x-4 gap-y-3 p-3.5 sm:grid-cols-4">
                                    <div><dt class="text-xs text-ink-600">Afektif (50%)</dt><dd class="font-semibold tabular-nums text-ink-950">{{ number_format((float) ($n['afektif'] ?? 0), 2) }}</dd></div>
                                    <div><dt class="text-xs text-ink-600">Kognitif (20%)</dt><dd class="font-semibold tabular-nums text-ink-950">{{ number_format((float) ($n['kognitif'] ?? round((((float) ($n['tugas'] ?? 0)) + ((float) ($n['tes'] ?? 0)) + ((float) ($n['hafalan'] ?? 0))) / 3, 2)), 2) }}</dd></div>
                                    <div><dt class="text-xs text-ink-600">Psikomotorik (30%)</dt><dd class="font-semibold tabular-nums text-ink-950">{{ number_format((float) ($n['psikomotorik'] ?? 0), 2) }}</dd></div>
                                    <div><dt class="text-xs text-ink-600">Predikat</dt><dd class="font-semibold text-hmi-800">{{ \App\Models\PenilaianLk1::predikat((float) $pen->total_nilai) }}</dd></div>
                                </dl>
                                @if(! empty($kl['rekomendasi']) || ! empty($kl['afektif']))
                                    <p class="mt-3 text-sm leading-relaxed text-ink-700">Catatan: {{ ($kl['rekomendasi'] ?? '') ?: ($kl['afektif'] ?? '-') }}</p>
                                @endif
                            </div>
                        @endforeach

                        @if($kader->agendaPenerima->isNotEmpty())
                            <h3 class="text-sm font-semibold text-ink-950 {{ $kader->penilaianLk1->isNotEmpty() ? 'mt-5 border-t border-line-200 pt-5' : '' }}">Catatan Follow Up / Upgrading</h3>
                            <ul class="fg-list mt-3">
                                @foreach($kader->agendaPenerima as $ap)
                                    <li>
                                        <div class="text-sm font-semibold leading-snug text-ink-950">{{ $ap->agenda?->judul }}</div>
                                        <div class="text-xs tabular-nums text-ink-600">{{ $ap->agenda?->tanggal?->format('d/m/Y') }}</div>
                                        <p class="mt-1 text-sm leading-relaxed text-ink-700">{{ $ap->penilaian_kualitatif }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-ui.kartu>
                @endif
            </div>

            {{-- Biodata --}}
            <div class="min-w-0 space-y-5 lg:order-1 lg:col-span-4">
                <x-ui.kartu judul="Biodata">
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3.5 text-sm lg:grid-cols-1">
                        @foreach($biodata as $lbl => $isiBiodata)
                            <div class="{{ in_array($lbl, ['Kampus', 'Email', 'Alamat'], true) ? 'col-span-2 lg:col-span-1' : '' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-[13px] text-ink-600">{{ $lbl }}</dt>
                                    @if($lbl === 'NIK' && $bolehKelola)
                                        <button type="button"
                                                @click="modalEdit = true; $nextTick(() => document.getElementById('kader-input-nik')?.focus())"
                                                class="text-xs font-semibold text-hmi-700 hover:text-hmi-800 underline cursor-pointer">
                                            {{ $kader->nik ? 'Ubah NIK' : 'Isi NIK' }}
                                        </button>
                                    @endif
                                </div>
                                <dd class="mt-0.5 break-words font-medium text-ink-950 {{ $lbl === 'NIK' ? 'tabular-nums' : '' }}">{{ $isiBiodata }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.kartu>

                @if($kader->is_instruktur && $kader->spesialisasi->isNotEmpty())
                    <x-ui.kartu judul="Spesialisasi materi">
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($kader->spesialisasi as $m)
                                <x-ui.status nada="khusus">{{ $m->nama }}</x-ui.status>
                            @endforeach
                        </div>
                    </x-ui.kartu>
                @endif
            </div>
        </div>

        {{-- Pratinjau PDF --}}
        <x-padat.modal tampil="pdfUrl !== null" tutup="pdfUrl = null" judulX="pdfJudul" class="sm:max-w-4xl">
            {{-- Bingkai dibuat hanya saat dibuka supaya halaman tidak memuat alamat kosong --}}
            <template x-if="pdfUrl">
                <iframe x-bind:src="pdfUrl" class="h-[68dvh] w-full rounded-xl bg-taupe-200" title="Pratinjau sertifikat PDF"></iframe>
            </template>
            <x-slot:kaki>
                <a x-bind:href="pdfUrl + '?unduh=1'" class="fg-btn-primary">Unduh PDF</a>
                <button type="button" @click="pdfUrl = null" class="fg-btn-secondary">Tutup</button>
            </x-slot:kaki>
        </x-padat.modal>

        {{-- Ubah biodata (Admin PA) --}}
        @if($bolehKelola)
            <x-padat.modal tampil="modalEdit" tutup="modalEdit = false" judul="Ubah biodata kader" class="sm:max-w-2xl">
                <form id="form-ubah-kader" method="POST" action="{{ route('kader.update', $kader) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('kader.partials.formulir', ['pakaiOld' => true])
                </form>
                <x-slot:kaki>
                    <x-ui.tombol varian="sekunder" @click="modalEdit = false">Batal</x-ui.tombol>
                    <x-ui.tombol type="submit" form="form-ubah-kader">Simpan perubahan</x-ui.tombol>
                </x-slot:kaki>
            </x-padat.modal>
        @endif
    </div>
@endsection
