{{-- TAB 7 & 8: PENGGUNA WORKSPACE & KEAMANAN & DATA ALA RUANG TULIS --}}
@if($tampilan === 'pengguna')
    @php
        $totalPenggunaWs = method_exists($penggunaWs, 'total') ? $penggunaWs->total() : ($penggunaWs?->count() ?? 0);
        $qPengguna = (string) request()->query('q_pengguna', '');
    @endphp
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <h2 class="rt-card-title">Pengguna Terkorelasi Workspace</h2>
                <span class="text-xs text-ink-500">
                    {{ $totalPenggunaWs }} akun sistem terdaftar &middot;
                    Super Admin, Admin BPL, &amp; Admin Pembinaan Anggota mengelola pengaturan Workspace; Komisariat, Instruktur, &amp; Kader menulis surat sesuai hak akses.
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('workspace.admin') }}" class="flex items-center gap-1.5">
                    <input type="hidden" name="tab" value="pengguna">
                    <input type="hidden" name="unit" value="{{ $unitAktif }}">
                    <input aria-label="Cari nama, username, peran" type="search" name="q_pengguna" value="{{ $qPengguna }}" placeholder="Cari nama, username..." class="rt-input" style="width: 210px; padding: 6px 10px;">
                    <button type="submit" class="rt-btn rt-btn-sm">Cari</button>
                    @if($qPengguna !== '')
                        <a href="{{ route('workspace.admin', ['tab' => 'pengguna', 'unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">Reset</a>
                    @endif
                </form>
                @if($peran === \App\Models\User::ROLE_SUPER_ADMIN)
                    <a href="{{ route('akun.index') }}" class="rt-btn rt-btn-sm rt-btn-primary">+ Kelola Akun Sistem</a>
                @endif
            </div>
        </div>

        <div class="rt-table-wrap">
            <table class="rt-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Nama pengguna</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Hak Workspace</th>
                        <th scope="col">Surat</th>
                        <th scope="col">Terakhir menulis</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penggunaWs ?? [] as $u)
                        @php
                            $isAdmWs = in_array($u['role'], [\App\Models\User::ROLE_SUPER_ADMIN, \App\Models\User::ROLE_ADMIN_PA, \App\Models\User::ROLE_ADMIN_BPL], true);
                        @endphp
                        <tr>
                            <td class="font-semibold text-xs text-ink-950">{{ $u['nama'] }}</td>
                            <td class="font-mono text-xs text-ink-600">
                                &#64;{{ $u['username'] }}
                                @if($u['id'] === auth()->id())
                                    <span class="rt-badge-standar" style="margin-left: 4px; font-size: 12px;">Anda</span>
                                @endif
                            </td>
                            <td><span class="rt-code-chip">{{ $u['label_peran'] }}</span></td>
                            <td class="text-xs text-ink-700">
                                {{ $isAdmWs ? 'Penuh (Pengaturan + Editor + Buku Agenda)' : 'Penulis Surat & Buku Agenda Pribadi' }}
                            </td>
                            <td class="font-mono text-xs font-bold">{{ $u['jumlah_surat'] }}</td>
                            <td class="text-xs text-ink-500">{{ $u['terakhir'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-xs text-ink-500 py-6">Tidak ada akun yang cocok dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($penggunaWs && method_exists($penggunaWs, 'hasPages') && $penggunaWs->hasPages())
            <div class="mt-3 pt-3 border-t border-line-200">
                {{ $penggunaWs->links('kader.partials.halaman') }}
            </div>
        @endif
    </div>
@else
    {{-- TAB KEAMANAN & DATA WORKSPACE --}}
    <div x-data="{ salinOk: false }" class="rt-grid-2">
        {{-- KIRI: KEAMANAN AKUN & KEBIJAKAN --}}
        <div class="space-y-4">
            <div class="rt-card">
                <div class="rt-card-head">
                    <h2 class="rt-card-title">Keamanan Akun &amp; Akses</h2>
                </div>
                <p class="text-xs text-ink-600 leading-relaxed mb-3">
                    Autentikasi, enkripsi kata sandi, dan log audit Workspace terintegrasi langsung dengan sistem keamanan utama Dashboard PA &times; BPL agar tetap konsisten dan terlindungi.
                </p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('sandi.edit') }}" class="rt-btn rt-btn-sm rt-btn-primary">Ganti Kata Sandi Akun</a>
                    @if($peran === \App\Models\User::ROLE_SUPER_ADMIN)
                        <a href="{{ route('log.index') }}" class="rt-btn rt-btn-sm">Lihat Log Aktivitas</a>
                        <a href="{{ route('backup.index') }}" class="rt-btn rt-btn-sm">Backup Database Penuh</a>
                    @endif
                </div>
            </div>

            <div class="rt-card">
                <div class="rt-card-head">
                    <h2 class="rt-card-title">Ringkasan Kunci Format</h2>
                </div>
                <p class="text-xs text-ink-600 leading-relaxed mb-3">
                    Status kunci format saat ini:
                    <strong class="{{ $pedoman['kunci_format'] ? 'text-hmi-700' : 'text-ink-950' }}">
                        {{ $pedoman['kunci_format'] ? 'TERKUNCI (pengguna non-admin mengikuti Pedoman Format)' : 'TERBUKA (pengguna dapat mengatur format sendiri)' }}
                    </strong>.
                </p>
                <a href="{{ route('workspace.admin', ['tab' => 'pedoman', 'unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                    Atur di Pedoman Format &rarr;
                </a>
            </div>
        </div>

        {{-- KANAN: BAGIKAN / EKSPOR / IMPOR PENGATURAN (.JSON) --}}
        <div class="rt-card">
            <div class="rt-card-head">
                <h2 class="rt-card-title">Bagikan &amp; Cadangkan Pengaturan Workspace</h2>
            </div>
            <p class="text-xs text-ink-600 mb-3">
                Ekspor seluruh Pedoman Format, Jenis Surat, Kop Surat (3 unit), Penanda Tangan, dan Pola Penomoran ke berkas <code>.json</code> untuk dicadangkan atau dipindahkan ke server lain.
            </p>

            <div class="flex flex-wrap gap-2 mb-4">
                <a href="{{ route('workspace.pengaturan.ekspor') }}" class="rt-btn rt-btn-sm rt-btn-primary">Unduh pengaturan (.json)</a>
                <button type="button"
                        @click="window.salinTeks?.(document.getElementById('wsExportJsonBox').value, $el)"
                        class="rt-btn rt-btn-sm">
                    Salin sebagai teks
                </button>
            </div>
            <textarea id="wsExportJsonBox" class="hidden">{{ $pengaturanJson }}</textarea>

            <form method="POST" action="{{ route('workspace.pengaturan.impor') }}" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-line-200">
                @csrf
                <div class="rt-field">
                    <label for="partials-tab-pengguna-keamanan-berkas_json">Impor dari berkas (.json)</label>
                    <input id="partials-tab-pengguna-keamanan-berkas_json" type="file" name="berkas_json" accept=".json,application/json" class="rt-input text-xs">
                </div>
                <div class="rt-field">
                    <label for="partials-tab-pengguna-keamanan-teks_json">atau tempel teks pengaturan JSON</label>
                    <textarea id="partials-tab-pengguna-keamanan-teks_json" name="teks_json" rows="4" class="rt-textarea font-mono text-xs" placeholder='{"pedoman_format": ..., "jenis_surat": [...]}'></textarea>
                </div>
                <div class="rt-form-footer">
                    <button type="button"
                            @click="window.tampilKonfirmasi({ judul: 'Kembalikan Pengaturan Awal', pesan: 'Kembalikan Pedoman Format, Jenis Surat, Penanda Tangan, & Penomoran Workspace ke pengaturan bawaan awal?', tombol: 'Ya, Kembalikan', jenis: 'bahaya', aksi: () => { document.getElementById('formResetWs').submit(); } })"
                            class="rt-btn rt-btn-sm rt-btn-danger">
                        Kembalikan semua ke awal
                    </button>
                    <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Impor Pengaturan</button>
                </div>
            </form>

            <form id="formResetWs" method="POST" action="{{ route('workspace.pengaturan.reset') }}" class="hidden">@csrf</form>
        </div>
    </div>
@endif
