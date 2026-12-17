@extends('layouts.app')

@section('judul', 'Pendaftar LK I')

@section('konten')
    <div x-data="{ modalTambah: {{ old('_form') === 'tambah_pendaftar' && $errors->any() ? 'true' : 'false' }} }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Pendaftar LK I</h1>
                <p class="text-sm text-ink-600 mt-0.5">Verifikasi calon peserta dari formulir pendaftaran publik atau tambahkan peserta offline secara manual. Pendaftar diterima otomatis masuk Peserta Penilaian MoT.</p>
            </div>
            @if($bolehTambahManual)
                <button type="button" @click="modalTambah = true"
                        class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer shrink-0">
                    + Tambah Pendaftar Manual
                </button>
            @endif
        </div>

        {{-- Panduan Alur & Status Pendaftaran LK I Komisariat --}}
        <div class="mb-5 bg-white border border-line-200 rounded-lg p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="text-xs sm:text-sm text-ink-700 space-y-1">
                @if($pengajuanAktif && $pengajuanAktif->pendaftaranTerbuka())
                    <div class="font-bold text-hmi-800">Pendaftaran Publik LK I Sedang Terbuka</div>
                    <p class="text-xs text-ink-600">
                        Calon peserta mendaftar tanpa login lewat halaman publik (<span class="font-mono">{{ route('publik') }}#agenda-lk1</span>) hingga
                        <strong class="font-mono">{{ $pengajuanAktif->tanggal_mulai?->format('d/m/Y') }}</strong>, lalu diverifikasi di tabel ini — atau klik <strong>+ Tambah Pendaftar Manual</strong> untuk peserta offline.
                    </p>
                @elseif($pengajuanAktif)
                    <div class="font-bold text-ink-950">Status Pengajuan LK I Saat Ini: {{ $pengajuanAktif->labelStatus() }}</div>
                    <p class="text-xs text-ink-600">
                        @if($pengajuanAktif->nomorTahap() < 3)
                            Pendaftaran peserta (publik maupun manual) otomatis dibuka setelah <strong>Hasil Rakor I disetujui Admin PA</strong> di menu
                            <a href="{{ route('lk1.index') }}" class="text-hmi-700 font-semibold underline">Pengajuan LK I</a>.
                        @elseif($pengajuanAktif->nomorTahap() >= 7)
                            @if($bolehTambahManual)
                                Laporan pelaksanaan sudah masuk tahap tinjau/revisi, namun Koordinator MoT belum mengunci penilaian.
                                Anda masih dapat menambahkan peserta lewat <strong>+ Tambah Pendaftar Manual</strong> agar MoT dapat menilai, mengunci kelulusan, dan mengunggah SK Kelulusan.
                            @else
                                Penilaian LK I sudah dikunci dan laporan berada di tahap akhir sehingga pendaftaran peserta sudah ditutup.
                                Setelah siklus ini selesai di <a href="{{ route('lk1.index') }}" class="text-hmi-700 font-semibold underline">Pengajuan LK I</a>, Anda dapat mengajukan gelombang LK I baru.
                            @endif
                        @else
                            Pendaftaran publik telah melewati tanggal mulai LK I ({{ $pengajuanAktif->tanggal_mulai?->format('d/m/Y') ?? '—' }}).
                            @if($bolehTambahManual) Anda masih dapat menambah peserta susulan lewat tombol <strong>+ Tambah Pendaftar Manual</strong> sebelum MoT mengunci nilai. @endif
                        @endif
                    </p>
                @else
                    <div class="font-bold text-ink-950">Belum Ada Pengajuan LK I Aktif</div>
                    <p class="text-xs text-ink-600">
                        Untuk menerima pendaftar LK I: ajukan LK I terlebih dahulu di menu <a href="{{ route('lk1.index') }}" class="text-hmi-700 font-semibold underline">Pengajuan LK I</a>
                        &rarr; jalankan Rakor I &rarr; laporkan Hasil Rakor I + jadwal LK I. Setelah disetujui Admin PA, tautan pendaftaran publik &amp; input manual otomatis aktif.
                    </p>
                @endif
            </div>
            @if($pengajuanAktif && $pengajuanAktif->pendaftaranTerbuka())
                <button type="button" onclick="salinTeks('{{ route('publik') }}#agenda-lk1', this)"
                        class="px-3.5 py-2 rounded-md border border-hmi-200 bg-hmi-50 hover:bg-hmi-100 text-hmi-900 text-xs font-semibold cursor-pointer shrink-0">
                    Salin Tautan Pendaftaran Publik
                </button>
            @endif
        </div>

        <div class="bg-white border border-line-200 rounded-lg grid grid-cols-3 divide-x divide-line-200 mb-5">
            <div class="p-4"><div class="text-xs text-ink-500">Menunggu</div><div class="font-mono tabular-nums text-2xl font-semibold text-gold-700 mt-1">{{ $ringkasan['menunggu'] }}</div></div>
            <div class="p-4"><div class="text-xs text-ink-500">Diterima</div><div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700 mt-1">{{ $ringkasan['diterima'] }}</div></div>
            <div class="p-4"><div class="text-xs text-ink-500">Ditolak</div><div class="font-mono tabular-nums text-2xl font-semibold text-danger-600 mt-1">{{ $ringkasan['ditolak'] }}</div></div>
        </div>

        <div class="flex gap-2 mb-4">
            @foreach(['' => 'Semua', 'menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $lbl)
                <a href="{{ route('pendaftar-lk1.index', $k ? ['status' => $k] : []) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold {{ $status === $k ? 'bg-hmi-700 text-white' : 'bg-white border border-line-300 text-ink-700' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">No. Daftar &amp; Nama</th>
                            <th class="px-4 py-3 font-semibold">Kampus &amp; Prodi</th>
                            <th class="px-4 py-3 font-semibold">Kontak</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($pendaftarList as $p)
                            <tr class="hover:bg-canvas/70">
                                <td class="px-4 py-3">
                                    <div class="font-mono text-[11px] text-ink-500">{{ $p->nomor }}</div>
                                    <div class="font-semibold text-ink-950">{{ $p->nama }} ({{ $p->jenis_kelamin }})</div>
                                    <div class="text-xs font-mono text-ink-600">NIM: {{ $p->nim }} &middot; Sem. {{ $p->semester }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold text-ink-800">{{ $p->kampus }}</div>
                                    <div class="text-ink-500">{{ $p->fakultas }} / {{ $p->jurusan }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs font-mono text-ink-700">{{ $p->hp }}</td>
                                <td class="px-4 py-3">
                                    @if($p->status === 'diterima')
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Diterima</span>
                                    @elseif($p->status === 'ditolak')
                                        <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">Ditolak</span>
                                        @if($p->alasan_tolak)<div class="text-[11px] text-ink-500 mt-1">{{ $p->alasan_tolak }}</div>@endif
                                    @else
                                        <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">Menunggu</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('pendaftar-lk1.verifikasi', $p) }}" class="inline-flex flex-wrap justify-end items-center gap-1.5" x-data="{ tolak: false }">
                                        @csrf
                                        <button type="submit" name="keputusan" value="diterima" class="px-2.5 py-1 rounded bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Terima</button>
                                        <button type="button" @click="tolak = !tolak" class="px-2.5 py-1 rounded border border-danger-200 text-danger-700 hover:bg-danger-50 text-xs font-semibold cursor-pointer">Tolak</button>
                                        <div x-show="tolak" x-cloak class="w-full mt-2 flex gap-1.5">
                                            <input name="alasan_tolak" type="text" placeholder="Alasan penolakan..." class="flex-1 rounded border border-line-300 px-2 py-1 text-xs">
                                            <button type="submit" name="keputusan" value="ditolak" class="px-2.5 py-1 rounded bg-danger-600 text-white text-xs font-semibold cursor-pointer">Kirim Tolak</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-ink-500">Belum ada pendaftar LK I.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($pendaftarList->hasPages())
                <div class="px-4 py-3 border-t border-line-200">{{ $pendaftarList->links() }}</div>
            @endif
        </div>

        {{-- Modal Tambah Pendaftar Manual --}}
        @if($bolehTambahManual)
            <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
                <div @click.outside="modalTambah = false" class="bg-white rounded-lg border border-line-200 max-w-xl w-full p-6 shadow-xl my-8">
                    <h2 class="text-lg font-bold text-ink-950">Tambah Pendaftar LK I Manual</h2>
                    <p class="text-xs text-ink-600 mt-0.5">Untuk peserta yang mendaftar langsung melalui panitia komisariat.</p>

                    <form method="POST" action="{{ route('pendaftar-lk1.store') }}" class="mt-4 grid sm:grid-cols-2 gap-3">
                        @csrf
                        <input type="hidden" name="_form" value="tambah_pendaftar">
                        @if(old('_form') === 'tambah_pendaftar' && $errors->any())
                            <div class="sm:col-span-2 rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3 py-2 text-xs space-y-0.5">
                                @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                            </div>
                        @endif
                        <div><label class="block text-xs font-semibold mb-1">Nama Lengkap *</label><input name="nama" type="text" required value="{{ old('nama') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">NIM *</label><input name="nim" type="text" required value="{{ old('nim') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono"></div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jenis Kelamin *</label>
                            <select name="jenis_kelamin" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div><label class="block text-xs font-semibold mb-1">No. HP / WhatsApp *</label><input name="hp" type="text" required value="{{ old('hp') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Kampus *</label><input name="kampus" type="text" required value="{{ old('kampus', auth()->user()->komisariat?->kampus) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Fakultas *</label><input name="fakultas" type="text" required value="{{ old('fakultas') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Program Studi / Jurusan *</label><input name="jurusan" type="text" required value="{{ old('jurusan') }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm"></div>
                        <div><label class="block text-xs font-semibold mb-1">Semester *</label><input name="semester" type="number" min="1" max="14" required value="{{ old('semester', 1) }}" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono"></div>
                        <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Alamat Domisili *</label><textarea name="alamat" rows="2" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('alamat') }}</textarea></div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold mb-1">Status Awal</label>
                            <select name="status_awal" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                <option value="diterima" @selected(old('status_awal', 'diterima') === 'diterima')>Langsung Diterima (otomatis masuk Peserta Penilaian MoT)</option>
                                <option value="menunggu" @selected(old('status_awal') === 'menunggu')>Menunggu Verifikasi</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Pendaftar</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
