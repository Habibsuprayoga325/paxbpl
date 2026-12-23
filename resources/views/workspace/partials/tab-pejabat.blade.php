{{-- TAB 5: PENANDA TANGAN PER UNIT (BPL, BIDANG PA, KOMISARIAT) ALA RUANG TULIS --}}
@php
    $labelUnit = \App\Models\WorkspaceDokumen::labelUnit($unitAktif);
    $reqPejabatId = (string) request()->query('pejabat', $penandaTangan[0]['id'] ?? '');
    $pejabatAwal = collect($penandaTangan)->firstWhere('id', $reqPejabatId) ?? ($penandaTangan[0] ?? ['id' => '', 'nama' => '', 'jabatan' => '', 'ttd_base64' => null]);
@endphp

<div x-data="{
        daftar: @js($penandaTangan),
        form: @js($pejabatAwal),
        hapusTtd: false,
        pilih(item) {
            this.form = JSON.parse(JSON.stringify(item));
            this.hapusTtd = false;
            const inp = document.getElementById('ptTtd');
            if (inp) inp.value = '';
        },
        tambahBaru() {
            this.form = { id: '', nama: '', jabatan: '', ttd_berkas_id: null, ttd_base64: null };
            this.hapusTtd = false;
            const inp = document.getElementById('ptTtd');
            if (inp) inp.value = '';
        }
    }" class="rt-grid-2">

    {{-- KIRI: DAFTAR PEJABAT PENANDA TANGAN --}}
    <div class="rt-card">
        <div class="rt-card-head">
            <div>
                <h2 class="rt-card-title">Pejabat penanda tangan — {{ $labelUnit }}</h2>
                <span class="text-xs text-ink-500">Urutan pertama dipakai otomatis sebagai penanda tangan kiri / utama</span>
            </div>
            <button type="button" @click="tambahBaru()" class="rt-btn rt-btn-sm rt-btn-primary">+ Tambah</button>
        </div>

        <div class="space-y-2.5">
            @forelse($penandaTangan as $idx => $pt)
                <div @click="pilih(daftar[{{ $loop->index }}])"
                     :class="form.id === '{{ $pt['id'] }}' ? 'rt-item-card aktif' : 'rt-item-card'"
                     style="flex-direction: row; align-items: center; justify-content: space-between;">
                    <div class="flex items-center gap-3 min-w-0">
                        @if(! empty($pt['ttd_base64']))
                            <img src="{{ $pt['ttd_base64'] }}" alt="TTD" style="width: 52px; height: 32px; object-fit: contain; background: #FFF; border: 1px solid var(--color-line-200); border-radius: 6px; padding: 2px; flex-shrink: 0;">
                        @else
                            <div style="width: 52px; height: 32px; border-radius: 6px; background: var(--color-taupe-100); display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--color-ink-500); flex-shrink: 0;">TTD</div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-ink-950 truncate">{{ $pt['nama'] }}</div>
                            <div class="text-xs text-ink-500 truncate">{{ $pt['jabatan'] }}</div>
                        </div>
                    </div>

                    @if($idx > 0)
                        <form method="POST" action="{{ route('workspace.pejabat.naik', $pt['id']) }}" @click.stop>
                            @csrf
                            <input type="hidden" name="unit" value="{{ $unitAktif }}">
                            <button type="submit" class="rt-btn rt-btn-sm" title="Naikkan urutan">&uarr;</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-xs text-ink-500 py-6 text-center">Belum ada pejabat penanda tangan untuk unit {{ $labelUnit }}.</p>
            @endforelse
        </div>
    </div>

    {{-- KANAN: FORM UBAH / TAMBAH PENANDA TANGAN --}}
    <form method="POST" action="{{ route('workspace.pejabat.simpan') }}" enctype="multipart/form-data" class="rt-card">
        @csrf
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
        <input type="hidden" name="id" x-model="form.id">

        <div class="rt-card-head">
            <h2 class="rt-card-title" x-text="form.id ? 'Ubah penanda tangan' : 'Tambah penanda tangan baru'"></h2>
        </div>

        @if(! empty($kandidatPejabat))
            <div class="rt-field">
                <label for="partials-tab-pejabat-isian">Tarik cepat dari Data Pengurus / Struktur</label>
                <select id="partials-tab-pejabat-isian" class="rt-select"
                        @change="if ($event.target.value !== '') { const k = JSON.parse($event.target.value); form.nama = k.nama; form.jabatan = k.jabatan; $event.target.value = ''; }">
                    <option value="">-- Pilih pengurus terdaftar untuk mengisi otomatis --</option>
                    @foreach($kandidatPejabat as $kp)
                        <option value="{{ json_encode($kp) }}">{{ $kp['nama'] }} — {{ $kp['jabatan'] }} ({{ $kp['sumber'] }})</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="rt-field">
            <label for="ptNama">Nama Lengkap</label>
            <input id="ptNama" type="text" name="nama" required x-model="form.nama" class="rt-input" placeholder="Contoh: Faris Muammar">
        </div>

        <div class="rt-field">
            <label for="ptJabatan">Jabatan</label>
            <textarea id="ptJabatan" name="jabatan" rows="2" required x-model="form.jabatan" class="rt-textarea" placeholder="Contoh: Ketua Umum BPL HMI Cabang (P) Kabupaten Bekasi"></textarea>
        </div>

        <div class="rt-field">
            <label for="ptTtd">Gambar tanda tangan (boleh kosong · PNG transparan disarankan)</label>
            <template x-if="form.ttd_base64">
                <div class="flex items-center gap-3 mb-2">
                    <img :src="form.ttd_base64" alt="Pratinjau TTD" style="max-height: 60px; max-width: 160px; object-fit: contain; background: #FFF; border: 1px solid var(--color-line-200); border-radius: 8px; padding: 4px;">
                    <label class="text-xs text-danger-600 font-semibold flex items-center gap-1 cursor-pointer">
                        <input type="checkbox" name="hapus_ttd" value="1" x-model="hapusTtd"> Hapus gambar TTD
                    </label>
                </div>
            </template>
            <input id="ptTtd" type="file" name="ttd" accept="image/png,image/jpeg,image/webp" class="rt-input text-xs">
            <span class="text-xs text-ink-500">Gambar tanda tangan dapat langsung dibubuhkan otomatis di kanvas Workspace sesuai pengaturan Jenis Surat.</span>
        </div>

        <div class="rt-form-footer">
            <div>
                <template x-if="form.id">
                    <button type="button"
                            @click="window.tampilKonfirmasi({ judul: 'Hapus Penanda Tangan', pesan: 'Hapus pejabat ' + form.nama + ' dari daftar penanda tangan?', tombol: 'Ya, Hapus', jenis: 'bahaya', aksi: () => { const f = document.getElementById('formHapusPejabat'); f.action = '/workspace/penanda-tangan/' + form.id; f.submit(); } })"
                            class="rt-btn rt-btn-sm rt-btn-danger">
                        Hapus
                    </button>
                </template>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="tambahBaru()" class="rt-btn rt-btn-sm">Batal</button>
                <button type="submit" class="rt-btn rt-btn-sm rt-btn-primary">Simpan</button>
            </div>
        </div>
    </form>

    <form id="formHapusPejabat" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="unit" value="{{ $unitAktif }}">
    </form>
</div>
