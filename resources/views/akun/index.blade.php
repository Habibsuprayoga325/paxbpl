@extends('layouts.app')

@section('judul', 'Akun & Hak Akses')

@section('konten')
    <div x-data="{
        modalTambah: {{ old('_form') === 'tambah_akun' && $errors->any() ? 'true' : 'false' }},
        modalEdit: {{ old('_form') === 'edit_akun' && $errors->any() ? 'true' : 'false' }},
        modalReset: false,
        modalEkspor: false,
        eksporRole: @js($role !== '' ? $role : 'kader'),
        eksporStatus: @js($status !== '' ? $status : 'semua'),
        eksporKomisariat: '',
        tampilSandiEdit: false,
        terpilih: {
            id: {{ old('_form') === 'edit_akun' ? (int) old('_edit_id', 0) : 'null' }},
            nama: @js(old('_form') === 'edit_akun' ? old('nama', '') : ''),
            username: @js(old('_form') === 'edit_akun' ? old('_edit_username', '') : ''),
            email: @js(old('_form') === 'edit_akun' ? old('email', '') : ''),
            no_hp: @js(old('_form') === 'edit_akun' ? old('no_hp', '') : ''),
            role: @js(old('_form') === 'edit_akun' ? old('role', '') : ''),
            sandi: @js(old('_form') === 'edit_akun' ? old('_edit_sandi', '') : '')
        },
        bukaEdit(u) { this.terpilih = u; this.tampilSandiEdit = false; this.modalEdit = true; },
        bukaReset(u) { this.terpilih = u; this.modalReset = true; },
        urlEksporPdf(mode = 'unduh') {
            const p = new URLSearchParams({
                role: this.eksporRole,
                status: this.eksporStatus,
                mode: mode,
            });
            if (this.eksporKomisariat) p.set('komisariat_id', this.eksporKomisariat);
            return '{{ route('akun.ekspor-pdf') }}?' + p.toString();
        }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Akun &amp; Hak Akses</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Kelola akun pengurus, komisariat, dan kader. Kata sandi tersimpan aman dengan bcrypt + enkripsi AES-256 khusus pemantauan Super Admin.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" @click="modalEkspor = true" class="fg-btn-secondary">
                    Ekspor PDF Akun
                </button>
                <button type="button" @click="modalTambah = true" class="fg-btn-primary">
                    + Buat Akun Admin
                </button>
            </div>
        </div>

        {{-- Ringkasan Segmen Horizontal --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-5">
            <div class="fg-card fg-stat max-sm:p-3.5">
                <div class="fg-stat-label">Total Akun</div>
                <div class="fg-stat-value mt-2">{{ $ringkasan['total'] }}</div>
            </div>
            <div class="fg-card fg-stat max-sm:p-3.5">
                <div class="fg-stat-label">Aktif</div>
                <div class="fg-stat-value mt-2">{{ $ringkasan['aktif'] }}</div>
            </div>
            <div class="fg-card fg-stat max-sm:p-3.5">
                <div class="fg-stat-label">Nonaktif</div>
                <div class="fg-stat-value mt-2 {{ $ringkasan['nonaktif'] > 0 ? 'text-danger-700' : '' }}">{{ $ringkasan['nonaktif'] }}</div>
            </div>
            <div class="fg-card fg-stat max-sm:p-3.5">
                <div class="fg-stat-label">Belum Ganti Sandi Awal</div>
                <div class="fg-stat-value mt-2">{{ $ringkasan['belum_ganti_sandi'] }}</div>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('akun.index') }}" class="fg-card p-4 mb-5 grid grid-cols-2 sm:grid-cols-12 gap-3 items-center">
            <div class="col-span-2 sm:col-span-5">
                <input aria-label="Cari nama, username, atau email" type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau email..."
                       class="fg-input">
            </div>
            <div class="sm:col-span-3">
                <select aria-label="Peran" name="role" class="fg-input">
                    <option value="">Semua Peran</option>
                    @foreach(['super_admin' => 'Super Admin', 'admin_pa' => 'Admin Pembinaan Anggota', 'admin_bpl' => 'Admin BPL', 'komisariat' => 'Komisariat', 'instruktur' => 'Instruktur', 'kader' => 'Kader'] as $k => $lbl)
                        <option value="{{ $k }}" @selected($role === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select aria-label="Status" name="status" class="fg-input">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-span-2 sm:col-span-2 flex gap-2">
                <button type="submit" class="fg-btn-primary flex-1">Filter</button>
                @if($q !== '' || $role !== '' || $status !== '')
                    <a href="{{ route('akun.index') }}" class="fg-btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        {{-- Tabel Akun --}}
        <div class="fg-card p-3 sm:p-4">
            <div class="fg-table-wrap">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Nama &amp; Username</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Kata Sandi Aktif</th>
                            <th scope="col">Status</th>
                            <th scope="col">Login Terakhir</th>
                            <th scope="col" class="text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($akunList as $u)
                            @php($sandiAktif = $u->lihatSandi())
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink-950">{{ $u->nama }}</div>
                                    <div class="text-[13px] text-ink-500 tabular-nums">
                                        {{ $u->username }}
                                        @if($u->email) &middot; {{ $u->email }} @endif
                                        @php($waTampil = $u->no_hp ?: $u->kader?->hp)
                                        @if($waTampil) &middot; WA: {{ $waTampil }} @endif
                                    </div>
                                </td>
                                <td data-label="Peran" class="whitespace-nowrap"><div class="flex flex-wrap justify-end sm:flex-col sm:items-start sm:justify-start gap-1">
                                    <span class="fg-status berhasil">
                                        {{ \App\Models\User::labelPeran($u->role) }}
                                    </span>
                                    @if($u->bisaInstruktur())
                                        <span class="fg-status khusus">
                                            Instruktur
                                        </span>
                                    @endif</div></td>
                                <td data-label="Kata Sandi Aktif" class="sm:whitespace-nowrap" x-data="{ tampil: false }"><div>
                                    @if($sandiAktif !== null)
                                        <div class="inline-flex flex-wrap justify-end items-center gap-1.5">
                                            <span class="fg-status"
                                                  x-text="tampil ? @js($sandiAktif) : '••••••••'"></span>
                                            <button type="button" @click="tampil = !tampil"
                                                    class="fg-btn-secondary fg-btn-sm"
                                                    x-text="tampil ? 'Sembunyi' : 'Lihat'"></button>
                                            <button type="button" @click="salinTeks(@js($sandiAktif), $el)"
                                                    class="fg-btn-secondary text-hmi-800 fg-btn-sm">
                                                Salin
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-ink-500 italic">Belum tercatat (ubah / reset)</span>
                                    @endif</div></td>
                                <td data-label="Status"><div class="space-y-1">
                                    <div>
                                        @if($u->aktif)
                                            <span class="fg-status berhasil">Aktif</span>
                                        @else
                                            <span class="fg-status bahaya">Nonaktif</span>
                                        @endif
                                    </div>
                                    @if($u->wajib_ganti_sandi)
                                        <div class="text-xs text-peach-700">Belum ganti sandi awal</div>
                                    @endif</div></td>
                                <td data-label="Login Terakhir" class="whitespace-nowrap tabular-nums"><div>
                                    @if($u->last_login_at)
                                        {{ $u->last_login_at->format('d/m/Y') }}<br class="max-sm:hidden">
                                        {{ $u->last_login_at->format('H:i') }} WIB
                                    @else
                                        Belum pernah
                                    @endif</div></td>
                                <td class="sm:text-right">
                                    <div class="inline-flex flex-wrap lg:flex-nowrap items-center sm:justify-end gap-1.5 [&_button]:whitespace-nowrap">
                                        <button type="button"
                                                @click="bukaEdit({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: @js($u->email ?? ''), no_hp: @js($u->no_hp ?: ($u->kader?->hp ?? '')), role: @js($u->role), sandi: @js($sandiAktif ?? '') })"
                                                class="fg-btn-secondary fg-btn-sm">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                @click="bukaReset({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: '', role: @js($u->role), sandi: '' })"
                                                class="fg-btn-secondary fg-btn-sm">
                                            Reset Sandi
                                        </button>
                                        @if((int) $u->id !== (int) auth()->id())
                                            <form method="POST" action="{{ route('akun.toggle', $u) }}"
                                                  data-konfirmasi="{{ $u->aktif ? 'Nonaktifkan akun ' . $u->username . ' dan putus semua sesi login aktifnya?' : 'Aktifkan kembali akun ' . $u->username . ' agar dapat login?' }}"
                                                  data-konfirmasi-judul="{{ $u->aktif ? 'Nonaktifkan Akun' : 'Aktifkan Kembali Akun' }}"
                                                  data-konfirmasi-tombol="{{ $u->aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                                  data-konfirmasi-jenis="{{ $u->aktif ? 'bahaya' : 'utama' }}">
                                                @csrf
                                                <button type="submit"
                                                        class="fg-btn-sm {{ $u->aktif ? 'fg-btn-secondary text-danger-700' : 'fg-btn-primary' }}">
                                                    {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada akun yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($akunList->hasPages())
                <div class="px-4 py-3 border-t border-line-200">{{ $akunList->links() }}</div>
            @endif
        </div>

        {{-- Modal Buat Akun Admin --}}
        <div x-show="modalTambah" x-cloak class="fg-modal" @keydown.escape.window="modalTambah = false">
            <div @click.outside="modalTambah = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-md" role="dialog" aria-modal="true" aria-label="Buat Akun Admin Baru">
                <h2 class="text-lg font-semibold text-ink-950">Buat Akun Admin Baru</h2>
                <p class="text-[13px] text-ink-500 mt-1">Akun Komisariat dibuat otomatis saat menambah Komisariat di Master Data; akun Kader dibuat otomatis oleh Admin Pembinaan Anggota.</p>

                <form method="POST" action="{{ route('akun.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <input type="hidden" name="_form" value="tambah_akun">
                    @if(old('_form') === 'tambah_akun' && $errors->any())
                        <div class="fg-alert block bahaya space-y-0.5">
                            @foreach($errors->all() as $err)
                                <div>- {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div>
                        <label for="akun-nama" class="fg-label">Nama Lengkap *</label>
                        <input id="akun-nama" name="nama" type="text" required value="{{ old('_form') === 'tambah_akun' ? old('nama') : '' }}"
                               class="fg-input">
                    </div>
                    <div>
                        <label for="akun-username" class="fg-label">Username * (minimal 3 karakter)</label>
                        <input id="akun-username" name="username" type="text" required value="{{ old('_form') === 'tambah_akun' ? old('username') : '' }}"
                               placeholder="contoh: admin.pa2" class="fg-input">
                    </div>
                    <div>
                        <label for="akun-email" class="fg-label">Email (Opsional)</label>
                        <input id="akun-email" name="email" type="email" value="{{ old('_form') === 'tambah_akun' ? old('email') : '' }}"
                               class="fg-input">
                    </div>
                    <div>
                        <label for="akun-no_hp" class="fg-label">No. WhatsApp (Opsional, untuk notifikasi WA otomatis)</label>
                        <input id="akun-no_hp" name="no_hp" type="text" value="{{ old('_form') === 'tambah_akun' ? old('no_hp') : '' }}"
                               placeholder="0812xxxxxxxx" class="fg-input">
                    </div>
                    <div>
                        <label for="akun-role" class="fg-label">Peran *</label>
                        <select id="akun-role" name="role" required class="fg-input">
                            <option value="admin_pa" @selected(old('role') === 'admin_pa')>Admin Pembinaan Anggota</option>
                            <option value="admin_bpl" @selected(old('role') === 'admin_bpl')>Admin BPL</option>
                            <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label for="akun-password_manual" class="fg-label">Kata Sandi Sementara (Kosongkan agar dibuat acak otomatis)</label>
                        <input id="akun-password_manual" name="password_manual" type="text" placeholder="Min. 8 karakter kombinasi huruf & angka"
                               class="fg-input">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTambah = false" class="fg-btn-secondary">Batal</button>
                        <button type="submit" class="fg-btn-primary">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Akun (Nama, Email, Peran, Lihat & Ubah Kata Sandi) --}}
        <div x-show="modalEdit" x-cloak class="fg-modal" @keydown.escape.window="modalEdit = false">
            <div @click.outside="modalEdit = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-md" role="dialog" aria-modal="true" aria-label="Ubah Akun">
                <h2 class="text-lg font-semibold text-ink-950">Ubah Akun <span class="tabular-nums text-hmi-800" x-text="terpilih.username"></span></h2>
                <form method="POST" :action="'/akun/' + terpilih.id" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit_akun">
                    <input type="hidden" name="_edit_id" :value="terpilih.id">
                    <input type="hidden" name="_edit_username" :value="terpilih.username">
                    <input type="hidden" name="_edit_sandi" :value="terpilih.sandi">

                    @if(old('_form') === 'edit_akun' && $errors->any())
                        <div class="fg-alert block bahaya space-y-0.5">
                            @foreach($errors->all() as $err)
                                <div>- {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label for="akun-nama-2" class="fg-label">Nama</label>
                        <input id="akun-nama-2" name="nama" type="text" required x-model="terpilih.nama" class="fg-input">
                    </div>
                    <div>
                        <label for="akun-email-2" class="fg-label">Email</label>
                        <input id="akun-email-2" name="email" type="email" x-model="terpilih.email" class="fg-input">
                    </div>
                    <div>
                        <label for="akun-no_hp-2" class="fg-label">No. WhatsApp (Notifikasi WA Otomatis)</label>
                        <input id="akun-no_hp-2" name="no_hp" type="text" x-model="terpilih.no_hp" placeholder="0812xxxxxxxx" class="fg-input">
                    </div>
                    <template x-if="['super_admin', 'admin_pa', 'admin_bpl'].includes(terpilih.role)">
                        <div>
                            <label for="akun-role-2" class="fg-label">Peran Admin</label>
                            <select id="akun-role-2" name="role" x-model="terpilih.role" class="fg-input">
                                <option value="super_admin">Super Admin</option>
                                <option value="admin_pa">Admin Pembinaan Anggota</option>
                                <option value="admin_bpl">Admin BPL</option>
                            </select>
                        </div>
                    </template>

                    {{-- Panel Kata Sandi Saat Ini + Ubah Kata Sandi Langsung --}}
                    <div class="p-3.5 rounded-xl bg-canvas border border-line-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-700">Kata Sandi Aktif Saat Ini</span>
                            <div class="flex items-center gap-1.5" x-show="terpilih.sandi">
                                <button type="button" @click="tampilSandiEdit = !tampilSandiEdit"
                                        class="fg-btn-secondary fg-btn-sm"
                                        x-text="tampilSandiEdit ? 'Sembunyi' : 'Lihat'"></button>
                                <button type="button" @click="salinTeks(terpilih.sandi, $el)"
                                        class="fg-btn-secondary text-hmi-800 fg-btn-sm">
                                    Salin
                                </button>
                            </div>
                        </div>
                        <div class="tabular-nums text-xs px-2.5 py-1.5 rounded-lg bg-white border border-line-200 text-ink-900"
                             x-text="terpilih.sandi ? (tampilSandiEdit ? terpilih.sandi : '••••••••••••') : 'Belum tercatat — isi kata sandi baru di bawah'"></div>

                        <div class="pt-1">
                            <label for="akun-password_baru" class="fg-label">Ubah Kata Sandi (Opsional)</label>
                            <input id="akun-password_baru" name="password_baru" type="text" placeholder="Kosongkan jika tidak mengubah (min. 8 huruf & angka)"
                                   class="fg-input">
                        </div>
                        <label class="flex items-center gap-2 text-xs text-ink-600 cursor-pointer">
                            <input type="checkbox" name="wajib_ganti_sandi" value="1" class="w-4 h-4 shrink-0 accent-hmi-700">
                            <span>Wajibkan pengguna mengganti sandi saat login berikutnya</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="fg-btn-secondary">Batal</button>
                        <button type="submit" class="fg-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Reset Sandi --}}
        <div x-show="modalReset" x-cloak class="fg-modal" @keydown.escape.window="modalReset = false">
            <div @click.outside="modalReset = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-md" role="dialog" aria-modal="true" aria-label="Reset Kata Sandi">
                <h2 class="text-lg font-semibold text-ink-950">Reset Kata Sandi</h2>
                <p class="text-[13px] text-ink-600 mt-1">
                    Reset kata sandi untuk <strong x-text="terpilih.nama"></strong> (<span class="tabular-nums" x-text="terpilih.username"></span>). Seluruh sesi login aktif akun ini akan langsung diputus.
                </p>
                <form method="POST" :action="'/akun/' + terpilih.id + '/reset-sandi'" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="akun-password_manual-2" class="fg-label">Sandi Sementara Manual (Kosongkan untuk acak aman)</label>
                        <input id="akun-password_manual-2" name="password_manual" type="text" placeholder="Min. 8 karakter kombinasi huruf & angka" class="fg-input">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalReset = false" class="fg-btn-secondary">Batal</button>
                        <button type="submit" class="fg-btn-primary">Reset Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
        {{-- Modal Ekspor PDF Data Akun (Username & Kata Sandi) --}}
        <div x-show="modalEkspor" x-cloak class="fg-modal" @keydown.escape.window="modalEkspor = false">
            <div @click.outside="modalEkspor = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-md" role="dialog" aria-modal="true" aria-label="Ekspor PDF Data Akun">
                <h2 class="text-lg font-semibold text-ink-950">Ekspor PDF Data Akun</h2>
                <p class="text-[13px] text-ink-600 mt-1">
                    Unduh atau pratinjau daftar username dan kata sandi akun sesuai filter untuk dibagikan secara pribadi kepada kader atau pengurus.
                </p>

                <div class="mt-4 space-y-3.5">
                    <div>
                        <label for="ekspor-role" class="fg-label">Peran Akun</label>
                        <select id="ekspor-role" x-model="eksporRole" class="fg-input">
                            <option value="kader">Semua Kader (termasuk Instruktur)</option>
                            <option value="instruktur">Instruktur Saja</option>
                            <option value="semua">Semua Peran</option>
                            <option value="komisariat">Komisariat</option>
                            <option value="admin_pa">Admin Pembinaan Anggota</option>
                            <option value="admin_bpl">Admin BPL</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>

                    <div>
                        <label for="ekspor-status" class="fg-label">Status Akun</label>
                        <select id="ekspor-status" x-model="eksporStatus" class="fg-input">
                            <option value="semua">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="belum_ganti_sandi">Belum Ganti Sandi Awal</option>
                        </select>
                    </div>

                    <div>
                        <label for="ekspor-komisariat" class="fg-label">Komisariat (Opsional)</label>
                        <select id="ekspor-komisariat" x-model="eksporKomisariat" class="fg-input">
                            <option value="">Semua Komisariat</option>
                            @foreach($komisariatList as $kom)
                                <option value="{{ $kom->id }}">{{ $kom->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3 rounded-xl bg-canvas border border-line-200 text-xs text-ink-600">
                        Dokumen PDF ini memuat <strong>username dan kata sandi aktif</strong>. Simpan dan bagikan secara terbatas kepada pemilik akun masing-masing.
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-2">
                        <button type="button" @click="modalEkspor = false" class="fg-btn-secondary">Batal</button>
                        <button type="button"
                                @click="modalEkspor = false; window.bukaPratinjauPdf(urlEksporPdf('lihat'), 'Daftar Akun & Kata Sandi', urlEksporPdf('unduh'))"
                                class="fg-btn-secondary">
                            Pratinjau PDF
                        </button>
                        <a :href="urlEksporPdf('unduh')" @click="modalEkspor = false" class="fg-btn-primary">
                            Unduh PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
