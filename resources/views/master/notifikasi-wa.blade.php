@extends('layouts.app')

@section('judul', 'Notifikasi WhatsApp')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Pengaturan Penerima Notifikasi WhatsApp</h1>
            <p class="mt-1 text-sm text-ink-600 max-w-3xl">
                Tetapkan penanggung jawab penerima pesan WhatsApp otomatis untuk setiap agenda, pengiriman berkas, dan tahap verifikasi/persetujuan LK I pada <strong>Admin Pembinaan Anggota</strong> maupun <strong>Admin BPL</strong>.
            </p>
        </div>
        <div class="shrink-0">
            <span class="fg-status {{ ! empty($cfgWa['aktif']) ? 'berhasil' : 'netral' }}">
                Gateway WA: {{ ! empty($cfgWa['aktif']) ? 'Aktif ('.strtoupper((string) ($cfgWa['provider'] ?? 'webhook')).')' : 'Nonaktif' }}
            </span>
        </div>
    </div>

    {{-- 2 KOLOM PENGATURAN: ADMIN PEMBINAAN ANGGOTA (KIRI) & ADMIN BPL (KANAN) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        @foreach([
            [
                'peran' => \App\Models\User::ROLE_ADMIN_PA,
                'judul' => 'Admin Pembinaan Anggota',
                'sub' => 'Menerima notifikasi WA setiap ada pengajuan LK I, dokumen Pendukung Rakor 1/2, Berita Acara Rakor, agenda Komisariat, SK Kelulusan, dan verifikasi bidang PA.',
                'placeholder_nama' => 'Contoh: Faris Muammar',
            ],
            [
                'peran' => \App\Models\User::ROLE_ADMIN_BPL,
                'judul' => 'Admin BPL',
                'sub' => 'Menerima notifikasi WA setiap ada pengajuan agenda Instruktur, penerbitan SK MoT & Screener, permohonan Surat Mandat BPL, Internship Course, dan surat masuk.',
                'placeholder_nama' => 'Contoh: Ketua / Sekretaris BPL',
            ],
        ] as $kolom)
            @php
                $peranKey = $kolom['peran'];
                $daftarAktif = $penerima[$peranKey] ?? [];
                $errNomor = $errors->first('nomor_'.$peranKey);
            @endphp
            <div class="fg-card p-5 flex flex-col justify-between gap-5"
                 x-data="{
                    kandidat: @js($kandidatList),
                    nama: '{{ old('peran') === $peranKey ? e(old('nama', '')) : '' }}',
                    nomor: '{{ old('peran') === $peranKey ? e(old('nomor', '')) : '' }}',
                    kaderId: '{{ old('peran') === $peranKey ? e(old('kader_id', '')) : '' }}',
                    userId: '{{ old('peran') === $peranKey ? e(old('user_id', '')) : '' }}',
                    pilihKandidat(idxStr) {
                        if (idxStr === '') return;
                        const item = this.kandidat[Number(idxStr)];
                        if (!item) return;
                        this.nama = item.nama || '';
                        if (item.nomor) this.nomor = item.nomor;
                        this.kaderId = item.kader_id || '';
                        this.userId = item.user_id || '';
                    }
                 }">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="fg-card-title">{{ $kolom['judul'] }}</h2>
                            <p class="text-[13px] text-ink-600 mt-1 leading-relaxed">{{ $kolom['sub'] }}</p>
                        </div>
                        <span class="fg-status {{ count($daftarAktif) > 0 ? 'berhasil' : 'menunggu' }} shrink-0">
                            {{ count($daftarAktif) > 0 ? count($daftarAktif).' Penerima' : 'Belum Ditetapkan' }}
                        </span>
                    </div>

                    {{-- DAFTAR PENERIMA AKTIF SAAT INI --}}
                    <div class="rounded-xl border border-line-200 bg-canvas p-3.5 space-y-2">
                        <div class="text-xs font-semibold text-ink-600 uppercase tracking-wide">Penerima Aktif Saat Ini</div>
                        @forelse($daftarAktif as $rec)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-line-200 bg-white px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-ink-950 truncate">{{ $rec['nama'] }}</div>
                                    <div class="text-xs font-mono text-hmi-700">+{{ $rec['nomor'] }}</div>
                                </div>
                                <form method="POST" action="{{ route('wa-notifikasi.hapus') }}"
                                      data-konfirmasi="Hapus {{ $rec['nama'] }} (+{{ $rec['nomor'] }}) dari penerima notifikasi WhatsApp {{ $kolom['judul'] }}?"
                                      data-konfirmasi-judul="Hapus Penerima WA"
                                      data-konfirmasi-tombol="Ya, Hapus"
                                      data-konfirmasi-jenis="bahaya">
                                    @csrf
                                    <input type="hidden" name="peran" value="{{ $peranKey }}">
                                    <input type="hidden" name="nomor" value="{{ $rec['nomor'] }}">
                                    <button type="submit" class="fg-btn-secondary fg-btn-sm text-danger-700" title="Hapus penerima">Hapus</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-[13px] text-ink-500 py-2">Belum ada nomor WhatsApp yang ditetapkan untuk {{ $kolom['judul'] }}.</p>
                        @endforelse
                    </div>

                    {{-- FORM PENETAPAN: KEPADA SIAPA? + NOMORNYA MANA? + TETAPKAN --}}
                    <form method="POST" action="{{ route('wa-notifikasi.tetapkan') }}" class="space-y-3.5 pt-1">
                        @csrf
                        <input type="hidden" name="peran" value="{{ $peranKey }}">
                        <input type="hidden" name="kader_id" x-model="kaderId">
                        <input type="hidden" name="user_id" x-model="userId">

                        <div>
                            <label for="wa-pilih-{{ $peranKey }}" class="fg-label">Pilih cepat dari data Pengurus / Kader / Akun (opsional)</label>
                            <select id="wa-pilih-{{ $peranKey }}" class="fg-input" @change="pilihKandidat($event.target.value); $event.target.value = '';">
                                <option value="">-- Pilih nama untuk mengisi otomatis --</option>
                                @foreach($kandidatList as $kIdx => $kd)
                                    <option value="{{ $kIdx }}">
                                        {{ $kd['nama'] }} — {{ $kd['ket'] }}{{ $kd['nomor'] !== '' ? ' ('.$kd['nomor'].')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="wa-nama-{{ $peranKey }}" class="fg-label">Kepada siapa? *</label>
                                <input id="wa-nama-{{ $peranKey }}" name="nama" type="text" required x-model="nama"
                                       placeholder="{{ $kolom['placeholder_nama'] }}" class="fg-input">
                            </div>
                            <div>
                                <label for="wa-nomor-{{ $peranKey }}" class="fg-label">Nomor WhatsApp *</label>
                                <input id="wa-nomor-{{ $peranKey }}" name="nomor" type="tel" required x-model="nomor"
                                       placeholder="081234567890" class="fg-input font-mono">
                            </div>
                        </div>

                        @if($errNomor)
                            <p class="text-xs font-medium text-danger-600">{{ $errNomor }}</p>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="submit" name="mode" value="tetapkan" class="fg-btn-primary">
                                    Tetapkan
                                </button>
                                @if(count($daftarAktif) > 0)
                                    <button type="submit" name="mode" value="tambah" class="fg-btn-secondary">
                                        + Tambah Penerima Lain
                                    </button>
                                @endif
                            </div>
                        </div>
                        <p class="text-xs text-ink-500">
                            Klik <strong>Tetapkan</strong> untuk menjadikan penerima utama {{ $kolom['judul'] }}, atau <strong>+ Tambah Penerima Lain</strong> bila ingin lebih dari 1 nomor ikut menerima notifikasi WA.
                        </p>
                    </form>
                </div>

                @if(count($daftarAktif) > 0)
                    <div class="pt-3 border-t border-line-200 flex items-center justify-between gap-2">
                        <span class="text-xs text-ink-500">Pastikan gateway WhatsApp aktif sebelum mengirim uji coba.</span>
                        <form method="POST" action="{{ route('wa-notifikasi.uji') }}">
                            @csrf
                            <input type="hidden" name="peran" value="{{ $peranKey }}">
                            <button type="submit" class="fg-btn-secondary fg-btn-sm">Kirim Pesan Tes WA</button>
                        </form>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- RIWAYAT PENGIRIMAN WHATSAPP TERBARU --}}
    <div class="fg-card p-4 sm:p-5">
        <div class="mb-3">
            <h2 class="fg-card-title">Riwayat Pengiriman Notifikasi WhatsApp Terbaru</h2>
            <p class="text-[13px] text-ink-500 mt-0.5">15 catatan pengiriman otomatis terakhir ke Kader, Komisariat, Instruktur, Admin Pembinaan Anggota, dan Admin BPL.</p>
        </div>
        <div class="fg-table-wrap">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Nomor Tujuan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ringkasan Pesan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logWaTerbaru as $lg)
                        <tr>
                            <td data-label="Waktu" class="whitespace-nowrap text-xs text-ink-600">{{ $lg->created_at?->format('d/m/Y H:i') }} WIB</td>
                            <td data-label="Nomor Tujuan" class="font-mono text-xs text-ink-900">+{{ $lg->nomor }}</td>
                            <td data-label="Status">
                                <span class="fg-status {{ $lg->status === 'terkirim' ? 'berhasil' : ($lg->status === 'gagal' ? 'bahaya' : 'netral') }}">
                                    {{ ucfirst($lg->status) }}
                                </span>
                            </td>
                            <td data-label="Ringkasan Pesan" class="text-xs text-ink-700">{{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', (string) $lg->pesan), 140) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-sm text-ink-500 py-6">Belum ada riwayat pengiriman notifikasi WhatsApp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
