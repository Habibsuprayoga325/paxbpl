{{-- Notulensi & penerbitan Berita Acara --}}
{{-- Draf boleh kosong (kecuali instruktur); penerbitan wajib lengkap, sama dengan aturan di AgendaController --}}
<div x-data="{ wajibkan(ya) { ['ringkasan', 'poin_penting', 'tindak_lanjut'].forEach(n => document.getElementById('form-notulensi').elements[n].required = ya); } }">
<x-padat.modal tampil="modalNotulensi" tutup="modalNotulensi = false" judul="Notulensi dan Berita Acara" keteranganX="notAgenda.judul" class="sm:max-w-2xl">
    <form id="form-notulensi" method="POST" x-bind:action="'/agenda/' + notAgenda.id + '/notulensi'" class="space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2" x-show="['rapat_harian', 'rapat_koordinasi'].includes(notAgenda.jenis)">
            <x-padat.kolom label="Pimpinan rapat" name="pimpinan" x-model="notAgenda.pimpinan" />
            <x-padat.kolom label="Notulis" name="notulis" x-model="notAgenda.notulis" />
        </div>
        <x-padat.kolom label="Ringkasan pembahasan" name="ringkasan" jenis="textarea" rows="4" x-model="notAgenda.ringkasan" :wajib="$peran === 'instruktur'" />
        <x-padat.kolom label="Poin penting" name="poin_penting" jenis="textarea" x-model="notAgenda.poin_penting" :wajib="$peran === 'instruktur'" />
        <x-padat.kolom label="Tindak lanjut" name="tindak_lanjut" jenis="textarea" x-model="notAgenda.tindak_lanjut" :wajib="$peran === 'instruktur'" />
        <div x-show="notAgenda.jenis === 'rapat_harian'">
            <x-padat.kolom label="Peserta hadir lainnya" name="hadir_lainnya" x-model="notAgenda.hadir_lainnya" petunjuk="Nama di luar daftar sistem." />
        </div>
        <p class="text-[13px] text-ink-600">Ringkasan, poin penting, dan tindak lanjut wajib diisi sebelum Berita Acara terbit. Setelah terbit, agenda selesai dan notulensi terkunci.</p>
    </form>
    <x-slot:kaki>
        <x-ui.tombol varian="sekunder" @click="modalNotulensi = false">Batal</x-ui.tombol>
        <x-ui.tombol varian="sekunder" type="submit" form="form-notulensi" name="mode" value="simpan" @click="wajibkan({{ $peran === 'instruktur' ? 'true' : 'false' }})">Simpan draf</x-ui.tombol>
        <x-ui.tombol type="submit" form="form-notulensi" name="mode" value="terbitkan" @click="wajibkan(true)">Terbitkan Berita Acara</x-ui.tombol>
    </x-slot:kaki>
</x-padat.modal>
</div>
