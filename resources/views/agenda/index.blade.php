@extends('layouts.app')

@section('judul', 'Agenda Kegiatan')

@section('konten')
    <div x-data="{
        modalBuat: {{ old('_form') === 'buat_agenda' && $errors->any() ? 'true' : 'false' }},
        jenisBaru: '{{ old('jenis', 'follow_up') }}',
        pemateriTipe: '{{ old('pemateri_tipe', 'instruktur') }}',
        sasaranTipe: '{{ old('sasaran_tipe', 'semua_kader') }}',
        modalEdit: false,
        editAgenda: { id: 0, judul: '', tanggal: '', jam_mulai: '14:00', jam_selesai: '16:30', jmH: '14', jmM: '00', jsH: '16', jsM: '30', tempat: '', deskripsi: '' },
        bukaEdit(a) {
            const [jmH = '14', jmM = '00'] = (a.jam_mulai || '14:00').split(':');
            const [jsH = '16', jsM = '30'] = (a.jam_selesai || '16:30').split(':');
            this.editAgenda = { ...a, jmH, jmM, jsH, jsM };
            this.modalEdit = true;
        },
        modalNotulensi: false,
        notAgenda: { id: 0, judul: '', jenis: '', ringkasan: '', poin_penting: '', tindak_lanjut: '', pimpinan: '', notulis: '', hadir_lainnya: '' },
        bukaNotulensi(a) { this.notAgenda = a; this.modalNotulensi = true; },
        modalKalender: false,
        kalItem: { judul: '', jenis: '', status: '', kategori: '', penyelenggara: '', tanggal: '', jam: '', tempat: '', pemateri: '', ringkasan_hadir: '' },
        bukaKalender(k) { this.kalItem = k; this.modalKalender = true; }
    }">
        <x-ui.kepala-halaman judul="Agenda Kegiatan" gambar="kalender" keterangan="Jadwal kegiatan dan konfirmasi kehadiran.">
            @if($bolehBuat)
                <x-slot:aksi><x-ui.tombol ikon="tambah" class="max-sm:w-full" @click="modalBuat = true">Buat agenda</x-ui.tombol></x-slot:aksi>
            @endif
        </x-ui.kepala-halaman>

        <nav class="fg-tabs mb-5" aria-label="Tampilan agenda">
            @foreach(['daftar' => 'Aktif', 'kalender' => 'Kalender', 'riwayat' => 'Riwayat'] as $k => $lbl)
                <x-ui.tab :href="route('agenda.index', ['tampilan' => $k])" :aktif="$tampilan === $k">{{ $lbl }}</x-ui.tab>
            @endforeach
        </nav>

        @if($tampilan === 'kalender')
            @include('agenda.partials.kalender')
        @else
            <div class="space-y-4">
                @forelse($agendaList as $a)
                    @include('agenda.partials.kartu')
                @empty
                    <div class="fg-card">
                        @if($tampilan === 'riwayat')
                            <x-ui.kosong judul="Belum ada riwayat agenda" gambar="map">Agenda yang selesai atau dibatalkan akan tersimpan di sini.</x-ui.kosong>
                        @else
                            <x-ui.kosong judul="Belum ada agenda aktif" gambar="megafon">
                                {{ $bolehBuat ? 'Buat agenda untuk mengundang peserta dan mencatat kehadiran.' : 'Undangan kegiatan akan muncul di sini.' }}
                            </x-ui.kosong>
                        @endif
                    </div>
                @endforelse
            </div>
        @endif

        @if($bolehBuat)
            @include('agenda.partials.modal-buat')
        @endif
        @include('agenda.partials.modal-ubah')
        @include('agenda.partials.modal-notulensi')
    </div>
@endsection
