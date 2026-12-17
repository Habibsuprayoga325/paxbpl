@extends('layouts.app')

@section('judul', $kader->nama.' — Detail Kader')

@section('konten')
    <div x-data="{ modalEdit: false, pdfUrl: null, pdfJudul: '' }">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('kader.index') }}" class="text-xs sm:text-sm font-semibold text-hmi-700 hover:underline">&larr; Kembali ke Data Kader</a>

            @if($bolehKelola)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('sertifikat.create', ['kader_id' => $kader->id]) }}"
                       class="px-3.5 py-2 rounded-xl bg-gold-500 hover:bg-gold-600 text-ink-950 text-xs sm:text-sm font-bold">
                        + Tambah Sertifikat
                    </a>
                    <button type="button" @click="modalEdit = true"
                            class="px-3.5 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs sm:text-sm font-bold cursor-pointer">
                        Ubah Biodata
                    </button>
                    <form method="POST" action="{{ route('kader.destroy', $kader) }}"
                          data-konfirmasi="Hapus kader {{ $kader->nama }} beserta seluruh akun dan PDF sertifikatnya? Tindakan ini tidak bisa dibatalkan."
                          data-konfirmasi-judul="Hapus Data Kader"
                          data-konfirmasi-tombol="Ya, Hapus Kader"
                          data-konfirmasi-jenis="bahaya">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3.5 py-2 rounded-xl border border-danger-600/40 text-danger-700 hover:bg-danger-50 text-xs sm:text-sm font-semibold cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="grid lg:grid-cols-12 gap-6">
            {{-- Biodata Kiri --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-ink-200 p-6 h-fit">
                <div class="flex items-center gap-4 pb-5 border-b border-ink-200">
                    @if($kader->foto_berkas_id)
                        <img src="{{ route('berkas.foto', $kader) }}" alt="{{ $kader->nama }}"
                             class="w-20 h-20 rounded-2xl object-cover border border-ink-200 shrink-0">
                    @else
                        <div class="w-20 h-20 rounded-2xl bg-hmi-100 text-hmi-800 font-extrabold text-2xl flex items-center justify-center shrink-0">
                            {{ $kader->inisial() }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h1 class="text-xl font-extrabold text-ink-950 leading-tight">{{ $kader->nama }}</h1>
                        <div class="text-xs text-hmi-800 font-semibold mt-1">{{ $kader->komisariat?->nama ?? '-' }}</div>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">{{ ucfirst($kader->status) }}</span>
                            @if($kader->is_instruktur)
                                <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $kader->instruktur_aktif ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-danger-50 border-danger-200 text-danger-700' }}">
                                    Instruktur {{ $kader->instruktur_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <dl class="mt-4 space-y-2.5 text-sm">
                    @if($bolehLihatNim)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-500">NIM</dt>
                            <dd class="font-mono font-semibold text-ink-950 text-right">{{ $kader->nim ?? '-' }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Jenis Kelamin</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Kampus</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->kampus ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Fakultas</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->fakultas ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Jurusan</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->jurusan ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Angkatan</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->angkatan ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">No. HP</dt>
                        <dd class="font-medium text-ink-950 text-right">{{ $kader->hp ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-500">Email</dt>
                        <dd class="font-medium text-ink-950 text-right break-all">{{ $kader->email ?? '-' }}</dd>
                    </div>
                    <div class="pt-2 border-t border-ink-200/70">
                        <dt class="text-ink-500 text-xs">Alamat</dt>
                        <dd class="font-medium text-ink-950 mt-0.5">{{ $kader->alamat ?? '-' }}</dd>
                    </div>
                    @if($kader->akun && $bolehKelola)
                        <div class="pt-2 border-t border-ink-200/70 flex justify-between gap-4 text-xs">
                            <dt class="text-ink-500">Username Akun</dt>
                            <dd class="font-mono font-bold text-hmi-800">{{ $kader->akun->username }}</dd>
                        </div>
                    @endif
                </dl>

                @if($kader->is_instruktur && $kader->spesialisasi->isNotEmpty())
                    <div class="mt-5 pt-4 border-t border-ink-200">
                        <div class="text-xs font-bold uppercase text-ink-500 mb-2">Spesialisasi Materi Instruktur</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($kader->spesialisasi as $m)
                                <span class="px-2.5 py-1 rounded-lg bg-gold-100 text-gold-700 text-xs font-semibold">{{ $m->nama }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Daftar Sertifikat Kanan --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-ink-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-ink-950">Sertifikat Jenjang Pelatihan</h2>
                        <p class="text-xs text-ink-500">Diurutkan sesuai alur jenjang HMI (LK I → LK II → LK III → LKK → SC → LPP).</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-hmi-100 text-hmi-800 text-xs font-bold">{{ $sertifikatList->count() }} sertifikat</span>
                </div>

                <div class="space-y-3">
                    @forelse($sertifikatList as $s)
                        <div class="rounded-xl border border-ink-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-hmi-600/40 transition">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold
                                        {{ $s->jenjang === 'SC' ? 'bg-gold-100 text-gold-700' : 'bg-hmi-700 text-white' }}">
                                        {{ $s->labelLengkap() }}
                                    </span>
                                    <span class="text-xs font-bold text-ink-600">{{ $s->tahun }}</span>
                                    @if($s->status === 'sk_kelulusan')
                                        <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[10px] font-semibold">SK Kelulusan</span>
                                    @endif
                                </div>
                                <div class="mt-1.5 font-semibold text-sm text-ink-950">{{ $s->pelaksana }}</div>
                                @if($s->berkas)
                                    <div class="text-[11px] text-ink-500 mt-0.5">
                                        PDF terverifikasi &middot; {{ $s->berkas->ukuranTerbaca() }}
                                    </div>
                                @else
                                    <div class="text-[11px] text-gold-700 mt-0.5">Arsip PDF belum diunggah</div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($s->berkas)
                                    <button type="button"
                                            @click="pdfUrl = @js(route('berkas.sertifikat', $s)); pdfJudul = @js($s->labelLengkap().' — '.$kader->nama)"
                                            class="px-3 py-1.5 rounded bg-hmi-100 hover:bg-hmi-700 hover:text-white text-hmi-900 text-xs font-semibold transition cursor-pointer">
                                        Pratinjau PDF
                                    </button>
                                    <a href="{{ route('berkas.sertifikat', [$s, 'unduh' => 1]) }}"
                                       class="px-3 py-1.5 rounded border border-line-300 hover:bg-canvas text-ink-800 text-xs font-semibold">
                                        Unduh
                                    </a>
                                @endif
                                @if(($bolehUploadSertifikatLk1 ?? false) && $s->jenjang === 'LK I' && $s->status === 'sk_kelulusan')
                                    <form method="POST" action="{{ route('lk1.sertifikat-peserta', $s) }}" enctype="multipart/form-data" class="flex items-center gap-1.5">
                                        @csrf
                                        <input name="berkas" type="file" accept="application/pdf,.pdf" required class="text-[11px] max-w-[150px]">
                                        <button type="submit" class="px-2.5 py-1.5 rounded bg-hmi-700 text-white text-xs font-semibold cursor-pointer">Unggah Sertifikat LK I</button>
                                    </form>
                                @endif
                                @if($bolehKelola)
                                    <form method="POST" action="{{ route('sertifikat.destroy', $s) }}"
                                          data-konfirmasi="Hapus sertifikat {{ $s->labelLengkap() }} beserta file PDF-nya?"
                                          data-konfirmasi-judul="Hapus Sertifikat"
                                          data-konfirmasi-tombol="Ya, Hapus Sertifikat"
                                          data-konfirmasi-jenis="bahaya">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-danger-600/30 text-danger-600 hover:bg-danger-50 text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-md border border-dashed border-line-300 p-8 text-center text-sm text-ink-500">
                            Belum ada sertifikat yang tercatat untuk kader ini.
                        </div>
                    @endforelse
                </div>

                {{-- Arsip Penilaian (HANYA untuk Admin PA, Admin BPL, dan Instruktur sesuai Flowchart) --}}
                @if($bolehLihatPenilaian ?? false)
                    <div class="mt-6 pt-5 border-t border-line-200 space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ink-700">Arsip Penilaian (LK I &amp; Follow Up / Upgrading)</h3>

                        @if($kader->penilaianLk1->isNotEmpty())
                            @foreach($kader->penilaianLk1 as $pen)
                                @php($n = $pen->nilai ?? [])
                                @php($kl = $pen->kualitatif ?? [])
                                <div class="rounded-md border border-line-200 bg-canvas p-3.5 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <strong>Penilaian LK I — {{ $pen->pengajuan?->komisariat?->namaSingkat() }}</strong>
                                        <span class="font-mono font-bold text-hmi-800">Total {{ number_format((float) $pen->total_nilai, 2) }} ({{ $pen->lulus ? 'LULUS' : 'TIDAK LULUS' }})</span>
                                    </div>
                                    <div class="font-mono text-[11px] text-ink-600">
                                        Afektif: {{ $n['afektif'] ?? 0 }} · Tugas: {{ $n['tugas'] ?? 0 }} · Tes: {{ $n['tes'] ?? 0 }} · Hafalan: {{ $n['hafalan'] ?? 0 }} · Psikomotorik: {{ $n['psikomotorik'] ?? 0 }}
                                    </div>
                                    @if(! empty($kl['rekomendasi']) || ! empty($kl['afektif']))
                                        <div class="text-ink-700 pt-1 border-t border-line-200">
                                            Catatan: {{ $kl['rekomendasi'] ?: ($kl['afektif'] ?? '-') }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endif

                        @if($kader->agendaPenerima->isNotEmpty())
                            <div class="divide-y divide-line-200 border border-line-200 rounded-md">
                                @foreach($kader->agendaPenerima as $ap)
                                    <div class="p-3 text-xs">
                                        <div class="font-semibold text-ink-950">{{ $ap->agenda?->judul }} <span class="font-mono text-ink-500">({{ $ap->agenda?->tanggal?->format('d/m/Y') }})</span></div>
                                        <div class="text-ink-700 mt-0.5">{{ $ap->penilaian_kualitatif }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($kader->penilaianLk1->isEmpty() && $kader->agendaPenerima->isEmpty())
                            <p class="text-xs text-ink-500">Belum ada arsip penilaian LK I maupun catatan kualitatif Follow Up/Upgrading.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Modal Pratinjau PDF Inline --}}
        <div x-show="pdfUrl !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/75">
            <div @click.outside="pdfUrl = null" class="bg-white rounded-2xl max-w-4xl w-full h-[85vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="px-5 py-3.5 border-b border-ink-200 flex items-center justify-between gap-3 bg-hmi-900 text-white">
                    <div class="font-bold text-sm truncate" x-text="pdfJudul"></div>
                    <div class="flex items-center gap-2">
                        <a :href="pdfUrl + '?unduh=1'" class="px-3 py-1 rounded-lg bg-gold-500 text-ink-950 text-xs font-bold">Unduh PDF</a>
                        <button type="button" @click="pdfUrl = null" class="px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-semibold cursor-pointer">Tutup</button>
                    </div>
                </div>
                <iframe :src="pdfUrl" class="flex-1 w-full bg-ink-200" title="Pratinjau Sertifikat PDF"></iframe>
            </div>
        </div>

        {{-- Modal Edit Biodata (Admin PA) --}}
        @if($bolehKelola)
            <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
                <div @click.outside="modalEdit = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl my-8">
                    <h2 class="text-lg font-bold text-ink-950">Ubah Biodata Kader</h2>
                    <form method="POST" action="{{ route('kader.update', $kader) }}" enctype="multipart/form-data" class="mt-4 grid sm:grid-cols-2 gap-3.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Lengkap *</label>
                            <input name="nama" type="text" required value="{{ old('nama', $kader->nama) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">NIM *</label>
                            <input name="nim" type="text" required value="{{ old('nim', $kader->nim) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis Kelamin *</label>
                            <select name="jenis_kelamin" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                                <option value="L" @selected($kader->jenis_kelamin === 'L')>Laki-laki</option>
                                <option value="P" @selected($kader->jenis_kelamin === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Komisariat *</label>
                            <select name="komisariat_id" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                                @foreach($komisariatList as $kom)
                                    <option value="{{ $kom->id }}" @selected((int) $kader->komisariat_id === (int) $kom->id)>{{ $kom->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Kampus *</label>
                            <input name="kampus" type="text" required value="{{ old('kampus', $kader->kampus) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Fakultas *</label>
                            <input name="fakultas" type="text" required value="{{ old('fakultas', $kader->fakultas) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jurusan *</label>
                            <input name="jurusan" type="text" required value="{{ old('jurusan', $kader->jurusan) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Status Kader</label>
                            <select name="status" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                                <option value="aktif" @selected($kader->status === 'aktif')>Aktif</option>
                                <option value="alumni" @selected($kader->status === 'alumni')>Alumni</option>
                                <option value="nonaktif" @selected($kader->status === 'nonaktif')>Nonaktif</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">No. HP</label>
                            <input name="hp" type="text" value="{{ old('hp', $kader->hp) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Email</label>
                            <input name="email" type="email" value="{{ old('email', $kader->email) }}" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Alamat *</label>
                            <textarea name="alamat" rows="2" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">{{ old('alamat', $kader->alamat) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Ganti Foto (Opsional)</label>
                            <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs text-ink-600">
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-xl border border-ink-200 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-hmi-700 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
