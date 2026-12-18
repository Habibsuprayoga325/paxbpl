@extends('layouts.app')

@section('judul', 'Internship Course — Penilaian Instruktur')

@section('konten')
    <div class="mb-5">
        <h1 class="text-xl font-bold text-ink-950 tracking-tight">Penilaian Internship Course</h1>
        <p class="text-sm text-ink-600 mt-0.5">Nilai capaian setiap indikator peserta bimbingan Anda (Belum / Proses / Lulus) per kategori beserta catatan evaluasi akhir bidang.</p>
    </div>

    @if($daftarTugas->isEmpty())
        <div class="bg-white border border-line-200 rounded-lg p-10 text-center text-sm text-ink-500">
            Belum ada peserta Internship Course yang memilih Anda sebagai instruktur pembimbing saat ini.
        </div>
    @else
        <div class="grid lg:grid-cols-12 gap-6">
            {{-- KOLOM KIRI: DAFTAR PESERTA BIMBINGAN --}}
            <div class="lg:col-span-4 space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-ink-600 px-1">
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
                       class="block bg-white rounded-lg border p-4 transition {{ $sedangAktif ? 'border-hmi-700 bg-hmi-50' : 'border-line-200 hover:bg-canvas' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-ink-950 truncate">{{ $pd->kader?->nama }}</div>
                                <div class="text-[11px] text-ink-500 truncate">{{ $pd->kader?->komisariat?->namaSingkat() }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded border text-[10px] font-semibold shrink-0
                                {{ $stBid === 'lulus' ? 'bg-hmi-100 border-hmi-200 text-hmi-800' : ($stBid === 'proses' ? 'bg-gold-50 border-gold-200 text-gold-700' : 'bg-canvas border-line-200 text-ink-600') }}">
                                {{ \App\Models\IcPendaftaran::labelStatus($stBid) }}
                            </span>
                        </div>
                        <div class="mt-2 text-xs font-semibold text-hmi-800">{{ $lblBid }}</div>
                        <div class="mt-2 flex items-center justify-between text-[11px] font-mono text-ink-600">
                            <span>{{ $pr['lulus'] }}/{{ $pr['total'] }} indikator lulus</span>
                            <strong>{{ $pr['persen'] }}%</strong>
                        </div>
                        <div class="mt-1 w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                            <div class="h-full bg-hmi-700" style="width: {{ $pr['persen'] }}%"></div>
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
                        <div class="bg-white border border-line-200 rounded-lg p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="text-xs font-bold uppercase tracking-wider text-hmi-800">{{ $lblBidAktif }}</div>
                                    <h2 class="text-lg font-bold text-ink-950 mt-0.5">{{ $pdAktif->kader?->nama }}</h2>
                                    <div class="text-xs text-ink-500">{{ $pdAktif->kader?->komisariat?->nama }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono tabular-nums text-2xl font-bold text-hmi-700">{{ $prAktif['persen'] }}%</div>
                                    <div class="text-[11px] font-mono text-ink-500">{{ $prAktif['lulus'] }} Lulus &middot; {{ $prAktif['proses'] }} Proses &middot; {{ $prAktif['belum'] }} Belum</div>
                                </div>
                            </div>
                            <div class="mt-3 w-full h-2 bg-canvas border border-line-200 rounded-sm overflow-hidden">
                                <div class="h-full bg-hmi-700" style="width: {{ $prAktif['persen'] }}%"></div>
                            </div>
                        </div>

                        {{-- Daftar Indikator per Kategori / Bab --}}
                        @forelse($indikatorPerKategori as $kategori => $items)
                            @php
                                $katLulus = $items->filter(fn ($i) => ($nilaiMap->get($i->id)?->status ?? 'belum') === 'lulus')->count();
                            @endphp
                            <div class="bg-white border border-line-200 rounded-lg overflow-hidden">
                                <div class="px-5 py-3 bg-canvas border-b border-line-200 flex items-center justify-between gap-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-hmi-900">{{ $kategori }}</h3>
                                    <span class="font-mono text-xs font-semibold text-ink-600">{{ $katLulus }}/{{ $items->count() }} Lulus</span>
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
                                                        <p class="text-xs text-ink-600 mt-1 leading-relaxed">{{ $ind->rincian }}</p>
                                                    @endif
                                                    @if($ind->metode_uji)
                                                        <div class="text-[11px] text-ink-500 mt-1">Metode uji: <strong class="text-ink-700">{{ $ind->metode_uji }}</strong></div>
                                                    @endif
                                                </div>

                                                {{-- Pilihan Ceklis: Belum / Proses / Lulus --}}
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    @foreach(['belum' => 'Belum', 'proses' => 'Proses', 'lulus' => 'Lulus'] as $valSt => $lblSt)
                                                        <label class="flex items-center gap-1 px-2.5 py-1.5 rounded border text-xs font-semibold cursor-pointer
                                                            {{ $valSt === 'lulus' ? 'border-hmi-200 bg-hmi-50 text-hmi-900' : ($valSt === 'proses' ? 'border-gold-200 bg-gold-50 text-gold-700' : 'border-line-300 bg-canvas text-ink-700') }}">
                                                            <input type="radio" name="status_indikator[{{ $ind->id }}]" value="{{ $valSt }}" @checked($stNow === $valSt)>
                                                            <span>{{ $lblSt }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <input type="text" name="catatan_indikator[{{ $ind->id }}]" value="{{ $catNow }}"
                                                   placeholder="Catatan singkat indikator ini (opsional)..."
                                                   class="w-full rounded-md border border-line-200 bg-canvas px-3 py-1.5 text-xs focus:bg-white focus:border-hmi-700 outline-none">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="bg-white border border-line-200 rounded-lg p-6 text-sm text-ink-500 text-center">
                                Belum ada indikator yang ditambahkan Admin BPL untuk bidang ini. Anda tetap dapat mengisi status &amp; catatan bidang di bawah.
                            </div>
                        @endforelse

                        {{-- Form Keputusan Keterangan Akhir Bidang (Belum / Proses / Lulus + Catatan Instruktur) --}}
                        <div class="bg-white border border-hmi-200 rounded-lg p-5 space-y-4">
                            <div>
                                <h3 class="text-sm font-bold uppercase tracking-wider text-hmi-900">Keputusan Status Akhir &amp; Catatan Bidang</h3>
                                <p class="text-xs text-ink-600 mt-0.5">Tetapkan keterangan akhir bidang ini (<strong>Belum</strong>, <strong>Proses</strong>, atau <strong>Lulus</strong>) serta catatan evaluasi untuk peserta.</p>
                            </div>

                            <div class="flex flex-wrap gap-3">
                                @foreach(['belum' => 'Belum', 'proses' => 'Proses', 'lulus' => 'Lulus'] as $valSt => $lblSt)
                                    <label class="flex items-center gap-2 px-4 py-2 rounded-md border text-xs sm:text-sm font-semibold cursor-pointer
                                        {{ $valSt === 'lulus' ? 'border-hmi-600 bg-hmi-100 text-hmi-900' : ($valSt === 'proses' ? 'border-gold-500 bg-gold-100 text-gold-700' : 'border-line-300 bg-canvas text-ink-800') }}">
                                        <input type="radio" name="status_bidang" value="{{ $valSt }}" @checked(old('status_bidang', $stBidAktif) === $valSt) required>
                                        <span>{{ $lblSt }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-800 mb-1">Catatan Instruktur (tampil di Dashboard Kader)</label>
                                <textarea name="catatan_bidang" rows="3" placeholder="Tuliskan catatan kemajuan, hal yang perlu diperbaiki, atau rekomendasi kelulusan..."
                                          class="w-full rounded-md border border-line-300 px-3 py-2 text-sm">{{ old('catatan_bidang', $catBidAktif) }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="px-5 py-2.5 rounded-md bg-hmi-700 hover:bg-hmi-800 text-white text-sm font-semibold cursor-pointer">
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
