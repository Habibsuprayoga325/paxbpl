<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\Berkas;
use App\Models\JenisPelatihan;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\PenilaianLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\Sertifikat;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;
use ZipArchive;

/**
 * Audit & Pengujian Otomatis Menyeluruh Seluruh Alur, RBAC, Keamanan, dan Edge-Case
 * Dashboard PA x BPL (Tahap 1–5) pada PostgreSQL 16.
 */
class AuditMenyeluruhSemuaAlurTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('private_docs');
    }

    private function pdf(string $nama = 'dok.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF"
        );
    }

    private function jpg(string $nama = 'foto.jpg'): UploadedFile
    {
        // Minimal valid JPEG SOI + EOI header
        return UploadedFile::fake()->createWithContent(
            $nama,
            "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9"
        );
    }

    private function docxTemplate(string $nama = 'template.docx'): UploadedFile
    {
        $phpWord = new PhpWord;
        $sec = $phpWord->addSection();
        $sec->addText('TEMPLATE RESMI BPL');
        $sec->addText('Nomor: ${NOMOR_SK}');
        $sec->addText('Komisariat: ${KOMISARIAT}');
        $sec->addText('Tim: ${DAFTAR_TIM}');

        $tmp = tempnam(sys_get_temp_dir(), 'tpl_test_').'.docx';
        $phpWord->save($tmp, 'Word2007');
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return UploadedFile::fake()->createWithContent($nama, $bytes);
    }

    private function zipNonDocx(string $nama = 'palsu.docx'): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'zip_non_docx_').'.zip';
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('hello.txt', 'Ini file ZIP biasa, bukan dokumen Word.');
        $zip->close();
        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return UploadedFile::fake()->createWithContent($nama, $bytes);
    }

    private function buatUser(string $role, array $extra = []): User
    {
        return User::create(array_merge([
            'username' => $role.'.'.str_replace('.', '', uniqid('', true)),
            'nama' => 'Pengguna '.$role,
            'role' => $role,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    private function buatKader(Komisariat $kom, array $extra = []): Kader
    {
        static $seq = 1000;
        $seq++;

        return Kader::create(array_merge([
            'nama' => 'Kader Uji '.$seq,
            'nim' => '250'.$seq,
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Utara, Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ], $extra));
    }

    // =========================================================================
    // 1. MATRIX RBAC & KEAMANAN RUTE UTAMA + NOTIFIKASI OPEN-REDIRECT + IDOR
    // =========================================================================

    public function test_matriks_rbac_semua_peran_dan_proteksi_notifikasi(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $kader = $this->buatKader($kom, ['is_instruktur' => true, 'instruktur_aktif' => true]);

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // Super Admin: boleh halaman SA, dilarang halaman operasional (/kop-surat sekarang redirect ke tab Workspace Kop Surat)
        foreach (['/beranda', '/akun', '/master', '/workspace', '/workspace?tampilan=kop_surat', '/log', '/backup', '/arsip', '/notifikasi'] as $url) {
            $this->actingAs($sa)->get($url)->assertOk();
        }
        $this->actingAs($sa)->get('/kop-surat')->assertRedirect('/workspace?tampilan=kop_surat');
        foreach (['/kader', '/instruktur', '/agenda', '/tugas', '/pengajuan-lk1', '/surat-masuk', '/absensi-nilai', '/profil', '/sertifikat', '/follow-up', '/surat-mandat'] as $url) {
            $this->actingAs($sa)->get($url)->assertForbidden();
        }

        // Admin PA: boleh halaman PA (termasuk Workspace & Pengaturan Admin Workspace), dilarang halaman SA/BPL (termasuk Surat Masuk)/Komisariat/Kader
        foreach (['/beranda', '/tugas', '/workspace', '/workspace?tampilan=pedoman', '/kader', "/sertifikat/tambah?kader_id={$kader->id}", '/surat-mandat', '/arsip', '/agenda', '/profil-struktur', '/absensi-nilai'] as $url) {
            $this->actingAs($pa)->get($url)->assertOk();
        }
        // Akses /sertifikat/tambah tanpa kader_id diarahkan ke Data Kader (hanya via Detail Kader)
        $this->actingAs($pa)->get('/sertifikat/tambah')->assertRedirect('/kader');
        foreach (['/akun', '/master', '/kop-surat', '/log', '/backup', '/instruktur', '/surat-masuk', '/pengajuan-lk1', '/pendaftar-lk1', '/profil', '/follow-up'] as $url) {
            $this->actingAs($pa)->get($url)->assertForbidden();
        }

        // Admin BPL: boleh halaman BPL (termasuk Surat Masuk, Workspace & Pengaturan Admin Workspace)
        foreach (['/beranda', '/tugas', '/workspace', '/workspace?tampilan=jenis', '/instruktur', '/kader', '/surat-mandat', '/surat-masuk', '/agenda', '/arsip', '/profil-struktur', '/absensi-nilai'] as $url) {
            $this->actingAs($bpl)->get($url)->assertOk();
        }
        $this->actingAs($bpl)->get('/jadwal-pelatihan')->assertNotFound();
        $this->actingAs($bpl)->get('/template-sk')->assertNotFound();
        foreach (['/akun', '/master', '/kop-surat', '/log', '/backup', '/sertifikat/tambah', '/pengajuan-lk1', '/pendaftar-lk1', '/profil', '/follow-up'] as $url) {
            $this->actingAs($bpl)->get($url)->assertForbidden();
        }

        // Komisariat: boleh halaman Komisariat + Dashboard Workspace + Admin Surat khusus unit Komisariat (dilarang tab global Admin Surat & menu peran lain)
        foreach (['/beranda', '/workspace', '/workspace/admin?tab=kop_surat', '/workspace/admin?tab=pejabat', '/workspace/admin?tab=penomoran', '/agenda', '/pengajuan-lk1', '/pendaftar-lk1', '/kader', '/absensi-nilai', '/notifikasi'] as $url) {
            $this->actingAs($uKom)->get($url)->assertOk();
        }
        foreach (['/akun', '/tugas', '/arsip', '/instruktur', '/surat-mandat', '/profil', '/workspace/admin?tab=pedoman', '/workspace/admin?tab=jenis', '/workspace/admin?tab=pengguna', '/workspace/admin?tab=keamanan'] as $url) {
            $this->actingAs($uKom)->get($url)->assertForbidden();
        }

        // Kader: boleh halaman Kader saja (Workspace & Admin Surat diblokir untuk peran kader)
        foreach (['/beranda', '/agenda', '/profil', '/sertifikat', '/follow-up', '/surat-mandat', '/notifikasi'] as $url) {
            $this->actingAs($uKader)->get($url)->assertOk();
        }
        foreach (['/kader', '/tugas', '/arsip', '/instruktur', '/pengajuan-lk1', '/absensi-nilai', '/riwayat-pengelolaan', '/jadwal-memandu', '/workspace', '/workspace/admin', '/workspace?tampilan=pedoman'] as $url) {
            $this->actingAs($uKader)->get($url)->assertForbidden();
        }

        // Instruktur (mode peran_aktif = instruktur)
        foreach (['/beranda', '/agenda', '/absensi-nilai', '/jadwal-memandu', '/kader', '/riwayat-pengelolaan', '/profil', '/sertifikat', '/follow-up', '/surat-mandat'] as $url) {
            $this->actingAs($uKader)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get($url)->assertOk();
        }
        // Tidak sedang MoT aktif -> /peserta-lk1 wajib 403
        $this->actingAs($uKader)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get('/peserta-lk1')->assertForbidden();

        // Uji Notifikasi: proteksi open-redirect & IDOR
        $notifJahat = Notifikasi::create(['user_id' => $uKader->id, 'pesan' => 'Tes redirect', 'tautan' => '//evil.example/phish']);
        $this->actingAs($uKader)->post("/notifikasi/{$notifJahat->id}/baca")->assertRedirect('/notifikasi');
        $this->assertNotNull($notifJahat->fresh()->dibaca_at);
        // IDOR: user lain tidak boleh menandai notifikasi milik kader
        $this->actingAs($pa)->post("/notifikasi/{$notifJahat->id}/baca")->assertForbidden();
    }

    // =========================================================================
    // 2. TAHAP 1: AKUN, MASTER DATA, LOG EXCEL + FORMULA INJECTION, PROFIL KADER
    // =========================================================================

    public function test_tahap1_akun_master_log_excel_dan_profil_kader_serta_edit_hapus(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT AWAL', 'kampus' => 'UPB', 'aktif' => true]);
        $jp = JenisPelatihan::create(['kode' => 'LK I', 'nama' => 'Latihan Kader I', 'urutan' => 1, 'aktif' => true]);
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN, ['username' => 'sa.utama']);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA, ['username' => 'pa.utama']);
        $kader = $this->buatKader($kom, ['nama' => '=CMD() Bahaya']);
        $uKader = $this->buatUser(User::ROLE_KADER, ['username' => 'kader.uji', 'kader_id' => $kader->id]);

        // Super Admin: cegah nonaktifkan diri sendiri & cegah ubah role SA terakhir
        $this->actingAs($sa)->post("/akun/{$sa->id}/toggle-aktif")->assertSessionHas('galat');
        $this->actingAs($sa)->put("/akun/{$sa->id}", ['nama' => 'SA', 'role' => User::ROLE_ADMIN_PA])->assertSessionHas('galat');

        // Buat akun admin baru, ubah role -> session_version naik, reset sandi, nonaktifkan
        $this->actingAs($sa)->post('/akun', [
            'nama' => 'Admin Baru',
            'username' => 'admin.baru2',
            'email' => 'admin2@contoh.id',
            'role' => User::ROLE_ADMIN_PA,
        ])->assertRedirect('/akun')->assertSessionHas('sandi_sementara');

        $baru = User::where('username', 'admin.baru2')->firstOrFail();
        $svAwal = (int) $baru->session_version;
        $this->actingAs($sa)->put("/akun/{$baru->id}", ['nama' => 'Admin Baru Edit', 'role' => User::ROLE_ADMIN_BPL])->assertRedirect('/akun');
        $this->assertGreaterThan($svAwal, (int) $baru->fresh()->session_version);

        $this->actingAs($sa)->post("/akun/{$baru->id}/reset-sandi", ['password_manual' => 'ResetBaru99'])->assertRedirect('/akun');
        $this->assertTrue($baru->fresh()->wajib_ganti_sandi);

        $this->actingAs($sa)->post("/akun/{$baru->id}/toggle-aktif")->assertRedirect('/akun');
        $this->assertFalse($baru->fresh()->aktif);

        // Master data: update komisariat, toggle komisariat, update pelatihan, tambah & hapus materi
        $this->actingAs($sa)->put("/master/komisariat/{$kom->id}", ['nama' => 'KOMISARIAT BARU', 'kampus' => 'UPB Baru'])->assertRedirect('/master?tab=komisariat');
        $this->actingAs($sa)->put("/master/pelatihan/{$jp->id}", ['nama' => 'Basic Training LK I', 'keterangan' => 'Jenjang dasar'])->assertRedirect('/master?tab=pelatihan');
        $this->actingAs($sa)->post('/master/materi', ['kategori' => Materi::KATEGORI_UPGRADING, 'nama' => 'Ideopolitorstratak'])->assertRedirect('/master?tab=materi');
        $materi = Materi::where('nama', 'Ideopolitorstratak')->firstOrFail();
        $this->actingAs($sa)->delete("/master/materi/{$materi->id}")->assertRedirect('/master?tab=materi');
        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);

        // Log ekspor Excel -> verifikasi file .xlsx valid & formula injection di-escape
        $logRes = $this->actingAs($sa)->get('/log/ekspor');
        $logRes->assertOk();
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'log_').'.xlsx';
        file_put_contents($tmpXlsx, $logRes->streamedContent());
        $sheet = IOFactory::load($tmpXlsx)->getActiveSheet();
        $this->assertEquals('Waktu', $sheet->getCell('A1')->getValue());
        @unlink($tmpXlsx);

        // Ekspor kader Excel & template Excel valid + cek formula injection "=CMD() Bahaya" -> "'=CMD() Bahaya"
        $tplRes = $this->actingAs($pa)->get('/kader/template');
        $tplRes->assertOk();
        $tmpTpl = tempnam(sys_get_temp_dir(), 'tpl_kdr_').'.xlsx';
        file_put_contents($tmpTpl, $tplRes->streamedContent());
        $wbTpl = IOFactory::load($tmpTpl);
        $this->assertSame(['Data Kader', 'Daftar Komisariat', 'Petunjuk'], $wbTpl->getSheetNames());
        @unlink($tmpTpl);

        $eksporKdr = $this->actingAs($pa)->post('/kader/ekspor', ['komisariat_ids' => [$kom->id]]);
        $eksporKdr->assertOk();
        $tmpKdr = tempnam(sys_get_temp_dir(), 'exp_kdr_').'.xlsx';
        file_put_contents($tmpKdr, $eksporKdr->streamedContent());
        $wsKdr = IOFactory::load($tmpKdr)->getActiveSheet();
        $this->assertEquals("'=CMD() Bahaya", $wsKdr->getCell('B2')->getValue());
        @unlink($tmpKdr);

        // Profil pribadi Kader: ubah kontak & ganti foto (terima JPG asli, tolak teks palsu)
        $this->actingAs($uKader)->put('/profil/kontak', [
            'hp' => '081299998888',
            'email' => 'kader.baru@contoh.id',
            'alamat' => 'Tambun Selatan, Bekasi',
        ])->assertRedirect('/profil');
        $this->assertEquals('Tambun Selatan, Bekasi', $kader->fresh()->alamat);

        $this->actingAs($uKader)->post('/profil/foto', [
            'foto' => UploadedFile::fake()->createWithContent('jahat.jpg', '<?php echo 1; ?>'),
        ])->assertSessionHasErrors('foto');

        $this->actingAs($uKader)->post('/profil/foto', [
            'foto' => $this->jpg('profil.jpg'),
        ])->assertRedirect('/profil');
        $this->assertNotNull($kader->fresh()->foto_berkas_id);
        $this->actingAs($uKader)->get("/berkas/foto/{$kader->id}")->assertOk();

        // Admin PA ubah & hapus kader -> akun & file foto ikut terhapus
        $fotoPath = $kader->fresh()->foto->path;
        $this->actingAs($pa)->put("/kader/{$kader->id}", [
            'nama' => 'Kader Aman',
            'nim' => $kader->nim,
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '081200001111',
            'email' => 'kader.aman@contoh.id',
            'angkatan' => 2023,
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
        ])->assertRedirect("/kader/{$kader->id}");

        $this->actingAs($pa)->delete("/kader/{$kader->id}")->assertRedirect('/kader');
        $this->assertDatabaseMissing('kader', ['id' => $kader->id]);
        $this->assertDatabaseMissing('users', ['id' => $uKader->id]);
        Storage::disk('private_docs')->assertMissing($fotoPath);

        // Uji ganti sandi sukarela (wajib_ganti_sandi = false)
        $this->actingAs($pa)->post('/ganti-sandi', [
            'password_lama' => 'SalahBanget1',
            'password_baru' => 'SandiBaru88',
            'password_baru_confirmation' => 'SandiBaru88',
        ])->assertSessionHasErrors('password_lama');

        $this->actingAs($pa)->post('/ganti-sandi', [
            'password_lama' => 'Rahasia123',
            'password_baru' => 'SandiBaru88',
            'password_baru_confirmation' => 'SandiBaru88',
        ])->assertRedirect('/beranda');
    }

    // =========================================================================
    // 3. TAHAP 2: CABANG REVISI, TOLAK, RAKOR TIDAK TERLAKSANA, IDOR, TEMPLATE DOCX
    // =========================================================================

    public function test_tahap2_cabang_revisi_tolak_rakor_gagal_dan_otorisasi_mot_anggota_vs_koordinator(): void
    {
        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $kom2 = Komisariat::create(['nomor' => 2, 'nama' => 'KOMISARIAT DUA', 'kampus' => 'STEBI', 'aktif' => true]);
        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);
        $uKom2 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom2->id]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $koord = $this->buatKader($kom1, ['nama' => 'Koordinator MoT', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uKoord = $this->buatUser(User::ROLE_KADER, ['kader_id' => $koord->id]);
        $anggota = $this->buatKader($kom1, ['nama' => 'Anggota MoT', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uAnggota = $this->buatUser(User::ROLE_KADER, ['kader_id' => $anggota->id]);
        $insLain = $this->buatKader($kom2, ['nama' => 'Instruktur Lain', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uInsLain = $this->buatUser(User::ROLE_KADER, ['kader_id' => $insLain->id]);

        // 1. Cabang Tolak pengajuan awal (Tahap 1: 3 dokumen) -> Komisariat dapat mengajukan lagi
        $this->actingAs($uKom1)->post('/pengajuan-lk1/ajuan', [
            'surat_pengajuan' => $this->pdf('s1.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('p1.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('k1.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $ditolak = PengajuanLk1::firstOrFail();

        // Tolak tanpa keterangan -> galat
        $this->actingAs($pa)->post("/pengajuan-lk1/{$ditolak->id}/tinjau", ['keputusan' => 'tolak', 'keterangan' => ''])->assertSessionHas('galat');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$ditolak->id}/tinjau", ['keputusan' => 'tolak', 'keterangan' => 'Dokumen ajuan belum sesuai pedoman.'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_DITOLAK, $ditolak->fresh()->status);

        // 2. Pengajuan baru -> Revisi ajuan -> Ajukan ulang -> Setujui -> Tahap 2 Pendukung Rakor 1 -> Setujui
        $this->actingAs($uKom1)->post('/pengajuan-lk1/ajuan', [
            'surat_pengajuan' => $this->pdf('s2.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('p2.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('k2.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $p = PengajuanLk1::where('id', '!=', $ditolak->id)->firstOrFail();

        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'revisi', 'keterangan' => 'Perbaiki berita acara rapat harian'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_REVISI_AJUAN, $p->fresh()->status);

        // IDOR lintas komisariat: Kom 2 dilarang akses / revisi pengajuan Kom 1
        $this->actingAs($uKom2)->post("/pengajuan-lk1/{$p->id}/rakor/1/rencana", ['tanggal' => now()->addDay()->format('Y-m-d'), 'waktu' => '10:00', 'tempat' => 'X'])->assertForbidden();

        // Kirim ulang revisi ajuan -> setujui -> Tahap 2 Pendukung Rakor 1 -> setujui
        $this->actingAs($uKom1)->post('/pengajuan-lk1/ajuan', [
            'pengajuan_id' => $p->id,
            'surat_pengajuan' => $this->pdf('s2_rev.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('p2_rev.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('k2_rev.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1, $p->fresh()->status);

        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/pendukung-rakor1", [
            'proposal_lk1' => $this->pdf('proposal.pdf'),
            'susunan_panitia' => $this->pdf('panitia.pdf'),
            'pengajuan_delegasi' => $this->pdf('delegasi.pdf'),
            'permohonan_sk_sc_oc' => $this->pdf('sk_sc_oc.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // 3. Rakor I -> Disetujui -> Komisariat lapor TIDAK TERLAKSANA -> wajib alasan pengganti -> Kirim ulang -> Terlaksana
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/rencana", [
            'tanggal' => now()->addDays(2)->format('Y-m-d'),
            'waktu' => '13:00',
            'tempat' => 'Sekre',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/lapor", [
            'hasil' => 'tidak_terlaksana',
            'alasan_tidak_terlaksana' => 'Banjir besar di sekitar sekretariat',
        ])->assertRedirect('/pengajuan-lk1');
        $this->assertEquals(PengajuanLk1::STATUS_REVISI_RAKOR1, $p->fresh()->status);

        // Saat status revisi_rakor1, alasan_pengganti WAJIB diisi
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/rencana", [
            'tanggal' => now()->addDays(3)->format('Y-m-d'),
            'waktu' => '15:00',
            'tempat' => 'Aula Kampus',
        ])->assertSessionHasErrors('alasan_pengganti');

        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/rencana", [
            'tanggal' => now()->addDays(3)->format('Y-m-d'),
            'waktu' => '15:00',
            'tempat' => 'Aula Kampus',
            'alasan_pengganti' => 'Dipindahkan ke Aula Kampus karena banjir',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // Hasil Rakor I -> Setujui -> Pendaftaran dibuka
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/lapor", [
            'hasil' => 'terlaksana',
            'dokumen_hasil' => $this->pdf('hasil_r1.pdf'),
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(13)->format('Y-m-d'),
            'tempat' => 'Villa Bekasi',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // 4. Pendaftaran publik: 3 pendaftar (1 ditolak, 1 lulus >=60, 1 tidak lulus <60) + cek duplikat NIM
        foreach ([
            ['nama' => 'Peserta Lulus', 'nim' => '2600001', 'nik' => '3216010101040001'],
            ['nama' => 'Peserta Gagal Nilai', 'nim' => '2600002', 'nik' => '3216010101040002'],
            ['nama' => 'Peserta Ditolak Berkas', 'nim' => '2600003', 'nik' => '3216010101040003'],
        ] as $row) {
            $this->post('/daftar-lk1', [
                'pengajuan_id' => $p->id,
                'nama' => $row['nama'],
                'nik' => $row['nik'],
                'nim' => $row['nim'],
                'jenis_kelamin' => 'L',
                'hp' => '08120000001',
                'email' => strtolower($row['nim']).'@contoh.id',
                'alamat' => 'Bekasi',
                'kampus' => 'UPB',
                'fakultas' => 'Teknik',
                'jurusan' => 'TI',
                'angkatan' => 2024,
                'semester' => 3,
            ])->assertRedirect();
        }
        // Duplikat NIM ditolak
        $this->post('/daftar-lk1', [
            'pengajuan_id' => $p->id,
            'nama' => 'Duplikat',
            'nik' => '3216010101040099',
            'nim' => '2600001',
            'jenis_kelamin' => 'L',
            'hp' => '08120000001',
            'email' => 'duplikat@contoh.id',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'angkatan' => 2024,
            'semester' => 3,
        ])->assertSessionHas('galat_publik');

        $pd1 = PendaftarLk1::where('nim', '2600001')->firstOrFail();
        $pd2 = PendaftarLk1::where('nim', '2600002')->firstOrFail();
        $pd3 = PendaftarLk1::where('nim', '2600003')->firstOrFail();

        // IDOR: Kom 2 dilarang verifikasi pendaftar Kom 1
        $this->actingAs($uKom2)->post("/pendaftar-lk1/{$pd1->id}/verifikasi", ['keputusan' => 'diterima'])->assertForbidden();

        $this->actingAs($uKom1)->post("/pendaftar-lk1/{$pd1->id}/verifikasi", ['keputusan' => 'diterima'])->assertRedirect();
        $this->actingAs($uKom1)->post("/pendaftar-lk1/{$pd2->id}/verifikasi", ['keputusan' => 'diterima'])->assertRedirect();
        $this->actingAs($uKom1)->post("/pendaftar-lk1/{$pd3->id}/verifikasi", ['keputusan' => 'ditolak', 'alasan_tolak' => 'Belum melampirkan KRS'])->assertRedirect();

        // Alasan tolak & nama pendaftar disembunyikan dari halaman publik demi privasi (tetap terlihat di dashboard pengurus)
        $this->get('/?cek_nim=2600003')->assertOk()->assertSee('Pendaftaran ditolak')->assertDontSee('Belum melampirkan KRS');
        $this->assertDatabaseMissing('penilaian_lk1', ['pendaftar_id' => $pd3->id]);

        // Lanjut cepat ke Menunggu SK BPL (Tahap 4 Pendukung Rakor 2 + Mentor)
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/pendukung-rakor2", [
            'fiksasi_peserta' => 2,
            'mentor_ids' => [$koord->id],
            'konsep_lk1' => $this->pdf('b.pdf'),
            'surat_permohonan_mot' => $this->pdf('c.pdf'),
            'surat_permohonan_screener' => $this->pdf('d.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/2/rencana", ['tanggal' => now()->addDays(6)->format('Y-m-d'), 'waktu' => '14:00', 'tempat' => 'Sekre'])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/2/lapor", ['hasil' => 'terlaksana', 'dokumen_hasil' => $this->pdf('r2.pdf')])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // 5. Admin BPL menerbitkan SK MoT & SK Screener (PDF mengikuti format Workspace Super Admin + Word .docx)
        $this->actingAs($bpl)->post("/pengajuan-lk1/{$p->id}/terbitkan-sk", [
            'nomor_sk_mot' => '99/KPTS/BPL/2026',
            'nomor_sk_screener' => '100/KPTS/BPL/2026',
            'koordinator_id' => $koord->id,
            'anggota_ids' => [$anggota->id],
            'screener_ids' => [$anggota->id],
        ])->assertRedirect('/tugas');

        // Verifikasi isi dokumen .docx & .pdf yang diterbitkan
        $skMot = $p->fresh()->skMot();
        $pdfRaw = Storage::disk('private_docs')->get($skMot->pdfBerkas->path);
        $this->assertStringStartsWith('%PDF-', $pdfRaw);

        $docxRaw = Storage::disk('private_docs')->get($skMot->docxBerkas->path);
        $tmpDocx = tempnam(sys_get_temp_dir(), 'check_sk_').'.docx';
        file_put_contents($tmpDocx, $docxRaw);
        $zipDocx = new ZipArchive;
        $this->assertTrue($zipDocx->open($tmpDocx) === true);
        $xmlContent = (string) $zipDocx->getFromName('word/document.xml');
        $zipDocx->close();
        @unlink($tmpDocx);
        $this->assertStringContainsString('99/KPTS/BPL/2026', $xmlContent);
        $this->assertStringContainsString('KOMISARIAT SATU', $xmlContent);

        // Jadwal Memandu: Koordinator & Anggota melihat, Instruktur Lain TIDAK melihat
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get('/jadwal-memandu')->assertOk()->assertSee('KOMISARIAT SATU');
        $this->actingAs($uInsLain)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get('/jadwal-memandu')->assertOk()->assertDontSee('KOMISARIAT SATU');

        // 6. Penilaian MoT: Anggota boleh isi nilai, DILARANG kunci (403) & DILARANG upload SK Kelulusan (403)
        $pen1 = PenilaianLk1::where('pendaftar_id', $pd1->id)->firstOrFail();
        $pen2 = PenilaianLk1::where('pendaftar_id', $pd2->id)->firstOrFail();

        // Nilai persis 60.0 -> Lulus; 59.0 -> Tidak Lulus
        $this->actingAs($uAnggota)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/nilai/{$pen1->id}", [
            'afektif' => 60, 'tugas' => 60, 'tes' => 60, 'hafalan' => 60, 'psikomotorik' => 60,
        ])->assertRedirect();
        $this->assertTrue($pen1->fresh()->lulus);

        $this->actingAs($uAnggota)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/nilai/{$pen2->id}", [
            'afektif' => 59, 'tugas' => 59, 'tes' => 59, 'hafalan' => 59, 'psikomotorik' => 59,
        ])->assertRedirect();
        $this->assertFalse($pen2->fresh()->lulus);

        // Anggota dilarang kunci & upload SK Kelulusan
        $this->actingAs($uAnggota)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/kunci")->assertForbidden();
        $this->actingAs($uAnggota)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/sk-kelulusan", ['sk_kelulusan' => $this->pdf()])->assertForbidden();

        // Koordinator kunci -> pd1 jadi Kader (termasuk NIK tersalin), pd2 TIDAK jadi Kader
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/kunci")->assertRedirect();
        $this->assertDatabaseHas('kader', ['nim' => '2600001', 'nik' => '3216010101040001']);
        $this->assertDatabaseMissing('kader', ['nim' => '2600002']);

        // Setelah kunci, edit nilai ditolak dengan galat
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/nilai/{$pen2->id}", [
            'afektif' => 90, 'tugas' => 90, 'tes' => 90, 'hafalan' => 90, 'psikomotorik' => 90,
        ])->assertSessionHas('galat');

        // Ekspor Excel peserta LK I valid (Kolom S = Kelulusan)
        $expPeserta = $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get("/peserta-lk1/{$p->id}/ekspor");
        $expPeserta->assertOk();
        $tmpExp = tempnam(sys_get_temp_dir(), 'lk1_').'.xlsx';
        file_put_contents($tmpExp, $expPeserta->streamedContent());
        $wsLk1 = IOFactory::load($tmpExp)->getActiveSheet();
        $this->assertEquals('LULUS', $wsLk1->getCell('S2')->getValue());
        @unlink($tmpExp);

        // 7. Syarat Berita Acara Pelaksanaan LK I: TERKUNCI hingga 4 syarat penyelesaian terpenuhi (SK Kelulusan & Sertifikat LK I)
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/laporan", [
            'dokumen_laporan' => $this->pdf('lap.pdf'),
        ])->assertSessionHas('galat');

        // Upload SK Kelulusan -> masih terkunci karena Komisariat belum upload Sertifikat LK I peserta lulus
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/sk-kelulusan", [
            'sk_kelulusan' => $this->pdf('sk_lulus.pdf'),
        ])->assertRedirect();
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/laporan", [
            'dokumen_laporan' => $this->pdf('lap.pdf'),
        ])->assertSessionHas('galat');
    }

    // =========================================================================
    // 4. TAHAP 3: ABSENSI NON-INSTRUKTUR, TANPA KABAR, H+3, REVISI AGENDA, BATAL
    // =========================================================================

    public function test_tahap3_edge_case_absensi_tanpa_kabar_ingatkan_h3_revisi_dan_non_instruktur(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $kIns = $this->buatKader($kom, ['nama' => 'Ins Satu', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uIns = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kIns->id]);
        $k1 = $this->buatKader($kom, ['nama' => 'Kader Hadir']);
        $u1 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $k1->id]);
        $k2 = $this->buatKader($kom, ['nama' => 'Kader Tanpa Kabar']);
        $u2 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $k2->id]);
        $k3 = $this->buatKader($kom, ['nama' => 'Kader Belum Konfirmasi']);
        $u3 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $k3->id]);

        // Instruktur buat agenda -> BPL minta revisi -> Instruktur kirim ulang -> BPL setujui
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post('/agenda', [
            'jenis' => Agenda::JENIS_UPGRADING,
            'sub' => 'NDP II',
            'tanggal' => now()->subDays(5)->format('Y-m-d'), // Lewat H+3 untuk uji notifikasi keterlambatan ke Admin PA
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'tempat' => 'Aula Lama',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');
        $ag = Agenda::firstOrFail();

        $this->actingAs($bpl)->post("/agenda/{$ag->id}/tinjau-bpl", ['keputusan' => 'revisi', 'catatan' => 'Pindahkan ke ruangan ber-AC'])->assertRedirect('/tugas');
        $this->assertEquals(Agenda::STATUS_REVISI, $ag->fresh()->status);

        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/agenda/{$ag->id}/kirim-ulang", [
            'tanggal' => now()->subDays(5)->format('Y-m-d'),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'tempat' => 'Aula Ber-AC',
        ])->assertRedirect();
        $this->assertEquals(Agenda::STATUS_MENUNGGU_BPL, $ag->fresh()->status);

        $this->actingAs($bpl)->post("/agenda/{$ag->id}/tinjau-bpl", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // Konfirmasi kehadiran: k1 hadir, k2 hadir (tapi tidak datang -> tanpa_kabar), k3 tidak konfirmasi
        $this->actingAs($u1)->post("/agenda/{$ag->id}/konfirmasi", ['konfirmasi' => 'hadir'])->assertRedirect();
        $this->actingAs($u2)->post("/agenda/{$ag->id}/konfirmasi", ['konfirmasi' => 'hadir'])->assertRedirect();
        // Konfirmasi tidak hadir tanpa alasan wajib ditolak
        $this->actingAs($u3)->post("/agenda/{$ag->id}/konfirmasi", ['konfirmasi' => 'tidak_hadir', 'alasan' => ''])->assertSessionHasErrors('alasan');

        $p1 = AgendaPenerima::where('agenda_id', $ag->id)->where('kader_id', $k1->id)->firstOrFail();
        $p2 = AgendaPenerima::where('agenda_id', $ag->id)->where('kader_id', $k2->id)->firstOrFail();
        $p3 = AgendaPenerima::where('agenda_id', $ag->id)->where('kader_id', $k3->id)->firstOrFail();

        // Tombol "Ingatkan kader" untuk k3
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$ag->id}/ingatkan/{$p3->id}")->assertRedirect();
        $this->assertDatabaseHas('notifikasi', ['user_id' => $u3->id]);

        // Simpan verifikasi: k1 hadir, k2 ditandai tidak_hadir (harus otomatis jadi tanpa_kabar), k3 mencoba diverifikasi tapi belum konfirmasi (harus diabaikan/tetap null)
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$ag->id}/simpan", [
            'verifikasi' => [
                $p1->id => 'hadir',
                $p2->id => 'tidak_hadir',
                $p3->id => 'hadir',
            ],
            'kualitatif' => [$p1->id => 'Aktif bertanya NDP II'],
        ])->assertRedirect();

        $this->assertEquals('hadir', $p1->fresh()->status_verifikasi);
        $this->assertEquals('tanpa_kabar', $p2->fresh()->status_verifikasi);
        $this->assertNull($p3->fresh()->status_verifikasi);

        // Sahkan absensi -> k3 otomatis tidak_hadir & Admin PA terima notifikasi lewat H+3
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$ag->id}/sahkan")->assertRedirect();
        $this->assertEquals('tidak_hadir', $p3->fresh()->status_verifikasi);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $pa->id]);

        // Setelah disahkan, tidak bisa diubah lagi
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$ag->id}/simpan", [
            'verifikasi' => [$p1->id => 'tidak_hadir'],
        ])->assertSessionHas('galat');

        // Agenda Follow Up Admin PA dengan pemateri non-instruktur -> muncul di /tugas Admin PA
        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'Konstitusi HMI',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'tempat' => 'Sekretariat',
            'pemateri_tipe' => 'lain',
            'pemateri_lain_nama' => 'Alumni Senior',
            'pemateri_lain_asal' => 'KAHMI Bekasi',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');

        $this->actingAs($pa)->get('/tugas')->assertOk()->assertSee('Konstitusi HMI');

        // Rekap kehadiran agenda menghasilkan Excel valid untuk pembuat
        $expAg = $this->actingAs($pa)->get('/agenda/'.Agenda::where('sub', 'Konstitusi HMI')->firstOrFail()->id.'/ekspor');
        $expAg->assertOk();
    }

    // =========================================================================
    // 5. TAHAP 4 & 5: MANDAT SC/LK II CROSS-CHECK, PROFIL BPL/PA, BACKUP/RESTORE
    // =========================================================================

    public function test_tahap4_dan_5_cross_role_mandat_riwayat_profil_dan_pengurus_publik(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kader = $this->buatKader($kom, ['is_instruktur' => true, 'instruktur_aktif' => true]);
        Sertifikat::create(['kader_id' => $kader->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2024, 'status' => 'sertifikat']);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // Surat Mandat SC -> Admin PA wajib ditolak (403), Admin BPL boleh menolak + alasan
        $this->actingAs($uKader)->post('/surat-mandat', [
            'jenjang' => 'SC',
            'penyelenggara' => 'BPL Cabang Bandung',
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(15)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');
        $mandatSc = SuratMandat::firstOrFail();

        $this->actingAs($pa)->post("/surat-mandat/{$mandatSc->id}/putuskan", [
            'keputusan' => 'ditolak',
            'alasan_tolak' => 'Bukan wewenang PA',
        ])->assertForbidden();

        $this->actingAs($bpl)->post("/surat-mandat/{$mandatSc->id}/putuskan", [
            'keputusan' => 'ditolak',
            'alasan_tolak' => 'Belum melengkapi rekomendasi cabang',
        ])->assertRedirect('/tugas');
        $this->assertEquals('ditolak', $mandatSc->fresh()->status);

        // Admin BPL input riwayat langsung di profil instruktur (langsung terverifikasi)
        $this->actingAs($bpl)->post("/instruktur/{$kader->id}/riwayat", [
            'jenjang' => 'LK I',
            'pelaksana' => 'Kom. UPB',
            'tanggal_mulai' => '2026-02-01',
            'peran' => 'Pemateri',
            'sk_berkas' => $this->pdf('sk_direct.pdf'),
        ])->assertRedirect();
        $this->assertDatabaseHas('riwayat_pengelolaan', ['kader_id' => $kader->id, 'sumber' => 'admin_bpl', 'status' => 'diverifikasi']);

        // Profil & Pengurus Bidang PA -> Foto pengurus dapat dilihat tamu di /publik/pengurus/{id}/foto -> Hapus lintas bidang 403
        $this->actingAs($pa)->post('/profil-struktur/pengurus', [
            'jabatan' => 'Ketua Bidang PA',
            'nama' => 'Pengurus PA Satu',
            'foto' => $this->jpg('pengurus.jpg'),
        ])->assertRedirect('/profil-struktur');
        $pengurusPa = Pengurus::firstOrFail();

        $this->get("/publik/pengurus/{$pengurusPa->id}/foto")->assertOk();
        $this->get('/')->assertOk()->assertSee('Pengurus PA Satu');
        // Admin BPL dilarang hapus pengurus PA
        $this->actingAs($bpl)->delete("/profil-struktur/pengurus/{$pengurusPa->id}")->assertForbidden();
        $this->actingAs($pa)->delete("/profil-struktur/pengurus/{$pengurusPa->id}")->assertRedirect();
    }

    // =========================================================================
    // 6. PENGUJIAN KERENTANAN & DEFECT SPESIFIK (AUDIT JUJUR)
    //    Setiap test di bawah menguji ekspektasi produksi / keamanan / Flowchart.
    //    Jika GAGAL, berarti ditemukan bug nyata pada implementasi saat ini.
    // =========================================================================

    public function test_audit_bug_01_kader_harus_bisa_melihat_riwayat_agenda_selesai(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kader = $this->buatKader($kom);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        $agenda = Agenda::create([
            'jenis' => Agenda::JENIS_DISKUSI,
            'sub' => 'Diskusi Kebangsaan',
            'judul' => 'Diskusi Kebangsaan Selesai',
            'tanggal' => now()->subDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekretariat',
            'status' => Agenda::STATUS_SELESAI,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
            'selesai_at' => now(),
        ]);
        AgendaPenerima::create(['agenda_id' => $agenda->id, 'penerima_key' => 'kader:'.$kader->id, 'kader_id' => $kader->id]);

        $this->actingAs($uKader)
            ->get('/agenda?tampilan=riwayat')
            ->assertOk()
            ->assertSee('Diskusi Kebangsaan Selesai');
    }

    public function test_audit_bug_02_idor_kader_tidak_boleh_ekspor_rekap_kehadiran_rahar_bpl(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kader = $this->buatKader($kom);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        $rahar = Agenda::create([
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'sub' => 'Rapat Harian',
            'judul' => 'Rapat Harian Internal BPL Rahasia',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Ruang BPL',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $bpl->id,
            'pembuat_role' => User::ROLE_ADMIN_BPL,
            'sasaran' => ['tipe' => 'semua_instruktur', 'komisariat_ids' => []],
        ]);

        // Kader biasa TIDAK boleh bisa mengekspor daftar kehadiran Rapat Harian BPL
        $this->actingAs($uKader)->get("/agenda/{$rahar->id}/ekspor")->assertForbidden();
    }

    public function test_audit_bug_03_kader_tidak_diundang_dan_admin_tidak_boleh_konfirmasi_agenda(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kaderBiasa = $this->buatKader($kom, ['is_instruktur' => false]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderBiasa->id]);

        $raharBpl = Agenda::create([
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'sub' => 'Rapat Harian',
            'judul' => 'Rahar Khusus Instruktur',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Ruang BPL',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $bpl->id,
            'pembuat_role' => User::ROLE_ADMIN_BPL,
            'sasaran' => ['tipe' => 'semua_instruktur', 'komisariat_ids' => []],
        ]);

        // Kader biasa bukan sasaran Rahar BPL -> seharusnya ditolak, tidak boleh membuat baris penerima baru
        $this->actingAs($uKader)->post("/agenda/{$raharBpl->id}/konfirmasi", ['konfirmasi' => 'hadir']);
        $this->assertDatabaseMissing('agenda_penerima', [
            'agenda_id' => $raharBpl->id,
            'kader_id' => $kaderBiasa->id,
        ]);

        // Admin PA tanpa kader_id tidak boleh menciptakan baris sampah penerima_key = 'kader:'
        $this->actingAs($pa)->post("/agenda/{$raharBpl->id}/konfirmasi", ['konfirmasi' => 'hadir']);
        $this->assertDatabaseMissing('agenda_penerima', [
            'agenda_id' => $raharBpl->id,
            'penerima_key' => 'kader:',
        ]);
    }

    public function test_audit_bug_04_hapus_satu_sertifikat_sk_kelulusan_tidak_boleh_menghapus_pdf_kolektif_peserta_lain(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $k1 = $this->buatKader($kom);
        $k2 = $this->buatKader($kom);

        $berkasKolektif = Berkas::create([
            'nama_asli' => 'SK_Kelulusan_Kolektif.pdf',
            'disk' => 'private_docs',
            'path' => '2026/12/sk-kolektif.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 120,
            'diunggah_oleh' => $pa->id,
        ]);
        Storage::disk('private_docs')->put('2026/12/sk-kolektif.pdf', '%PDF-1.4 kolektif');

        $s1 = Sertifikat::create(['kader_id' => $k1->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2026, 'status' => 'sk_kelulusan', 'berkas_id' => $berkasKolektif->id]);
        $s2 = Sertifikat::create(['kader_id' => $k2->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2026, 'status' => 'sk_kelulusan', 'berkas_id' => $berkasKolektif->id]);

        // Admin PA menghapus sertifikat milik k1
        $this->actingAs($pa)->delete("/sertifikat/{$s1->id}")->assertRedirect();

        // Berkas kolektif milik k2 WAJIB masih ada secara DB dan fisik
        $this->assertNotNull($s2->fresh()->berkas_id, 'berkas_id peserta kedua ikut terhapus (null)');
        Storage::disk('private_docs')->assertExists('2026/12/sk-kolektif.pdf');
    }

    public function test_audit_bug_05_backup_restore_dan_lanjut_insert_komisariat_tanpa_sequence_error(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT BACKUP 1', 'kampus' => 'UPB', 'aktif' => true]);
        $kader = $this->buatKader($kom1, ['nama' => 'Kader Dalam Backup', 'nim' => '99887766']);

        // Unduh backup JSON
        $res = $this->actingAs($sa)->get('/backup/unduh');
        $res->assertOk();
        $json = $res->streamedContent();

        // Simulasikan kehilangan data: hapus kader & komisariat, lalu pulihkan dari JSON
        $kader->delete();
        $kom1->delete();

        // Reset sequence PostgreSQL ke 1 untuk menyimulasikan restore ke database kosong
        DB::statement("SELECT setval(pg_get_serial_sequence('komisariat', 'id'), 1, false)");

        $file = UploadedFile::fake()->createWithContent('backup.json', $json);
        $this->actingAs($sa)->post('/backup/pulihkan', [
            'file_backup' => $file,
            'konfirmasi' => 'PULIHKAN',
        ])->assertRedirect('/backup');

        // 1. Cek apakah data komisariat pulih
        $this->assertDatabaseHas('komisariat', ['nama' => 'KOMISARIAT BACKUP 1']);
        // 2. Cek apakah tambah komisariat baru setelah restore TIDAK kena PostgreSQL duplicate primary key
        $this->actingAs($sa)->post('/master/komisariat', [
            'nama' => 'KOMISARIAT PASCA RESTORE',
            'kampus' => 'Kampus Baru',
        ])->assertRedirect('/master?tab=komisariat');
    }

    public function test_audit_bug_05b_backup_restore_harus_memulihkan_data_kader_bukan_hanya_5_tabel_master(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT BACKUP 2', 'kampus' => 'UPB', 'aktif' => true]);
        $kader = $this->buatKader($kom1, ['nama' => 'Kader Dalam Backup', 'nim' => '99887755']);

        $json = $this->actingAs($sa)->get('/backup/unduh')->assertOk()->streamedContent();
        $kader->delete();

        $file = UploadedFile::fake()->createWithContent('backup.json', $json);
        $this->actingAs($sa)->post('/backup/pulihkan', [
            'file_backup' => $file,
            'konfirmasi' => 'PULIHKAN',
        ])->assertRedirect('/backup');

        // Data kader yang ikut diekspor dalam 17 tabel backup harusnya ikut pulih saat restore
        $this->assertDatabaseHas('kader', ['nim' => '99887755']);
    }

    public function test_audit_bug_06_zip_lk1_tidak_boleh_menimpa_berkas_dengan_nama_file_sama(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT ZIP', 'kampus' => 'UPB', 'aktif' => true]);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);

        // Komisariat mengunggah 3 dokumen Tahap 1 yang kebetulan bernama sama "dokumen.pdf"
        $this->actingAs($uKom)->post('/pengajuan-lk1/ajuan', [
            'surat_pengajuan' => $this->pdf('dokumen.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('dokumen.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('dokumen.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        $p = PengajuanLk1::firstOrFail();
        $res = $this->actingAs($pa)->get("/pengajuan-lk1/{$p->id}/zip");
        $res->assertOk();

        $zipPath = $res->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $count = $zip->numFiles;
        $zip->close();

        // Harusnya ada 3 file di dalam ZIP, bukan 1 file karena saling menimpa!
        $this->assertSame(3, $count, "ZIP hanya menyimpan {$count} file dari 3 dokumen yang diunggah karena nama file sama saling menimpa.");
    }

    public function test_audit_bug_07_validasi_docx_menolak_file_zip_non_word(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        // Upload file .zip biasa (bukan Word, tidak punya word/document.xml) yang diganti nama jadi .docx pada Kop Surat
        $res = $this->actingAs($sa)->post('/kop-surat', [
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM',
            'baris2' => 'CABANG BEKASI',
            'baris3' => 'BIDANG PA x BPL',
            'alamat' => 'Bekasi',
            'kontak' => 'sekretariat@hmi.or.id',
            'berkas_kop' => $this->zipNonDocx('bukan_word.docx'),
        ]);

        $res->assertSessionHasErrors('berkas_kop');
    }

    public function test_audit_bug_08_pemisahan_berita_acara_rahar_lintas_admin_di_berkas_dokumen(): void
    {
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $this->actingAs($bpl)->post('/agenda', [
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'judul' => 'Rahar Internal BPL',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Ruang BPL',
        ])->assertRedirect('/agenda');

        $raharBpl = Agenda::firstOrFail();
        $this->actingAs($bpl)->post("/agenda/{$raharBpl->id}/notulensi", [
            'mode' => 'terbitkan',
            'ringkasan' => 'Pembahasan internal BPL.',
            'poin_penting' => 'Evaluasi penugasan instruktur.',
            'tindak_lanjut' => 'Penyusunan jadwal korps instruktur.',
        ])->assertRedirect();

        $baId = $raharBpl->fresh()->berita_acara_berkas_id;
        // Admin PA tidak seharusnya bisa mengunduh Berita Acara Rapat Harian internal BPL
        $this->actingAs($pa)->get("/berkas/dokumen/{$baId}")->assertForbidden();
    }

    public function test_audit_bug_09_admin_pa_harus_melihat_aksi_rakor_tidak_terlaksana_di_tugas(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT RAKOR', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);

        PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI,
            'data' => ['rakor1' => ['tanggal' => now()->subDays(4)->format('Y-m-d'), 'waktu' => '14:00', 'tempat' => 'Sekre']],
        ]);

        // Flowchart C2: Admin PA dapat menandai Rakor tidak terlaksana di UI /tugas
        $this->actingAs($pa)->get('/tugas')->assertOk()->assertSee('tidak_terlaksana');
    }

    public function test_audit_bug_10_beranda_komisariat_tidak_boleh_bocor_agenda_rahar_admin(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        Agenda::create([
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'sub' => 'Rapat Harian',
            'judul' => 'Rahar Internal BPL Khusus Instruktur',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Ruang BPL',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $bpl->id,
            'pembuat_role' => User::ROLE_ADMIN_BPL,
            'sasaran' => ['tipe' => 'semua_instruktur', 'komisariat_ids' => []],
        ]);

        $this->actingAs($uKom)->get('/beranda')->assertOk()->assertDontSee('Rahar Internal BPL Khusus Instruktur');
    }

    public function test_audit_bug_11_agenda_selesai_tidak_boleh_dibatalkan_dan_surat_mandat_final_tidak_boleh_diputus_ulang(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kader = $this->buatKader($kom);

        $agendaSelesai = Agenda::create([
            'jenis' => Agenda::JENIS_DISKUSI,
            'sub' => 'Diskusi',
            'judul' => 'Diskusi Sudah Selesai',
            'tanggal' => now()->subDay()->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'tempat' => 'Aula',
            'status' => Agenda::STATUS_SELESAI,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
            'selesai_at' => now(),
        ]);

        $this->actingAs($pa)->post("/agenda/{$agendaSelesai->id}/batalkan");
        $this->assertEquals(Agenda::STATUS_SELESAI, $agendaSelesai->fresh()->status, 'Agenda yang sudah selesai berubah menjadi dibatalkan!');

        $mandat = SuratMandat::create([
            'kader_id' => $kader->id,
            'jenjang' => 'LK II',
            'penyelenggara' => 'Cab. Bogor',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
            'status' => 'disetujui',
        ]);

        $this->actingAs($pa)->post("/surat-mandat/{$mandat->id}/putuskan", [
            'keputusan' => 'ditolak',
            'alasan_tolak' => 'Coba timpa status final',
        ]);
        $this->assertEquals('disetujui', $mandat->fresh()->status, 'Surat mandat yang sudah disetujui dapat ditimpa menjadi ditolak!');
    }

    public function test_audit_bug_12_komisariat_agenda_followup_tidak_boleh_tampilkan_link_403_absensi(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $k = $this->buatKader($kom);

        $this->actingAs($uKom)->post('/agenda', [
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'Mission HMI',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekre Kom',
        ])->assertRedirect('/agenda');

        $ag = Agenda::firstOrFail();
        $html = $this->actingAs($uKom)->get('/agenda')->assertOk()->getContent();
        if (str_contains($html, '/absensi-nilai')) {
            // Jika tombol /absensi-nilai ditampilkan untuk Komisariat, tombol itu tidak boleh 403 saat diklik!
            $this->actingAs($uKom)->get("/absensi-nilai?agenda_id={$ag->id}")->assertOk();
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_audit_bug_13_profil_bpl_harus_menolak_pengurus_dari_kader_non_instruktur(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kaderBiasa = $this->buatKader($kom, ['is_instruktur' => false, 'instruktur_aktif' => false]);

        // Flowchart: Struktur pengurus BPL berasal dari data instruktur
        $this->actingAs($bpl)->post('/profil-struktur/pengurus', [
            'jabatan' => 'Sekretaris BPL',
            'kader_id' => $kaderBiasa->id,
        ]);

        $this->assertDatabaseMissing('pengurus', [
            'bidang' => 'bpl',
            'kader_id' => $kaderBiasa->id,
        ]);
    }

    public function test_audit_bug_14_terbitkan_sk_harus_menolak_screener_non_instruktur_atau_nonaktif(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $koord = $this->buatKader($kom, ['is_instruktur' => true, 'instruktur_aktif' => true]);
        $bukanIns = $this->buatKader($kom, ['is_instruktur' => false, 'instruktur_aktif' => false]);

        $p = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_MENUNGGU_SK,
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(8)->format('Y-m-d'),
            'tempat' => 'Villa',
        ]);

        // Kirim screener_ids berisi kader biasa (bukan instruktur) -> SK Screener tidak boleh terbit kosong!
        $this->actingAs($bpl)->post("/pengajuan-lk1/{$p->id}/terbitkan-sk", [
            'nomor_sk_mot' => '01/BPL/2026',
            'nomor_sk_screener' => '02/BPL/2026',
            'koordinator_id' => $koord->id,
            'screener_ids' => [$bukanIns->id],
        ]);

        $this->assertEquals(
            PengajuanLk1::STATUS_MENUNGGU_SK,
            $p->fresh()->status,
            'SK Screener tetap terbit dengan daftar screener kosong [] padahal ID yang dikirim bukan instruktur!'
        );
    }

    // =========================================================================
    // 7. VERIFIKASI 5 PERMINTAAN USER + FITUR BATCH 2 (MANDAT LENGKAP, SANDI SA,
    //    CSRF, PENDAFTAR MANUAL, SCROLL-MT, EDIT AGENDA, SCHEDULER PENGINGAT)
    // =========================================================================

    public function test_fitur_surat_mandat_lengkap_lk3_lkk_lpp_dan_routing_tugas(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kaderL = $this->buatKader($kom, ['jenis_kelamin' => 'L']);
        Sertifikat::create(['kader_id' => $kaderL->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2024, 'status' => 'sertifikat']);
        $uL = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderL->id]);
        $kaderP = $this->buatKader($kom, ['jenis_kelamin' => 'P']);
        $uP = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderP->id]);

        // Kader laki-laki bisa ajukan LK III & LPP (wajib jenis_lpp), tetapi DITOLAK mengajukan LKK
        $this->actingAs($uL)->post('/surat-mandat', [
            'jenjang' => 'LK III',
            'penyelenggara' => 'Badko Jabodetabeka-Banten',
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(16)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');

        $this->actingAs($uL)->post('/surat-mandat', [
            'jenjang' => 'LKK',
            'penyelenggara' => 'Cab. Bekasi',
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(14)->format('Y-m-d'),
        ])->assertSessionHasErrors('jenjang');

        $this->actingAs($uL)->post('/surat-mandat', [
            'jenjang' => 'LPP',
            'jenis_lpp' => 'LAPMI',
            'penyelenggara' => 'Cab. Bekasi',
            'tanggal_mulai' => now()->addDays(12)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(15)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');

        // Kader perempuan BOLEH mengajukan LKK
        $this->actingAs($uP)->post('/surat-mandat', [
            'jenjang' => 'LKK',
            'penyelenggara' => 'Cab. Bogor',
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(14)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');

        // Ketiga permohonan (LK III, LPP (LAPMI), LKK) muncul di menu Tugas Admin PA dan bisa diputus Admin PA
        $tugasHtml = $this->actingAs($pa)->get('/tugas')->assertOk();
        $tugasHtml->assertSee('LK III')->assertSee('LPP (LAPMI)')->assertSee('LKK');

        $mLk3 = SuratMandat::where('jenjang', 'LK III')->firstOrFail();
        $this->actingAs($pa)->post("/surat-mandat/{$mLk3->id}/putuskan", [
            'keputusan' => 'disetujui',
            'berkas' => $this->pdf('mandat_lk3.pdf'),
        ])->assertRedirect('/tugas');
        $this->assertEquals('disetujui', $mLk3->fresh()->status);
    }

    public function test_fitur_super_admin_lihat_dan_ubah_kata_sandi_termasuk_setelah_user_ganti_sandi(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA, ['username' => 'pa.sandi', 'password' => 'SandiAwal123']);

        // Super Admin melihat kata sandi awal yang terenkripsi di /akun
        $this->assertEquals('SandiAwal123', $pa->fresh()->lihatSandi());
        $this->actingAs($sa)->get('/akun')->assertOk()->assertSee('SandiAwal123');

        // User mengganti kata sandinya sendiri lewat /ganti-sandi -> sandi baru otomatis terpantau Super Admin
        $this->actingAs($pa)->post('/ganti-sandi', [
            'password_lama' => 'SandiAwal123',
            'password_baru' => 'SandiPribadi99',
            'password_baru_confirmation' => 'SandiPribadi99',
        ])->assertRedirect('/beranda');

        $this->assertEquals('SandiPribadi99', $pa->fresh()->lihatSandi());
        $this->flushSession();
        $this->actingAs($sa)->get('/akun')->assertOk()->assertSee('SandiPribadi99');

        // Super Admin mengubah kata sandi langsung dari modal Ubah Akun (PUT /akun/{user})
        $this->actingAs($sa)->put("/akun/{$pa->id}", [
            'nama' => 'Admin PA Edit',
            'email' => 'pa.edit@contoh.id',
            'role' => User::ROLE_ADMIN_PA,
            'password_baru' => 'SandiDariSA2026',
        ])->assertRedirect('/akun');

        $this->assertEquals('SandiDariSA2026', $pa->fresh()->lihatSandi());
        $this->assertFalse($pa->fresh()->wajib_ganti_sandi);
    }

    public function test_fitur_pendaftar_manual_komisariat_csrf_endpoint_dan_anchor_publik(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA', 'kampus' => 'UPB', 'aktif' => true]);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2,
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(13)->format('Y-m-d'),
            'tempat' => 'Cikarang',
        ]);

        // Komisariat menambah pendaftar manual (offline) -> langsung diterima -> otomatis masuk penilaian_lk1
        $this->actingAs($uKom)->post('/pendaftar-lk1', [
            'nama' => 'Peserta Offline Satu',
            'nim' => '2607777',
            'jenis_kelamin' => 'L',
            'hp' => '081234567890',
            'email' => 'offline1@contoh.id',
            'alamat' => 'Cikarang Selatan',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'angkatan' => 2024,
            'semester' => 3,
            'status_awal' => 'diterima',
        ])->assertRedirect('/pendaftar-lk1');

        $pd = PendaftarLk1::where('nim', '2607777')->firstOrFail();
        $this->assertDatabaseHas('penilaian_lk1', ['pengajuan_id' => $pengajuan->id, 'pendaftar_id' => $pd->id]);

        // Endpoint refresh CSRF & anchor scroll-mt-20 halaman publik
        $this->get('/csrf-token')->assertOk()->assertJsonStructure(['token']);
        $this->get('/daftar-lk1')->assertRedirect(route('publik').'#agenda-lk1');
        $this->get('/')->assertOk()->assertSee('scroll-mt-20');
    }

    public function test_fitur_edit_agenda_aktif_dan_command_pengingat_otomatis(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $kader = $this->buatKader($kom);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // 1. Edit agenda aktif oleh pembuat
        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_DISKUSI,
            'judul' => 'Diskusi Awal',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Ruang A',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');
        $ag = Agenda::firstOrFail();

        $this->actingAs($pa)->put("/agenda/{$ag->id}", [
            'judul' => 'Diskusi Terbarui',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '15:00',
            'jam_selesai' => '17:00',
            'tempat' => 'Ruang B',
        ])->assertRedirect();
        $this->assertEquals('Diskusi Terbarui', $ag->fresh()->judul);

        // 2. Uji command pengingat otomatis (Rakor +3 hari, H-1 belum konfirmasi, Absensi lewat H+3)
        PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_RAKOR1_DISETUJUI,
            'data' => ['rakor1' => ['tanggal' => now()->subDays(4)->format('Y-m-d'), 'waktu' => '14:00', 'tempat' => 'Sekre']],
        ]);

        Agenda::create([
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'Mission HMI',
            'judul' => 'Follow Up Lewat H+3',
            'tanggal' => now()->subDays(5)->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'tempat' => 'Sekre',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);

        Notifikasi::query()->delete();
        $this->artisan('pabpl:kirim-pengingat')->assertSuccessful();

        // Notifikasi terkirim ke Komisariat (Rakor +3 hari), Kader (H-1), dan Admin PA (Rakor +3 & Absensi H+3)
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uKom->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uKader->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $pa->id]);
    }

    public function test_pemulihan_deadlock_lk1_tanpa_peserta_dan_akses_mot_dari_mode_kader(): void
    {
        $kom = Komisariat::create(['nomor' => 4, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $uKom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom->id]);
        $kaderMot = $this->buatKader($kom, ['nama' => 'Fajar Ramadhan', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uMot = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderMot->id, 'nama' => 'Fajar Ramadhan', 'username' => 'fajar.ramadhan']);

        // 1. Pengajuan berjalan dengan 0 peserta: kirim laporan harus ditolak dengan pesan jelas
        $pBerjalan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(8)->format('Y-m-d'),
            'tempat' => 'Cikarang',
        ]);
        $this->actingAs($uKom)->post("/pengajuan-lk1/{$pBerjalan->id}/laporan", [
            'catatan_pelaksanaan' => str_repeat('Catatan pelaksanaan kegiatan. ', 3),
            'kendala' => 'Kendala teknis ringan saat registrasi.',
            'saran' => 'Siapkan formulir cadangan untuk peserta.',
            'dokumen_laporan' => $this->pdf('lap.pdf'),
        ])->assertRedirect()->assertSessionHas('galat');
        $this->assertEquals(PengajuanLk1::STATUS_BERJALAN, $pBerjalan->fresh()->status);

        // 2. Simulasikan pengajuan yang SUDAH terlanjur di tinjau_laporan dengan 0 peserta & SK MoT terbit
        $pBerjalan->update(['status' => PengajuanLk1::STATUS_TINJAU_LAPORAN]);
        SkLk1::create([
            'pengajuan_id' => $pBerjalan->id,
            'jenis' => 'mot',
            'nomor' => '01/KPTS/BPL-HMI/2026',
            'anggota' => ['koordinator_id' => $kaderMot->id, 'koordinator_nama' => 'Fajar Ramadhan', 'anggota_ids' => []],
        ]);

        // 3. Fajar login di Mode Kader: Beranda menampilkan banner MoT aktif + klik notifikasi MoT auto-switch ke Mode Instruktur
        $this->actingAs($uMot)->get('/beranda')
            ->assertOk()
            ->assertSee('Penugasan MoT LK I Aktif')
            ->assertSee('Masuk Mode Instruktur');

        $notifMot = Notifikasi::create([
            'user_id' => $uMot->id,
            'pesan' => 'Anda ditunjuk dalam SK MoT LK I KOMISARIAT PELITA BANGSA.',
            'tautan' => '/peserta-lk1',
            'created_at' => now(),
        ]);
        $this->actingAs($uMot)->post("/notifikasi/{$notifMot->id}/baca")
            ->assertRedirect('/peserta-lk1')
            ->assertSessionHas('peran_aktif', User::ROLE_INSTRUKTUR);

        // 4. Komisariat di /pendaftar-lk1 tetap bisa tambah pendaftar manual meski status sudah tinjau_laporan
        $this->flushSession();
        $this->actingAs($uKom)->get('/pendaftar-lk1')
            ->assertOk()
            ->assertSee('+ Tambah Pendaftar Manual');

        $this->actingAs($uKom)->post('/pendaftar-lk1', [
            'nama' => 'Peserta Pemulihan',
            'nim' => '2609999',
            'jenis_kelamin' => 'L',
            'hp' => '081234567899',
            'email' => 'pemulihan@contoh.id',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'angkatan' => 2024,
            'semester' => 3,
            'status_awal' => 'diterima',
        ])->assertRedirect('/pendaftar-lk1');

        $pen = PenilaianLk1::where('pengajuan_id', $pBerjalan->id)->firstOrFail();

        // 5. Fajar (Mode Instruktur) memberi nilai, mengunci penilaian, dan mengunggah SK Kelulusan
        $this->flushSession();
        $this->actingAs($uMot)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/nilai/{$pen->id}", [
                'afektif' => 85, 'tugas' => 80, 'tes' => 82, 'hafalan' => 80, 'psikomotorik' => 84,
            ])->assertRedirect();
        $this->actingAs($uMot)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/{$pBerjalan->id}/kunci")->assertRedirect();
        $this->actingAs($uMot)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/{$pBerjalan->id}/sk-kelulusan", [
                'sk_kelulusan' => $this->pdf('sk_lulus.pdf'),
            ])->assertRedirect();

        // 6. Komisariat di /pengajuan-lk1 (masih tinjau_laporan) melihat form unggah Sertifikat LK I dan mengunggahnya
        $this->flushSession();
        $this->actingAs($uKom)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('Unggah Sertifikat LK I Peserta Lulus')
            ->assertSee('Peserta Pemulihan');

        $sert = Sertifikat::where('kader_id', $pen->fresh()->kader_id)->where('jenjang', 'LK I')->firstOrFail();
        $this->actingAs($uKom)->post("/pengajuan-lk1/sertifikat/{$sert->id}", [
            'berkas' => $this->pdf('sert_lk1.pdf'),
        ])->assertRedirect();

        // 7. Admin PA menyetujui laporan akhir -> LK I selesai & Berita Acara terbit
        $this->flushSession();
        $this->actingAs($pa)->post("/pengajuan-lk1/{$pBerjalan->id}/tinjau", [
            'keputusan' => 'setuju',
        ])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_SELESAI, $pBerjalan->fresh()->status);
        $this->assertNotNull($pBerjalan->fresh()->berita_acara_berkas_id);
    }

    public function test_delapan_revisi_menu_badko_agenda_notulensi_kalender_dan_pemateri(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $kFajar = $this->buatKader($kom, ['nama' => 'Fajar Ramadhan', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uFajar = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kFajar->id, 'nama' => 'Fajar Ramadhan', 'username' => 'fajar.ramadhan']);

        $k1 = $this->buatKader($kom, ['nama' => 'Kader Satu']);
        $u1 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $k1->id]);
        $k2 = $this->buatKader($kom, ['nama' => 'Kader Dua']);
        $u2 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $k2->id]);
        $k3 = $this->buatKader($kom, ['nama' => 'Kader Tiga']);
        $this->buatUser(User::ROLE_KADER, ['kader_id' => $k3->id]);

        Materi::create(['kategori' => Materi::KATEGORI_UPGRADING, 'nama' => 'Ideopolitorstratak', 'urutan' => 1, 'aktif' => true]);

        // 1 & 3: Menu Jadwal pelatihan BPL & Input sertifikat Admin PA dihapus dari sidebar
        $this->actingAs($bpl)->get('/beranda')->assertOk()->assertDontSee('Jadwal pelatihan');
        $this->actingAs($bpl)->get('/jadwal-pelatihan')->assertNotFound();
        $this->actingAs($pa)->get('/beranda')->assertOk()->assertDontSee('Input sertifikat');
        $this->actingAs($pa)->get('/sertifikat/tambah')->assertRedirect('/kader');
        $this->actingAs($pa)->get("/sertifikat/tambah?kader_id={$k1->id}")->assertOk()->assertSee('Pelaksana Latihan');

        // 2: LK III terkunci menjadi Badko (bukan Cabang) di Surat Mandat, Sertifikat, & Riwayat Pengelolaan
        Sertifikat::create(['kader_id' => $k1->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2024, 'status' => 'sertifikat']);
        $this->actingAs($u1)->post('/surat-mandat', [
            'jenjang' => 'LK III',
            'penyelenggara' => 'Cabang Jabodetabeka-Banten',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');
        $this->assertEquals('Badko Jabodetabeka-Banten', SuratMandat::latest('id')->firstOrFail()->penyelenggara);

        $this->actingAs($pa)->post('/sertifikat', [
            'kader_id' => $k1->id,
            'jenjang' => 'LK III',
            'pelaksana_nama' => 'Cab. Jawa Barat',
            'tahun' => 2026,
            'berkas' => $this->pdf('lk3.pdf'),
        ])->assertRedirect();
        $this->assertEquals('Badko Jawa Barat', Sertifikat::where('kader_id', $k1->id)->where('jenjang', 'LK III')->firstOrFail()->pelaksana);

        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post('/riwayat-pengelolaan', [
            'jenjang' => 'LK III',
            'peran' => 'Pemateri',
            'pelaksana' => 'Cab. Jabodetabeka',
            'tanggal_mulai' => '2026-05-10',
            'sk_berkas' => $this->pdf('sk_lk3.pdf'),
        ])->assertRedirect('/riwayat-pengelolaan');
        $this->assertEquals('Badko Jabodetabeka', RiwayatPengelolaan::latest('id')->firstOrFail()->pelaksana);

        // 8: Admin PA membuat agenda Upgrading dengan Fajar sebagai Pemateri -> Fajar tidak masuk penerima & tidak dapat box konfirmasi
        Notifikasi::query()->delete();
        $this->flushSession();
        $tglKalender1 = now()->copy()->addMonthNoOverflow()->startOfMonth()->addDays(5);
        $tglKalender2 = $tglKalender1->copy()->addDay();
        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_UPGRADING,
            'sub' => 'Ideopolitorstratak',
            'tanggal' => $tglKalender1->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:30',
            'tempat' => 'Cikpos',
            'pemateri_tipe' => 'instruktur',
            'pemateri_kader_id' => $kFajar->id,
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');

        $agFajar = Agenda::where('judul', 'Upgrading: Ideopolitorstratak')->firstOrFail();
        $this->assertDatabaseMissing('agenda_penerima', ['agenda_id' => $agFajar->id, 'kader_id' => $kFajar->id]);
        $this->assertDatabaseMissing('notifikasi', ['user_id' => $uFajar->id, 'tautan' => '/agenda']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uFajar->id, 'tautan' => '/jadwal-memandu']);

        // Fajar di Mode Instruktur tidak melihat box konfirmasi & tidak bisa POST konfirmasi
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/agenda')
            ->assertOk()
            ->assertDontSee('Status konfirmasi Anda:');
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/agenda/{$agFajar->id}/konfirmasi", ['konfirmasi' => 'hadir'])
            ->assertForbidden();

        // Agenda lain (tanpa Fajar sebagai pemateri): di Mode Instruktur tetap sembunyi, di Mode Kader baru muncul!
        $this->flushSession();
        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_DISKUSI,
            'judul' => 'Diskusi Kebangsaan',
            'tanggal' => $tglKalender2->format('Y-m-d'),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Sekretariat',
            'pemateri_tipe' => 'tanpa',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');
        $agLain = Agenda::where('judul', 'Diskusi Kebangsaan')->firstOrFail();

        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/agenda')->assertOk()->assertDontSee('Status konfirmasi Anda:');
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/agenda/{$agLain->id}/konfirmasi", ['konfirmasi' => 'hadir'])->assertForbidden();

        $this->flushSession();
        $this->actingAs($uFajar)->get('/agenda')
            ->assertOk()
            ->assertSee('Apakah kamu yakin akan hadir?')
            ->assertSee('Apakah kamu yakin tidak hadir?');

        // 4: Kader 1 konfirmasi Hadir -> box konfirmasi hilang & tidak bisa di-undo ke Tidak Hadir
        $this->flushSession();
        $this->actingAs($u1)->get('/agenda')
            ->assertOk()
            ->assertSee('Apakah kamu yakin akan hadir?')
            ->assertSee('Apakah kamu yakin tidak hadir?');

        $this->actingAs($u1)->post("/agenda/{$agFajar->id}/konfirmasi", ['konfirmasi' => 'hadir'])->assertRedirect();
        $this->actingAs($u1)->post("/agenda/{$agFajar->id}/konfirmasi", ['konfirmasi' => 'tidak_hadir', 'alasan' => 'Berubah pikiran'])
            ->assertRedirect()
            ->assertSessionHas('galat');
        $this->assertEquals('hadir', AgendaPenerima::where('agenda_id', $agFajar->id)->where('kader_id', $k1->id)->value('konfirmasi'));

        // Kader 2 konfirmasi Tidak Hadir (boleh dengan alasan)
        $this->actingAs($u2)->post("/agenda/{$agFajar->id}/konfirmasi", ['konfirmasi' => 'tidak_hadir', 'alasan' => 'Sakit'])->assertRedirect();

        // 5: Instruktur wajib isi Poin Penting & Tindak Lanjut pada Notulensi & Berita Acara
        $this->flushSession();
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/agenda/{$agFajar->id}/notulensi", [
                'mode' => 'terbitkan',
                'ringkasan' => 'Ringkasan ada tapi poin penting dan tindak lanjut kosong.',
            ])->assertSessionHasErrors(['poin_penting', 'tindak_lanjut']);

        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/agenda/{$agFajar->id}/notulensi", [
                'mode' => 'terbitkan',
                'ringkasan' => 'Materi Ideopolitorstratak tersampaikan dengan baik.',
                'poin_penting' => 'Pemetaan kondisi sosial dan strategi gerakan.',
                'tindak_lanjut' => 'Penyusunan kajian lanjutan komisariat.',
            ])->assertRedirect();

        // 6: Tab Riwayat & Selesai menghitung Tidak Hadir secara akurat (3 sasaran: 1 hadir, 2 tidak hadir — termasuk yang belum konfirmasi)
        $rekap = $agFajar->fresh(['penerima'])->ringkasanKehadiran();
        $this->assertEquals(3, $rekap['sasaran']);
        $this->assertEquals(1, $rekap['hadir']);
        $this->assertEquals(2, $rekap['tidak_hadir']);
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/agenda?tampilan=riwayat')
            ->assertOk()
            ->assertSee('Upgrading: Ideopolitorstratak')
            ->assertSee('Hadir:')
            ->assertSee('Tidak Hadir:');

        // 7: Kalender mencatat SEMUA agenda (Terlaksana/Hijau, Proses/Kuning, Batal/Merah, Terjadwal/Abu-abu)
        $agBatal = Agenda::create([
            'jenis' => Agenda::JENIS_KAJIAN,
            'sub' => 'Kajian',
            'judul' => 'Kajian Dibatalkan',
            'tanggal' => $tglKalender1->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'tempat' => 'Aula',
            'status' => Agenda::STATUS_DIBATALKAN,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);
        $agProses = Agenda::create([
            'jenis' => Agenda::JENIS_KAJIAN,
            'sub' => 'Kajian',
            'judul' => 'Kajian Menunggu BPL',
            'tanggal' => $tglKalender2->format('Y-m-d'),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'tempat' => 'Ruang BPL',
            'status' => Agenda::STATUS_MENUNGGU_BPL,
            'pembuat_id' => $uFajar->id,
            'pembuat_role' => User::ROLE_INSTRUKTUR,
            'pemateri_kader_id' => $kFajar->id,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);

        $this->assertEquals('terlaksana', $agFajar->fresh()->kategoriKalender()['kode']);
        $this->assertEquals('batal', $agBatal->kategoriKalender()['kode']);
        $this->assertEquals('proses', $agProses->kategoriKalender()['kode']);
        $this->assertEquals('terjadwal', $agLain->kategoriKalender()['kode']);

        $this->flushSession();
        $this->actingAs($pa)->get('/agenda?tampilan=kalender&bulan='.$tglKalender1->format('Y-m'))
            ->assertOk()
            ->assertSee('Hijau: Terlaksana')
            ->assertSee('Kuning: Proses')
            ->assertSee('Merah: Batal')
            ->assertSee('Abu-abu: Terjadwal')
            ->assertSee('Upgrading: Ideopolitorstratak')
            ->assertSee('Diskusi Kebangsaan')
            ->assertSee('Kajian Dibatalkan')
            ->assertSee('Kajian Menunggu BPL');
    }

    public function test_sembilan_revisi_wib_absensi_agenda_mandat_dan_lonceng(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $kIns = $this->buatKader($kom, ['nama' => 'Fajar Ramadhan', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uIns = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kIns->id, 'nama' => 'Fajar Ramadhan']);

        $kLk1 = $this->buatKader($kom, ['nama' => 'Kader Baru LK1', 'jenis_kelamin' => 'L']);
        Sertifikat::create(['kader_id' => $kLk1->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2025, 'status' => 'sertifikat']);
        $uLk1 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kLk1->id]);

        $kLk2 = $this->buatKader($kom, ['nama' => 'Rizky Pratama', 'jenis_kelamin' => 'L']);
        Sertifikat::create(['kader_id' => $kLk2->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2023, 'status' => 'sertifikat']);
        Sertifikat::create(['kader_id' => $kLk2->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2025, 'status' => 'sertifikat']);
        $uLk2 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kLk2->id]);

        // 1, 4, 5: Dashboard Admin PA pakai WIB (bukan input type=time), opsi "Pemateri Luar",
        // ada "Rapat Koordinasi", TIDAK ada "Rapat Harian" & "Latihan Kader II"
        $this->actingAs($pa)->get('/agenda')
            ->assertOk()
            ->assertDontSee('type="time"', false)
            ->assertSee('Jam Mulai (WIB)')
            ->assertSee('Pemateri Luar')
            ->assertDontSee('Pemateri lain (bukan instruktur)')
            ->assertSee('Rapat Koordinasi')
            ->assertDontSee('Rapat Harian (Format Berita Acara)')
            ->assertDontSee('Latihan Kader II (LK II Cabang)');

        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'judul' => 'Coba Rahar PA',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekre',
        ])->assertSessionHasErrors('jenis');

        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_LK2,
            'judul' => 'Coba LK2 PA',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekre',
        ])->assertSessionHasErrors('jenis');

        $this->actingAs($pa)->post('/agenda', [
            'jenis' => Agenda::JENIS_RAPAT_KOORDINASI,
            'judul' => 'Rakor Bidang PA Cabang',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekre',
            'pemateri_tipe' => 'tanpa',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');
        $this->assertDatabaseHas('agenda', ['jenis' => Agenda::JENIS_RAPAT_KOORDINASI, 'judul' => 'Rakor Bidang PA Cabang']);

        // 6: Dashboard Admin BPL tidak ada opsi LK II (tetap ada Rapat Harian)
        $this->actingAs($bpl)->get('/agenda')
            ->assertOk()
            ->assertSee('Rapat Harian (Format Berita Acara)')
            ->assertDontSee('Latihan Kader II (LK II Cabang)');
        $this->actingAs($bpl)->post('/agenda', [
            'jenis' => Agenda::JENIS_LK2,
            'judul' => 'Coba LK2 BPL',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekre',
        ])->assertSessionHasErrors('jenis');

        // 3: Deskripsi pemateri cukup "Fajar Ramadhan (Instruktur)" (bukan Instruktur BPL)
        $agIns = Agenda::create([
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'NDP',
            'judul' => 'Follow Up: NDP',
            'tanggal' => now()->subDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Aula',
            'status' => Agenda::STATUS_SELESAI,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'pemateri_kader_id' => $kIns->id,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
            'absensi_disahkan_at' => now(),
            'selesai_at' => now(),
        ]);
        $this->assertEquals('Fajar Ramadhan (Instruktur)', $agIns->fresh('pemateriKader')->namaPemateri());

        // 2: Absensi & Nilai -> agenda sudah disahkan masuk section Riwayat klik-detail (tidak tampil di form aktif)
        $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/absensi-nilai')
            ->assertOk()
            ->assertSee('Riwayat Absensi Sudah Disahkan')
            ->assertSee('Lihat Detail')
            ->assertDontSee('Simpan Progres Verifikasi');

        // 7: Filter historis Surat Mandat Training
        // Baru LK I -> boleh LK II & LPP, TIDAK boleh LK III & SC
        $this->assertEquals(['LK II', 'LPP'], SuratMandat::jenjangTersediaUntuk($kLk1));
        $this->actingAs($uLk1)->post('/surat-mandat', [
            'jenjang' => 'LK III',
            'penyelenggara' => 'Jabodetabeka',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
        ])->assertSessionHasErrors('jenjang');
        $this->actingAs($uLk1)->post('/surat-mandat', [
            'jenjang' => 'SC',
            'penyelenggara' => 'Bekasi',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
        ])->assertSessionHasErrors('jenjang');

        // Sudah lulus LK II (seperti Rizky) -> TIDAK boleh ajukan LK II lagi, boleh LK III, SC, LPP
        $this->assertEquals(['LK III', 'SC', 'LPP'], SuratMandat::jenjangTersediaUntuk($kLk2));
        $this->actingAs($uLk2)->post('/surat-mandat', [
            'jenjang' => 'LK II',
            'penyelenggara' => 'Bekasi',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
        ])->assertSessionHasErrors('jenjang');

        // 9: Menu sidebar Notifikasi dihapus untuk seluruh peran, lonceng dropdown tetap hadir
        $this->actingAs($pa)->get('/beranda')
            ->assertOk()
            ->assertSee('Lihat semua riwayat notifikasi')
            ->assertDontSee('<span class="truncate">Notifikasi</span>', false);
    }
}
