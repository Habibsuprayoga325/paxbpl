@extends('layouts.app')

@section('judul', 'Profil & Biodata')

@section('konten')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Profil & Biodata Kader</h1>
        <p class="mt-1 text-sm text-ink-600 max-w-3xl">Biodata inti (nama, NIM, kampus, komisariat) dikelola oleh Bidang Pembinaan Anggota. Anda dapat memperbarui foto profil, NIK (16 digit), dan informasi kontak di bawah.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Kartu Foto & Identitas Inti --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="fg-card p-4 sm:p-6 text-center">
                @if($kader->foto_berkas_id)
                    <img src="{{ route('berkas.foto', $kader) }}" alt="{{ $kader->nama }}"
                         class="mx-auto w-28 h-28 rounded-2xl object-cover border-2 border-hmi-700/20 shadow-xs">
                @else
                    <div class="mx-auto w-28 h-28 rounded-2xl bg-hmi-100 text-hmi-800 font-bold text-3xl flex items-center justify-center">
                        {{ $kader->inisial() }}
                    </div>
                @endif

                <h2 class="text-lg font-semibold text-ink-950 mt-4">{{ $kader->nama }}</h2>
                <p class="text-xs text-hmi-800 font-semibold mt-0.5">{{ $kader->komisariat?->nama ?? '-' }}</p>
                <p class="text-[13px] font-mono text-ink-500 mt-1">Username: {{ $user->username }}</p>

                <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data" class="mt-5 pt-4 border-t border-line-200 space-y-2.5 text-left">
                    @csrf
                    <label for="profil-show-foto" class="fg-label">Ganti Foto Profil (JPG/PNG/WEBP maks. 5 MB)</label>
                    <input id="profil-show-foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" required class="fg-input">
                    <button type="submit" class="fg-btn-primary w-full">
                        Unggah Foto Baru
                    </button>
                </form>
            </div>

            <div class="fg-card p-4 sm:p-5">
                <div class="text-[13px] font-semibold text-ink-600 mb-3">Biodata resmi (hanya dibaca)</div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">NIK</dt><dd class="tabular-nums font-semibold">{{ $kader->nik ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">NIM</dt><dd class="tabular-nums font-semibold">{{ $kader->nim ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">Jenis Kelamin</dt><dd class="font-medium">{{ $kader->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">Kampus</dt><dd class="font-medium text-right">{{ $kader->kampus ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">Fakultas</dt><dd class="font-medium text-right">{{ $kader->fakultas ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">Jurusan</dt><dd class="font-medium text-right">{{ $kader->jurusan ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">Angkatan</dt><dd class="font-medium">{{ $kader->angkatan ?? '-' }}</dd></div>
                </dl>
            </div>
        </div>

        {{-- Form Update Kontak & Keamanan --}}
        <div class="lg:col-span-7 space-y-5">
            <div class="fg-card p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-ink-950">Perbarui NIK & Informasi Kontak</h2>
                <p class="text-[13px] text-ink-500 mt-0.5">Lengkapi NIK 16 digit sesuai KTP serta pastikan nomor HP, email, dan alamat domisili Anda selalu aktif.</p>

                <form method="POST" action="{{ route('profil.kontak') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="profil-show-nik" class="fg-label">NIK (16 digit sesuai KTP)</label>
                        <input id="profil-show-nik"
                               name="nik"
                               type="text"
                               inputmode="numeric"
                               maxlength="16"
                               pattern="[0-9]{16}"
                               autocomplete="off"
                               oninput="this.value=this.value.replace(/\D/g,'').slice(0,16)"
                               value="{{ old('nik', $kader->nik) }}"
                               placeholder="Contoh: 321601xxxxxxxxxx"
                               class="fg-input tabular-nums">
                        <p class="fg-hint">Masukkan tepat 16 digit angka sesuai KTP. Tersinkron otomatis ke Data Kader.</p>
                        @error('nik')<p class="mt-1 text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="profil-show-hp" class="fg-label">No. HP / WhatsApp *</label>
                        <input id="profil-show-hp" name="hp" type="tel" required value="{{ old('hp', $kader->hp) }}" placeholder="08..."
                               class="fg-input">
                        @error('hp')<p class="mt-1 text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="profil-show-email" class="fg-label">Email *</label>
                        <input id="profil-show-email" name="email" type="email" required value="{{ old('email', $kader->email) }}" placeholder="nama@email.com"
                               class="fg-input">
                        @error('email')<p class="mt-1 text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="profil-show-alamat" class="fg-label">Alamat Domisili *</label>
                        <textarea id="profil-show-alamat" name="alamat" rows="3" required class="fg-input">{{ old('alamat', $kader->alamat) }}</textarea>
                        @error('alamat')<p class="mt-1 text-xs font-medium text-danger-700">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="fg-btn-primary">
                        Simpan Perubahan NIK & Kontak
                    </button>
                </form>
            </div>

            <div class="fg-card p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="fg-card-title">Keamanan Kata Sandi</h3>
                    <p class="text-[13px] text-ink-500 mt-0.5">Ganti kata sandi Anda secara berkala untuk menjaga keamanan akun.</p>
                </div>
                <a href="{{ route('sandi.edit') }}"
                   class="fg-btn-secondary text-hmi-800 shrink-0">
                    Ganti Kata Sandi
                </a>
            </div>
        </div>
    </div>
@endsection
