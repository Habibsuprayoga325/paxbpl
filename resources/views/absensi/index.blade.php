@extends('layouts.app')

@section('judul', 'Absensi & Nilai Follow Up / Upgrading')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Verifikasi Absensi &amp; Penilaian Kualitatif</h1>
        <p class="text-sm text-ink-600 mt-0.5">Kader wajib konfirmasi kehadiran terlebih dahulu sebelum dapat diverifikasi. Setelah disahkan, kehadiran Hadir masuk ke grafik kader dan penilaian kualitatif masuk ke biodata kader.</p>
    </div>

    @if($agendaList->isEmpty())
        <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
            Belum ada agenda Follow Up atau Upgrading yang menjadi tanggung jawab verifikasi Anda.
        </div>
    @else
        {{-- SECTION 1: AGENDA AKTIF MENUNGGU VERIFIKASI & PENGESAHAN --}}
        <div class="mb-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-2.5">
                Menunggu Verifikasi &amp; Pengesahan ({{ $agendaAktifList->count() }})
            </h2>

            @if($agendaAktifList->isEmpty())
                <div class="bg-white border border-line-200 rounded-lg p-5 text-sm text-ink-600">
                    Seluruh agenda Follow Up / Upgrading yang menjadi tanggung jawab Anda sudah disahkan. Klik salah satu agenda pada bagian <strong>Riwayat Absensi Sudah Disahkan</strong> di bawah untuk melihat detail daftar hadirnya.
                </div>
            @else
                <div class="bg-white border border-line-200 rounded-lg p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" action="{{ route('absensi.index') }}" class="flex items-center gap-2 flex-1 min-w-[240px]">
                        <label class="text-xs font-semibold text-ink-700 shrink-0">Pilih Agenda Aktif:</label>
                        <select name="agenda_id" onchange="this.form.submit()" class="flex-1 rounded-md border border-line-300 px-3 py-2 text-sm">
                            @foreach($agendaAktifList as $ag)
                                <option value="{{ $ag->id }}" @selected($agendaAktif?->id === $ag->id)>
                                    {{ $ag->tanggal?->format('d/m/Y') }} ({{ $ag->jam_mulai }} WIB) — {{ $ag->judul }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($agendaAktif)
                        <form method="POST" action="{{ route('absensi.sahkan', $agendaAktif) }}"
                              data-konfirmasi="Sahkan absensi sekarang? Kader yang belum konfirmasi akan otomatis tercatat Tidak Hadir dan hasil dikirim ke semua kader."
                              data-konfirmasi-judul="Sahkan Absensi & Nilai"
                              data-konfirmasi-tombol="Ya, Sahkan Absensi"
                              data-konfirmasi-jenis="utama">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                                Sahkan Absensi
                            </button>
                        </form>
                    @endif
                </div>

                @if($agendaAktif)
                    <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                        <form id="form-verifikasi-absensi" method="POST" action="{{ route('absensi.simpan', $agendaAktif) }}">
                            @csrf
                        </form>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Nama Kader</th>
                                        <th class="px-4 py-3 font-semibold">Konfirmasi Kader</th>
                                        <th class="px-4 py-3 font-semibold">Verifikasi Lapangan</th>
                                        <th class="px-4 py-3 font-semibold">Penilaian Kualitatif</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line-200">
                                    @foreach($agendaAktif->penerima->whereNotNull('kader_id')->reject(fn ($p) => $agendaAktif->pemateri_kader_id && (int) $p->kader_id === (int) $agendaAktif->pemateri_kader_id) as $p)
                                        @php
                                            $valVerif = $p->status_verifikasi ?? $p->konfirmasi;
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-ink-950">{{ $p->kader?->nama ?? '-' }}</div>
                                                <div class="text-xs text-ink-500">{{ $p->kader?->komisariat?->namaSingkat() }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-xs">
                                                @if($p->konfirmasi === 'hadir')
                                                    <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 font-semibold">Hadir</span>
                                                @elseif($p->konfirmasi === 'tidak_hadir')
                                                    <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 font-semibold">Tidak hadir</span>
                                                    <div class="text-[11px] text-ink-500 mt-0.5">{{ $p->alasan }}</div>
                                                @else
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-ink-500">Belum konfirmasi</span>
                                                        <form method="POST" action="{{ route('absensi.ingatkan', [$agendaAktif, $p]) }}">
                                                            @csrf
                                                            <button type="submit" class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold cursor-pointer">
                                                                Ingatkan kader
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($p->konfirmasi === null)
                                                    <span class="text-xs text-ink-500">Terkunci (tunggu konfirmasi)</span>
                                                @else
                                                    <select form="form-verifikasi-absensi" name="verifikasi[{{ $p->id }}]"
                                                            class="rounded-md border border-line-300 px-2.5 py-1.5 text-xs">
                                                        <option value="hadir" @selected($valVerif === 'hadir')>Hadir</option>
                                                        <option value="tidak_hadir" @selected($valVerif === 'tidak_hadir')>Tidak hadir</option>
                                                        <option value="tanpa_kabar" @selected($valVerif === 'tanpa_kabar')>Tanpa kabar</option>
                                                    </select>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($p->konfirmasi !== null)
                                                    <input form="form-verifikasi-absensi" name="kualitatif[{{ $p->id }}]" type="text"
                                                           value="{{ $p->penilaian_kualitatif }}"
                                                           placeholder="Catatan keaktifan / pemahaman materi..."
                                                           class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs">
                                                @else
                                                    <span class="text-xs text-ink-500">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="px-5 py-3.5 border-t border-line-200 bg-canvas flex justify-end">
                            <button type="submit" form="form-verifikasi-absensi"
                                    class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                                Simpan Progres Verifikasi
                            </button>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        {{-- SECTION 2: RIWAYAT ABSENSI SUDAH DISAHKAN / TERLAKSANA (TERTUTUP DEFAULT, KLIK UNTUK DETAIL) --}}
        @if($agendaDisahkanList->isNotEmpty())
            <div x-data="{ detailId: null }">
                <h2 class="text-xs font-bold uppercase tracking-wider text-ink-700 mb-2.5">
                    Riwayat Absensi Sudah Disahkan &amp; Terlaksana ({{ $agendaDisahkanList->count() }})
                </h2>

                <div class="space-y-3">
                    @foreach($agendaDisahkanList as $ag)
                        @php
                            $rk = $ag->ringkasanKehadiran();
                            $pesertaDetail = $ag->penerima
                                ->whereNotNull('kader_id')
                                ->reject(fn ($p) => $ag->pemateri_kader_id && (int) $p->kader_id === (int) $ag->pemateri_kader_id);
                        @endphp
                        <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                            <button type="button"
                                    @click="detailId = (detailId === {{ $ag->id }} ? null : {{ $ag->id }})"
                                    class="w-full text-left px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-canvas/70 transition cursor-pointer">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-[11px] font-semibold">{{ $ag->labelJenis() }}</span>
                                        @if($ag->absensi_disahkan_at)
                                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold">
                                                Disahkan {{ $ag->absensi_disahkan_at->format('d/m/Y H:i') }} WIB
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded border border-line-200 bg-canvas text-ink-600 text-[11px] font-semibold">{{ $ag->labelStatus() }}</span>
                                        @endif
                                    </div>
                                    <div class="font-bold text-sm text-ink-950 mt-1">{{ $ag->judul }}</div>
                                    <div class="text-xs text-ink-600 mt-1 flex flex-wrap items-center gap-2">
                                        <span class="font-mono">{{ $ag->tanggal?->format('d/m/Y') }} &middot; {{ $ag->jam_mulai }}–{{ $ag->jam_selesai }} WIB</span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Sasaran: <strong class="font-mono">{{ $rk['sasaran'] }}</strong></span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Hadir: <strong class="font-mono text-hmi-700">{{ $rk['hadir'] }}</strong></span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Tidak Hadir: <strong class="font-mono text-danger-600">{{ $rk['tidak_hadir'] }}</strong></span>
                                    </div>
                                </div>
                                <span class="px-3 py-1.5 rounded-md border border-line-300 bg-white text-ink-800 text-xs font-semibold shrink-0"
                                      x-text="detailId === {{ $ag->id }} ? 'Tutup Detail' : 'Lihat Detail'"></span>
                            </button>

                            <div x-show="detailId === {{ $ag->id }}" x-cloak class="border-t border-line-200">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm text-left">
                                        <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                                            <tr>
                                                <th class="px-4 py-2.5 font-semibold">Nama Kader</th>
                                                <th class="px-4 py-2.5 font-semibold">Konfirmasi</th>
                                                <th class="px-4 py-2.5 font-semibold">Status Akhir</th>
                                                <th class="px-4 py-2.5 font-semibold">Penilaian Kualitatif</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line-200 text-xs">
                                            @forelse($pesertaDetail as $p)
                                                @php
                                                    $stAkhir = $p->status_verifikasi ?? ($p->konfirmasi === 'hadir' ? 'hadir' : 'tidak_hadir');
                                                @endphp
                                                <tr>
                                                    <td class="px-4 py-2.5">
                                                        <div class="font-semibold text-ink-950">{{ $p->kader?->nama ?? '-' }}</div>
                                                        <div class="text-[11px] text-ink-500">{{ $p->kader?->komisariat?->namaSingkat() }}</div>
                                                    </td>
                                                    <td class="px-4 py-2.5 text-ink-600">
                                                        {{ $p->konfirmasi ? ucfirst(str_replace('_', ' ', $p->konfirmasi)) : 'Belum konfirmasi' }}
                                                        @if($p->alasan)<div class="text-[11px] text-ink-500">{{ $p->alasan }}</div>@endif
                                                    </td>
                                                    <td class="px-4 py-2.5">
                                                        @if($stAkhir === 'hadir')
                                                            <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 font-semibold">Hadir</span>
                                                        @elseif($stAkhir === 'tanpa_kabar')
                                                            <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 font-semibold">Tanpa kabar</span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 font-semibold">Tidak hadir</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-2.5 text-ink-700">{{ $p->penilaian_kualitatif ?: '-' }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="4" class="px-4 py-6 text-center text-ink-500">Tidak ada peserta tercatat.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
@endsection
