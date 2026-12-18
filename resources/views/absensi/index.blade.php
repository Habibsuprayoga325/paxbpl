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
        {{-- Pemilih Agenda --}}
        <div class="bg-white border border-line-200 rounded-lg p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('absensi.index') }}" class="flex items-center gap-2 flex-1 min-w-[240px]">
                <label class="text-xs font-semibold text-ink-700 shrink-0">Pilih Agenda:</label>
                <select name="agenda_id" onchange="this.form.submit()" class="flex-1 rounded-md border border-line-300 px-3 py-2 text-sm">
                    @foreach($agendaList as $ag)
                        <option value="{{ $ag->id }}" @selected($agendaAktif?->id === $ag->id)>
                            {{ $ag->tanggal?->format('d/m/Y') }} — {{ $ag->judul }} {{ $ag->absensi_disahkan_at ? '(Disahkan)' : '(Belum disahkan)' }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($agendaAktif && ! $agendaAktif->absensi_disahkan_at)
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
            @elseif($agendaAktif?->absensi_disahkan_at)
                <span class="px-3 py-1.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">
                    Disahkan {{ $agendaAktif->absensi_disahkan_at->format('d/m/Y H:i') }}
                </span>
            @endif
        </div>

        @if($agendaAktif)
            @php($terkunci = $agendaAktif->absensi_disahkan_at !== null)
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
                                                @if(! $terkunci)
                                                    <form method="POST" action="{{ route('absensi.ingatkan', [$agendaAktif, $p]) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-[11px] font-semibold cursor-pointer">
                                                            Ingatkan kader
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($p->konfirmasi === null)
                                            <span class="text-xs text-ink-500">{{ $terkunci ? 'Tidak hadir' : 'Terkunci (tunggu konfirmasi)' }}</span>
                                        @else
                                            <select form="form-verifikasi-absensi" name="verifikasi[{{ $p->id }}]" @disabled($terkunci)
                                                    class="rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                                                @php($val = $p->status_verifikasi ?? $p->konfirmasi)
                                                <option value="hadir" @selected($val === 'hadir')>Hadir</option>
                                                <option value="tidak_hadir" @selected($val === 'tidak_hadir')>Tidak hadir</option>
                                                <option value="tanpa_kabar" @selected($val === 'tanpa_kabar')>Tanpa kabar</option>
                                            </select>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($p->konfirmasi !== null)
                                            <input form="form-verifikasi-absensi" name="kualitatif[{{ $p->id }}]" type="text"
                                                   value="{{ $p->penilaian_kualitatif }}" @disabled($terkunci)
                                                   placeholder="Catatan keaktifan / pemahaman materi..."
                                                   class="w-full rounded-md border border-line-300 px-2.5 py-1.5 text-xs disabled:bg-canvas">
                                        @else
                                            <span class="text-xs text-ink-500">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if(! $terkunci)
                    <div class="px-5 py-3.5 border-t border-line-200 bg-canvas flex justify-end">
                        <button type="submit" form="form-verifikasi-absensi"
                                class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs font-semibold cursor-pointer">
                            Simpan Progres Verifikasi
                        </button>
                    </div>
                @endif
            </div>
        @endif
    @endif
@endsection
