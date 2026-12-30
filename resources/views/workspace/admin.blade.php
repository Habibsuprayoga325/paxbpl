@extends('layouts.app')

@section('judul', 'Admin Surat')

@section('konten')
    <link rel="stylesheet" href="{{ asset('css/workspace-rt.css') }}?v={{ @filemtime(public_path('css/workspace-rt.css')) ?: '1' }}">
    <script src="{{ asset('js/rt-formatter.js') }}?v={{ @filemtime(public_path('js/rt-formatter.js')) ?: '1' }}"></script>

    @php
        $metaTab = [
            'pedoman' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Pedoman Format',
                'desk' => 'Ukuran huruf, jenis huruf, spasi, kertas (Legal 21,59×35,56 cm / A4 / F4), dan margin per kelompok jenis surat.',
            ],
            'jenis' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Jenis Surat',
                'desk' => 'Kelola 10 jenis surat standar Ruang Tulis beserta SK MoT & SK Screener: Umum, Isi surat, Tanda tangan, Tata letak, & Lampiran.',
            ],
            'kop_surat' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Kop Surat',
                'desk' => 'Nama instansi per baris (font, ukuran, Character Spacing, & Line Spacing pt), alamat, kontak, logo kiri/kanan (wrap text, pangkas, geser), garis kop, Bismillah, & stempel unit.',
            ],
            'pejabat' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Penanda Tangan & Pihak Berwenang',
                'desk' => 'Daftar pejabat penanda tangan, gambar tanda tangan, serta teks Pihak Berwenang (di bawah tanggal, di atas tanda tangan) per unit.',
            ],
            'penomoran' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Penomoran',
                'desk' => 'Pola nomor surat otomatis dengan token Hijriah/Masehi dan nomor urut terakhir tiap kode jenis surat.',
            ],
            'pengguna' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Pengguna Workspace',
                'desk' => 'Ringkasan seluruh akun sistem yang terkorelasi dengan Workspace dan Admin Surat.',
            ],
            'keamanan' => [
                'eyebrow' => 'Admin Surat',
                'judul' => 'Keamanan & Data',
                'desk' => 'Ekspor/impor pengaturan Admin Surat (.json), reset bawaan, dan tautan keamanan akun.',
            ],
        ];
        $aktifMeta = $metaTab[$tampilan] ?? $metaTab['kop_surat'];
    @endphp

    <div class="rt-wrap">
        {{-- Header Atas Admin Surat (Terpisah dari Menu Workspace) --}}
        <div class="rt-topbar">
            <div>
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/3d/pena.webp') }}" alt="" class="fg-gambar-kepala">
                    <div class="min-w-0">
                        <span class="rt-eyebrow">{{ $aktifMeta['eyebrow'] }}</span>
                        <h1 class="rt-title">{{ $aktifMeta['judul'] }}</h1>
                        <p class="rt-sub">{{ $aktifMeta['desk'] }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span id="admin-surat-dirty-badge"
                      class="hidden items-center gap-1.5 px-3 py-1.5 rounded-full bg-peach-50 border border-peach-200 text-xs font-semibold text-peach-800"
                      role="status" aria-live="polite">
                    <span class="w-2 h-2 rounded-full bg-peach-500"></span>
                    Perubahan belum disimpan
                </span>
                <a href="{{ route('workspace.index', ['unit' => $unitAktif]) }}" class="rt-btn rt-btn-sm">
                    &larr; Buka Workspace
                </a>
            </div>
        </div>

        {{-- Navigasi Tab Admin Surat (Ketat sesuai peran: SA/PA/BPL 7 tab penuh; Komisariat 3 tab unit Komisariat) --}}
        <nav class="rt-tabs" aria-label="Menu Admin Surat" x-data
             x-init="const t = $el.querySelector('.aktif'); if (t) $el.scrollLeft = t.getBoundingClientRect().left - $el.getBoundingClientRect().left - 24">
            @if($bolehAdminPenuh)
                <a href="{{ route('workspace.admin', ['tab' => 'pedoman', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'pedoman' ? 'aktif' : '' }}" @if($tampilan === 'pedoman') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
                    Pedoman Format
                </a>
                <a href="{{ route('workspace.admin', ['tab' => 'jenis', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'jenis' ? 'aktif' : '' }}" @if($tampilan === 'jenis') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
                    Jenis Surat
                </a>
            @endif
            <a href="{{ route('workspace.admin', ['tab' => 'kop_surat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'kop_surat' ? 'aktif' : '' }}" @if($tampilan === 'kop_surat') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><circle cx="7.5" cy="7" r="1"/></svg>
                Kop Surat
            </a>
            <a href="{{ route('workspace.admin', ['tab' => 'pejabat', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'pejabat' ? 'aktif' : '' }}" @if($tampilan === 'pejabat') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17c3-4 5 2 8-2s4-6 5-3-2 6 1 6 4-2 4-2"/><path d="M3 21h18"/></svg>
                Penanda Tangan &amp; Pihak Berwenang
            </a>
            <a href="{{ route('workspace.admin', ['tab' => 'penomoran', 'unit' => $unitAktif]) }}"
               class="rt-tab {{ $tampilan === 'penomoran' ? 'aktif' : '' }}" @if($tampilan === 'penomoran') aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg>
                Penomoran
            </a>
            @if($bolehAdminPenuh)
                <a href="{{ route('workspace.admin', ['tab' => 'pengguna', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'pengguna' ? 'aktif' : '' }}" @if($tampilan === 'pengguna') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6 6 0 0 1 3.5 5.5"/></svg>
                    Pengguna
                </a>
            @endif
            @if(! empty($bolehKeamananData))
                <a href="{{ route('workspace.admin', ['tab' => 'keamanan', 'unit' => $unitAktif]) }}"
                   class="rt-tab {{ $tampilan === 'keamanan' ? 'aktif' : '' }}" @if($tampilan === 'keamanan') aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Keamanan &amp; Data
                </a>
            @endif
        </nav>

        {{-- Pemilih Unit pada Tab Per-Unit (hanya Super Admin dapat berpindah antar-unit; PA/BPL/Komisariat terkunci ke unitnya sendiri) --}}
        @if(in_array($tampilan, ['kop_surat', 'pejabat', 'penomoran'], true))
            <div class="rt-unit-bar">
                <div class="rt-unit-seg" role="group" aria-label="Unit yang diatur">
                    <span class="rt-unit-label">Unit</span>
                    @foreach([
                        'bpl' => 'BPL',
                        'pa' => 'Bidang Pembinaan Anggota',
                        'komisariat' => 'Komisariat',
                    ] as $uKode => $uLabel)
                        @if($bolehPilihUnit || $unitAktif === $uKode)
                            <a href="{{ route('workspace.admin', ['tab' => $tampilan, 'unit' => $uKode]) }}"
                               class="rt-unit-btn {{ $unitAktif === $uKode ? 'aktif' : '' }}" @if($unitAktif === $uKode) aria-current="page" @endif>
                                {{ $uLabel }}
                            </a>
                        @endif
                    @endforeach
                </div>
                <span class="text-xs text-ink-500">
                    @if($bolehPilihUnit)
                        Kop surat, penanda tangan, dan penomoran diatur terpisah per unit. Pedoman format &amp; jenis surat berlaku untuk semua unit.
                    @else
                        Pengaturan khusus unit <strong>{{ \App\Models\WorkspaceDokumen::labelUnit($unitAktif) }}</strong> Anda (tidak mengubah pengaturan unit lain).
                    @endif
                </span>
            </div>
        @endif

        {{-- Konten Tab Admin Surat --}}
        <div id="admin-surat-konten">
            @if($tampilan === 'pedoman')
                @include('workspace.partials.tab-pedoman')
            @elseif($tampilan === 'jenis')
                @include('workspace.partials.tab-jenis')
            @elseif($tampilan === 'kop_surat')
                @include('workspace.partials.tab-kop')
            @elseif($tampilan === 'pejabat')
                @include('workspace.partials.tab-pejabat')
            @elseif($tampilan === 'penomoran')
                @include('workspace.partials.tab-penomoran')
            @elseif($tampilan === 'pengguna' || $tampilan === 'keamanan')
                @include('workspace.partials.tab-pengguna-keamanan')
            @endif
        </div>
    </div>

    {{-- Dialog Resmi Sistem: Peringatan Perubahan Belum Disimpan di Admin Surat --}}
    <div id="admin-surat-guard-modal"
         class="hidden fixed inset-0 z-[110] bg-ink-950/55 items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="admin-surat-guard-judul">
        <div class="bg-white rounded-2xl border border-line-200 shadow-xl max-w-md w-full overflow-hidden">
            <div class="p-5 flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl border bg-peach-50 border-peach-200 text-peach-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="admin-surat-guard-judul" class="text-base font-bold text-ink-950 leading-snug">Perubahan Belum Disimpan</h3>
                    <p id="admin-surat-guard-pesan" class="mt-1.5 text-sm text-ink-600 leading-relaxed">
                        Anda telah melakukan perubahan pada pengaturan ini. Apakah Anda tidak ingin menyimpannya terlebih dahulu sebelum berpindah?
                    </p>
                </div>
            </div>
            <div class="px-5 py-3.5 bg-canvas border-t border-line-200 flex flex-wrap items-center justify-end gap-2">
                <button type="button" id="admin-surat-guard-tetap"
                        class="px-3.5 py-2 rounded-xl border border-line-300 bg-white hover:bg-canvas text-ink-700 text-xs sm:text-sm font-semibold cursor-pointer">
                    Tetap di Sini
                </button>
                <button type="button" id="admin-surat-guard-buang"
                        class="px-3.5 py-2 rounded-xl border border-danger-200 bg-white hover:bg-danger-50 text-danger-700 text-xs sm:text-sm font-semibold cursor-pointer">
                    Pindah Tanpa Simpan
                </button>
                <button type="button" id="admin-surat-guard-simpan"
                        class="px-4 py-2 rounded-xl bg-hmi-700 hover:bg-hmi-800 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const konten = document.getElementById('admin-surat-konten');
            const badge = document.getElementById('admin-surat-dirty-badge');
            const modal = document.getElementById('admin-surat-guard-modal');
            const pesanEl = document.getElementById('admin-surat-guard-pesan');
            const btnTetap = document.getElementById('admin-surat-guard-tetap');
            const btnBuang = document.getElementById('admin-surat-guard-buang');
            const btnSimpan = document.getElementById('admin-surat-guard-simpan');
            if (!konten || !modal) return;

            let dirty = false;
            let submitting = false;
            let activeForm = null;
            let pendingAction = null;

            function cariFormSimpan(target) {
                if (target && typeof target.closest === 'function') {
                    const f = target.closest('form[data-admin-simpan]');
                    if (f) return f;
                }
                return activeForm || konten.querySelector('form[data-admin-simpan]');
            }

            function sinkronBadge() {
                if (!badge) return;
                if (dirty) {
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                } else {
                    badge.classList.add('hidden');
                    badge.classList.remove('inline-flex');
                }
            }

            function tandaiDiubah(target) {
                if (submitting) return;
                const form = cariFormSimpan(target);
                if (!form) return;
                activeForm = form;
                dirty = true;
                sinkronBadge();
            }

            function resetDiubah() {
                dirty = false;
                activeForm = null;
                sinkronBadge();
            }

            function tutupModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pendingAction = null;
            }

            function bukaModal(aksiPindah) {
                pendingAction = aksiPindah;
                const form = cariFormSimpan(activeForm);
                const namaKonfig = form?.getAttribute('data-admin-simpan') || 'Admin Surat';
                if (pesanEl) {
                    pesanEl.textContent = 'Anda telah melakukan perubahan pada konfigurasi ' + namaKonfig + '. Apakah Anda ingin menyimpannya terlebih dahulu sebelum berpindah?';
                }
                if (btnSimpan) {
                    btnSimpan.classList.toggle('hidden', !form);
                }
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => (btnSimpan && !btnSimpan.classList.contains('hidden') ? btnSimpan : btnTetap)?.focus(), 10);
            }

            window.adminSuratTandaiDiubah = tandaiDiubah;
            window.adminSuratResetDiubah = resetDiubah;
            window.adminSuratCekPindah = function (aksi) {
                if (!dirty || submitting) {
                    if (typeof aksi === 'function') aksi();
                    return;
                }
                bukaModal(aksi);
            };

            // Deteksi perubahan input/select/textarea pada seluruh form konfigurasi Admin Surat
            konten.addEventListener('input', function (ev) {
                const el = ev.target;
                if (!el || el.hasAttribute?.('data-no-dirty') || el.type === 'search') return;
                if (el.closest?.('form[data-admin-simpan]')) tandaiDiubah(el);
            }, true);

            konten.addEventListener('change', function (ev) {
                const el = ev.target;
                if (!el || el.hasAttribute?.('data-no-dirty') || el.type === 'search') return;
                if (el.closest?.('form[data-admin-simpan]')) tandaiDiubah(el);
            }, true);

            // Deteksi tombol aksi pemformatan / tambah-hapus baris di dalam form konfigurasi
            konten.addEventListener('click', function (ev) {
                const btn = ev.target?.closest?.('button[type="button"]');
                if (!btn || btn.hasAttribute('data-no-dirty') || btn.closest?.('[role="tablist"]')) return;
                const form = btn.closest?.('form[data-admin-simpan]');
                if (!form) return;
                const txt = (btn.textContent || '').trim().toLowerCase();
                if (txt === 'batal' || txt === 'tutup' || txt === 'perbesar' || txt === 'geser' || txt === 'edit teks' || txt === '100%' || txt === 'sesuai') return;
                tandaiDiubah(form);
            }, true);

            // Izinkan submit resmi tanpa memunculkan peringatan
            konten.addEventListener('submit', function (ev) {
                const form = ev.target;
                if (!form || !form.matches?.('form[data-admin-simpan]')) return;
                setTimeout(() => {
                    if (!ev.defaultPrevented) {
                        submitting = true;
                        resetDiubah();
                    }
                }, 0);
            });

            // Cegah perpindahan tab Admin Surat, unit, atau menu sidebar/topbar sebelum menyimpan
            document.addEventListener('click', function (ev) {
                if (!dirty || submitting) return;
                if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
                const link = ev.target?.closest?.('a[href]');
                if (!link || link.hasAttribute('download') || link.target === '_blank' || link.hasAttribute('data-pdf-preview')) return;
                const href = link.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                if (link.href === window.location.href) return;

                ev.preventDefault();
                ev.stopPropagation();
                const tujuan = link.href;
                bukaModal(function () {
                    resetDiubah();
                    window.location.href = tujuan;
                });
            }, true);

            btnTetap?.addEventListener('click', tutupModal);
            modal.addEventListener('click', function (ev) {
                if (ev.target === modal) tutupModal();
            });
            window.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape' && !modal.classList.contains('hidden')) tutupModal();
            });

            btnBuang?.addEventListener('click', function () {
                const fn = pendingAction;
                tutupModal();
                resetDiubah();
                if (typeof fn === 'function') fn();
            });

            btnSimpan?.addEventListener('click', function () {
                const form = cariFormSimpan(activeForm);
                tutupModal();
                if (!form) return;
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    submitting = true;
                    resetDiubah();
                    form.submit();
                }
            });

            window.addEventListener('beforeunload', function (ev) {
                if (!dirty || submitting) return;
                ev.preventDefault();
                ev.returnValue = '';
            });
        })();
    </script>
@endsection
