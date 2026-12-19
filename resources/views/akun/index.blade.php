@extends('layouts.app')

@section('judul', 'Akun & Hak Akses')

@section('konten')
    <div x-data="{
        modalTambah: {{ old('_form') === 'tambah_akun' && $errors->any() ? 'true' : 'false' }},
        modalEdit: {{ old('_form') === 'edit_akun' && $errors->any() ? 'true' : 'false' }},
        modalReset: false,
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
        bukaReset(u) { this.terpilih = u; this.modalReset = true; }
    }">
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-950 tracking-tight">Akun &amp; Hak Akses</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola akun pengurus, komisariat, dan kader. Kata sandi tersimpan aman dengan bcrypt + enkripsi AES-256 khusus pemantauan Super Admin.</p>
            </div>
            <button type="button" @click="modalTambah = true"
                    class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold transition cursor-pointer shrink-0">
                + Buat Akun Admin
            </button>
        </div>

        {{-- Ringkasan Segmen Horizontal --}}
        <div class="bg-white border border-line-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-line-200 mb-5">
            <div class="p-4">
                <div class="text-xs text-ink-500">Total Akun</div>
                <div class="font-mono tabular-nums text-2xl font-semibold text-ink-950 mt-1">{{ $ringkasan['total'] }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Aktif</div>
                <div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700 mt-1">{{ $ringkasan['aktif'] }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Nonaktif</div>
                <div class="font-mono tabular-nums text-2xl font-semibold text-danger-600 mt-1">{{ $ringkasan['nonaktif'] }}</div>
            </div>
            <div class="p-4">
                <div class="text-xs text-ink-500">Belum Ganti Sandi Awal</div>
                <div class="font-mono tabular-nums text-2xl font-semibold text-gold-700 mt-1">{{ $ringkasan['belum_ganti_sandi'] }}</div>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('akun.index') }}" class="bg-white rounded-lg border border-line-200 p-4 mb-5 grid sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-5">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau email..."
                       class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
            </div>
            <div class="sm:col-span-3">
                <select name="role" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                    <option value="">Semua Peran</option>
                    @foreach(['super_admin' => 'Super Admin', 'admin_pa' => 'Admin PA', 'admin_bpl' => 'Admin BPL', 'komisariat' => 'Komisariat', 'kader' => 'Kader'] as $k => $lbl)
                        <option value="{{ $k }}" @selected($role === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">Filter</button>
                @if($q !== '' || $role !== '' || $status !== '')
                    <a href="{{ route('akun.index') }}" class="px-3 py-2 rounded-md border border-line-300 text-xs font-semibold text-ink-600 flex items-center">Reset</a>
                @endif
            </div>
        </form>

        {{-- Tabel Akun --}}
        <div class="bg-white rounded-lg border border-line-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Nama &amp; Username</th>
                            <th class="px-4 py-3 font-semibold">Peran</th>
                            <th class="px-4 py-3 font-semibold">Kata Sandi Aktif</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Login Terakhir</th>
                            <th class="px-4 py-3 font-semibold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($akunList as $u)
                            @php($sandiAktif = $u->lihatSandi())
                            <tr class="hover:bg-canvas/70">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink-950">{{ $u->nama }}</div>
                                    <div class="text-xs text-ink-500 font-mono">
                                        {{ $u->username }}
                                        @if($u->email) &middot; {{ $u->email }} @endif
                                        @php($waTampil = $u->no_hp ?: $u->kader?->hp)
                                        @if($waTampil) &middot; WA: {{ $waTampil }} @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 rounded border border-hmi-200 bg-hmi-100 text-hmi-900 text-xs font-medium">
                                        {{ \App\Models\User::labelPeran($u->role) }}
                                    </span>
                                    @if($u->bisaInstruktur())
                                        <span class="inline-block px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-medium ml-1">
                                            Instruktur
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap" x-data="{ tampil: false }">
                                    @if($sandiAktif !== null)
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="font-mono text-xs px-2 py-0.5 rounded border border-line-200 bg-canvas text-ink-900"
                                                  x-text="tampil ? @js($sandiAktif) : '••••••••'"></span>
                                            <button type="button" @click="tampil = !tampil"
                                                    class="px-2 py-0.5 rounded border border-line-300 bg-white hover:bg-canvas text-[11px] font-semibold text-ink-700 cursor-pointer"
                                                    x-text="tampil ? 'Sembunyi' : 'Lihat'"></button>
                                            <button type="button" @click="salinTeks(@js($sandiAktif), $el)"
                                                    class="px-2 py-0.5 rounded border border-line-300 bg-white hover:bg-canvas text-[11px] font-semibold text-hmi-800 cursor-pointer">
                                                Salin
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-ink-500 italic">Belum tercatat (ubah / reset)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div>
                                        @if($u->aktif)
                                            <span class="inline-block px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-medium">Aktif</span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-medium">Nonaktif</span>
                                        @endif
                                    </div>
                                    @if($u->wajib_ganti_sandi)
                                        <div class="text-[11px] text-gold-700">Belum ganti sandi awal</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-600 whitespace-nowrap">
                                    {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i').' WIB' : 'Belum pernah' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button type="button"
                                                @click="bukaEdit({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: @js($u->email ?? ''), no_hp: @js($u->no_hp ?: ($u->kader?->hp ?? '')), role: @js($u->role), sandi: @js($sandiAktif ?? '') })"
                                                class="px-2.5 py-1 rounded border border-line-300 hover:bg-canvas text-xs font-semibold text-ink-800 cursor-pointer">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                @click="bukaReset({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: '', role: @js($u->role), sandi: '' })"
                                                class="px-2.5 py-1 rounded border border-gold-200 bg-gold-50 hover:bg-gold-100 text-xs font-semibold text-gold-700 cursor-pointer">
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
                                                        class="px-2.5 py-1 rounded text-xs font-semibold cursor-pointer
                                                        {{ $u->aktif ? 'border border-danger-200 text-danger-700 hover:bg-danger-50' : 'bg-hmi-700 text-white hover:bg-hmi-800' }}">
                                                    {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-ink-500">Tidak ada akun yang cocok dengan filter.</td>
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
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
            <div @click.outside="modalTambah = false" class="bg-white rounded-lg border border-line-300 max-w-md w-full p-6">
                <h2 class="text-lg font-bold text-ink-950">Buat Akun Admin Baru</h2>
                <p class="text-xs text-ink-500 mt-1">Akun Komisariat dibuat otomatis saat menambah Komisariat di Master Data; akun Kader dibuat otomatis oleh Admin PA.</p>

                <form method="POST" action="{{ route('akun.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <input type="hidden" name="_form" value="tambah_akun">
                    @if(old('_form') === 'tambah_akun' && $errors->any())
                        <div class="rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3 py-2 text-xs space-y-0.5">
                            @foreach($errors->all() as $err)
                                <div>- {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Lengkap *</label>
                        <input name="nama" type="text" required value="{{ old('_form') === 'tambah_akun' ? old('nama') : '' }}"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Username * (minimal 3 karakter)</label>
                        <input name="username" type="text" required value="{{ old('_form') === 'tambah_akun' ? old('username') : '' }}"
                               placeholder="contoh: admin.pa2" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Email (Opsional)</label>
                        <input name="email" type="email" value="{{ old('_form') === 'tambah_akun' ? old('email') : '' }}"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">No. WhatsApp (Opsional, untuk notifikasi WA otomatis)</label>
                        <input name="no_hp" type="text" value="{{ old('_form') === 'tambah_akun' ? old('no_hp') : '' }}"
                               placeholder="0812xxxxxxxx" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Peran *</label>
                        <select name="role" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                            <option value="admin_pa" @selected(old('role') === 'admin_pa')>Admin PA</option>
                            <option value="admin_bpl" @selected(old('role') === 'admin_bpl')>Admin BPL</option>
                            <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Kata Sandi Sementara (Kosongkan agar dibuat acak otomatis)</label>
                        <input name="password_manual" type="text" placeholder="Min. 8 karakter kombinasi huruf & angka"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Akun (Nama, Email, Peran, Lihat & Ubah Kata Sandi) --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60 overflow-y-auto">
            <div @click.outside="modalEdit = false" class="bg-white rounded-lg border border-line-300 max-w-md w-full p-6 my-8">
                <h2 class="text-lg font-bold text-ink-950">Ubah Akun <span class="font-mono text-hmi-800" x-text="terpilih.username"></span></h2>
                <form method="POST" :action="'/akun/' + terpilih.id" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit_akun">
                    <input type="hidden" name="_edit_id" :value="terpilih.id">
                    <input type="hidden" name="_edit_username" :value="terpilih.username">
                    <input type="hidden" name="_edit_sandi" :value="terpilih.sandi">

                    @if(old('_form') === 'edit_akun' && $errors->any())
                        <div class="rounded-md bg-danger-50 border border-danger-200 text-danger-700 px-3 py-2 text-xs space-y-0.5">
                            @foreach($errors->all() as $err)
                                <div>- {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama</label>
                        <input name="nama" type="text" required x-model="terpilih.nama" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Email</label>
                        <input name="email" type="email" x-model="terpilih.email" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">No. WhatsApp (Notifikasi WA Otomatis)</label>
                        <input name="no_hp" type="text" x-model="terpilih.no_hp" placeholder="0812xxxxxxxx" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <template x-if="['super_admin', 'admin_pa', 'admin_bpl'].includes(terpilih.role)">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Peran Admin</label>
                            <select name="role" x-model="terpilih.role" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                <option value="super_admin">Super Admin</option>
                                <option value="admin_pa">Admin PA</option>
                                <option value="admin_bpl">Admin BPL</option>
                            </select>
                        </div>
                    </template>

                    {{-- Panel Kata Sandi Saat Ini + Ubah Kata Sandi Langsung --}}
                    <div class="p-3.5 rounded-md bg-canvas border border-line-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink-700">Kata Sandi Aktif Saat Ini</span>
                            <div class="flex items-center gap-1.5" x-show="terpilih.sandi">
                                <button type="button" @click="tampilSandiEdit = !tampilSandiEdit"
                                        class="px-2 py-0.5 rounded border border-line-300 bg-white text-[11px] font-semibold text-ink-700 cursor-pointer"
                                        x-text="tampilSandiEdit ? 'Sembunyi' : 'Lihat'"></button>
                                <button type="button" @click="salinTeks(terpilih.sandi, $el)"
                                        class="px-2 py-0.5 rounded border border-line-300 bg-white text-[11px] font-semibold text-hmi-800 cursor-pointer">
                                    Salin
                                </button>
                            </div>
                        </div>
                        <div class="font-mono text-xs px-2.5 py-1.5 rounded bg-white border border-line-200 text-ink-900"
                             x-text="terpilih.sandi ? (tampilSandiEdit ? terpilih.sandi : '••••••••••••') : 'Belum tercatat — isi kata sandi baru di bawah'"></div>

                        <div class="pt-1">
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Ubah Kata Sandi (Opsional)</label>
                            <input name="password_baru" type="text" placeholder="Kosongkan jika tidak mengubah (min. 8 huruf & angka)"
                                   class="w-full rounded-md border border-line-300 bg-white px-3 py-2 text-sm font-mono">
                        </div>
                        <label class="flex items-center gap-2 text-xs text-ink-600 cursor-pointer">
                            <input type="checkbox" name="wajib_ganti_sandi" value="1" class="rounded">
                            <span>Wajibkan pengguna mengganti sandi saat login berikutnya</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Reset Sandi --}}
        <div x-show="modalReset" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
            <div @click.outside="modalReset = false" class="bg-white rounded-lg border border-line-300 max-w-md w-full p-6">
                <h2 class="text-lg font-bold text-ink-950">Reset Kata Sandi</h2>
                <p class="text-xs text-ink-600 mt-1">
                    Reset kata sandi untuk <strong x-text="terpilih.nama"></strong> (<span class="font-mono" x-text="terpilih.username"></span>). Seluruh sesi login aktif akun ini akan langsung diputus.
                </p>
                <form method="POST" :action="'/akun/' + terpilih.id + '/reset-sandi'" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Sandi Sementara Manual (Kosongkan untuk acak aman)</label>
                        <input name="password_manual" type="text" placeholder="Min. 8 karakter kombinasi huruf & angka" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalReset = false" class="px-4 py-2 rounded-md border border-line-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">Reset Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
