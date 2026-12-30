{{--
    Kolom biodata kader, dipakai dialog Tambah dan Ubah.
    Variabel: $kader (null saat menambah), $komisariatList, $pakaiOld (boleh membaca old())
--}}
@php
    $isi = fn (string $kolom) => $pakaiOld ? old($kolom, $kader?->{$kolom}) : $kader?->{$kolom};
    $kunciKomisariat = ($peran ?? null) === 'komisariat';
@endphp
{{-- Tidak ditampilkan, tetapi harus ikut terkirim: KaderController@update mengosongkan kolom yang tidak dikirim --}}
@if($kader?->tempat_lahir)<input type="hidden" name="tempat_lahir" value="{{ $kader->tempat_lahir }}">@endif
@if($kader?->tanggal_lahir)<input type="hidden" name="tanggal_lahir" value="{{ \Carbon\Carbon::parse($kader->tanggal_lahir)->format('Y-m-d') }}">@endif
<div class="grid gap-4 sm:grid-cols-2">
    <x-padat.kolom label="Nama lengkap" name="nama" :nilai="$isi('nama')" autocomplete="off" pembungkus="sm:col-span-2" wajib />
    <x-padat.kolom id="kader-input-nik" label="NIK (16 digit)" name="nik" :nilai="$isi('nik')" inputmode="numeric" minlength="16" maxlength="16" pattern="[0-9]{16}" autocomplete="off" :placeholder="$kader ? '16 digit sesuai KTP (opsional)' : '16 digit sesuai KTP'" oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)" :wajib="! $kader" />
    <x-padat.kolom label="NIM" name="nim" :nilai="$isi('nim')" autocomplete="off" wajib />
    <x-padat.kolom label="Jenis kelamin" name="jenis_kelamin" jenis="select" wajib>
        <option value="L" @selected($isi('jenis_kelamin') === 'L')>Laki-laki</option>
        <option value="P" @selected($isi('jenis_kelamin') === 'P')>Perempuan</option>
    </x-padat.kolom>
    @if($kunciKomisariat)
        <input type="hidden" name="komisariat_id" value="{{ auth()->user()->komisariat_id }}">
        <div>
            <span class="fg-label">Komisariat</span>
            <div class="fg-input bg-canvas text-ink-700 font-medium">{{ auth()->user()->komisariat?->nama ?? '-' }}</div>
        </div>
    @else
        <x-padat.kolom label="Komisariat" name="komisariat_id" jenis="select" wajib>
            @foreach($komisariatList as $kom)
                <option value="{{ $kom->id }}" @selected((int) $isi('komisariat_id') === (int) $kom->id)>{{ $kom->nama }}</option>
            @endforeach
        </x-padat.kolom>
    @endif
    <x-padat.kolom label="Kampus" name="kampus" :nilai="$isi('kampus')" wajib />
    <x-padat.kolom label="Fakultas" name="fakultas" :nilai="$isi('fakultas')" wajib />
    <x-padat.kolom label="Jurusan / prodi" name="jurusan" :nilai="$isi('jurusan')" wajib />
    @if($kader)
        <x-padat.kolom label="Status kader" name="status" jenis="select">
            <option value="aktif" @selected($isi('status') === 'aktif')>Aktif</option>
            <option value="alumni" @selected($isi('status') === 'alumni')>Alumni</option>
            <option value="nonaktif" @selected($isi('status') === 'nonaktif')>Nonaktif</option>
        </x-padat.kolom>
    @endif
    <x-padat.kolom label="Angkatan" name="angkatan" jenis="number" min="1990" :max="date('Y') + 1" :nilai="$isi('angkatan')" placeholder="2024" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" wajib />
    <x-padat.kolom label="No. HP / WhatsApp" name="hp" jenis="tel" :nilai="$isi('hp')" placeholder="0812xxxxxxxx" wajib />
    <x-padat.kolom label="Email" name="email" jenis="email" :nilai="$isi('email')" placeholder="nama@email.com" wajib />
    <x-padat.kolom label="Alamat domisili" name="alamat" jenis="textarea" rows="2" :nilai="$isi('alamat')" pembungkus="sm:col-span-2" wajib />
    <x-padat.kolom :label="$kader ? 'Ganti foto (opsional)' : 'Foto profil (opsional)'" name="foto" jenis="file" accept=".jpg,.jpeg,.png,.webp" petunjuk="JPG, PNG, atau WEBP. Maksimal 5 MB." pembungkus="sm:col-span-2" />
</div>
