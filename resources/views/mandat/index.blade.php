@extends('layouts.app')

@section('judul', 'Surat Mandat Training')

@section('konten')
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/3d/pena.webp') }}" alt="" class="fg-gambar-kepala">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Surat Mandat Training</h1>
                    <p class="mt-1 text-sm text-ink-600 max-w-3xl">
                        @if(in_array($peran, ['kader', 'instruktur'], true))
                            Ajukan surat mandat untuk LK II, LK III, LKK (khusus Kohati), LPP (diproses Admin Pembinaan Anggota) atau Senior Course / SC (diproses Admin BPL).
                        @else
                            Riwayat surat mandat {{ $peran === 'admin_bpl' ? 'Senior Course (SC)' : 'LK II, LK III, LKK, dan LPP' }}. Permohonan baru diproses melalui menu Tugas.
                        @endif
                    </p>
                </div>
            </div>
        </div>
        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true) && $menungguCount > 0)
            <a href="{{ route('tugas.index') }}" class="fg-btn-primary shrink-0">
                Proses {{ $menungguCount }} Menunggu di Tugas &rarr;
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if(in_array($peran, ['kader', 'instruktur'], true))
            @php
                $labelJenjangMap = [
                    'LK II' => 'LK II (Intermediate Training — ke Admin Pembinaan Anggota)',
                    'LK III' => 'LK III (Advance Training — ke Admin Pembinaan Anggota)',
                    'LKK' => 'LKK (Latihan Khusus Kohati — ke Admin Pembinaan Anggota)',
                    'SC' => 'SC (Senior Course — ke Admin BPL)',
                    'LPP' => 'LPP (Lembaga Pengembangan Profesi — ke Admin Pembinaan Anggota)',
                ];
                $rekomendasiJenjang = old('jenjang');
                if (! $rekomendasiJenjang || ! in_array($rekomendasiJenjang, $jenjangTersedia, true)) {
                    $rekomendasiJenjang = $jenjangTersedia[0] ?? '';
                }
            @endphp
            <div class="fg-card lg:col-span-4 p-4 sm:p-5 h-fit"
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
                <h2 class="fg-card-title mb-3">Ajukan Permohonan Baru</h2>

                @if(count($jenjangDimiliki) > 0)
                    <div class="mb-3.5 px-3 py-2 rounded-xl bg-canvas border border-line-200 text-[13px] text-ink-600">
                        Jenjang tercatat Anda: <strong class="text-ink-950">{{ implode(', ', $jenjangDimiliki) }}</strong>
                    </div>
                @endif

                @if(empty($jenjangTersedia))
                    <div class="fg-alert block">
                        Seluruh jenjang pelatihan lanjutan yang tersedia sudah tercatat Anda ikuti. Tidak ada pengajuan surat mandat baru yang diperlukan.
                    </div>
                @else
                    <form method="POST" action="{{ route('mandat.store') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="mandat-jenjang" class="fg-label">Jenjang Pelatihan *</label>
                            <select id="mandat-jenjang" name="jenjang" x-model="jenjang" required class="fg-input">
                                @foreach($jenjangTersedia as $kodeJ)
                                    <option value="{{ $kodeJ }}">{{ $labelJenjangMap[$kodeJ] ?? $kodeJ }}</option>
                                @endforeach
                            </select>
                            <p class="text-[13px] text-ink-500 mt-1">Opsi otomatis menyesuaikan riwayat pelatihan Anda (jenjang yang sudah lulus tidak muncul; LK III &amp; SC terbuka setelah lulus LK II).</p>
                        </div>

                        <div x-show="jenjang === 'LPP'" x-cloak>
                            <label for="mandat-jenis_lpp" class="fg-label">Jenis / Lembaga LPP *</label>
                            <input id="mandat-jenis_lpp" name="jenis_lpp" type="text" value="{{ old('jenis_lpp') }}" :required="jenjang === 'LPP'"
                                   placeholder="contoh: LAPMI, LKBH, Lembaga Kesehatan" class="fg-input">
                        </div>

                        <div>
                            <label for="mandat-penyelenggara" class="fg-label">Pelaksana Latihan *</label>
                            <div class="flex rounded-xl border border-line-400 bg-white overflow-hidden focus-within:border-hmi-700 focus-within:ring-2 focus-within:ring-hmi-200">
                                <span class="inline-flex items-center px-3 bg-taupe-100 text-ink-800 font-semibold text-sm border-r border-line-300 shrink-0 select-none"
                                      x-text="prefiksPelaksana"></span>
                                <input id="mandat-penyelenggara" name="penyelenggara" type="text" required value="{{ old('penyelenggara') }}"
                                       :placeholder="contohPelaksana" class="flex-1 min-w-0 min-h-11 px-3 text-base sm:text-sm outline-none">
                            </div>
                            <p class="text-[13px] text-ink-500 mt-1">Prefiks otomatis terkunci: LK III &rarr; <strong>Badko</strong>, lainnya &rarr; <strong>Cab.</strong></p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div><label for="mandat-tanggal_mulai" class="fg-label">Tanggal Mulai *</label><input id="mandat-tanggal_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai') }}" class="fg-input"></div>
                            <div><label for="mandat-tanggal_selesai" class="fg-label">Tanggal Selesai *</label><input id="mandat-tanggal_selesai" name="tanggal_selesai" type="date" required value="{{ old('tanggal_selesai') }}" class="fg-input"></div>
                        </div>

                        <button type="submit" class="fg-btn-primary w-full">
                            Kirim Permohonan Mandat
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="fg-card p-3 sm:p-4 {{ in_array($peran, ['kader', 'instruktur'], true) ? 'lg:col-span-8' : 'lg:col-span-12' }}">
            <div class="fg-table-wrap">
                <table class="fg-table bertumpuk">
                    <thead>
                        <tr>
                            @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                <th scope="col">Kader</th>
                            @endif
                            <th scope="col">Jenjang &amp; Penyelenggara</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Berkas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mandatList as $m)
                            <tr>
                                @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                    <td>
                                        <div class="font-semibold text-ink-950">{{ $m->kader?->nama }}</div>
                                        <div class="text-[13px] text-ink-500">{{ $m->kader?->komisariat?->namaSingkat() }}</div>
                                    </td>
                                @endif
                                <td data-label="Jenjang &amp; Penyelenggara"><div>
                                    <span class="fg-status {{ $m->jenjang === 'SC' ? 'khusus' : 'berhasil' }}">
                                        {{ $m->labelJenjang() }}
                                    </span>
                                    <div class="font-medium text-ink-950 mt-1">{{ $m->penyelenggara }}</div></div></td>
                                <td data-label="Tanggal" class="whitespace-nowrap tabular-nums"><div>
                                    {{ $m->tanggal_mulai?->format('d/m/Y') }} – {{ $m->tanggal_selesai?->format('d/m/Y') }}</div></td>
                                <td data-label="Status"><div>
                                    @if($m->status === 'disetujui')
                                        <span class="fg-status berhasil">Disetujui</span>
                                    @elseif($m->status === 'ditolak')
                                        <span class="fg-status bahaya">Ditolak</span>
                                        @if($m->alasan_tolak)<div class="text-[13px] text-ink-500 mt-1">{{ $m->alasan_tolak }}</div>@endif
                                    @else
                                        <span class="fg-status menunggu">Menunggu</span>
                                    @endif</div></td>
                                <td data-label="Berkas" class="sm:text-right sm:whitespace-nowrap"><div>
                                    <div class="inline-flex flex-wrap sm:justify-end items-center gap-1.5">
                                        @if(in_array($peran, ['admin_pa', 'admin_bpl'], true))
                                            <a href="{{ route('workspace.editor', ['jenis' => 'surat_mandat', 'sumber' => 'surat_mandat', 'id' => $m->id, 'kembali' => route('mandat.index', [], false)]) }}"
                                               class="fg-btn-secondary fg-btn-sm">
                                                {{ $m->berkas ? 'Edit Workspace' : 'Susun Workspace' }}
                                            </a>
                                            @if($m->berkas)
                                                <a href="{{ route('berkas.dokumen', $m->berkas) }}" data-pdf-preview data-pdf-judul="Surat Mandat {{ $m->labelJenjang() }} — {{ $m->kader?->nama }}" class="fg-btn-secondary text-hmi-800 fg-btn-sm">Pratinjau PDF</a>
                                            @endif
                                            @if($m->status === 'menunggu' && $m->berkas)
                                                <form method="POST" action="{{ route('mandat.kirim', $m) }}" class="inline"
                                                      data-konfirmasi="Kirim dan terbitkan Surat Mandat {{ $m->labelJenjang() }} kepada {{ $m->kader?->nama }}?"
                                                      data-konfirmasi-judul="Kirim Surat Mandat"
                                                      data-konfirmasi-tombol="Ya, Kirim"
                                                      data-konfirmasi-jenis="utama">
                                                    @csrf
                                                    <button type="submit" class="fg-btn-primary fg-btn-sm">Kirim Mandat</button>
                                                </form>
                                            @endif
                                        @else
                                            @if($m->status === 'disetujui' && $m->berkas)
                                                <a href="{{ route('berkas.dokumen', $m->berkas) }}" data-pdf-preview data-pdf-judul="Surat Mandat {{ $m->labelJenjang() }}" class="fg-btn-secondary text-hmi-800 fg-btn-sm">Lihat PDF</a>
                                                <a href="{{ route('berkas.dokumen', [$m->berkas, 'unduh' => 1]) }}" class="fg-btn-secondary fg-btn-sm">Unduh</a>
                                            @else
                                                <span class="text-xs text-ink-500">-</span>
                                            @endif
                                        @endif
                                    </div></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ in_array($peran, ['admin_pa', 'admin_bpl'], true) ? 5 : 4 }}"><x-ui.kosong gambar="pena" class="sm:[&>img]:hidden">Belum ada permohonan surat mandat.</x-ui.kosong></td></tr>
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
