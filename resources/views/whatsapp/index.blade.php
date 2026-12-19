@extends('layouts.app')

@section('judul', 'Notifikasi WhatsApp')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Notifikasi WhatsApp Otomatis</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                Setiap notifikasi sistem (agenda, surat mandat, pengajuan LK I, SK MoT/Screener, &amp; Internship Course) otomatis dikirim ke WhatsApp pengguna yang memiliki nomor telepon terdaftar.
            </p>
        </div>
        <a href="{{ route('akun.index') }}"
           class="px-3.5 py-2 rounded-md border border-line-300 bg-white hover:bg-canvas text-xs font-semibold text-ink-800 shrink-0">
            Kelola Nomor WA Akun &rarr;
        </a>
    </div>

    {{-- Ringkasan Segmen Horizontal --}}
    <div class="bg-white border border-line-200 rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-line-200 mb-6">
        <div class="p-4">
            <div class="text-xs text-ink-500">Status Integrasi</div>
            <div class="text-lg font-bold mt-1 {{ $cfg['aktif'] ? 'text-hmi-700' : 'text-ink-600' }}">
                {{ $cfg['aktif'] ? 'Aktif' : 'Nonaktif' }}
            </div>
        </div>
        <div class="p-4">
            <div class="text-xs text-ink-500">Akun Bernomor WA</div>
            <div class="font-mono tabular-nums text-2xl font-semibold text-ink-950 mt-1">{{ $ringkasan['akun_bernomor'] }}</div>
        </div>
        <div class="p-4">
            <div class="text-xs text-ink-500">Terkirim / Simulasi</div>
            <div class="font-mono tabular-nums text-2xl font-semibold text-hmi-700 mt-1">
                {{ $ringkasan['terkirim'] }} <span class="text-xs font-normal text-ink-500">/ {{ $ringkasan['simulasi'] }} uji</span>
            </div>
        </div>
        <div class="p-4">
            <div class="text-xs text-ink-500">Gagal Kirim</div>
            <div class="font-mono tabular-nums text-2xl font-semibold {{ $ringkasan['gagal'] > 0 ? 'text-danger-600' : 'text-ink-950' }} mt-1">{{ $ringkasan['gagal'] }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 mb-6" x-data="{ provider: @js($cfg['provider']) }">
        {{-- Pengaturan Gateway --}}
        <div class="lg:col-span-7 bg-white border border-line-200 rounded-lg p-5">
            <h2 class="text-base font-bold text-ink-950 mb-1">Konfigurasi Gateway WhatsApp</h2>
            <p class="text-xs text-ink-500 mb-4">
                Token API disimpan terenkripsi AES-256. Gunakan <strong>Fonnte</strong>, <strong>Wablas</strong>, atau <strong>Webhook VPS (WAHA / Baileys)</strong> untuk pengiriman langsung, atau <strong>Simulasi Lokal</strong> untuk uji alur.
            </p>

            <form method="POST" action="{{ route('whatsapp.simpan') }}" class="space-y-4 text-sm">
                @csrf

                <label class="flex items-center gap-2.5 p-3 rounded-md border border-line-200 bg-canvas cursor-pointer">
                    <input type="checkbox" name="aktif" value="1" @checked($cfg['aktif']) class="rounded border-line-300">
                    <div>
                        <div class="text-xs font-bold text-ink-950">Aktifkan Pengiriman WhatsApp Otomatis</div>
                        <div class="text-[11px] text-ink-500">Saat aktif, setiap notifikasi baru akan langsung diteruskan ke nomor WA penerima.</div>
                    </div>
                </label>

                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Penyedia / Gateway *</label>
                        <select name="provider" x-model="provider"
                                class="w-full rounded-md border border-line-300 px-3 py-2 text-sm bg-white focus:border-hmi-700 outline-none">
                            @foreach($providers as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">Footer Pesan</label>
                        <input type="text" name="footer" value="{{ old('footer', $cfg['footer']) }}"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">
                    </div>
                </div>

                <div x-show="provider !== 'log'" x-cloak class="space-y-3.5 pt-1">
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">URL Endpoint API</label>
                        <input type="url" name="endpoint" value="{{ old('endpoint', $cfg['endpoint']) }}"
                               placeholder="https://api.fonnte.com/send atau http://localhost:3000/api/sendText"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono focus:border-hmi-700 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-800 mb-1">
                            Token / API Key
                            @if($cfg['punya_token'])
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-hmi-50 border border-hmi-200 text-hmi-800 text-[10.5px]">Tersimpan</span>
                            @endif
                        </label>
                        <input type="password" name="token" autocomplete="new-password"
                               placeholder="{{ $cfg['punya_token'] ? 'Biarkan kosong jika tidak ingin mengganti token' : 'Masukkan API Key dari Fonnte / Wablas / VPS' }}"
                               class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono focus:border-hmi-700 outline-none">
                        @if($cfg['punya_token'])
                            <label class="inline-flex items-center gap-1.5 mt-1.5 text-xs text-danger-700 cursor-pointer">
                                <input type="checkbox" name="hapus_token" value="1">
                                <span>Hapus token tersimpan</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-line-200">
                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                        Simpan Konfigurasi WhatsApp
                    </button>
                </div>
            </form>
        </div>

        {{-- Kirim Pesan Uji --}}
        <div class="lg:col-span-5 bg-white border border-line-200 rounded-lg p-5">
            <h2 class="text-base font-bold text-ink-950 mb-1">Uji Kirim Pesan WhatsApp</h2>
            <p class="text-xs text-ink-500 mb-4">
                Kirim pesan uji ke nomor telepon Indonesia (format <span class="font-mono">08...</span> atau <span class="font-mono">628...</span> otomatis dinormalisasi).
            </p>

            <form method="POST" action="{{ route('whatsapp.uji') }}" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Nomor WhatsApp Tujuan *</label>
                    <input type="text" name="nomor_uji" required value="{{ old('nomor_uji', auth()->user()->no_hp ?? '') }}"
                           placeholder="0812xxxxxxxx"
                           class="w-full rounded-md border border-line-300 px-3 py-2 text-sm font-mono focus:border-hmi-700 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink-800 mb-1">Isi Pesan Uji *</label>
                    <textarea name="pesan_uji" rows="4" required
                              class="w-full rounded-md border border-line-300 px-3 py-2 text-sm focus:border-hmi-700 outline-none">{{ old('pesan_uji', 'Uji koneksi notifikasi WhatsApp otomatis dari Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi.') }}</textarea>
                </div>
                <div class="flex justify-end pt-1">
                    <button type="submit" class="px-4 py-2 rounded-md bg-hmi-800 hover:bg-hmi-900 text-white text-xs font-semibold cursor-pointer">
                        Kirim Pesan Uji
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Riwayat Pengiriman WhatsApp --}}
    <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-line-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-ink-950">Riwayat Pengiriman Notifikasi WhatsApp (40 Terbaru)</h2>
            <span class="text-xs text-ink-500">Nomor kader diambil otomatis dari biodata kader / akun</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-canvas border-b border-line-200 uppercase tracking-wider text-ink-600">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Waktu</th>
                        <th class="px-4 py-3 font-semibold">Penerima &amp; Nomor</th>
                        <th class="px-4 py-3 font-semibold">Gateway</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Pesan &amp; Respons</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-200">
                    @forelse($logs as $lg)
                        <tr class="hover:bg-canvas/70">
                            <td class="px-4 py-3 font-mono whitespace-nowrap text-ink-600">
                                {{ $lg->created_at?->format('d/m/Y H:i') }} WIB
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-semibold text-ink-950">{{ $lg->user?->nama ?? 'Uji Manual' }}</div>
                                <div class="font-mono text-ink-500">{{ $lg->nomor }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-ink-700">{{ $lg->provider }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($lg->status === 'terkirim')
                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 font-semibold">Terkirim</span>
                                @elseif($lg->status === 'simulasi')
                                    <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 font-semibold">Simulasi</span>
                                @elseif($lg->status === 'gagal')
                                    <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 font-semibold">Gagal</span>
                                @else
                                    <span class="px-2 py-0.5 rounded border border-line-200 bg-canvas text-ink-600 font-semibold">Dilewati</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-ink-800 line-clamp-2">{{ \Illuminate\Support\Str::limit($lg->pesan, 140) }}</div>
                                @if($lg->respons)
                                    <div class="text-[11px] font-mono text-ink-500 mt-0.5">{{ \Illuminate\Support\Str::limit($lg->respons, 120) }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-ink-500">Belum ada riwayat pengiriman WhatsApp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
