{{-- Satu agenda pada tampilan Daftar / Riwayat. Variabel: $a, $peran --}}
@php
    $user = auth()->user();
    $penerimaSaya = $peran === 'komisariat'
        ? $a->penerima->firstWhere('penerima_key', 'kom:'.$user->komisariat_id)
        : $a->penerima->firstWhere('kader_id', $user->kader_id);
    $adalahPembuat = (int) $a->pembuat_id === (int) $user->id;
    $adalahPemateri = $a->pemateri_kader_id && $user->kader_id && (int) $a->pemateri_kader_id === (int) $user->kader_id;
    $adalahPemateriAktif = $peran === 'instruktur' && $adalahPemateri;
    $bolehNotulensi = $a->status === 'terbit' && ($adalahPembuat || $adalahPemateriAktif);
    $bolehLihatRekap = $adalahPembuat || $adalahPemateriAktif || in_array($peran, ['admin_pa', 'admin_bpl'], true);
    $bolehEksporRekap = $adalahPembuat
        || $adalahPemateriAktif
        || ($peran === 'admin_pa' && ($a->jenis !== 'rapat_harian' || $a->pembuat_role === 'admin_pa'))
        || ($peran === 'admin_bpl' && ($a->jenis !== 'rapat_harian' || $a->pembuat_role === 'admin_bpl'));
    $rekap = $a->ringkasanKehadiran();
    $bolehKonfirmasiSaya = in_array($peran, ['kader', 'komisariat'], true)
        && $a->status === 'terbit'
        && $a->minta_konfirmasi
        && $penerimaSaya
        && ! $adalahPembuat
        && ! $adalahPemateri;
    $bolehUbah = $adalahPembuat && in_array($a->status, ['terbit', 'menunggu_bpl', 'revisi'], true);
    $bolehWorkspace = in_array($peran, ['admin_pa', 'admin_bpl'], true)
        && ($a->jenis !== 'rapat_harian' || $a->pembuat_role === $peran)
        && ($a->beritaAcara || $a->status === \App\Models\Agenda::STATUS_SELESAI);
    $bolehLampiranWs = in_array($a->status, ['terbit', 'menunggu_bpl', 'revisi'], true) && (
        $adalahPembuat
        || $adalahPemateriAktif
        || ($peran === 'admin_pa' && ($a->jenis !== 'rapat_harian' || $a->pembuat_role === 'admin_pa'))
        || ($peran === 'admin_bpl' && ($a->jenis !== 'rapat_harian' || $a->pembuat_role === 'admin_bpl'))
    );
    $bolehAbsensi = $rekap['sasaran'] > 0 && $bolehLihatRekap && $a->adalahFollowUpAtauUpgrading() && $a->status === 'terbit' && ($peran === 'instruktur' || ! $a->pemateri_kader_id);
    $nadaStatus = ['menunggu_bpl' => 'menunggu', 'revisi' => 'bahaya', 'ditolak' => 'bahaya', 'dibatalkan' => 'bahaya', 'selesai' => 'berhasil'][$a->status] ?? 'netral';
    $tombolKecil = 'max-sm:min-h-11';

    // Isi awal dialog Notulensi dan Ubah
    $dataNotulensi = \Illuminate\Support\Js::from([
        'id' => $a->id,
        'judul' => $a->judul,
        'jenis' => $a->jenis,
        'ringkasan' => $a->notulensi['ringkasan'] ?? '',
        'poin_penting' => $a->notulensi['poin_penting'] ?? '',
        'tindak_lanjut' => $a->notulensi['tindak_lanjut'] ?? '',
        'pimpinan' => $a->notulensi['pimpinan'] ?? '',
        'notulis' => $a->notulensi['notulis'] ?? '',
        'hadir_lainnya' => $a->notulensi['hadir_lainnya'] ?? '',
    ]);
    $dataUbah = \Illuminate\Support\Js::from([
        'id' => $a->id,
        'judul' => $a->judul,
        'tanggal' => $a->tanggal?->format('Y-m-d') ?? '',
        'jam_mulai' => $a->jam_mulai,
        'jam_selesai' => $a->jam_selesai,
        'tempat' => $a->tempat,
        'deskripsi' => $a->deskripsi ?? '',
    ]);
