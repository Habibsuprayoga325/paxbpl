@extends('layouts.app')

@section('judul', 'Akun & Hak Akses')

@section('konten')
    <div x-data="{
        modalTambah: false,
        modalEdit: false,
        modalReset: false,
        terpilih: { id: null, nama: '', username: '', email: '', role: '' },
        bukaEdit(u) { this.terpilih = u; this.modalEdit = true; },
        bukaReset(u) { this.terpilih = u; this.modalReset = true; }
    }">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-ink-950">Akun & Hak Akses</h1>
                <p class="text-sm text-ink-600 mt-0.5">Kelola akun admin, komisariat, dan kader. Kata sandi tersimpan terenkripsi (bcrypt) dan tidak pernah disimpan dalam teks biasa.</p>
            </div>
            <button type="button" @click="modalTambah = true"
                    class="px-4 py-2.5 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-bold shadow-xs transition cursor-pointer shrink-0">
                + Buat Akun Admin
            </button>
        </div>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            <div class="bg-white rounded-xl border border-ink-200 p-4">
                <div class="text-xs text-ink-500">Total Akun</div>
                <div class="text-2xl font-extrabold text-ink-950 mt-1">{{ $ringkasan['total'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-ink-200 p-4">
                <div class="text-xs text-ink-500">Aktif</div>
                <div class="text-2xl font-extrabold text-hmi-800 mt-1">{{ $ringkasan['aktif'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-ink-200 p-4">
                <div class="text-xs text-ink-500">Nonaktif</div>
                <div class="text-2xl font-extrabold text-danger-600 mt-1">{{ $ringkasan['nonaktif'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-ink-200 p-4">
                <div class="text-xs text-ink-500">Belum Ganti Sandi Awal</div>
                <div class="text-2xl font-extrabold text-gold-700 mt-1">{{ $ringkasan['belum_ganti_sandi'] }}</div>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('akun.index') }}" class="bg-white rounded-2xl border border-ink-200 p-4 mb-5 grid sm:grid-cols-12 gap-3">
            <div class="sm:col-span-5">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, username, atau email..."
                       class="w-full rounded-xl border border-ink-200 px-3.5 py-2 text-sm focus:border-hmi-700 outline-none">
            </div>
            <div class="sm:col-span-3">
                <select name="role" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                    <option value="">Semua Peran</option>
                    @foreach(['super_admin' => 'Super Admin', 'admin_pa' => 'Admin PA', 'admin_bpl' => 'Admin BPL', 'komisariat' => 'Komisariat', 'kader' => 'Kader'] as $k => $lbl)
                        <option value="{{ $k }}" @selected($role === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-sm font-semibold cursor-pointer">Filter</button>
                @if($q !== '' || $role !== '' || $status !== '')
                    <a href="{{ route('akun.index') }}" class="px-3 py-2 rounded-xl border border-ink-200 text-xs font-semibold text-ink-600 flex items-center">Reset</a>
                @endif
            </div>
        </form>

        {{-- Tabel Akun --}}
        <div class="bg-white rounded-2xl border border-ink-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-hmi-50 border-b border-ink-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            <th class="px-4 py-3 font-bold">Nama & Username</th>
                            <th class="px-4 py-3 font-bold">Peran</th>
                            <th class="px-4 py-3 font-bold">Status</th>
                            <th class="px-4 py-3 font-bold">Login Terakhir</th>
                            <th class="px-4 py-3 font-bold text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200/70">
                        @forelse($akunList as $u)
                            <tr class="hover:bg-hmi-50/40">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-ink-950">{{ $u->nama }}</div>
                                    <div class="text-xs text-ink-500 font-mono">
                                        {{ $u->username }}
                                        @if($u->email) &middot; {{ $u->email }} @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-hmi-100 text-hmi-800">
                                        {{ \App\Models\User::labelPeran($u->role) }}
                                    </span>
                                    @if($u->bisaInstruktur())
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-gold-100 text-gold-700 ml-1">
                                            + Instruktur
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 space-y-1">
                                    <div>
                                        @if($u->aktif)
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-hmi-700">● Aktif</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-danger-600">● Nonaktif</span>
                                        @endif
                                    </div>
                                    @if($u->wajib_ganti_sandi)
                                        <div class="text-[11px] text-gold-700 font-medium">Belum ganti sandi awal</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-ink-500">
                                    {{ $u->last_login_at ? $u->last_login_at->format('d/m/Y H:i') : 'Belum pernah' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button type="button"
                                                @click="bukaEdit({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: @js($u->email ?? ''), role: @js($u->role) })"
                                                class="px-2.5 py-1 rounded-lg border border-ink-200 hover:bg-hmi-50 text-xs font-semibold text-ink-800 cursor-pointer">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                @click="bukaReset({ id: {{ $u->id }}, nama: @js($u->nama), username: @js($u->username), email: '', role: @js($u->role) })"
                                                class="px-2.5 py-1 rounded-lg border border-gold-500/40 bg-gold-50 hover:bg-gold-100 text-xs font-semibold text-gold-700 cursor-pointer">
                                            Reset Sandi
                                        </button>
                                        @if((int) $u->id !== (int) auth()->id())
                                            <form method="POST" action="{{ route('akun.toggle', $u) }}"
                                                  onsubmit="return confirm('{{ $u->aktif ? 'Nonaktifkan akun ini dan putus semua sesinya?' : 'Aktifkan kembali akun ini?' }}')">
                                                @csrf
                                                <button type="submit"
                                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer
                                                        {{ $u->aktif ? 'border border-danger-600/30 text-danger-700 hover:bg-danger-50' : 'bg-hmi-700 text-white hover:bg-hmi-600' }}">
                                                    {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-ink-500">Tidak ada akun yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($akunList->hasPages())
                <div class="px-4 py-3 border-t border-ink-200">{{ $akunList->links() }}</div>
            @endif
        </div>

        {{-- Modal Buat Akun Admin --}}
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
            <div @click.outside="modalTambah = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-ink-950">Buat Akun Admin Baru</h2>
                <p class="text-xs text-ink-500 mt-1">Akun Komisariat dibuat otomatis saat menambah Komisariat di Master Data; akun Kader dibuat otomatis oleh Admin PA.</p>

                <form method="POST" action="{{ route('akun.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama Lengkap *</label>
                        <input name="nama" type="text" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Username *</label>
                        <input name="username" type="text" required placeholder="contoh: admin.pa2" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Email (Opsional)</label>
                        <input name="email" type="email" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Peran *</label>
                        <select name="role" required class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                            <option value="admin_pa">Admin PA</option>
                            <option value="admin_bpl">Admin BPL</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Kata Sandi Sementara (Kosongkan untuk acak otomatis)</label>
                        <input name="password_manual" type="text" placeholder="Min. 8 karakter huruf & angka" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm font-mono">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-xl border border-ink-200 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-bold cursor-pointer">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Akun --}}
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
            <div @click.outside="modalEdit = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-ink-950">Ubah Akun <span class="font-mono text-hmi-800" x-text="terpilih.username"></span></h2>
                <form method="POST" :action="'/akun/' + terpilih.id" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Nama</label>
                        <input name="nama" type="text" required x-model="terpilih.nama" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Email</label>
                        <input name="email" type="email" x-model="terpilih.email" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                    </div>
                    <template x-if="['super_admin', 'admin_pa', 'admin_bpl'].includes(terpilih.role)">
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Peran Admin</label>
                            <select name="role" x-model="terpilih.role" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm">
                                <option value="super_admin">Super Admin</option>
                                <option value="admin_pa">Admin PA</option>
                                <option value="admin_bpl">Admin BPL</option>
                            </select>
                        </div>
                    </template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-xl border border-ink-200 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-600 text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Reset Sandi --}}
        <div x-show="modalReset" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-950/60">
            <div @click.outside="modalReset = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-ink-950">Reset Kata Sandi</h2>
                <p class="text-xs text-ink-600 mt-1">
                    Reset kata sandi untuk <strong x-text="terpilih.nama"></strong> (<span class="font-mono" x-text="terpilih.username"></span>). Seluruh sesi login aktif milik akun ini akan langsung terputus.
                </p>
                <form method="POST" :action="'/akun/' + terpilih.id + '/reset-sandi'" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Sandi Sementara Manual (Opsional — kosongkan untuk acak aman)</label>
                        <input name="password_manual" type="text" placeholder="Kosongkan untuk generate acak 10 karakter" class="w-full rounded-xl border border-ink-200 px-3 py-2 text-sm font-mono">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="modalReset = false" class="px-4 py-2 rounded-xl border border-ink-200 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-gold-500 hover:bg-gold-600 text-ink-950 text-xs font-bold cursor-pointer">Reset Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
