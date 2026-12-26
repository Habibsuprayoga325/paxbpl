<?php

namespace Tests\Feature;

use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\KonsepLk1MateriService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KanbanKesiapanDanUndanganMateriLk1Test extends TestCase
{
    use RefreshDatabase;

    private function buatKomisariatDanAkun(int $nomor, string $nama): array
    {
        $kom = Komisariat::create([
            'nomor' => $nomor,
            'nama' => $nama,
            'kampus' => 'Kampus '.$nomor,
            'aktif' => true,
        ]);

        $user = User::create([
            'username' => 'kom'.$nomor.'.test',
            'nama' => $nama,
            'role' => User::ROLE_KOMISARIAT,
            'komisariat_id' => $kom->id,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        return [$kom, $user];
    }

    public function test_kanban_kesiapan_lk1_memuat_47_indikator_9_divisi_dan_aktif_dari_tahap_1_sampai_pelaksanaan(): void
    {
        [$kom1, $uKom1] = $this->buatKomisariatDanAkun(1, 'KOMISARIAT STEBI GLOBAL MULIA');
        [, $uKom2] = $this->buatKomisariatDanAkun(2, 'KOMISARIAT PELITA BANGSA');

        // 1. Mulai draf LK I (Tahap 1)
        $this->actingAs($uKom1)->post(route('lk1.mulai-draf'))->assertRedirect(route('lk1.index'));
        $pengajuan = PengajuanLk1::where('komisariat_id', $kom1->id)->firstOrFail();

        $this->assertTrue($pengajuan->tampilkanKanbanKesiapan());
        $this->assertCount(47, $pengajuan->checklistKesiapan());
        $this->assertCount(9, PengajuanLk1::daftarDivisiKesiapan());

        // Halaman Pengajuan LK I menampilkan Kanban + indikator dari DOCX
        $this->actingAs($uKom1)->get(route('lk1.index'))
            ->assertOk()
            ->assertSee('Kanban Indikator Kesiapan LK I')
            ->assertSee('Berita Acara Pengenalan HMI Kepada Calon Kader')
            ->assertSee('Data Obat-obatan');

        // 2. Ubah status item ke proses & selesai + catatan via AJAX JSON
        $res1 = $this->actingAs($uKom1)->postJson(route('lk1.checklist.simpan', $pengajuan), [
            'aksi' => 'ubah_status',
            'item_id' => 'pengurus_komisariat_1',
            'status' => 'selesai',
            'catatan' => 'Sudah selesai dan diarsipkan',
        ]);
        $res1->assertOk()->assertJsonPath('ok', true)->assertJsonPath('ringkasan.selesai', 1);

        $res2 = $this->actingAs($uKom1)->postJson(route('lk1.checklist.simpan', $pengajuan), [
            'aksi' => 'ubah_status',
            'item_id' => 'acara_1',
            'status' => 'proses',
        ]);
        $res2->assertOk()->assertJsonPath('ringkasan.proses', 1);

        // 3. Tambah item kustom & hapus item kustom
        $resAdd = $this->actingAs($uKom1)->postJson(route('lk1.checklist.simpan', $pengajuan), [
            'aksi' => 'tambah_kustom',
            'divisi' => 'perlengkapan',
            'judul' => 'Proyektor Cadangan Forum',
            'catatan' => 'PJ Perlengkapan',
        ]);
        $resAdd->assertOk()->assertJsonPath('ringkasan.total', 48);

        $pengajuan->refresh();
        $kustomItem = collect($pengajuan->checklistKesiapan())->firstWhere('judul', 'Proyektor Cadangan Forum');
        $this->assertNotNull($kustomItem);

        $this->actingAs($uKom1)->postJson(route('lk1.checklist.simpan', $pengajuan), [
            'aksi' => 'hapus_kustom',
            'item_id' => $kustomItem['id'],
        ])->assertOk()->assertJsonPath('ringkasan.total', 47);

        // 4. Komisariat lain dilarang mengubah checklist milik komisariat ini (anti-IDOR)
        $this->actingAs($uKom2)->postJson(route('lk1.checklist.simpan', $pengajuan), [
            'aksi' => 'ubah_status',
            'item_id' => 'pengurus_komisariat_2',
            'status' => 'selesai',
        ])->assertForbidden();

        // 5. Tetap tampil saat Tahap 7 Pelaksanaan, dan tersembunyi ketika status Selesai
        $pengajuan->update(['status' => PengajuanLk1::STATUS_BERJALAN]);
        $this->assertTrue($pengajuan->fresh()->tampilkanKanbanKesiapan());

        $pengajuan->update(['status' => PengajuanLk1::STATUS_SELESAI]);
        $this->assertFalse($pengajuan->fresh()->tampilkanKanbanKesiapan());
    }

    public function test_sinkronisasi_materi_konsep_pelaksanaan_ke_lampiran_surat_undangan_pemateri(): void
    {
        [$kom, $uKom] = $this->buatKomisariatDanAkun(3, 'KOMISARIAT (P) AT-TAQWA');
        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2,
            'tanggal_mulai' => '2027-02-12',
            'tanggal_selesai' => '2027-02-14',
            'tempat' => 'Villa Cikarang',
            'data' => [],
        ]);

        $slotKonsepId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'konsep_lk1');
        $isiKonsep = <<<'TXT'
## A. Konsep Umum & Kurikulum
Pelaksanaan LK I KOMISARIAT (P) AT-TAQWA menggunakan kurikulum berikut:

### Materi Wajib:
1. Nilai-Nilai Dasar Perjuangan (NDP)
   - Dasar-dasar kepercayaan dan kemanusiaan
   - Keadilan sosial dan keindonesiaan
2. Sejarah Peradaban Islam & Sejarah Perjuangan HMI (SPI & SPH)
3. Konstitusi HMI
4. Mission HMI
5. Kepemimpinan dan Manajemen Organisasi (KMO)

### Materi Muatan Lokal:
1. Sejarah & Potensi Kabupaten Bekasi : Menelaah dinamika sosial industri Bekasi
2. Retorika dan Public Speaking

## B. Jadwal & Lokasi
Tanggal Pelaksanaan : 12 Februari 2027 s.d. 14 Februari 2027
Tempat : Villa Cikarang
TXT;

        // 1. Simpan Konsep Pelaksanaan LK I di Workspace -> otomatis mengekstrak materi Wajib & Muatan Lokal
        $this->actingAs($uKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_LK1_KONSEP]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotKonsepId,
            'judul' => 'Konsep Pelaksanaan LK I AT-TAQWA',
            'konten_json' => json_encode([
                'nomor' => '004/KNS/A/VII/1448',
                'body_text' => $isiKonsep,
                'layout' => ['kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT],
            ]),
        ])->assertOk()->assertJsonPath('ok', true);

        $pengajuan->refresh();
        $materiList = app(KonsepLk1MateriService::class)->daftarMateriUntukPengajuan($pengajuan);
        $this->assertCount(7, $materiList);

        $ndp = collect($materiList)->first(fn ($m) => str_contains($m['judul'], 'Nilai-Nilai Dasar Perjuangan'));
        $lokal = collect($materiList)->first(fn ($m) => str_contains($m['judul'], 'Potensi Kabupaten Bekasi'));
        $this->assertNotNull($ndp);
        $this->assertSame(KonsepLk1MateriService::KATEGORI_WAJIB, $ndp['kategori']);
        $this->assertStringContainsString('Dasar-dasar kepercayaan', $ndp['sub_bahasan']);
        $this->assertNotNull($lokal);
        $this->assertSame(KonsepLk1MateriService::KATEGORI_MUATAN_LOKAL, $lokal['kategori']);
        $this->assertStringContainsString('dinamika sosial industri Bekasi', $lokal['sub_bahasan']);

        // 2. Perbarui detail TOR & pemateri untuk NDP, lalu pastikan tetap bertahan saat Konsep Pelaksanaan diedit ulang
        $this->actingAs($uKom)->postJson(route('lk1.materi-konsep.simpan', $pengajuan), [
            'materi_key' => $ndp['key'],
            'nama_pemateri' => 'Ahmad Fauzi',
            'hari_tanggal' => 'Sabtu, 13 Februari 2027',
            'alokasi_waktu' => '13.00–15.00 WIB (120 Menit)',
            'sub_bahasan' => "1. Sejarah NDP\n2. Nilai Dasar Keislaman & Keindonesiaan",
            'tujuan' => 'Peserta menghayati landasan ideologi HMI.',
        ])->assertOk()->assertJsonPath('ok', true);

        // Edit ulang Konsep Pelaksanaan -> TOR NDP tidak boleh hilang
        $this->actingAs($uKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_LK1_KONSEP]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotKonsepId,
            'judul' => 'Konsep Pelaksanaan LK I AT-TAQWA',
            'konten_json' => json_encode([
                'nomor' => '004/KNS/A/VII/1448',
                'body_text' => $isiKonsep."\n## C. Catatan Tambahan\nDisetujui panitia.",
                'layout' => ['kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT],
            ]),
        ])->assertOk();

        $ndpSegar = app(KonsepLk1MateriService::class)->cariMateri($pengajuan->fresh(), $ndp['key']);
        $this->assertSame('Ahmad Fauzi', $ndpSegar['nama_pemateri']);
        $this->assertStringContainsString('Sejarah NDP', $ndpSegar['sub_bahasan']);

        // 3. Panel Surat Undangan Pemateri muncul di Pengajuan LK I
        $this->actingAs($uKom)->get(route('lk1.index'))
            ->assertOk()
            ->assertSee('Surat Undangan Pemateri (Sinkron Konsep Pelaksanaan)')
            ->assertSee('Nilai-Nilai Dasar Perjuangan (NDP)', false)
            ->assertSee('Potensi Kabupaten Bekasi', false);

        // 4. Buat Surat Undangan Pemateri dari Pengajuan LK I -> membuka Workspace dengan Lampiran TOR NDP
        $resBuat = $this->actingAs($uKom)->post(route('lk1.undangan-pemateri.buat', $pengajuan), [
            'materi_key' => $ndp['key'],
        ]);
        $resBuat->assertRedirect();

        $wsUndangan = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_UNDANGAN)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $uKom->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('KERANGKA ACUAN MATERI (TOR)', (string) ($wsUndangan->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('Nilai-Nilai Dasar Perjuangan (NDP)', (string) ($wsUndangan->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('Sejarah NDP', (string) ($wsUndangan->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('Ahmad Fauzi', (string) ($wsUndangan->konten['kepada'] ?? ''));

        // Editor Workspace memuat lampiranOn = true & PDF/Word ekspor sukses
        $this->actingAs($uKom)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $wsUndangan->sumber_id,
        ]))->assertOk()->assertSee('Lampiran Materi Konsep Pelaksanaan LK I');

        $pdfRes = $this->actingAs($uKom)->post(route('workspace.editor.pdf', ['jenis' => WorkspaceDokumen::JENIS_UNDANGAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $wsUndangan->sumber_id,
            'konten_json' => json_encode($wsUndangan->konten),
        ]);
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // 5. Buat Surat Undangan langsung dari menu Workspace (+ Surat Baru) dengan memilih materi muatan lokal
        $this->actingAs($uKom)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'materi_konsep_pilih' => $pengajuan->id.':'.$lokal['key'],
        ])->assertRedirect();

        $wsLokal = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_UNDANGAN)
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $uKom->id)
            ->where('id', '!=', $wsUndangan->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertStringContainsString('Materi Muatan Lokal', (string) ($wsLokal->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('Potensi Kabupaten Bekasi', (string) ($wsLokal->konten['lampiran_text'] ?? ''));
    }
}