@endphp
<article class="fg-card p-4 sm:p-5">
    <div class="flex gap-3.5 sm:gap-5">
        {{-- Blok tanggal --}}
        <div class="fg-tile flex h-fit w-14 shrink-0 flex-col items-center px-1 py-2 text-center sm:w-16" aria-hidden="true">
            <span class="text-xs font-medium text-ink-600">{{ $a->tanggal?->translatedFormat('D') }}</span>
            <span class="text-xl font-semibold leading-tight tabular-nums text-ink-950 sm:text-2xl">{{ $a->tanggal?->format('d') }}</span>
            <span class="text-xs font-medium text-ink-600">{{ $a->tanggal?->translatedFormat('M') }}</span>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
                <x-ui.status>{{ $a->labelJenis() }}</x-ui.status>
                @if($a->status !== 'terbit')
                    <x-ui.status :nada="$nadaStatus">{{ $a->labelStatus() }}</x-ui.status>
                @endif
                @if($a->absensi_disahkan_at)
                    <x-ui.status nada="berhasil">Absensi disahkan</x-ui.status>
                @endif
            </div>
            <h2 class="mt-2 text-base font-semibold leading-snug text-ink-950">{{ $a->judul }}</h2>
            <p class="mt-1 text-[13px] leading-relaxed text-ink-700">
                <span class="tabular-nums"><span class="sr-only">{{ $a->tanggal?->format('d/m/Y') }}, </span>{{ $a->jam_mulai }}–{{ $a->jam_selesai }} WIB</span> &middot; <span class="break-words">{{ $a->tempat }}</span>
                @if($a->namaPenyelenggara() !== '-')
                    <br>Penyelenggara: <span class="font-medium text-ink-900">{{ $a->namaPenyelenggara() }}</span>
                @endif
                @if($a->namaPemateri() !== '-')
                    <br>Pemateri: {{ $a->namaPemateri() }}
                @endif
            </p>
        </div>
    </div>

    @if($a->deskripsi)
        <p class="mt-3 text-sm leading-relaxed text-ink-700">{{ $a->deskripsi }}</p>
    @endif
    @if($a->catatan_tinjau)
        <x-ui.pemberitahuan :nada="$a->status === 'revisi' || $a->status === 'ditolak' ? 'bahaya' : 'khusus'" class="mt-3">
            <strong class="font-semibold">Catatan BPL:</strong> {{ $a->catatan_tinjau }}
        </x-ui.pemberitahuan>
    @endif

    {{-- Rekap singkat kehadiran untuk pembuat / pemateri / admin --}}
    @if($rekap['sasaran'] > 0 && $bolehLihatRekap)
        <dl class="mt-4 flex flex-wrap gap-x-5 gap-y-1.5 text-[13px] text-ink-700">
            <div class="flex gap-1.5"><dt>Sasaran:</dt><dd class="font-semibold tabular-nums text-ink-950">{{ $rekap['sasaran'] }}</dd></div>
            <div class="flex gap-1.5"><dt>{{ $rekap['final'] ? 'Hadir:' : 'Konfirmasi Hadir:' }}</dt><dd class="font-semibold tabular-nums text-hmi-700">{{ $rekap['hadir'] }}</dd></div>
            <div class="flex gap-1.5"><dt>Tidak Hadir:</dt><dd class="font-semibold tabular-nums text-danger-700">{{ $rekap['tidak_hadir'] }}@if($rekap['final'] && $rekap['tanpa_kabar'] > 0)<span class="font-normal text-ink-600"> (termasuk {{ $rekap['tanpa_kabar'] }} tanpa kabar)</span>@endif</dd></div>
            @unless($rekap['final'])
                <div class="flex gap-1.5"><dt>Belum Konfirmasi:</dt><dd class="font-semibold tabular-nums text-peach-700">{{ $rekap['belum'] }}</dd></div>
            @endunless
        </dl>
    @endif

    {{-- Konfirmasi kehadiran (hanya mode Kader / Komisariat, bukan pembuat/pemateri, hilang permanen jika sudah Hadir) --}}
    @if($bolehKonfirmasiSaya)
        <div class="fg-tile mt-4 p-3.5" x-data="{ formTidak: false }">
            <p class="text-sm leading-relaxed text-ink-800">
                Status konfirmasi Anda:
                @if($penerimaSaya->konfirmasi === 'hadir')
                    <strong class="font-semibold text-hmi-700">Hadir</strong>
                @elseif($penerimaSaya->konfirmasi === 'tidak_hadir')
                    <strong class="font-semibold text-danger-700">Tidak hadir</strong> ({{ $penerimaSaya->alasan }})
                @else
                    <strong class="font-semibold text-peach-700">Belum konfirmasi</strong>{{ $a->adalahFollowUpAtauUpgrading() ? ' (wajib untuk Follow Up/Upgrading)' : '' }}
                @endif
                @if($penerimaSaya->status_verifikasi)
                    <br>Verifikasi lapangan: <strong class="font-semibold text-ink-950">{{ ucfirst(str_replace('_', ' ', $penerimaSaya->status_verifikasi)) }}</strong>
                @endif
            </p>

            @if(! $a->absensi_disahkan_at && ! in_array($penerimaSaya->konfirmasi, ['hadir', 'tidak_hadir'], true))
                <div class="mt-3 grid grid-cols-2 gap-2 sm:flex" x-show="!formTidak">
                    <form method="POST" action="{{ route('agenda.konfirmasi', $a) }}"
                          data-konfirmasi="Apakah kamu yakin akan hadir?"
                          data-konfirmasi-judul="Konfirmasi Kehadiran"
                          data-konfirmasi-tombol="Ya, Hadir"
                          data-konfirmasi-jenis="utama">
                        @csrf
                        <input type="hidden" name="konfirmasi" value="hadir">
                        <x-ui.tombol type="submit" class="w-full">Saya hadir</x-ui.tombol>
                    </form>
                    <x-ui.tombol varian="sekunder" @click="formTidak = true">Tidak hadir</x-ui.tombol>
                </div>
                <form x-show="formTidak" x-cloak method="POST" action="{{ route('agenda.konfirmasi', $a) }}" class="mt-3"
                      data-konfirmasi="Apakah kamu yakin tidak hadir?"
                      data-konfirmasi-judul="Konfirmasi Tidak Hadir"
                      data-konfirmasi-tombol="Ya, Tidak Hadir"
                      data-konfirmasi-jenis="bahaya">
                    @csrf
                    <input type="hidden" name="konfirmasi" value="tidak_hadir">
                    <x-padat.kolom label="Alasan tidak hadir" name="alasan" maxlength="400" wajib />
                    <div class="mt-3 grid grid-cols-2 gap-2 sm:flex">
                        <x-ui.tombol type="submit" varian="bahaya">Kirim alasan</x-ui.tombol>
                        <x-ui.tombol varian="sekunder" @click="formTidak = false">Kembali</x-ui.tombol>
                    </div>
                </form>
            @elseif(in_array($penerimaSaya->konfirmasi, ['hadir', 'tidak_hadir'], true) && ! $a->absensi_disahkan_at)
                <p class="mt-2 text-xs text-ink-600">
                    Konfirmasi kehadiran Anda sudah terkunci. Perubahan status kehadiran hanya dapat dilakukan oleh instruktur atau pengurus pelaksana.
                </p>
            @endif
        </div>
    @endif

    {{-- Kirim ulang jika agenda instruktur berstatus revisi --}}
    @if($adalahPembuat && $a->status === 'revisi')
        @php
            [$revJmH, $revJmM] = array_pad(explode(':', (string) $a->jam_mulai), 2, '00');
            [$revJsH, $revJsM] = array_pad(explode(':', (string) $a->jam_selesai), 2, '00');
        @endphp
        <form method="POST" action="{{ route('agenda.kirim-ulang', $a) }}"
              x-data="{ jmH: @js($revJmH), jmM: @js($revJmM), jsH: @js($revJsH), jsM: @js($revJsM) }"
              class="mt-4 border-t border-line-200 pt-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-padat.kolom label="Tanggal" name="tanggal" jenis="date" :nilai="$a->tanggal?->format('Y-m-d')" wajib />
                <x-padat.jam label="Jam Mulai" name="jam_mulai" jam="jmH" menit="jmM" wajib />
                <x-padat.jam label="Jam Selesai" name="jam_selesai" jam="jsH" menit="jsM" wajib />
                <x-padat.kolom label="Tempat" name="tempat" :nilai="$a->tempat" wajib />
                <x-padat.kolom label="Deskripsi (opsional)" name="deskripsi" jenis="textarea" rows="2" :nilai="$a->deskripsi" pembungkus="sm:col-span-2 lg:col-span-4" />
            </div>
            <div class="mt-4 flex justify-end"><x-ui.tombol type="submit" class="max-sm:w-full">Kirim ulang ke Admin BPL</x-ui.tombol></div>
        </form>
    @endif

    {{-- Tindakan: langkah utama lebih dulu, lalu berkas dan perubahan --}}
    @if($bolehNotulensi || $bolehAbsensi || $a->lampiran || $a->beritaAcara || $bolehWorkspace || $bolehLampiranWs || $bolehEksporRekap || $bolehUbah)
        <div class="mt-4 flex flex-wrap gap-2 border-t border-line-200 pt-4 max-sm:*:grow">
            @if($bolehNotulensi)
                <x-ui.tombol kecil :class="$tombolKecil" @click="bukaNotulensi({{ $dataNotulensi }})">Isi notulensi</x-ui.tombol>
            @endif
            @if($bolehAbsensi)
                <x-ui.tombol kecil :varian="$bolehNotulensi ? 'sekunder' : 'utama'" :class="$tombolKecil" :href="route('absensi.index', ['agenda_id' => $a->id])">Verifikasi absensi</x-ui.tombol>
            @endif
            @if($a->beritaAcara)
                <x-ui.tombol kecil varian="sekunder" ikon="dokumen" :class="$tombolKecil" :href="route('berkas.dokumen', $a->beritaAcara)" data-pdf-preview data-pdf-judul="Berita Acara: {{ $a->judul }}">Berita Acara PDF</x-ui.tombol>
            @endif
            @if($a->lampiran)
                <x-ui.tombol kecil varian="sekunder" ikon="dokumen" :class="$tombolKecil" :href="route('berkas.dokumen', $a->lampiran)" data-pdf-preview data-pdf-judul="Lampiran: {{ $a->judul }}">Lampiran PDF</x-ui.tombol>
            @endif
            @if($bolehLampiranWs)
                <x-ui.tombol kecil varian="sekunder" :class="$tombolKecil" :href="route('workspace.editor', ['jenis' => 'undangan', 'sumber' => 'agenda_lampiran', 'id' => $a->id, 'kembali' => route('agenda.index', [], false)])">{{ $a->lampiran ? 'Edit Lampiran' : 'Lampiran di Workspace' }}</x-ui.tombol>
            @endif
            @if($bolehEksporRekap)
                <x-ui.tombol kecil varian="sekunder" :class="$tombolKecil" :href="route('agenda.ekspor', $a)">Rekap Excel</x-ui.tombol>
            @endif
            @if($bolehWorkspace)
                <x-ui.tombol kecil varian="sekunder" :class="$tombolKecil" :href="route('workspace.editor', ['jenis' => 'berita_acara', 'sumber' => 'agenda', 'id' => $a->id, 'kembali' => route('agenda.index', [], false)])">Buka di Workspace</x-ui.tombol>
            @endif
            @if($bolehUbah)
                <x-ui.tombol kecil varian="sekunder" :class="$tombolKecil" @click="bukaEdit({{ $dataUbah }})">Ubah</x-ui.tombol>
                <form method="POST" action="{{ route('agenda.batalkan', $a) }}" class="flex"
                      data-konfirmasi="Batalkan agenda '{{ $a->judul }}'? Peserta yang diundang akan menerima pemberitahuan pembatalan."
                      data-konfirmasi-judul="Batalkan Agenda"
                      data-konfirmasi-tombol="Ya, Batalkan Agenda"
                      data-konfirmasi-jenis="bahaya">
                    @csrf
                    <x-ui.tombol kecil type="submit" varian="sekunder" class="grow text-danger-700 max-sm:min-h-11">Batalkan</x-ui.tombol>
                </form>
            @endif
        </div>
    @endif
</article>
