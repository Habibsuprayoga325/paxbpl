@extends('layouts.app')

@section('judul', 'Absensi & Nilai Follow Up / Upgrading')

@section('konten')
    <div class="mb-5">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/3d/papan-klip.webp') }}" alt="" class="fg-gambar-kepala">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Verifikasi Absensi &amp; Penilaian Kualitatif</h1>
                <p class="mt-1 text-sm text-ink-600 max-w-3xl">Kader wajib konfirmasi kehadiran terlebih dahulu sebelum dapat diverifikasi. Setelah disahkan, kehadiran Hadir masuk ke grafik kader dan penilaian kualitatif masuk ke biodata kader.</p>
            </div>
        </div>
    </div>

    @if($agendaList->isEmpty())
        <x-ui.kosong gambar="papan-klip" class="fg-card sm:[&>img]:hidden">Belum ada agenda Follow Up atau Upgrading yang menjadi tanggung jawab verifikasi Anda.</x-ui.kosong>
    @else
        {{-- SECTION 1: AGENDA AKTIF MENUNGGU VERIFIKASI & PENGESAHAN --}}
        <div class="mb-6">
            <h2 class="fg-card-title mb-2.5">
                Menunggu Verifikasi &amp; Pengesahan ({{ $agendaAktifList->count() }})
            </h2>

            @if($agendaAktifList->isEmpty())
                <div class="fg-card p-4 sm:p-5 text-sm text-ink-600">
                    Seluruh agenda Follow Up / Upgrading yang menjadi tanggung jawab Anda sudah disahkan. Klik salah satu agenda pada bagian <strong>Riwayat Absensi Sudah Disahkan</strong> di bawah untuk melihat detail daftar hadirnya.
                </div>
            @else
                <div class="fg-card p-4 mb-4 flex flex-wrap items-center justify-between gap-3">
                    <form method="GET" action="{{ route('absensi.index') }}" class="flex items-center gap-2 flex-1 min-w-[240px]">
                        <label for="absensi-agenda_id" class="text-xs font-semibold text-ink-700 shrink-0">Pilih Agenda Aktif:</label>
                        <select id="absensi-agenda_id" name="agenda_id" onchange="this.form.submit()" class="fg-input flex-1">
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
                            <button type="submit" class="fg-btn-primary">
                                Sahkan Absensi
                            </button>
                        </form>
                    @endif
                </div>

                @if($agendaAktif)
                    <div class="fg-card overflow-hidden">
                        <form id="form-verifikasi-absensi" method="POST" action="{{ route('absensi.simpan', $agendaAktif) }}">
                            @csrf
                        </form>

                        <div class="fg-table-wrap p-3 sm:p-4">
                            <table class="fg-table bertumpuk">
                                <thead>
                                    <tr>
                                        <th scope="col">Nama Kader</th>
                                        <th scope="col">Konfirmasi Kader</th>
                                        <th scope="col">Verifikasi Lapangan</th>
                                        <th scope="col">Penilaian Kualitatif</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($agendaAktif->penerima->whereNotNull('kader_id')->reject(fn ($p) => $agendaAktif->pemateri_kader_id && (int) $p->kader_id === (int) $agendaAktif->pemateri_kader_id) as $p)
                                        @php
                                            $valVerif = $p->status_verifikasi ?? $p->konfirmasi;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="font-semibold text-ink-950">{{ $p->kader?->nama ?? '-' }}</div>
                                                <div class="text-[13px] text-ink-500">{{ $p->kader?->komisariat?->namaSingkat() }}</div>
                                            </td>
                                            <td data-label="Konfirmasi Kader"><div>
                                                @if($p->konfirmasi === 'hadir')
                                                    <span class="fg-status berhasil">Hadir</span>
                                                @elseif($p->konfirmasi === 'tidak_hadir')
                                                    <span class="fg-status bahaya">Tidak hadir</span>
                                                    <div class="text-[13px] text-ink-500 mt-0.5">{{ $p->alasan }}</div>
                                                @else
                                                    <div class="flex flex-wrap items-center justify-end sm:justify-start gap-2">
                                                        <span class="text-ink-500">Belum konfirmasi</span>
                                                        <form method="POST" action="{{ route('absensi.ingatkan', [$agendaAktif, $p]) }}">
                                                            @csrf
                                                            <button type="submit" class="fg-btn-secondary fg-btn-sm">
                                                                Ingatkan kader
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif</div></td>
                                            <td data-label="Verifikasi Lapangan"><div>
                                                @if($p->konfirmasi === null)
                                                    <span class="text-xs text-ink-500">Terkunci (tunggu konfirmasi)</span>
                                                @else
                                                    <select aria-label="Verifikasi {{ $p->kader?->nama }}" form="form-verifikasi-absensi" name="verifikasi[{{ $p->id }}]"
                                                            class="fg-input sm:w-auto">
                                                        <option value="hadir" @selected($valVerif === 'hadir')>Hadir</option>
                                                        <option value="tidak_hadir" @selected($valVerif === 'tidak_hadir')>Tidak hadir</option>
                                                        <option value="tanpa_kabar" @selected($valVerif === 'tanpa_kabar')>Tanpa kabar</option>
                                                    </select>
                                                @endif</div></td>
                                            <td data-label="Penilaian Kualitatif"><div class="flex-1 min-w-0">
                                                @if($p->konfirmasi !== null)
                                                    <input aria-label="Catatan keaktifan / pemahaman materi" form="form-verifikasi-absensi" name="kualitatif[{{ $p->id }}]" type="text"
                                                           value="{{ $p->penilaian_kualitatif }}"
                                                           placeholder="Catatan keaktifan / pemahaman materi..."
                                                           class="fg-input">
                                                @else
                                                    <span class="text-xs text-ink-500">-</span>
                                                @endif</div></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="px-5 py-3.5 border-t border-line-200 bg-canvas flex justify-end">
                            <button type="submit" form="form-verifikasi-absensi"
                                    class="fg-btn-primary">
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
                <h2 class="fg-card-title mb-2.5">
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
                        <div class="fg-card overflow-hidden">
                            <button type="button"
                                    @click="detailId = (detailId === {{ $ag->id }} ? null : {{ $ag->id }})"
                                    class="w-full text-left px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-canvas/70 transition cursor-pointer">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="fg-status berhasil">{{ $ag->labelJenis() }}</span>
                                        @if($ag->absensi_disahkan_at)
                                            <span class="fg-status khusus">
                                                Disahkan {{ $ag->absensi_disahkan_at->format('d/m/Y H:i') }} WIB
                                            </span>
                                        @else
                                            <span class="fg-status">{{ $ag->labelStatus() }}</span>
                                        @endif
                                    </div>
                                    <div class="font-bold text-sm text-ink-950 mt-1">{{ $ag->judul }}</div>
                                    <div class="text-[13px] text-ink-600 mt-1 flex flex-wrap items-center gap-2">
                                        <span class="tabular-nums">{{ $ag->tanggal?->format('d/m/Y') }} &middot; {{ $ag->jam_mulai }}–{{ $ag->jam_selesai }} WIB</span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Sasaran: <strong class="tabular-nums">{{ $rk['sasaran'] }}</strong></span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Hadir: <strong class="tabular-nums text-hmi-700">{{ $rk['hadir'] }}</strong></span>
                                        <span class="text-ink-500">&middot;</span>
                                        <span>Tidak Hadir: <strong class="tabular-nums text-danger-600">{{ $rk['tidak_hadir'] }}</strong></span>
                                    </div>
                                </div>
                                <span class="fg-status shrink-0"
                                      x-text="detailId === {{ $ag->id }} ? 'Tutup Detail' : 'Lihat Detail'"></span>
                            </button>

                            <div x-show="detailId === {{ $ag->id }}" x-cloak class="border-t border-line-200">
                                <div class="fg-table-wrap p-3 sm:p-4">
                                    <table class="fg-table bertumpuk">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nama Kader</th>
                                                <th scope="col">Konfirmasi</th>
                                                <th scope="col">Status Akhir</th>
                                                <th scope="col">Penilaian Kualitatif</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($pesertaDetail as $p)
                                                @php
                                                    $stAkhir = $p->status_verifikasi ?? ($p->konfirmasi === 'hadir' ? 'hadir' : 'tidak_hadir');
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <div class="font-semibold text-ink-950">{{ $p->kader?->nama ?? '-' }}</div>
                                                        <div class="text-[13px] text-ink-500">{{ $p->kader?->komisariat?->namaSingkat() }}</div>
                                                    </td>
                                                    <td data-label="Konfirmasi"><div>
                                                        {{ $p->konfirmasi ? ucfirst(str_replace('_', ' ', $p->konfirmasi)) : 'Belum konfirmasi' }}
                                                        @if($p->alasan)<div class="text-[13px] text-ink-500">{{ $p->alasan }}</div>@endif</div></td>
                                                    <td data-label="Status Akhir"><div>
                                                        @if($stAkhir === 'hadir')
                                                            <span class="fg-status berhasil">Hadir</span>
                                                        @elseif($stAkhir === 'tanpa_kabar')
                                                            <span class="fg-status menunggu">Tanpa kabar</span>
                                                        @else
                                                            <span class="fg-status bahaya">Tidak hadir</span>
                                                        @endif</div></td>
                                                    <td data-label="Penilaian Kualitatif"><div>{{ $p->penilaian_kualitatif ?: '-' }}</div></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="4" class="text-center">Tidak ada peserta tercatat.</td></tr>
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
