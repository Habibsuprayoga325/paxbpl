@extends('layouts.app')

@section('judul', 'Profil & Biodata')

@section('konten')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold text-ink-950">Profil & Biodata Kader</h1>
        <p class="text-sm text-ink-600 mt-0.5">Biodata inti (nama, NIM, kampus, komisariat) dikelola oleh Bidang PA. Anda dapat memperbarui foto profil dan informasi kontak di bawah.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Kartu Foto & Identitas Inti --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-2xl border border-ink-200 p-6 text-center">
                @if($kader->foto_berkas_id)
                    <img src="{{ route('berkas.foto', $kader) }}" alt="{{ $kader->nama }}"
                         class="mx-auto w-28 h-28 rounded-2xl object-cover border-2 border-hmi-700/20 shadow-xs">
                @else
                    <div class="mx-auto w-28 h-28 rounded-2xl bg-hmi-100 text-hmi-800 font-extrabold text-3xl flex items-center justify-center">
                        {{ $kader->inisial() }}
                    </div>
                @endif

                <h2 class="mt-4 text-lg font-extrabold text-ink-950">{{ $kader->nama }}</h2>
                <p class="text-xs text-hmi-800 font-semibold mt-0.5">{{ $kader->komisariat?->nama ?? '-' }}</p>
                <p class="text-xs font-mono text-ink-500 mt-1">Username: {{ $user->username }}</p>

                <form method="POST" action="{{ route('profil.foto') }}" enctype="multipart/form-data" class="mt-5 pt-4 border-t border-line-200 space-y-2.5 text-left">
                    @csrf
                    <label class="block text-xs font-semibold text-ink-800">Ganti Foto Profil (JPG/PNG/WEBP maks. 5 MB)</label>
                    <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" required class="w-full text-xs text-ink-600">
                    <button type="submit" class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                        Unggah Foto Baru
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-ink-200 p-5">
                <div class="text-xs font-bold uppercase text-ink-500 mb-3">Biodata Resmi (Read-Only)</div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-ink-500">NIM</dt><dd class="font-mono font-semibold">{{ $kader->nim ?? '-' }}</dd></div>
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
            <div class="bg-white rounded-2xl border border-ink-200 p-6">
                <h2 class="text-lg font-bold text-ink-950">Perbarui Informasi Kontak</h2>
                <p class="text-xs text-ink-500 mt-0.5">Pastikan nomor HP, email, dan alamat domisili Anda selalu aktif agar mudah dihubungi pengurus.</p>

                <form method="POST" action="{{ route('profil.kontak') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">No. HP / WhatsApp</label>
                        <input name="hp" type="text" value="{{ old('hp', $kader->hp) }}" placeholder="08..."
                               class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Email</label>
                        <input name="email" type="email" value="{{ old('email', $kader->email) }}" placeholder="nama@email.com"
                               class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Alamat Domisili *</label>
                        <textarea name="alamat" rows="3" required class="w-full rounded-xl border border-ink-200 px-3.5 py-2.5 text-sm">{{ old('alamat', $kader->alamat) }}</textarea>
                    </div>

                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-bold cursor-pointer">
                        Simpan Perubahan Kontak
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-ink-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold text-ink-950 text-base">Keamanan Kata Sandi</h3>
                    <p class="text-xs text-ink-500 mt-0.5">Ganti kata sandi Anda secara berkala untuk menjaga keamanan akun.</p>
                </div>
                <a href="{{ route('sandi.edit') }}"
                   class="px-4 py-2 rounded-xl border border-ink-200 hover:bg-hmi-50 text-sm font-bold text-hmi-800 shrink-0 text-center">
                    Ganti Kata Sandi
                </a>
            </div>
        </div>
    </div>
@endsection
