<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class KaderBerkasPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $adminPa;
    private User $superAdmin;
    private User $adminBpl;
    private Komisariat $kom;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_docs');

        $this->kom = Komisariat::create([
            'nomor' => 1,
            'nama' => 'KOMISARIAT STEBI GLOBAL MULIA',
            'kampus' => 'STEBI Global Mulia',
            'aktif' => true,
        ]);

        $this->superAdmin = User::create([
            'username' => 'sa.test',
            'nama' => 'Super Admin',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $this->adminPa = User::create([
            'username' => 'pa.test',
            'nama' => 'Admin PA',
            'role' => User::ROLE_ADMIN_PA,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $this->adminBpl = User::create([
            'username' => 'bpl.test',
            'nama' => 'Admin BPL',
            'role' => User::ROLE_ADMIN_BPL,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);
    }

    private function buatPdfPalsu(string $nama = 'sertifikat.pdf', bool $validHeader = true): UploadedFile
    {
        $konten = $validHeader
            ? "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF"
            : "Ini sebenarnya file teks biasa yang diganti ekstensi menjadi .pdf";

        return UploadedFile::fake()->createWithContent($nama, $konten);
    }

    public function test_tambah_kader_otomatis_buat_akun_dan_notifikasi_super_admin(): void
    {
        // Tambah kader tanpa NIK wajib ditolak
        $this->actingAs($this->adminPa)->post('/kader', [
            'nama' => 'Tanpa NIK',
            'nim' => '2401000',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Utara',
            'kampus' => 'STEBI Global Mulia',
            'fakultas' => 'Ekonomi',
            'jurusan' => 'Perbankan Syariah',
            'komisariat_id' => $this->kom->id,
        ])->assertSessionHasErrors('nik');

        $res = $this->actingAs($this->adminPa)->post('/kader', [
            'nama' => 'Ahmad Fauzi',
            'nik' => '3216011505040009',
            'nim' => '2401001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Utara',
            'hp' => '081234567890',
            'email' => 'ahmad.fauzi@contoh.id',
            'angkatan' => 2024,
            'kampus' => 'STEBI Global Mulia',
            'fakultas' => 'Ekonomi',
            'jurusan' => 'Perbankan Syariah',
            'komisariat_id' => $this->kom->id,
        ]);

        $kader = Kader::where('nim', '2401001')->firstOrFail();
        $res->assertRedirect("/kader/{$kader->id}");
        $res->assertSessionHas('sandi_sementara');

        $this->assertDatabaseHas('users', [
            'username' => 'ahmad.fauzi',
            'role' => User::ROLE_KADER,
            'kader_id' => $kader->id,
            'wajib_ganti_sandi' => true,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->superAdmin->id,
        ]);
    }

    public function test_pesan_validasi_menggunakan_bahasa_indonesia_bukan_kode_mentah(): void
    {
        // Uji username terlalu pendek di /akun -> tidak boleh muncul 'validation.min.string'
        $resAkun = $this->actingAs($this->superAdmin)->post('/akun', [
            'nama' => 'Admin Baru',
            'username' => 'ab',
            'role' => User::ROLE_ADMIN_PA,
            'password_manual' => '123',
        ]);
        $resAkun->assertSessionHasErrors(['username', 'password_manual']);
        $errorsAkun = implode(' ', session('errors')->all());
        $this->assertStringNotContainsString('validation.', $errorsAkun);

        // Uji foto terlalu besar (> 5 MB) di /kader -> tidak boleh muncul 'validation.max.file'
        $fotoBesar = UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg');
        $resKader = $this->actingAs($this->adminPa)->post('/kader', [
            'nama' => 'Kader Foto Besar',
            'nik' => '3216011505040099',
            'nim' => '2409999',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $this->kom->id,
            'foto' => $fotoBesar,
        ]);
        $resKader->assertSessionHasErrors('foto');
        $errorsKader = implode(' ', session('errors')->all());
        $this->assertStringNotContainsString('validation.', $errorsKader);
    }

    public function test_upload_sertifikat_pdf_valid_dan_tolak_file_palsu_serta_aturan_lkk_dan_sc(): void
    {
        $kaderL = Kader::create([
            'nama' => 'Budi Santoso',
            'nim' => '2401010',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'kampus' => 'STEBI',
            'fakultas' => 'FE',
            'jurusan' => 'Manajemen',
            'komisariat_id' => $this->kom->id,
        ]);
        $akunKader = User::create([
            'username' => 'budi.santoso',
            'nama' => $kaderL->nama,
            'role' => User::ROLE_KADER,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
            'kader_id' => $kaderL->id,
        ]);

        // 1. Tolak LKK untuk kader laki-laki
        $this->actingAs($this->adminPa)->post('/sertifikat', [
            'kader_id' => $kaderL->id,
            'jenjang' => 'LKK',
            'pelaksana_nama' => 'Bekasi',
            'tahun' => 2025,
            'berkas' => $this->buatPdfPalsu('lkk.pdf', true),
        ])->assertSessionHasErrors('jenjang');

        // 2. Tolak file teks palsu yang diberi ekstensi .pdf (validasi magic bytes %PDF-)
        $this->actingAs($this->adminPa)->post('/sertifikat', [
            'kader_id' => $kaderL->id,
            'jenjang' => 'SC',
            'pelaksana_nama' => 'Bekasi',
            'tahun' => 2026,
            'berkas' => $this->buatPdfPalsu('palsu.pdf', false),
        ])->assertSessionHasErrors('berkas');

        // 3. Unggah PDF asli untuk SC -> otomatis jadi Instruktur + notifikasi 3 pihak
        $this->actingAs($this->adminPa)->post('/sertifikat', [
            'kader_id' => $kaderL->id,
            'jenjang' => 'SC',
            'pelaksana_nama' => 'Bekasi',
            'tahun' => 2026,
            'berkas' => $this->buatPdfPalsu('sc_asli.pdf', true),
        ])->assertRedirect("/kader/{$kaderL->id}");

        $kaderL->refresh();
        $this->assertTrue($kaderL->is_instruktur);
        $this->assertTrue($kaderL->instruktur_aktif);

        $sert = Sertifikat::with('berkas')->where('kader_id', $kaderL->id)->firstOrFail();
        $this->assertEquals('Cab. Bekasi', $sert->pelaksana);
        $this->assertNotNull($sert->berkas);
        Storage::disk('private_docs')->assertExists($sert->berkas->path);

        // Notifikasi terkirim ke Kader, Admin BPL, dan Super Admin
        $this->assertDatabaseHas('notifikasi', ['user_id' => $akunKader->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->adminBpl->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->superAdmin->id]);

        // 4. Otorisasi unduh berkas privat: pemilik & Admin PA boleh (200), Super Admin ditolak (403)
        $this->actingAs($akunKader)->get("/berkas/sertifikat/{$sert->id}")->assertOk();
        $this->actingAs($this->adminPa)->get("/berkas/sertifikat/{$sert->id}?unduh=1")->assertOk();
        $this->actingAs($this->superAdmin)->get("/berkas/sertifikat/{$sert->id}")->assertForbidden();

        // 5. Hapus sertifikat ikut menghapus file fisik PDF (anti orphan file)
        $pathFisik = $sert->berkas->path;
        $this->actingAs($this->adminPa)->delete("/sertifikat/{$sert->id}")->assertRedirect();
        Storage::disk('private_docs')->assertMissing($pathFisik);
        $this->assertFalse($kaderL->fresh()->is_instruktur);
    }

    public function test_impor_dan_ekspor_excel_kader_memisahkan_baris_valid_dan_gagal(): void
    {
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Data Kader');
        $ws->fromArray([
            ['Nama', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan'],
            ['Siti Aminah', '2402001', 'P', 'Tambun', 'Akuntansi', 'FE', 'STEBI Global Mulia', '1', '0812345', 'siti@contoh.id', '2024'],
            ['Baris Gagal', '2402001', 'X', 'Tambun', 'TI', 'FT', 'STEBI', '999', '', 'bukan-email', '2024'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'impor_kader_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $upload = new UploadedFile($tmpPath, 'impor.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->actingAs($this->adminPa)->post('/kader/impor', [
            'file_excel' => $upload,
        ]);

        $res->assertRedirect('/kader');
        $res->assertSessionHas('hasil_impor');

        $hasil = session('hasil_impor');
        $this->assertCount(1, $hasil['berhasil']);
        $this->assertCount(1, $hasil['gagal']);
        $this->assertDatabaseHas('kader', ['nim' => '2402001', 'nama' => 'Siti Aminah']);
        $this->assertDatabaseHas('users', ['username' => 'siti.aminah']);

        @unlink($tmpPath);

        // Uji ekspor Excel menghasilkan file .xlsx valid
        $ekspor = $this->actingAs($this->adminPa)->post('/kader/ekspor', [
            'komisariat_ids' => [$this->kom->id],
        ]);
        $ekspor->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $ekspor->headers->get('Content-Type')
        );
    }
}
