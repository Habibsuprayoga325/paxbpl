@extends('layouts.app')

@section('judul', 'Pendaftar LK I')

@section('konten')
    <div x-data="{ modalTambah: {{ old('_form') === 'tambah_pendaftar' && $errors->any() ? 'true' : 'false' }} }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/3d/papan-klip.webp') }}" alt="" class="fg-gambar-kepala">
                    <div class="min-w-0">
                        <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Pendaftar LK I</h1>
                        <p class="mt-1 text-sm text-ink-600 max-w-3xl">Verifikasi calon peserta dari formulir pendaftaran publik komisariat Anda atau tambahkan peserta offline secara manual. Data pendaftar bersifat permanen (tidak dapat dihapus, hanya dapat diterima atau ditolak pada tahap verifikasi).</p>
                    </div>
                </div>
            </div>
            @if($bolehTambahManual)
                <button type="button" @click="modalTambah = true"
                        class="fg-btn-primary shrink-0">
                    + Tambah Pendaftar Manual
                </button>
            @endif
        </div>

        {{-- Panduan Alur & Status Pendaftaran LK I Komisariat --}}
        <div class="fg-card mb-5 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="text-[13px] sm:text-sm text-ink-700 space-y-1">
                @if($pengajuanAktif && $pengajuanAktif->pendaftaranTerbuka())
                    <div class="font-bold text-hmi-800">Pendaftaran Publik LK I Sedang Terbuka</div>
                    <p class="text-[13px] text-ink-600">
                        Calon peserta mendaftar tanpa login lewat halaman publik (<span class="font-mono">{{ route('publik') }}#agenda-lk1</span>) hingga
                        <strong class="tabular-nums">{{ $pengajuanAktif->tanggal_mulai?->format('d/m/Y') }}</strong>, lalu diverifikasi di tabel ini — atau klik <strong>+ Tambah Pendaftar Manual</strong> untuk peserta offline.
                    </p>
                @elseif($pengajuanAktif)
                    <div class="font-bold text-ink-950">Status Pengajuan LK I Saat Ini: {{ $pengajuanAktif->labelStatus() }}</div>
                    <p class="text-[13px] text-ink-600">
                        @if($pengajuanAktif->nomorTahap() < 4)
                            Pendaftaran peserta (publik maupun manual) otomatis dibuka setelah <strong>Berita Acara Rakor I disetujui Admin Pembinaan Anggota</strong> di menu
                            <a href="{{ route('lk1.index') }}" class="text-hmi-700 font-semibold underline">Pengajuan LK I</a>.
                        @elseif($pengajuanAktif->nomorTahap() >= 8)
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
                    <p class="text-[13px] text-ink-600">
                        Untuk menerima pendaftar LK I: ajukan LK I terlebih dahulu di menu <a href="{{ route('lk1.index') }}" class="text-hmi-700 font-semibold underline">Pengajuan LK I</a>
                        &rarr; jalankan Rakor I &rarr; laporkan Hasil Rakor I + jadwal LK I. Setelah disetujui Admin Pembinaan Anggota, tautan pendaftaran publik &amp; input manual otomatis aktif.
                    </p>
                @endif
            </div>
            @if($pengajuanAktif && $pengajuanAktif->pendaftaranTerbuka())
                <button type="button" onclick="salinTeks('{{ route('publik') }}#agenda-lk1', this)"
                        class="fg-btn-secondary text-hmi-800 shrink-0">
                    Salin Tautan Pendaftaran Publik
                </button>
            @endif
        </div>

        <div class="grid grid-cols-3 gap-3 sm:gap-4 mb-5">
            <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Menunggu</div><div class="fg-stat-value mt-2">{{ $ringkasan['menunggu'] }}</div></div>
            <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Diterima</div><div class="fg-stat-value mt-2">{{ $ringkasan['diterima'] }}</div></div>
            <div class="fg-card fg-stat max-sm:p-3.5"><div class="fg-stat-label">Ditolak</div><div class="fg-stat-value mt-2 {{ $ringkasan['ditolak'] > 0 ? 'text-danger-700' : '' }}">{{ $ringkasan['ditolak'] }}</div></div>
        </div>

        <div class="fg-tabs mb-4">
            @foreach(['' => 'Semua', 'menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $k => $lbl)
                <a href="{{ route('pendaftar-lk1.index', $k ? ['status' => $k] : []) }}"
                   class="fg-tab {{ $status === $k ? 'aktif' : '' }}" @if($status === $k) aria-current="page" @endif>
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <div class="fg-card p-3 sm:p-4">
            <div class="fg-table-wrap">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            <th scope="col">No. Daftar &amp; Nama</th>
                            <th scope="col">Kampus &amp; Prodi</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendaftarList as $p)
                            <tr>
                                <td>
                                    <div class="tabular-nums text-[13px] text-ink-500">
                                        {{ $p->nomor }}
                                        @if($p->pengajuan?->tanggal_mulai)
                                            &middot; LK I {{ $p->pengajuan->tanggal_mulai->format('d/m/Y') }}
                                        @endif
                                    </div>
                                    <div class="font-semibold text-ink-950">{{ $p->nama }} ({{ $p->jenis_kelamin }})</div>
                                    <div class="text-[13px] tabular-nums text-ink-600">
                                        @if($p->nik) NIK: {{ $p->nik }} &middot; @endif NIM: {{ $p->nim }} &middot; Sem. {{ $p->semester }}
                                    </div>
                                </td>
                                <td data-label="Kampus &amp; Prodi"><div>
                                    <div class="font-semibold text-ink-800">{{ $p->kampus }}</div>
                                    <div class="text-ink-500">{{ $p->fakultas }} / {{ $p->jurusan }}</div></div></td>
                                <td data-label="Kontak" class="tabular-nums"><div>{{ $p->hp }}</div></td>
                                <td data-label="Status"><div>
                                    @if($p->status === 'diterima')
                                        <span class="fg-status berhasil">Diterima</span>
                                    @elseif($p->status === 'ditolak')
                                        <span class="fg-status bahaya">Ditolak</span>
                                        @if($p->alasan_tolak)<div class="text-[13px] text-ink-500 mt-1">{{ $p->alasan_tolak }}</div>@endif
                                    @else
                                        <span class="fg-status menunggu">Menunggu</span>
                                    @endif</div></td>
                                <td data-label="Verifikasi" class="sm:text-right"><div>
                                    @if($p->status === 'menunggu')
                                        <div class="inline-flex flex-wrap sm:justify-end items-center gap-1.5" x-data="{ tolak: false }">
                                            <form method="POST" action="{{ route('pendaftar-lk1.verifikasi', $p) }}" class="inline">
                                                @csrf
                                                <button type="submit" name="keputusan" value="diterima" class="fg-btn-primary fg-btn-sm">Terima</button>
                                            </form>
                                            <button type="button" @click="tolak = !tolak" class="fg-btn-secondary text-danger-700 fg-btn-sm">Tolak</button>
                                            <form x-show="tolak" x-cloak method="POST" action="{{ route('pendaftar-lk1.verifikasi', $p) }}" class="w-full mt-2 flex gap-1.5">
                                                @csrf
                                                <input aria-label="Alasan penolakan" name="alasan_tolak" type="text" required placeholder="Alasan penolakan..." class="fg-input flex-1 min-w-0">
                                                <button type="submit" name="keputusan" value="ditolak" class="fg-btn-danger fg-btn-sm shrink-0">Kirim Tolak</button>
                                            </form>
                                        </div>
                                    @elseif($p->status === 'diterima')
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-hmi-800 bg-hmi-50 border border-hmi-200 px-2.5 py-1.5 rounded-xl">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                            Terverifikasi &middot; Diterima
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-danger-700 bg-danger-50 border border-danger-200 px-2.5 py-1.5 rounded-xl">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                            Sudah Ditolak
                                        </span>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" ><x-ui.kosong gambar="papan-klip" class="sm:[&>img]:hidden">Belum ada pendaftar LK I.</x-ui.kosong></td></tr>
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
            <div x-show="modalTambah" x-cloak class="fg-modal" @keydown.escape.window="modalTambah = false">
                <div @click.outside="modalTambah = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-xl" role="dialog" aria-modal="true" aria-label="Tambah Pendaftar LK I Manual">
                    <h2 class="text-lg font-semibold text-ink-950">Tambah Pendaftar LK I Manual</h2>
                    <p class="text-[13px] text-ink-600 mt-0.5">Untuk peserta yang mendaftar langsung melalui panitia komisariat.</p>

                    <form method="POST" action="{{ route('pendaftar-lk1.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <input type="hidden" name="_form" value="tambah_pendaftar">
                        @if(old('_form') === 'tambah_pendaftar' && $errors->any())
                            <div class="fg-alert block bahaya sm:col-span-2 space-y-0.5">
                                @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                            </div>
                        @endif
                        <div class="sm:col-span-2"><label for="pendaftar_lk1-nama" class="fg-label">Nama Lengkap *</label><input id="pendaftar_lk1-nama" name="nama" type="text" required value="{{ old('nama') }}" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-nik" class="fg-label">NIK (16 digit)</label><input id="pendaftar_lk1-nik" name="nik" type="text" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" placeholder="16 digit sesuai KTP" value="{{ old('nik') }}" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-nim" class="fg-label">NIM *</label><input id="pendaftar_lk1-nim" name="nim" type="text" required value="{{ old('nim') }}" class="fg-input"></div>
                        <div>
                            <label for="pendaftar_lk1-jenis_kelamin" class="fg-label">Jenis Kelamin *</label>
                            <select id="pendaftar_lk1-jenis_kelamin" name="jenis_kelamin" required class="fg-input">
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div><label for="pendaftar_lk1-hp" class="fg-label">No. HP / WhatsApp *</label><input id="pendaftar_lk1-hp" name="hp" type="tel" required value="{{ old('hp') }}" placeholder="0812xxxxxxxx" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-email" class="fg-label">Email Aktif *</label><input id="pendaftar_lk1-email" name="email" type="email" required value="{{ old('email') }}" placeholder="nama@email.com" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-kampus" class="fg-label">Kampus *</label><input id="pendaftar_lk1-kampus" name="kampus" type="text" required value="{{ old('kampus', auth()->user()->komisariat?->kampus) }}" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-fakultas" class="fg-label">Fakultas *</label><input id="pendaftar_lk1-fakultas" name="fakultas" type="text" required value="{{ old('fakultas') }}" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-jurusan" class="fg-label">Program Studi / Jurusan *</label><input id="pendaftar_lk1-jurusan" name="jurusan" type="text" required value="{{ old('jurusan') }}" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-angkatan" class="fg-label">Angkatan *</label><input id="pendaftar_lk1-angkatan" name="angkatan" type="number" min="1990" max="{{ date('Y') + 1 }}" required value="{{ old('angkatan', date('Y')) }}" placeholder="{{ date('Y') }}" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" class="fg-input"></div>
                        <div><label for="pendaftar_lk1-semester" class="fg-label">Semester *</label><input id="pendaftar_lk1-semester" name="semester" type="number" min="1" max="14" required value="{{ old('semester', 1) }}" onwheel="event.preventDefault(); this.blur();" onkeydown="if(event.key==='ArrowUp'||event.key==='ArrowDown')event.preventDefault()" class="fg-input"></div>
                        <div class="sm:col-span-2"><label for="pendaftar_lk1-alamat" class="fg-label">Alamat Domisili *</label><textarea id="pendaftar_lk1-alamat" name="alamat" rows="2" required class="fg-input">{{ old('alamat') }}</textarea></div>
                        <div class="sm:col-span-2">
                            <label for="pendaftar_lk1-status_awal" class="fg-label">Status Awal</label>
                            <select id="pendaftar_lk1-status_awal" name="status_awal" class="fg-input">
                                <option value="diterima" @selected(old('status_awal', 'diterima') === 'diterima')>Langsung Diterima (otomatis masuk Peserta Penilaian MoT)</option>
                                <option value="menunggu" @selected(old('status_awal') === 'menunggu')>Menunggu Verifikasi</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 flex justify-end gap-2 pt-2">
                            <button type="button" @click="modalTambah = false" class="fg-btn-secondary">Batal</button>
                            <button type="submit" class="fg-btn-primary">Simpan Pendaftar</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
