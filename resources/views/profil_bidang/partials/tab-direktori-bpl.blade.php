@php
    $kelompokOpsi = \App\Models\DirektoriInstruktur::KELOMPOK_BAGAN;
    $sindikatBaku = \App\Models\DirektoriInstruktur::SINDIKAT_BAKU;
@endphp

<div x-data="{
    modalForm: {{ old('_form') === 'direktori_bpl' && $errors->any() ? 'true' : 'false' }},
    modeEdit: {{ old('_form') === 'direktori_bpl' && old('_edit_id') ? 'true' : 'false' }},
    editId: {{ old('_form') === 'direktori_bpl' ? (int) old('_edit_id', 0) : 0 }},
    form: {
        kader_id: @js(old('_form') === 'direktori_bpl' ? (string) old('kader_id', '') : ''),
        nama: @js(old('_form') === 'direktori_bpl' ? (string) old('nama', '') : ''),
        jabatan: @js(old('_form') === 'direktori_bpl' ? (string) old('jabatan', 'Anggota Instruktur') : 'Anggota Instruktur'),
        kelompok_bagan: @js(old('_form') === 'direktori_bpl' ? (string) old('kelompok_bagan', 'anggota') : 'anggota'),
        urutan: @js(old('_form') === 'direktori_bpl' ? (string) old('urutan', '') : ''),
        tampil_bagan: {{ old('_form') === 'direktori_bpl' ? (old('tampil_bagan') ? 'true' : 'false') : 'false' }},
        aktif: {{ old('_form') === 'direktori_bpl' ? (old('aktif', '1') ? 'true' : 'false') : 'true' }},
        jenjang_lk2: @js(old('_form') === 'direktori_bpl' ? (string) old('jenjang_lk2', '') : ''),
        jenjang_lkk: @js(old('_form') === 'direktori_bpl' ? (string) old('jenjang_lkk', '') : ''),
        jenjang_lk3: @js(old('_form') === 'direktori_bpl' ? (string) old('jenjang_lk3', '') : ''),
        jenjang_sc: @js(old('_form') === 'direktori_bpl' ? (string) old('jenjang_sc', '') : ''),
        sindikat: @js(old('_form') === 'direktori_bpl' ? (array) old('sindikat', []) : []),
        sindikat_tambahan: @js(old('_form') === 'direktori_bpl' ? (string) old('sindikat_tambahan', '') : ''),
    },
    bukaTambah() {
        this.modeEdit = false;
        this.editId = 0;
        this.form = {
            kader_id: '',
            nama: '',
            jabatan: 'Anggota Instruktur',
            kelompok_bagan: 'anggota',
            urutan: String({{ $direktoriList->count() + 1 }}),
            tampil_bagan: false,
            aktif: true,
            jenjang_lk2: '',
            jenjang_lkk: '',
            jenjang_lk3: '',
            jenjang_sc: '',
            sindikat: [],
            sindikat_tambahan: '',
        };
        this.modalForm = true;
    },
    bukaEdit(d) {
        this.modeEdit = true;
        this.editId = d.id;
        this.form = {
            kader_id: d.kader_id ? String(d.kader_id) : '',
            nama: d.nama || '',
            jabatan: d.jabatan || 'Anggota Instruktur',
            kelompok_bagan: d.kelompok_bagan || 'anggota',
            urutan: String(d.urutan || 1),
            tampil_bagan: Boolean(d.tampil_bagan),
            aktif: Boolean(d.aktif),
            jenjang_lk2: d.jenjang_lk2 || '',
            jenjang_lkk: d.jenjang_lkk || '',
            jenjang_lk3: d.jenjang_lk3 || '',
            jenjang_sc: d.jenjang_sc || '',
            sindikat: Array.isArray(d.sindikat) ? [...d.sindikat] : [],
            sindikat_tambahan: d.sindikat_tambahan || '',
        };
        this.modalForm = true;
    },
    pilihKader(sel) {
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.dataset.nama && !this.form.nama) {
            this.form.nama = opt.dataset.nama;
        }
    }
}">
    <div class="fg-card p-4 sm:p-5 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="fg-card-title">Direktori Instruktur, Spesialisasi Materi Sindikat &amp; Bagan BPL</h2>
            <p class="text-[13px] text-ink-600 mt-1 max-w-3xl">
                Data ini tersimpan di database dan langsung tampil pada Bagan Struktural BPL serta Direktori Instruktur di Halaman Publik (<code class="font-mono">/</code>).
                Aktifkan <strong>Tampilkan di Bagan</strong> untuk menempatkan pengurus pada pohon struktur BPL.
            </p>
        </div>
        <button type="button" @click="bukaTambah()" class="fg-btn-primary shrink-0">
            + Tambah Instruktur Publik
        </button>
    </div>

    <div class="fg-card p-3 sm:p-4">
        <div class="fg-table-wrap">
            <table class="fg-table bertumpuk">
                <thead>
                    <tr>
                        <th scope="col" class="w-14">Urut</th>
                        <th scope="col">Instruktur &amp; Jabatan</th>
                        <th scope="col">Posisi Bagan</th>
                        <th scope="col">Jenjang Training</th>
                        <th scope="col">Sindikat Materi</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($direktoriList as $item)
                        @php
                            $jenjangByKode = collect($item->jenjang_training ?? [])->keyBy('jenjang');
                            $sindikatList = (array) ($item->sindikat ?? []);
                            $sindikatStandard = array_values(array_intersect($sindikatList, $sindikatBaku));
                            $sindikatExtra = implode(', ', array_values(array_diff($sindikatList, $sindikatBaku)));
                            $payload = [
                                'id' => $item->id,
                                'kader_id' => $item->kader_id,
                                'nama' => $item->nama,
                                'jabatan' => $item->jabatan,
                                'kelompok_bagan' => $item->kelompok_bagan,
                                'urutan' => $item->urutan,
                                'tampil_bagan' => (bool) $item->tampil_bagan,
                                'aktif' => (bool) $item->aktif,
                                'jenjang_lk2' => (string) ($jenjangByKode->get('LK II')['pelaksana'] ?? ''),
                                'jenjang_lkk' => (string) ($jenjangByKode->get('LKK')['pelaksana'] ?? ''),
                                'jenjang_lk3' => (string) ($jenjangByKode->get('LK III')['pelaksana'] ?? ''),
                                'jenjang_sc' => (string) ($jenjangByKode->get('SC')['pelaksana'] ?? ''),
                                'sindikat' => $sindikatStandard,
                                'sindikat_tambahan' => $sindikatExtra,
                            ];
                            $foto = $item->fotoUrl();
                        @endphp
                        <tr>
                            <td data-label="Urut" class="tabular-nums font-semibold text-ink-700">{{ $item->urutan }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if($foto)
                                        <img src="{{ $foto }}" alt="" class="w-11 h-11 rounded-xl object-cover object-top border border-line-200 shrink-0">
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-hmi-100 text-hmi-800 font-semibold text-sm flex items-center justify-center shrink-0">
                                            {{ $item->inisial() }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-ink-950">{{ $item->nama }}</div>
                                        <div class="text-xs text-ink-600">{{ $item->jabatan }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Posisi Bagan">
                                <div class="text-xs text-ink-700">{{ $kelompokOpsi[$item->kelompok_bagan] ?? $item->kelompok_bagan }}</div>
                                @if($item->tampil_bagan)
                                    <span class="fg-status berhasil mt-1">Tampil di Bagan</span>
                                @else
                                    <span class="fg-status mt-1">Direktori Saja</span>
                                @endif
                            </td>
                            <td data-label="Jenjang Training">
                                <div class="flex flex-wrap gap-1 justify-end sm:justify-start">
                                    @forelse($item->jenjang_training ?? [] as $jj)
                                        <span class="text-xs px-2 py-0.5 rounded-md bg-canvas border border-line-200 text-ink-800">
                                            <strong>{{ $jj['jenjang'] ?? '' }}:</strong> {{ $jj['pelaksana'] ?? '' }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-ink-500">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td data-label="Sindikat Materi">
                                <div class="flex flex-wrap gap-1 justify-end sm:justify-start">
                                    @forelse($sindikatList as $sk)
                                        <span class="fg-status berhasil">{{ $sk }}</span>
                                    @empty
                                        <span class="text-xs text-ink-500">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td data-label="Status">
                                @if($item->aktif)
                                    <span class="fg-status berhasil">Aktif</span>
                                @else
                                    <span class="fg-status bahaya">Nonaktif</span>
                                @endif
                            </td>
                            <td class="sm:text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <button type="button" @click="bukaEdit(@js($payload))" class="fg-btn-secondary fg-btn-sm">
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('direktori-instruktur.destroy', $item) }}"
                                          data-konfirmasi="Hapus {{ $item->nama }} dari Direktori Instruktur &amp; Bagan BPL publik?"
                                          data-konfirmasi-judul="Hapus Data Direktori"
                                          data-konfirmasi-tombol="Ya, Hapus"
                                          data-konfirmasi-jenis="bahaya">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="fg-btn-secondary text-danger-700 fg-btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-ink-500">Belum ada data direktori instruktur.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah / Ubah Entri Direktori Instruktur BPL --}}
    <div x-show="modalForm" x-cloak class="fg-modal" @keydown.escape.window="modalForm = false">
        <div @click.outside="modalForm = false" class="fg-modal-box block overflow-y-auto p-5 sm:p-6 max-w-2xl" role="dialog" aria-modal="true" :aria-label="modeEdit ? 'Ubah Instruktur Publik' : 'Tambah Instruktur Publik'">
            <h2 class="text-lg font-semibold text-ink-950" x-text="modeEdit ? 'Ubah Data Direktori Instruktur' : 'Tambah Instruktur ke Direktori & Bagan BPL'"></h2>
            <p class="text-[13px] text-ink-600 mt-1">Perubahan langsung tampil di Halaman Publik pada bagian Bagan Struktural dan Direktori Instruktur.</p>

            <form method="POST" :action="modeEdit ? ('/direktori-instruktur/' + editId) : '{{ route('direktori-instruktur.store') }}'" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <template x-if="modeEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="_form" value="direktori_bpl">
                <input type="hidden" name="_edit_id" :value="editId">

                @if(old('_form') === 'direktori_bpl' && $errors->any())
                    <div class="fg-alert block bahaya space-y-0.5">
                        @foreach($errors->all() as $err)
                            <div>- {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label for="dir-kader_id" class="fg-label">Tautkan ke Data Instruktur Sistem (Opsional)</label>
                        <select id="dir-kader_id" name="kader_id" x-model="form.kader_id" @change="pilihKader($event.target)" class="fg-input">
                            <option value="">-- Tidak ditautkan (isi manual di bawah) --</option>
                            @foreach($kandidat as $k)
                                <option value="{{ $k->id }}" data-nama="{{ $k->nama }}">{{ $k->nama }} ({{ $k->nim }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dir-nama" class="fg-label">Nama Lengkap *</label>
                        <input id="dir-nama" name="nama" type="text" required x-model="form.nama" class="fg-input">
                    </div>
                    <div>
                        <label for="dir-jabatan" class="fg-label">Jabatan Struktural BPL *</label>
                        <input id="dir-jabatan" name="jabatan" type="text" required x-model="form.jabatan" placeholder="contoh: Bendahara Umum BPL" class="fg-input">
                    </div>
                    <div>
                        <label for="dir-kelompok" class="fg-label">Posisi / Cabang Bagan *</label>
                        <select id="dir-kelompok" name="kelompok_bagan" required x-model="form.kelompok_bagan" class="fg-input">
                            @foreach($kelompokOpsi as $kode => $lbl)
                                <option value="{{ $kode }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="dir-urutan" class="fg-label">Urutan Tampil</label>
                        <input id="dir-urutan" name="urutan" type="number" min="1" max="999" x-model="form.urutan" class="fg-input">
                    </div>
                </div>

                <div class="flex flex-wrap gap-5 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-ink-800 cursor-pointer">
                        <input type="hidden" name="tampil_bagan" value="0">
                        <input type="checkbox" name="tampil_bagan" value="1" x-model="form.tampil_bagan" class="w-4 h-4 accent-hmi-700">
                        <span>Tampilkan di Bagan Struktural BPL</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-ink-800 cursor-pointer">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" x-model="form.aktif" class="w-4 h-4 accent-hmi-700">
                        <span>Aktif tampil di Halaman Publik</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-line-200">
                    <div class="text-sm font-semibold text-ink-900 mb-2">Riwayat Jenjang Training (Isi Cabang / BADKO Pelaksana)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="dir-lk2" class="fg-label">LK II</label>
                            <input id="dir-lk2" name="jenjang_lk2" type="text" x-model="form.jenjang_lk2" placeholder="contoh: Cabang Cirebon" class="fg-input">
                        </div>
                        <div>
                            <label for="dir-lkk" class="fg-label">LKK</label>
                            <input id="dir-lkk" name="jenjang_lkk" type="text" x-model="form.jenjang_lkk" placeholder="contoh: Cabang Purwokerto" class="fg-input">
                        </div>
                        <div>
                            <label for="dir-lk3" class="fg-label">LK III</label>
                            <input id="dir-lk3" name="jenjang_lk3" type="text" x-model="form.jenjang_lk3" placeholder="contoh: BADKO Jawa Timur" class="fg-input">
                        </div>
                        <div>
                            <label for="dir-sc" class="fg-label">SC (Senior Course)</label>
                            <input id="dir-sc" name="jenjang_sc" type="text" x-model="form.jenjang_sc" placeholder="contoh: Cabang Bekasi" class="fg-input">
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-line-200">
                    <div class="text-sm font-semibold text-ink-900 mb-2">Spesialisasi Materi Sindikat</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($sindikatBaku as $sk)
                            <label class="flex items-start gap-2 text-xs text-ink-800 p-2 rounded-lg border border-line-200 bg-canvas cursor-pointer">
                                <input type="checkbox" name="sindikat[]" value="{{ $sk }}" x-model="form.sindikat" class="w-4 h-4 mt-0.5 accent-hmi-700 shrink-0">
                                <span>{{ $sk }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-3">
                        <label for="dir-sindikat-extra" class="fg-label">Sindikat Tambahan Lainnya (Opsional, pisahkan dengan koma)</label>
                        <input id="dir-sindikat-extra" name="sindikat_tambahan" type="text" x-model="form.sindikat_tambahan" placeholder="contoh: Filsafat Ilmu, Jurnalistik" class="fg-input">
                    </div>
                </div>

                <div class="pt-3 border-t border-line-200">
                    <label for="dir-foto" class="fg-label">Foto Profil (JPG/PNG/WEBP maks. 5 MB — kosongkan jika tetap memakai foto saat ini)</label>
                    <input id="dir-foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="fg-input">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalForm = false" class="fg-btn-secondary">Batal</button>
                    <button type="submit" class="fg-btn-primary" x-text="modeEdit ? 'Simpan Perubahan' : 'Simpan ke Direktori'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
