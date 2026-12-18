@extends('layouts.app')

@section('judul', 'Surat Mandat Training')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink-950 tracking-tight">Surat Mandat Training</h1>
            <p class="text-sm text-ink-600 mt-0.5">
                @if(in_array($peran, ['kader', 'instruktur'], true))
                    Ajukan surat mandat untuk LK II, LK III, LKK (khusus Kohati), LPP (diproses Admin PA) atau Senior Course / SC (diproses Admin BPL).
                @else
                    Riwayat surat mandat {{ $peran === 'admin_bpl' ? 'Senior Course (SC)' : 'LK II, LK III, LKK, dan LPP' }}. Permohonan baru diproses melalui menu Tugas.
                @endif
            </p>
        </div>
        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true) && $menungguCount > 0)
            <a href="{{ route('tugas.index') }}" class="px-4 py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold shrink-0">
                Proses {{ $menungguCount }} Menunggu di Tugas &rarr;
            </a>
        @endif
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        @if(in_array($peran, ['kader', 'instruktur'], true))
            @php
                $labelJenjangMap = [
                    'LK II' => 'LK II (Intermediate Training — ke Admin PA)',
                    'LK III' => 'LK III (Advance Training — ke Admin PA)',
                    'LKK' => 'LKK (Latihan Khusus Kohati — ke Admin PA)',
                    'SC' => 'SC (Senior Course — ke Admin BPL)',
                    'LPP' => 'LPP (Lembaga Pengembangan Profesi — ke Admin PA)',
                ];
                $rekomendasiJenjang = old('jenjang');
                if (! $rekomendasiJenjang || ! in_array($rekomendasiJenjang, $jenjangTersedia, true)) {
                    $rekomendasiJenjang = $jenjangTersedia[0] ?? '';
                }
            @endphp
            <div class="lg:col-span-4 bg-white border border-line-200 rounded-lg p-5 h-fit"
                 x-data="{
                    jenjang: @js($rekomendasiJenjang),
                    get prefiksPelaksana() {
                        if (this.jenjang === 'LK III') return 'Badko';
                        return 'Cab.';
                    },
                    get contohPelaksana() {
                        if (this.jenjang === 'LK III') return 'contoh: Jabodetabeka-Banten / Jawa Barat';
                        return 'contoh: Kab. Bekasi / Bogor / Bandung';
                    }
                 }">
                <h2 class="text-sm font-bold uppercase tracking-wider text-ink-700 mb-3">Ajukan Permohonan Baru</h2>

                @if(count($jenjangDimiliki) > 0)
                    <div class="mb-3.5 px-3 py-2 rounded-md bg-canvas border border-line-200 text-xs text-ink-600">
                        Jenjang tercatat Anda: <strong class="text-ink-950">{{ implode(', ', $jenjangDimiliki) }}</strong>
                    </div>
                @endif

                @if(empty($jenjangTersedia))
                    <div class="rounded-md bg-hmi-50 border border-hmi-200 text-hmi-900 p-3.5 text-xs leading-relaxed">
                        Seluruh jenjang pelatihan lanjutan yang tersedia sudah tercatat Anda ikuti. Tidak ada pengajuan surat mandat baru yang diperlukan.
                    </div>
                @else
                    <form method="POST" action="{{ route('mandat.store') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jenjang Pelatihan *</label>
                            <select name="jenjang" x-model="jenjang" required class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                                @foreach($jenjangTersedia as $kodeJ)
                                    <option value="{{ $kodeJ }}">{{ $labelJenjangMap[$kodeJ] ?? $kodeJ }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-ink-500 mt-1">Opsi otomatis menyesuaikan riwayat pelatihan Anda (jenjang yang sudah lulus tidak muncul; LK III &amp; SC terbuka setelah lulus LK II).</p>
                        </div>

                        <div x-show="jenjang === 'LPP'" x-cloak>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Jenis / Lembaga LPP *</label>
                            <input name="jenis_lpp" type="text" value="{{ old('jenis_lpp') }}" :required="jenjang === 'LPP'"
                                   placeholder="contoh: LAPMI, LKBH, Lembaga Kesehatan" class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-ink-800 mb-1">Pelaksana Latihan *</label>
                            <div class="flex rounded-md border border-line-300 overflow-hidden focus-within:border-hmi-700">
                                <span class="px-3 py-2 bg-hmi-100 text-hmi-900 font-bold text-sm border-r border-line-300 shrink-0 select-none"
                                      x-text="prefiksPelaksana"></span>
                                <input name="penyelenggara" type="text" required value="{{ old('penyelenggara') }}"
                                       :placeholder="contohPelaksana" class="flex-1 px-3 py-2 text-sm outline-none">
                            </div>
                            <p class="text-[11px] text-ink-500 mt-1">Prefiks otomatis terkunci: LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div><label class="block text-xs font-semibold mb-1">Tanggal Mulai *</label><input name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai') }}" class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs"></div>
                            <div><label class="block text-xs font-semibold mb-1">Tanggal Selesai *</label><input name="tanggal_selesai" type="date" required value="{{ old('tanggal_selesai') }}" class="w-full rounded-md border border-line-300 px-2.5 py-2 text-xs"></div>
                        </div>

                        <button type="submit" class="w-full py-2 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
                            Kirim Permohonan Mandat
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="{{ in_array($peran, ['kader', 'instruktur'], true) ? 'lg:col-span-8' : 'lg:col-span-12' }} bg-white border border-line-200 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-canvas border-b border-line-200 text-xs uppercase tracking-wider text-ink-600">
                        <tr>
                            @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                <th class="px-4 py-3 font-semibold">Kader</th>
                            @endif
                            <th class="px-4 py-3 font-semibold">Jenjang &amp; Penyelenggara</th>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Berkas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-200">
                        @forelse($mandatList as $m)
                            <tr>
                                @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ink-950">{{ $m->kader?->nama }}</div>
                                        <div class="text-xs text-ink-500">{{ $m->kader?->komisariat?->namaSingkat() }}</div>
                                    </td>
                                @endif
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $m->jenjang === 'SC' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-hmi-50 border-hmi-200 text-hmi-800' }}">
                                        {{ $m->labelJenjang() }}
                                    </span>
                                    <div class="font-medium text-ink-950 mt-1">{{ $m->penyelenggara }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-600 whitespace-nowrap">
                                    {{ $m->tanggal_mulai?->format('d/m/Y') }} – {{ $m->tanggal_selesai?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($m->status === 'disetujui')
                                        <span class="px-2 py-0.5 rounded border border-hmi-200 bg-hmi-50 text-hmi-800 text-xs font-semibold">Disetujui</span>
                                    @elseif($m->status === 'ditolak')
                                        <span class="px-2 py-0.5 rounded border border-danger-200 bg-danger-50 text-danger-700 text-xs font-semibold">Ditolak</span>
                                        @if($m->alasan_tolak)<div class="text-[11px] text-ink-500 mt-1">{{ $m->alasan_tolak }}</div>@endif
                                    @else
                                        <span class="px-2 py-0.5 rounded border border-gold-200 bg-gold-50 text-gold-700 text-xs font-semibold">Menunggu</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                            <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id]) }}"
                                               class="inline-block px-2.5 py-1 rounded border border-line-300 bg-white hover:bg-canvas text-ink-800 text-xs font-semibold">
                                                Workspace
                                            </a>
                                        @endif
                                        @if($m->berkas)
                                            <a href="{{ route('berkas.dokumen', [$m->berkas, 'unduh' => 1]) }}" class="inline-block px-3 py-1 rounded border border-hmi-200 bg-hmi-50 text-hmi-900 text-xs font-semibold">Unduh PDF</a>
                                        @elseif(! in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                            <span class="text-xs text-ink-500">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-ink-500">Belum ada permohonan surat mandat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($mandatList->hasPages())
                <div class="px-4 py-3 border-t border-line-200">{{ $mandatList->links() }}</div>
            @endif
        </div>
    </div>
@endsection
