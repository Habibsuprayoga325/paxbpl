@extends('layouts.app')

@section('judul', 'Internship Course — Penilaian Instruktur')

@section('konten')
    <div class="mb-5">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-950">Penilaian Internship Course</h1>
        <p class="mt-1 text-sm text-ink-600 max-w-3xl">Nilai capaian setiap indikator peserta bimbingan Anda (Belum / Proses / Lulus) per kategori beserta catatan evaluasi akhir bidang.</p>
    </div>

    @if($daftarTugas->isEmpty())
        <div class="fg-card fg-empty">
            Belum ada peserta Internship Course yang memilih Anda sebagai instruktur pembimbing saat ini.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- KOLOM KIRI: DAFTAR PESERTA BIMBINGAN --}}
            <div class="lg:col-span-4 space-y-2.5">
                <div class="text-sm font-semibold text-ink-800">
                    Peserta Bimbingan Anda ({{ $daftarTugas->count() }})
                </div>
                @foreach($daftarTugas as $item)
                    @php
                        $pd = $item['pendaftaran'];
                        $bid = $item['bidang'];
                        $pr = $item['progres'];
                        $sedangAktif = $terpilih && $terpilih['pendaftaran']->id === $pd->id && $terpilih['bidang'] === $bid;
                        $stBid = $pd->statusUntukBidang($bid);
                        $lblBid = $bid === 'sindikat'
                            ? 'Sindikat: '.($pd->sindikatMateri?->nama ?? '-')
                            : \App\Models\IcIndikator::labelBidang($bid);
                    @endphp
                    <a href="{{ route('ic.instruktur.index', ['pendaftaran_id' => $pd->id, 'bidang' => $bid]) }}"
                       class="fg-card block p-4 {{ $sedangAktif ? 'border-hmi-700 ring-1 ring-hmi-700 bg-hmi-50' : 'hover:border-taupe-400' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-ink-950 truncate">{{ $pd->kader?->nama }}</div>
                                <div class="text-[13px] text-ink-500 truncate">{{ $pd->kader?->komisariat?->namaSingkat() }}</div>
                            </div>
                            <span class="fg-status shrink-0 {{ $stBid === 'lulus' ? 'berhasil' : ($stBid === 'proses' ? 'menunggu' : '') }}">
                                {{ \App\Models\IcPendaftaran::labelStatus($stBid) }}
                            </span>
                        </div>
                        <div class="mt-2 text-xs font-semibold text-hmi-800">{{ $lblBid }}</div>
                        <div class="mt-2 flex items-center justify-between text-[13px] tabular-nums text-ink-600">
                            <span>{{ $pr['lulus'] }}/{{ $pr['total'] }} indikator lulus</span>
                            <strong>{{ $pr['persen'] }}%</strong>
                        </div>
                        <div class="fg-bar mt-1">
                            <div class="h-full rounded-full bg-hmi-700" style="width: {{ $pr['persen'] }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- KOLOM KANAN: LEMBAR PENILAIAN INDIKATOR PER KATEGORI ALA CISCO --}}
            @if($terpilih)
                @php
                    $pdAktif = $terpilih['pendaftaran'];
                    $bidAktif = $terpilih['bidang'];
                    $prAktif = $terpilih['progres'];
                    $stBidAktif = $pdAktif->statusUntukBidang($bidAktif);
                    $catBidAktif = $pdAktif->catatanUntukBidang($bidAktif);
                    $lblBidAktif = $bidAktif === 'sindikat'
                        ? 'Sindikat Pilihan — '.($pdAktif->sindikatMateri?->nama ?? '-')
                        : \App\Models\IcIndikator::labelBidang($bidAktif);
                @endphp
                <div class="lg:col-span-8">
                    <form method="POST" action="{{ route('ic.instruktur.simpan', [$pdAktif, $bidAktif]) }}" class="space-y-4">
                        @csrf

                        {{-- Header Peserta & Progres Bidang --}}
                        <div class="fg-card p-4 sm:p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-semibold text-hmi-800">{{ $lblBidAktif }}</div>
                                    <h2 class="text-lg font-semibold text-ink-950 mt-0.5">{{ $pdAktif->kader?->nama }}</h2>
                                    <div class="fg-stat-label">{{ $pdAktif->kader?->komisariat?->nama }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="fg-stat-value mt-2">{{ $prAktif['persen'] }}%</div>
                                    <div class="text-[13px] tabular-nums text-ink-500">{{ $prAktif['lulus'] }} Lulus &middot; {{ $prAktif['proses'] }} Proses &middot; {{ $prAktif['belum'] }} Belum</div>
                                </div>
                            </div>
                            <div class="fg-bar mt-3">
                                <div class="h-full rounded-full bg-hmi-700" style="width: {{ $prAktif['persen'] }}%"></div>
                            </div>
                        </div>

                        {{-- Daftar Indikator per Kategori / Bab --}}
                        @forelse($indikatorPerKategori as $kategori => $items)
                            @php
                                $katLulus = $items->filter(fn ($i) => ($nilaiMap->get($i->id)?->status ?? 'belum') === 'lulus')->count();
                            @endphp
                            <div class="fg-card overflow-hidden">
                                <div class="px-5 py-3 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                                    <h3 class="fg-card-title">{{ $kategori }}</h3>
                                    <span class="tabular-nums text-xs font-semibold text-ink-600">{{ $katLulus }}/{{ $items->count() }} Lulus</span>
                                </div>

                                <div class="divide-y divide-line-200">
                                    @foreach($items as $ind)
                                        @php
                                            $pen = $nilaiMap->get($ind->id);
                                            $stNow = old('status_indikator.'.$ind->id, $pen?->status ?? 'belum');
                                            $catNow = old('catatan_indikator.'.$ind->id, $pen?->catatan ?? '');
                                        @endphp
                                        <div class="p-4 space-y-2.5">
                                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-semibold text-sm text-ink-950">{{ $ind->judul }}</div>
                                                    @if($ind->rincian)
                                                        <p class="text-[13px] text-ink-600 mt-1 leading-relaxed">{{ $ind->rincian }}</p>
                                                    @endif
                                                    @if($ind->metode_uji)
                                                        <div class="text-[13px] text-ink-500 mt-1">Metode uji: <strong class="text-ink-700">{{ $ind->metode_uji }}</strong></div>
                                                    @endif
                                                </div>

                                                {{-- Pilihan Ceklis: Belum / Proses / Lulus --}}
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    @foreach(['belum' => 'Belum', 'proses' => 'Proses', 'lulus' => 'Lulus'] as $valSt => $lblSt)
                                                        <label class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer {{ $valSt === 'lulus' ? 'border-hmi-200 bg-hmi-50 text-hmi-900' : ($valSt === 'proses' ? 'border-peach-200 bg-peach-50 text-peach-700' : 'border-line-300 bg-canvas text-ink-700') }}">
                                                            <input type="radio" name="status_indikator[{{ $ind->id }}]" value="{{ $valSt }}" @checked($stNow === $valSt)>
                                                            <span>{{ $lblSt }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <input aria-label="Catatan singkat indikator ini (opsional)" type="text" name="catatan_indikator[{{ $ind->id }}]" value="{{ $catNow }}"
                                                   placeholder="Catatan singkat indikator ini (opsional)..."
                                                   class="fg-input">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="fg-card fg-empty">
                                Belum ada indikator yang ditambahkan Admin BPL untuk bidang ini. Anda tetap dapat mengisi status &amp; catatan bidang di bawah.
                            </div>
                        @endforelse

                        {{-- Form Keputusan Keterangan Akhir Bidang (Belum / Proses / Lulus + Catatan Instruktur) --}}
                        <div class="fg-card border-hmi-200 p-4 sm:p-5 space-y-4">
                            <div>
                                <h3 class="fg-card-title">Keputusan Status Akhir &amp; Catatan Bidang</h3>
                                <p class="text-[13px] text-ink-600 mt-0.5">Tetapkan keterangan akhir bidang ini (<strong>Belum</strong>, <strong>Proses</strong>, atau <strong>Lulus</strong>) serta catatan evaluasi untuk peserta.</p>
                            </div>

                            <div class="flex flex-wrap gap-3">
                                @foreach(['belum' => 'Belum', 'proses' => 'Proses', 'lulus' => 'Lulus'] as $valSt => $lblSt)
                                    <label class="flex items-center gap-2 px-4 py-2 rounded-xl border text-xs sm:text-sm font-semibold cursor-pointer {{ $valSt === 'lulus' ? 'border-hmi-600 bg-hmi-100 text-hmi-900' : ($valSt === 'proses' ? 'border-peach-500 bg-peach-100 text-peach-700' : 'border-line-300 bg-canvas text-ink-800') }}">
                                        <input type="radio" name="status_bidang" value="{{ $valSt }}" @checked(old('status_bidang', $stBidAktif) === $valSt) required>
                                        <span>{{ $lblSt }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div>
                                <label for="ic-instruktur-catatan_bidang" class="fg-label">Catatan Instruktur (tampil di Dashboard Kader)</label>
                                <textarea id="ic-instruktur-catatan_bidang" name="catatan_bidang" rows="3" placeholder="Tuliskan catatan kemajuan, hal yang perlu diperbaiki, atau rekomendasi kelulusan..."
                                          class="fg-input">{{ old('catatan_bidang', $catBidAktif) }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="fg-btn-primary">
                                    Simpan Progres &amp; Penilaian
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @endif
@endsection
