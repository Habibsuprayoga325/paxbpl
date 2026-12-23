{{-- Ubah agenda aktif (E1) --}}
<x-padat.modal tampil="modalEdit" tutup="modalEdit = false" judul="Ubah rincian agenda" keterangan="Semua penerima akan mendapat notifikasi perubahan jadwal.">
    <form id="form-ubah-agenda" method="POST" x-bind:action="'/agenda/' + editAgenda.id" class="space-y-4">
        @csrf
        @method('PUT')
        <x-padat.kolom label="Judul agenda" name="judul" x-model="editAgenda.judul" wajib />
        <div class="grid gap-4 sm:grid-cols-3">
            <x-padat.kolom label="Tanggal" name="tanggal" jenis="date" x-model="editAgenda.tanggal" wajib />
            <x-padat.jam label="Jam Mulai" name="jam_mulai" jam="editAgenda.jmH" menit="editAgenda.jmM" wajib />
            <x-padat.jam label="Jam Selesai" name="jam_selesai" jam="editAgenda.jsH" menit="editAgenda.jsM" wajib />
        </div>
        <x-padat.kolom label="Tempat atau tautan" name="tempat" x-model="editAgenda.tempat" wajib />
        <x-padat.kolom label="Deskripsi (opsional)" name="deskripsi" jenis="textarea" rows="2" x-model="editAgenda.deskripsi" />
    </form>
    <x-slot:kaki>
        <x-ui.tombol varian="sekunder" @click="modalEdit = false">Batal</x-ui.tombol>
        <x-ui.tombol type="submit" form="form-ubah-agenda">Simpan perubahan</x-ui.tombol>
    </x-slot:kaki>
</x-padat.modal>
