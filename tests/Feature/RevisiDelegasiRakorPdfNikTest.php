<?php

namespace Tests\Feature;

use App\Models\BalasanDelegasiLk1;
use App\Models\Berkas;
use App\Models\DokumenTahap;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Notifikasi;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\WorkspaceRuangTulisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisiDelegasiRakorPdfNikTest extends TestCase
{
    use RefreshDatabase;

    private function buatKomisariat(string $nama, int $nomor = 1): Komisariat
    {
        return Komisariat::create([
            'nomor' => $nomor,
            'nama' => $nama,
            'kampus' => 'Kampus '.$nama,
            'aktif' => true,
        ]);
    }

    private function buatUser(string $role, array $extra = []): User
    {
        $idx = User::count() + 1;

        return User::create(array_merge([
            'username' => $role.'_rev_'.$idx,
            'nama' => 'Pengguna '.$role.' '.$idx,
            'email' => $role.'_rev_'.$idx.'@example.test',
            'password' => Hash::make('SandiRahasia123!'),
            'role' => $role,
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    private function buatKader(Komisariat $kom, array $extra = []): Kader
    {
        $idx = Kader::count() + 1;

        return Kader::create(array_merge([
            'nama' => 'Kader Uji '.$idx,
            'nim' => '2409'.str_pad((string) $idx, 4, '0', STR_PAD_LEFT),
            'nik' => null,
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Utara',
            'kampus' => 'Kampus '.$kom->nama,
            'fakultas' => 'Fakultas Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ], $extra));
    }

    public function test_ekspor_word_tanggal_penetapan_memiliki_lebar_kolom_tetap_dan_nowrap(): void
    {
        /** @var WorkspaceRuangTulisService $rt */
        $rt = app(WorkspaceRuangTulisService::class);

        $html = <<<'HTML'
<table class="l-close">
  <tr>
    <td></td>
    <td>
      <table class="l-penetapan">
        <tr><td class="l-pd-pre">Kab. Bekasi,</td><td class="l-pd-hij">12 Rajab</td><td class="l-pd-yr">1448 H</td></tr>
        <tr><td></td><td class="l-pd-mas">21 Desember</td><td class="l-pd-yr">2026 M</td></tr>
      </table>
      <div class="l-sorg">BADAN PENGELOLA LATIHAN</div>
    </td>
  </tr>
</table>
HTML;

        $docxBytes = $rt->bangunDocxBytes('berita_acara', [
            'body_html' => $html,
            'layout' => [
                'paper' => 'legal',
                'orientation' => 'portrait',
                'margin_top' => 1.5,
                'margin_right' => 2.0,
                'margin_bottom' => 2.0,
                'margin_left' => 2.5,
            ],
        ], ['tampilkan_kop' => false]);

        $tmp = tempnam(sys_get_temp_dir(), 'docx_test_');
        file_put_contents($tmp, $docxBytes);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertStringContainsString('Kab. Bekasi,', $xml);
        $this->assertStringContainsString('21 Desember', $xml);
        $this->assertStringContainsString('<w:noWrap/>', $xml);
        $this->assertStringNotContainsString('<w:tblW w:w="0" w:type="auto"/>', $xml);
    }

    public function test_data_kader_ekspor_pdf_dengan_pilihan_komisariat_dan_meta_csrf(): void
    {
        $kom1 = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $kom2 = $this->buatKomisariat('KOMISARIAT STEBI GLOBAL MULIA', 2);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);

        $this->buatKader($kom1, ['nama' => 'Aulia Rahma', 'nik' => '3216011001040001']);
        $this->buatKader($kom2, ['nama' => 'Budi Santoso', 'nik' => '3216011001040002']);

        $this->actingAs($pa)->get('/kader')
            ->assertOk()
            ->assertSee('<meta name="csrf-token"', false)
            ->assertSee('Ekspor PDF')
            ->assertDontSee('Ekspor CSV');

        // Admin PA mengekspor PDF khusus Komisariat 1
        $resPa = $this->actingAs($pa)->post('/kader/ekspor-pdf', [
            'komisariat_ids' => [$kom1->id],
        ])->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $resPa->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $resPa->getContent());
        $this->assertStringNotContainsString('<!DOCTYPE html>', (string) $resPa->getContent());

        // Komisariat 1 membuka /kader -> validasi JS hanya memeriksa checkbox (bukan input hidden) sehingga ekspor Excel & PDF tidak terblokir
        $this->actingAs($uKom1)->get('/kader')
            ->assertOk()
            ->assertSee("input[type=\\'checkbox\\'][name=\\'komisariat_ids[]\\']", false)
            ->assertDontSee("querySelectorAll('input[name=\\'komisariat_ids[]\\']')", false);

        // Komisariat 1 mengekspor Excel & PDF (otomatis terkunci ke komisariatnya sendiri)
        $resKomXlsx = $this->actingAs($uKom1)->post('/kader/ekspor', [
            'komisariat_ids' => [$kom1->id],
        ])->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $resKomXlsx->headers->get('content-type'));

        $resKom = $this->actingAs($uKom1)->post('/kader/ekspor-pdf', [
            'komisariat_ids' => [$kom2->id],
        ])->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $resKom->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $resKom->getContent());
    }

    public function test_admin_surat_kop_garis_pembatas_dan_pdf_delegasi_spasi_rapi(): void
    {
        $kom = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);

        $this->actingAs($pa)->get('/workspace/admin?tab=kop_surat')
            ->assertOk()
            ->assertSee('Garis pembatas kop')
            ->assertSee('Panjang garis')
            ->assertSee('Mulai dari kiri')
            ->assertSee('Reset Garis');

        // Render Blade PDF workspace untuk pengajuan_delegasi
        $html = view('pdf.workspace-dokumen', [
            'jenis' => 'pengajuan_delegasi',
            'judul' => 'Permohonan Pengajuan Delegasi Peserta LK I',
            'konten' => [
                'body_html' => '<table class="l-meta-salam"><tr><td class="l-mk">Nomor</td><td class="l-mc">:</td><td class="l-mv">001/A/SEK/01/1448</td><td class="l-mto">Kepada Yth.<br>Ketua Umum<br>di Tempat</td></tr></table><p class="l-salam">Assalamu\'alaikum Wr. Wb.</p>',
                'layout' => ['paper' => 'legal', 'orientation' => 'portrait'],
            ],
            'hf' => app(\App\Services\WorkspaceService::class)->headerFooter('komisariat', $kom->id),
            'logoKiriDataUri' => null,
            'logoKananDataUri' => null,
            'stempelDataUri' => null,
            'bismillahDataUri' => null,
            'ttdDataUris' => [],
        ])->render();

        $this->assertStringContainsString('margin-bottom: 5.5em', $html);
        $this->assertStringContainsString('.ws-rich .l-mk { width: 1.55cm;', $html);
        $this->assertStringContainsString('.ws-rich .l-mc { width: 0.35cm;', $html);
        $this->assertStringNotContainsString('table-layout: fixed', substr($html, strpos($html, '.ws-rich .l-meta-salam'), 120));
    }

    public function test_alur_balasan_delegasi_dua_arah_lewat_workspace_dan_anti_idor(): void
    {
        Storage::fake('private_docs');

        $komA = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $komB = $this->buatKomisariat('KOMISARIAT STEBI GLOBAL MULIA', 2);
        $komC = $this->buatKomisariat('KOMISARIAT PELITA BANGSA', 3);

        $uKomA = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komA->id]);
        $uKomB = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komB->id]);
        $uKomC = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komC->id]);

        $kaderA = $this->buatKader($komA, ['nama' => 'Kader At-Taqwa']);
        $kaderB1 = $this->buatKader($komB, ['nama' => 'Delegasi Stebi Satu']);
        $kaderB2 = $this->buatKader($komB, ['nama' => 'Delegasi Stebi Dua']);

        $pengajuanA = PengajuanLk1::create([
            'komisariat_id' => $komA->id,
            'status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI,
            'diajukan_oleh' => $uKomA->id,
        ]);

        Storage::disk('private_docs')->put('delegasi_a.pdf', '%PDF-1.4 dummy');
        $berkasDelA = Berkas::create([
            'kategori' => 'dokumen',
            'nama_asli' => 'Pengajuan_Delegasi_AtTaqwa.pdf',
            'path' => 'delegasi_a.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 14,
            'sha256' => hash('sha256', '%PDF-1.4 dummy'),
            'diunggah_oleh' => $uKomA->id,
        ]);

        DokumenTahap::create([
            'pengajuan_id' => $pengajuanA->id,
            'tahap' => 2,
            'jenis' => 'pengajuan_delegasi',
            'berkas_id' => $berkasDelA->id,
            'diunggah_oleh' => $uKomA->id,
        ]);

        // Komisariat B melihat surat pengajuan delegasi A & tombol Balas di Workspace
        $this->actingAs($uKomB)->get('/pengajuan-lk1?tab=delegasi')
            ->assertOk()
            ->assertSee('KOMISARIAT (P) AT-TAQWA')
            ->assertSee('Balas di Workspace')
            ->assertSee('Delegasi Stebi Satu');

        // Anti-IDOR: Komisariat B tidak boleh memilih kader milik Komisariat A
        $this->actingAs($uKomB)->post("/pengajuan-lk1/delegasi/{$pengajuanA->id}/balas", [
            'kader_ids' => [$kaderA->id],
        ])->assertRedirect();
        $this->assertSame(0, BalasanDelegasiLk1::count());

        // Komisariat B memilih 2 kadernya -> diarahkan ke Workspace editor dengan data kader terhidrasi
        $resMulai = $this->actingAs($uKomB)->post("/pengajuan-lk1/delegasi/{$pengajuanA->id}/balas", [
            'kader_ids' => [$kaderB1->id, $kaderB2->id],
            'catatan' => 'Siap mengikuti LK I sesuai jadwal.',
        ])->assertRedirect();

        $balasan = BalasanDelegasiLk1::firstOrFail();
        $this->assertSame($pengajuanA->id, $balasan->pengajuan_id);
        $this->assertSame($komB->id, $balasan->komisariat_pengirim_id);

        $wsUrl = (string) $resMulai->headers->get('Location');
        $this->assertStringContainsString('/workspace/editor/pemberitahuan', $wsUrl);
        $this->assertStringContainsString('sumber=balasan_delegasi', $wsUrl);

        // Buka editor Workspace untuk balasan delegasi -> nama kader B otomatis terhidrasi
        $this->actingAs($uKomB)->get($wsUrl)
            ->assertOk()
            ->assertSee('Delegasi Stebi Satu')
            ->assertSee('Delegasi Stebi Dua')
            ->assertSee('Simpan & Kirim Balasan Delegasi');

        // Komisariat B menyimpan & melampirkan PDF balasan dari Workspace
        $this->actingAs($uKomB)->postJson('/workspace/editor/pemberitahuan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_BALASAN_DELEGASI,
            'sumber_id' => $balasan->id,
            'judul' => 'Surat Balasan Delegasi Peserta LK I',
            'konten_json' => json_encode([
                'nomor' => '012/A/SEK/01/1448',
                'perihal' => 'Balasan Delegasi Peserta LK I',
                'kepada' => 'Ketua Umum HMI KOMISARIAT (P) AT-TAQWA',
                'body_html' => '<p>Mengirimkan delegasi: Delegasi Stebi Satu dan Delegasi Stebi Dua.</p>',
                'body_text' => 'Mengirimkan delegasi: Delegasi Stebi Satu dan Delegasi Stebi Dua.',
            ]),
            'lampirkan' => true,
        ])->assertOk()->assertJson(['ok' => true]);

        $balasan->refresh();
        $this->assertNotNull($balasan->berkas_id);
        $this->assertNotNull($balasan->dikirim_at);

        // Notifikasi terkirim ke Komisariat A
        $this->assertTrue(
            Notifikasi::where('user_id', $uKomA->id)
                ->where('tautan', '/pengajuan-lk1?tab=delegasi')
                ->exists()
        );

        // Komisariat A melihat balasan masuk di tab Pengajuan Delegasi & bisa pratinjau PDF
        $this->actingAs($uKomA)->get('/pengajuan-lk1?tab=delegasi')
            ->assertOk()
            ->assertSee('Balasan Delegasi Masuk untuk LK I Anda')
            ->assertSee('KOMISARIAT STEBI GLOBAL MULIA')
            ->assertSee('Delegasi Stebi Satu')
            ->assertSee('Pratinjau Balasan');

        $this->actingAs($uKomA)->get("/berkas/dokumen/{$balasan->berkas_id}")
            ->assertOk();

        // Anti-IDOR: Komisariat C tidak boleh mengakses PDF balasan antara Kom B & Kom A
        $this->actingAs($uKomC)->get("/berkas/dokumen/{$balasan->berkas_id}")
            ->assertForbidden();
    }

    public function test_tahap_rakor1_merender_alpine_tanpa_directive_js_mentah_dan_bisa_dilaporkan(): void
    {
        $kom = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI,
            'diajukan_oleh' => $uKom->id,
        ]);

        // Pastikan HTML tidak mengandung literal '@js(' yang dulu mematahkan Alpine x-data di tombol Terlaksana/Tidak terlaksana
        $this->actingAs($uKom)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('Laporkan pelaksanaan Rakor 1')
            ->assertSee('Terlaksana')
            ->assertSee('Tidak terlaksana')
            ->assertSee('data-hasil="terlaksana"', false)
            ->assertSee('Kirim Berita Acara Rakor 1')
            ->assertDontSee('@js(');

        // Submit Tidak terlaksana bekerja normal
        $this->actingAs($uKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/1/lapor", [
            'hasil' => 'tidak_terlaksana',
            'alasan_tidak_terlaksana' => 'Ruangan sekretariat digunakan rapat mendadak.',
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame(PengajuanLk1::STATUS_REVISI_RAKOR1, $pengajuan->status);
    }

    public function test_kader_dan_admin_pa_dapat_mengedit_nik_serta_form_publik_wajib_nik_16_digit(): void
    {
        $kom = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kader = $this->buatKader($kom, ['nama' => 'Aulia Rahma', 'nik' => null]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id, 'komisariat_id' => $kom->id]);

        // Halaman publik memuat kolom NIK 16 digit
        $this->get('/')
            ->assertOk()
            ->assertSee('NIK (16 digit sesuai KTP)')
            ->assertSee('minlength="16"', false);

        // Kader membuka /profil -> ada kolom edit NIK
        $this->actingAs($uKader)->get('/profil')
            ->assertOk()
            ->assertSee('Perbarui NIK & Informasi Kontak', false)
            ->assertSee('name="nik"', false);

        // Validasi: NIK bukan 16 digit ditolak
        $this->actingAs($uKader)->put('/profil/kontak', [
            'nik' => '12345',
            'alamat' => 'Cikarang Selatan',
        ])->assertSessionHasErrors('nik');

        // Kader menyimpan NIK 16 digit -> tersimpan di tabel kader
        $this->actingAs($uKader)->put('/profil/kontak', [
            'nik' => '3216015505040001',
            'hp' => '081234567890',
            'email' => 'kader.nik@contoh.id',
            'alamat' => 'Cikarang Selatan',
        ])->assertRedirect('/profil');

        $kader->refresh();
        $this->assertSame('3216015505040001', $kader->nik);

        // Admin PA melihat tombol Ubah NIK di Detail Kader & dapat memperbarui NIK
        $this->actingAs($pa)->get("/kader/{$kader->id}")
            ->assertOk()
            ->assertSee('3216015505040001')
            ->assertSee('Ubah NIK')
            ->assertSee('id="kader-input-nik"', false);

        $this->actingAs($pa)->put("/kader/{$kader->id}", [
            'nama' => $kader->nama,
            'nik' => '3216015505040009',
            'nim' => $kader->nim,
            'jenis_kelamin' => $kader->jenis_kelamin,
            'alamat' => $kader->alamat,
            'hp' => '081234567890',
            'email' => 'kader.nik@contoh.id',
            'angkatan' => 2023,
            'kampus' => $kader->kampus,
            'fakultas' => $kader->fakultas,
            'jurusan' => $kader->jurusan,
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ])->assertRedirect("/kader/{$kader->id}");

        $kader->refresh();
        $this->assertSame('3216015505040009', $kader->nik);
    }

    public function test_tahap4_draf_peserta_dan_multi_mentor_tersimpan_otomatis_dan_anti_idor(): void
    {
        $kom1 = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $kom2 = $this->buatKomisariat('KOMISARIAT STEBI GLOBAL MULIA', 2);
        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);
        $uKom2 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom2->id]);

        $m1 = $this->buatKader($kom1, ['nama' => 'Mentor Pertama']);
        $m2 = $this->buatKader($kom1, ['nama' => 'Mentor Kedua']);
        $m3 = $this->buatKader($kom2, ['nama' => 'Mentor Ketiga']);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom1->id,
            'status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2,
            'diajukan_oleh' => $uKom1->id,
        ]);

        // Anti-IDOR: Komisariat lain tidak boleh mengubah draf Tahap 4
        $this->actingAs($uKom2)->postJson("/pengajuan-lk1/{$pengajuan->id}/pendukung-rakor2/draf", [
            'fiksasi_peserta' => 25,
            'mentor_ids' => [$m1->id],
        ])->assertForbidden();

        // Komisariat 1 menyimpan draf jumlah peserta + 3 mentor (lebih dari 1 mentor)
        $this->actingAs($uKom1)->postJson("/pengajuan-lk1/{$pengajuan->id}/pendukung-rakor2/draf", [
            'fiksasi_peserta' => 42,
            'mentor_ids' => [$m1->id, $m2->id, $m3->id],
        ])->assertOk()->assertJson([
            'ok' => true,
            'fiksasi_peserta' => 42,
            'mentor_ids' => [$m1->id, $m2->id, $m3->id],
        ]);

        // Simulasi kembali dari Workspace ke /pengajuan-lk1 -> isian tetap ada (tidak ter-undo)
        $res = $this->actingAs($uKom1)->get('/pengajuan-lk1')->assertOk();
        $res->assertSee('"fiksasi":"42"', false)
            ->assertSee('"mentorTerpilih":['.$m1->id.','.$m2->id.','.$m3->id.']', false)
            ->assertSee('Mentor Pertama')
            ->assertSee('Mentor Kedua')
            ->assertSee('Mentor Ketiga')
            ->assertDontSee('@js(');
    }

    public function test_halaman_tugas_admin_pa_tidak_error_undefined_ada_sk_di_semua_status_lk1(): void
    {
        $kom1 = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $kom2 = $this->buatKomisariat('KOMISARIAT STEBI GLOBAL MULIA', 2);
        $kom3 = $this->buatKomisariat('KOMISARIAT PELITA BANGSA', 3);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);

        PengajuanLk1::create([
            'komisariat_id' => $kom1->id,
            'status' => PengajuanLk1::STATUS_TINJAU_RAKOR1,
            'diajukan_oleh' => $uKom1->id,
            'data' => ['rakor1' => ['tanggal' => '2026-12-25', 'waktu' => '19:00 WIB', 'tempat' => 'Cikpos']],
        ]);
        PengajuanLk1::create([
            'komisariat_id' => $kom2->id,
            'status' => PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR2,
            'diajukan_oleh' => $uKom1->id,
            'data' => [
                'fiksasi_peserta' => 35,
                'mentor_list' => [
                    ['id' => 1, 'nama' => 'Mentor Satu'],
                    ['id' => 2, 'nama' => 'Mentor Dua'],
                ],
            ],
        ]);
        PengajuanLk1::create([
            'komisariat_id' => $kom3->id,
            'status' => PengajuanLk1::STATUS_TINJAU_LAPORAN,
            'diajukan_oleh' => $uKom1->id,
        ]);

        $this->actingAs($pa)->get('/tugas')
            ->assertOk()
            ->assertSee('KOMISARIAT (P) AT-TAQWA')
            ->assertSee('Fiksasi jumlah peserta:')
            ->assertSee('Mentor Satu, Mentor Dua')
            ->assertSee('SK Kelulusan MoT:');
    }

    public function test_form_pendaftaran_publik_semester_terkunci_dari_scroll(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="daftar-lk1-semester"[^>]*type="text"/', (string) $html);
        $this->assertStringContainsString('onwheel="event.preventDefault(); this.blur();"', (string) $html);
        $this->assertStringContainsString("event.key==='ArrowUp'||event.key==='ArrowDown'", (string) $html);
    }

    public function test_rakor2_dialog_konfirmasi_memakai_aksi_dan_sinkron_agenda_serta_smoke_semua_menu(): void
    {
        Storage::fake('private_docs');

        $kom = $this->buatKomisariat('KOMISARIAT (P) AT-TAQWA', 1);
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $kader = $this->buatKader($kom, ['nama' => 'Kader Smoke', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uInst = $this->buatUser(User::ROLE_INSTRUKTUR, ['kader_id' => $kader->id]);
        $kaderBiasa = $this->buatKader($kom, ['nama' => 'Kader Biasa']);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderBiasa->id]);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_RAKOR2_DISETUJUI,
            'tanggal_mulai' => '2027-01-16',
            'tanggal_selesai' => '2027-01-23',
            'tempat' => 'Cikpos',
            'diajukan_oleh' => $uKom->id,
        ]);

        Storage::disk('private_docs')->put('ba_rk2.pdf', '%PDF-1.4 dummy');
        $berkasRk2 = Berkas::create([
            'kategori' => 'dokumen',
            'nama_asli' => 'Berita_Acara_Rakor2.pdf',
            'path' => 'ba_rk2.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 14,
            'sha256' => hash('sha256', '%PDF-1.4 dummy'),
            'diunggah_oleh' => $uKom->id,
        ]);
        DokumenTahap::create([
            'pengajuan_id' => $pengajuan->id,
            'tahap' => 5,
            'jenis' => 'hasil_rakor2',
            'berkas_id' => $berkasRk2->id,
            'diunggah_oleh' => $uKom->id,
        ]);

        // Halaman Rakor 2 memakai window.tampilKonfirmasi dengan key 'aksi' (bukan 'onConfirm')
        $this->actingAs($uKom)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('Laporkan pelaksanaan Rakor 2')
            ->assertSee('window.tampilKonfirmasi')
            ->assertSee('aksi: kirimAsli', false)
            ->assertDontSee('onConfirm: () => form.submit()', false);

        // Submit Berita Acara Rakor 2 + perubahan jadwal LK I (persis skenario screenshot)
        $this->actingAs($uKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/2/lapor", [
            'hasil' => 'terlaksana',
            'ubah_agenda' => '1',
            'tanggal_mulai' => '2027-01-21',
            'tanggal_selesai' => '2027-01-23',
            'tempat' => 'Cikpos',
        ])->assertRedirect('/pengajuan-lk1');

        $pengajuan->refresh();
        $this->assertSame(PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2, $pengajuan->status);
        $this->assertSame('2027-01-21', $pengajuan->tanggal_mulai?->format('Y-m-d'));
        $this->assertSame('2027-01-23', $pengajuan->tanggal_selesai?->format('Y-m-d'));

        // Smoke test seluruh menu utama lintas semua peran: wajib 200 OK (nol error 500)
        $matriks = [
            [$sa, ['/beranda', '/akun', '/master', '/workspace', '/workspace/admin', '/arsip', '/log', '/backup']],
            [$pa, ['/beranda', '/tugas', '/kader', '/agenda', '/agenda?tampilan=kalender', '/surat-mandat', '/workspace', '/workspace/admin', '/arsip', '/profil-struktur']],
            [$bpl, ['/beranda', '/tugas', '/instruktur', '/agenda', '/agenda?tampilan=kalender', '/surat-masuk', '/surat-mandat', '/workspace', '/workspace/admin', '/arsip', '/profil-struktur']],
            [$uKom, ['/beranda', '/pengajuan-lk1', '/pengajuan-lk1?tab=delegasi', '/pendaftar-lk1', '/kader', '/agenda', '/agenda?tampilan=kalender', '/workspace', '/workspace/admin']],
            [$uInst, ['/beranda', '/agenda', '/agenda?tampilan=kalender', '/jadwal-memandu', '/absensi-nilai', '/profil']],
            [$uKader, ['/beranda', '/profil', '/sertifikat', '/agenda', '/agenda?tampilan=kalender', '/surat-mandat', '/follow-up']],
        ];
        foreach ($matriks as [$aktor, $urls]) {
            foreach ($urls as $url) {
                $res = $this->actingAs($aktor)->get($url);
                $this->assertSame(200, $res->getStatusCode(), "Smoke test gagal pada {$aktor->role} GET {$url}");
            }
        }
        // Instruktur yang belum memiliki SK MoT memang ditolak (403) pada /peserta-lk1
        $this->actingAs($uInst)->get('/peserta-lk1')->assertForbidden();
    }
}
