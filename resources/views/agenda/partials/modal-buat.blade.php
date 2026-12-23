@php
    $lama = old('_form') === 'buat_agenda';
    [$oldJmH, $oldJmM] = array_pad(explode(':', (string) old('jam_mulai', '14:00')), 2, '00');
    [$oldJsH, $oldJsM] = array_pad(explode(':', (string) old('jam_selesai', '16:30')), 2, '30');
    $bukanRahar = "!(jenisBaru === 'rapat_harian' && '{$peran}' === 'admin_bpl')";
    $kelasPilihan = 'flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-800 sm:min-h-9';
@endphp
<x-padat.modal tampil="modalBuat" tutup="modalBuat = false" judul="Buat agenda kegiatan" class="sm:max-w-2xl"
               :keterangan="$peran === 'instruktur' ? 'Agenda dikirim ke Admin BPL untuk disetujui sebelum tampil di jadwal kegiatan.' : null">
    <form id="form-buat-agenda" method="POST" action="{{ route('agenda.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <input type="hidden" name="_form" value="buat_agenda">
        @if($lama && $errors->any())
            <x-ui.pemberitahuan nada="bahaya">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </x-ui.pemberitahuan>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-padat.kolom label="Jenis kegiatan" name="jenis" jenis="select" x-model="jenisBaru" wajib>
                <option value="follow_up">Follow Up</option>
                <option value="upgrading">Upgrading</option>
                <option value="diskusi">Diskusi</option>
                <option value="kajian">Kajian</option>
                @if($peran === 'admin_pa')
                    <option value="rapat_koordinasi">Rapat Koordinasi</option>
                @elseif($peran === 'admin_bpl')
                    <option value="rapat_harian">Rapat Harian (Format Berita Acara)</option>
                @endif
                <option value="lainnya">Lainnya</option>
            </x-padat.kolom>

            @foreach(['follow_up' => ['Materi Follow Up', $materiFollowUp], 'upgrading' => ['Materi Upgrading', $materiUpgrading]] as $kode => [$labelMateri, $daftarMateri])
                <div x-show="jenisBaru === '{{ $kode }}'" @if($kode !== 'follow_up') x-cloak @endif>
                    <x-padat.kolom :label="$labelMateri" jenis="select" x-bind:name="jenisBaru === '{{ $kode }}' ? 'sub' : ''" x-bind:required="jenisBaru === '{{ $kode }}'">
                        <option value="">Pilih materi</option>
                        @foreach($daftarMateri as $m)
                            <option value="{{ $m->nama }}" @selected(old('sub') === $m->nama)>{{ $m->nama }}</option>
                        @endforeach
                    </x-padat.kolom>
                </div>
            @endforeach

            <div x-show="!['follow_up', 'upgrading'].includes(jenisBaru)" x-cloak>
                <x-padat.kolom label="Judul atau tema kegiatan" name="judul" :nilai="$lama ? old('judul') : ''" x-bind:required="['diskusi', 'kajian', 'lainnya'].includes(jenisBaru)" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3" x-data="{ jmH: @js($oldJmH), jmM: @js($oldJmM), jsH: @js($oldJsH), jsM: @js($oldJsM) }">
            <x-padat.kolom label="Tanggal" name="tanggal" jenis="date" :nilai="old('tanggal', now()->format('Y-m-d'))" wajib />
            <x-padat.jam label="Jam Mulai" name="jam_mulai" jam="jmH" menit="jmM" wajib />
            <x-padat.jam label="Jam Selesai" name="jam_selesai" jam="jsH" menit="jsM" wajib />
        </div>

        <x-padat.kolom label="Tempat atau tautan rapat" name="tempat" :nilai="$lama ? old('tempat') : ''" placeholder="Sekretariat Cabang / Google Meet" wajib />

        {{-- Pemateri (hanya Admin PA & Admin BPL non-Rahar) --}}
        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
            <fieldset x-show="{{ $bukanRahar }}" class="fg-tile p-3.5">
                <legend class="float-left mb-1 w-full text-sm font-medium text-ink-800">Pemateri</legend>
                <div class="clear-both flex flex-col gap-x-5 sm:flex-row sm:flex-wrap">
                    @foreach(['instruktur' => 'Instruktur BPL', 'lain' => 'Pemateri Luar', 'tanpa' => 'Tanpa pemateri'] as $nilaiPemateri => $lbl)
                        <label class="{{ $kelasPilihan }}"><input type="radio" name="pemateri_tipe" value="{{ $nilaiPemateri }}" x-model="pemateriTipe" class="h-4 w-4 accent-hmi-700"> {{ $lbl }}</label>
                    @endforeach
                </div>
                <div x-show="pemateriTipe === 'instruktur'" class="mt-2">
                    <x-padat.kolom label="Nama instruktur" name="pemateri_kader_id" jenis="select">
                        <option value="">Pilih instruktur aktif</option>
                        @foreach($instrukturAktif as $ins)
                            <option value="{{ $ins->id }}" @selected($lama && (int) old('pemateri_kader_id') === (int) $ins->id)>{{ $ins->nama }} ({{ $ins->komisariat?->namaSingkat() }})</option>
                        @endforeach
                    </x-padat.kolom>
                </div>
                <div x-show="pemateriTipe === 'lain'" x-cloak class="mt-2 grid gap-3 sm:grid-cols-2">
                    <x-padat.kolom label="Nama pemateri" name="pemateri_lain_nama" :nilai="$lama ? old('pemateri_lain_nama') : ''" />
                    <x-padat.kolom label="Asal atau instansi" name="pemateri_lain_asal" :nilai="$lama ? old('pemateri_lain_asal') : ''" />
                </div>
            </fieldset>
        @endif

        {{-- Sasaran Peserta --}}
        @if($peran !== 'komisariat')
            <div x-show="{{ $bukanRahar }}">
                <x-padat.kolom label="Sasaran peserta" name="sasaran_tipe" jenis="select" x-model="sasaranTipe">
                    <option value="semua_kader">Seluruh Kader Aktif</option>
                    <option value="semua_instruktur">Seluruh Instruktur BPL Aktif</option>
                    <option value="komisariat">Kader Komisariat Tertentu</option>
                    <option value="pengurus_komisariat">Pengurus Komisariat</option>
                </x-padat.kolom>
                <fieldset x-show="['komisariat', 'pengurus_komisariat'].includes(sasaranTipe)" x-cloak class="fg-tile mt-2 px-3.5 py-2">
                    <legend class="sr-only">Komisariat yang diundang</legend>
                    <div class="grid sm:grid-cols-2 sm:gap-x-4">
                        @foreach($komisariatList as $kom)
                            <label class="{{ $kelasPilihan }}">
                                <input type="checkbox" name="sasaran_komisariat_ids[]" value="{{ $kom->id }}" @checked($lama && in_array((string) $kom->id, array_map('strval', (array) old('sasaran_komisariat_ids', [])), true)) class="h-4 w-4 shrink-0 accent-hmi-700">
                                <span>{{ $kom->namaSingkat() }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
        @endif

        <x-padat.kolom label="Deskripsi (opsional)" name="deskripsi" jenis="textarea" rows="2" :nilai="$lama ? old('deskripsi') : ''" />
        <div class="fg-tile p-3 space-y-2">
            <p class="text-xs text-ink-700 leading-relaxed">
                Lampiran / TOR agenda dapat langsung disusun di <strong>Workspace</strong> lewat tombol <em>Lampiran di Workspace</em> pada kartu agenda setelah disimpan.
            </p>
            <details class="text-xs text-ink-600">
                <summary class="cursor-pointer font-semibold text-ink-700 hover:text-hmi-700 w-fit">Atau unggah PDF pindaian eksternal (opsional)</summary>
                <div class="mt-2">
                    <x-padat.kolom label="Lampiran PDF" name="lampiran" jenis="file" accept="application/pdf,.pdf" petunjuk="Maksimal 5 MB." />
                </div>
            </details>
        </div>
    </form>
    <x-slot:kaki>
        <x-ui.tombol varian="sekunder" @click="modalBuat = false">Batal</x-ui.tombol>
        <x-ui.tombol type="submit" form="form-buat-agenda">Simpan agenda</x-ui.tombol>
    </x-slot:kaki>
</x-padat.modal>
