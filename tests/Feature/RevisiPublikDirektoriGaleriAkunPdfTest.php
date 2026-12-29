<?php

namespace Tests\Feature;

use App\Models\Berkas;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\User;
use App\Services\BerkasService;
use App\Support\FormatTeks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisiPublikDirektoriGaleriAkunPdfTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenggunaDasar(): array
    {
        $kom = Komisariat::create([
            'nomor' => 1,
            'nama' => 'Komisariat (P) Universitas Pelita Bangsa',
            'kampus' => 'Universitas Pelita Bangsa',
            'aktif' => true,
        ]);

        $sa = User::create([
            'username' => 'sa_uji',
            'nama' => 'Super Admin',
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $pa = User::create([
            'username' => 'pa_uji',
            'nama' => 'Admin Pembinaan Anggota',
            'role' => User::ROLE_ADMIN_PA,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $bpl = User::create([
            'username' => 'bpl_uji',
            'nama' => 'Admin BPL',
            'role' => User::ROLE_ADMIN_BPL,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $komUser = User::create([
            'username' => 'kom_uji',
            'nama' => 'Komisariat UPB',
            'role' => User::ROLE_KOMISARIAT,
            'komisariat_id' => $kom->id,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        return [$kom, $sa, $pa, $bpl, $komUser];
    }

    public function test_halaman_publik_memuat_teks_revisi_direktori_struktural_dan_galeri_di_atas_footer(): void
    {
        $res = $this->get('/');
        $res->assertOk()
            // Poin 1: Materi LK I, Jenjang, Jenis Kegiatan, Sambutan
            ->assertSee('Nilai-nilai Dasar Perjuangan (NDP)')
            ->assertSee('Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)')
            ->assertSee('Kepemimpinan, Manajemen, dan Organisasi (KMO)')
            ->assertSee('Kerangka nilai keislaman fundamental yang menjadi landasan teologis')
            ->assertSee('Latihan Kader I (Basic Training) yang diadakan oleh Komisariat')
            ->assertSee('Latihan Kader II (Intermediate Training) yang diadakan oleh Cabang')
            ->assertSee('Latihan Kader III (Advance Training) yang diadakan oleh Badan Koordinasi (BADKO)')
            ->assertSee('Agenda pembinaan lanjutan pasca-Latihan Kader I (LK I)')
            ->assertSee('Kegiatan peningkatan kapasitas, wawasan, atau keterampilan spesifik kader')
            ->assertSee('Ruang dialektika rutin antar-kader untuk membedah isu keislaman')
            ->assertSee('Sambutan Ihsan Nur Hidayatullah')
            // Poin 2: Direktori Instruktur & Struktural BPL (tanpa tombol Ajukan sebagai Pemateri)
            ->assertSee('Bagan Struktural')
            ->assertSee('Direktori Instruktur')
            ->assertSee('Cari per Sindikat')
            ->assertSee('Faris Muammar')
            ->assertSee('Nabila Syahara Afianti')
            ->assertSee('Husni Kurniawan')
            ->assertDontSee('Ajukan sebagai Pemateri')
            ->assertDontSee('Buka dashboard')
            // Poin 4: Galeri Kegiatan Publik
            ->assertSee('id="galeri-kegiatan"', false)
            ->assertSee('Galeri Kegiatan');

        // Pastikan Galeri Kegiatan berada di bawah #surat-permohonan dan tepat di atas <footer
        $html = (string) $res->getContent();
        $posBantuan = strpos($html, 'id="surat-permohonan"');
        $posGaleri = strpos($html, 'id="galeri-kegiatan"');
        $posFooter = strpos($html, '<footer class="pb-kaki"');
        $this->assertNotFalse($posBantuan);
        $this->assertNotFalse($posGaleri);
        $this->assertNotFalse($posFooter);
        $this->assertLessThan($posGaleri, $posBantuan);
        $this->assertLessThan($posFooter, $posGaleri);
    }

    public function test_foto_instruktur_publik_hanya_terbuka_untuk_instruktur_aktif(): void
    {
        Storage::fake('private_docs');
        [$kom, $sa] = $this->buatPenggunaDasar();
        $berkasService = app(BerkasService::class);
        $jpgBytes = "\xFF\xD8\xFF\xE0".str_repeat('A', 64);

        $fotoIns = $berkasService->simpanDariKonten($jpgBytes, 'ins.jpg', 'image/jpeg', 'jpg', $sa);
        $fotoBiasa = $berkasService->simpanDariKonten($jpgBytes, 'kader.jpg', 'image/jpeg', 'jpg', $sa);

        $instruktur = Kader::create([
            'nama' => 'Yogi Ananda',
            'nim' => 'INS001',
            'nik' => '3216000000000001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
            'foto_berkas_id' => $fotoIns->id,
        ]);

        $kaderBiasa = Kader::create([
            'nama' => 'Kader Reguler',
            'nim' => 'KDR002',
            'nik' => '3216000000000002',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'is_instruktur' => false,
            'instruktur_aktif' => false,
            'foto_berkas_id' => $fotoBiasa->id,
        ]);

        $this->get(route('publik.instruktur.foto', $instruktur))->assertOk();
        $this->get(route('publik.instruktur.foto', $kaderBiasa))->assertNotFound();
    }

    public function test_topbar_avatar_sinkron_foto_profil_dan_pratinjau_pdf_menggunakan_pdfjs(): void
    {
        Storage::fake('private_docs');
        [$kom, $sa] = $this->buatPenggunaDasar();
        $berkasService = app(BerkasService::class);
        $jpgBytes = "\xFF\xD8\xFF\xE0".str_repeat('B', 64);
        $foto = $berkasService->simpanDariKonten($jpgBytes, 'profil.jpg', 'image/jpeg', 'jpg', $sa);

        $kader = Kader::create([
            'nama' => 'Faris Muammar',
            'nim' => 'KDR010',
            'nik' => '3216000000000010',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'foto_berkas_id' => $foto->id,
        ]);

        $userKader = User::create([
            'username' => 'faris_uji',
            'nama' => 'Faris Muammar',
            'role' => User::ROLE_KADER,
            'kader_id' => $kader->id,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        // Topbar menampilkan foto profil kader + skrip PDF.js (tanpa iframe PDF broken di mobile)
        $resProfil = $this->actingAs($userKader)->get('/profil')->assertOk();
        $resProfil->assertSee('/berkas/foto/'.$kader->id, false)
            ->assertSee('js/pdf-modal-viewer.js', false)
            ->assertSee('x-ref="kanvasPdf"', false)
            ->assertDontSee('<iframe :src="pdfUrl"', false);

        // User kader dapat mengakses berkas fotonya sendiri (200)
        $this->actingAs($userKader)->get('/berkas/foto/'.$kader->id)->assertOk();
    }

    public function test_cms_galeri_publik_url_saja_dan_otorisasi_tiga_admin(): void
    {
        [$kom, $sa, $pa, $bpl, $komUser] = $this->buatPenggunaDasar();

        // Super Admin (Master Data), Admin Pembinaan Anggota & Admin BPL (Profil & Struktur) melihat tab Galeri
        $this->actingAs($sa)->get('/master?tab=galeri')->assertOk()->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false);
        $this->actingAs($pa)->get('/profil-struktur?tab=galeri')->assertOk()->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false);
        $this->actingAs($bpl)->get('/profil-struktur?tab=galeri')->assertOk()->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false);

        // Komisariat ditolak (403)
        $this->actingAs($komUser)->post('/galeri-publik', ['items' => []])->assertForbidden();

        // Admin Pembinaan Anggota menyimpan link foto & video YouTube
        $this->actingAs($pa)->post('/galeri-publik', [
            'items' => [
                [
                    'urutan' => 1,
                    'publish' => '1',
                    'tipe' => 'image',
                    'judul' => 'Pelantikan Pengurus HMI Bekasi',
                    'url' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=900&q=80',
                ],
                [
                    'urutan' => 2,
                    'publish' => '1',
                    'tipe' => 'video',
                    'judul' => 'Dokumentasi Video LK I',
                    'url' => 'https://youtu.be/dQw4w9WgXcQ',
                ],
                [
                    'urutan' => 3,
                    'publish' => '0',
                    'tipe' => 'image',
                    'judul' => 'Item Draf Tidak Tayang',
                    'url' => 'https://images.unsplash.com/photo-1517486808906-6ca8b3f04846',
                ],
            ],
        ])->assertRedirect();

        $this->get('/')->assertOk()
            ->assertSee('Pelantikan Pengurus HMI Bekasi')
            ->assertSee('Dokumentasi Video LK I')
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertDontSee('Item Draf Tidak Tayang');
    }

    public function test_kapitalisasi_puebi_otomatis_dan_label_pembinaan_anggota(): void
    {
        $this->assertSame('Teknik Informatika', FormatTeks::titleCasePuebi('Teknik informatika'));
        $this->assertSame('Fakultas Ekonomi dan Bisnis', FormatTeks::titleCasePuebi('fakultas ekonomi dan bisnis'));
        $this->assertSame('Universitas Pelita Bangsa (UPB)', FormatTeks::titleCasePuebi('universitas pelita bangsa (upb)'));
        $this->assertSame('Lalu Ahmad Hilmi Fadli', FormatTeks::titleCasePuebi('Lalu ahmad hilmi fadli'));
        $this->assertSame('STEBI Global Mulia Cikarang', FormatTeks::titleCasePuebi('stebi global mulia cikarang'));

        [$kom, $sa, $pa] = $this->buatPenggunaDasar();

        $this->assertSame('Admin Pembinaan Anggota', User::labelPeran(User::ROLE_ADMIN_PA));

        // Input kader dengan huruf kecil tidak seragam otomatis diseragamkan PUEBI saat disimpan
        $this->actingAs($pa)->post('/kader', [
            'nama' => 'achmad rasyid',
            'nik' => '3216000000000099',
            'nim' => 'NIM99001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'kab. bekasi',
            'alamat' => 'Cikarang Barat',
            'kampus' => 'universitas pelita bangsa (upb)',
            'fakultas' => 'fakultas teknik dan ilmu komputer',
            'jurusan' => 'teknik informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ])->assertRedirect();

        $this->assertDatabaseHas('kader', [
            'nim' => 'NIM99001',
            'nama' => 'Achmad Rasyid',
            'tempat_lahir' => 'Kab. Bekasi',
            'kampus' => 'Universitas Pelita Bangsa (UPB)',
            'fakultas' => 'Fakultas Teknik dan Ilmu Komputer',
            'jurusan' => 'Teknik Informatika',
        ]);
    }

    public function test_super_admin_ekspor_pdf_data_akun_kader_dengan_filter_dan_rbac(): void
    {
        [$kom, $sa, $pa, $bpl, $komUser] = $this->buatPenggunaDasar();

        $k1 = Kader::create([
            'nama' => 'Kader Aktif Satu',
            'nim' => 'AK001',
            'nik' => '3216000000000101',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        User::create([
            'username' => 'kader.aktif1',
            'nama' => 'Kader Aktif Satu',
            'role' => User::ROLE_KADER,
            'kader_id' => $k1->id,
            'password' => 'SandiKader123',
            'aktif' => true,
            'wajib_ganti_sandi' => true,
        ]);

        // Non-Super Admin ditolak 403
        $this->actingAs($pa)->get('/akun/ekspor-pdf')->assertForbidden();
        $this->actingAs($bpl)->get('/akun/ekspor-pdf')->assertForbidden();
        $this->actingAs($komUser)->get('/akun/ekspor-pdf')->assertForbidden();

        // Super Admin melihat tombol Ekspor PDF Akun di /akun
        $this->actingAs($sa)->get('/akun')
            ->assertOk()
            ->assertSee('Ekspor PDF Akun')
            ->assertSee('Admin Pembinaan Anggota');

        // Super Admin mengunduh PDF daftar akun kader dengan filter status & komisariat
        $resPdf = $this->actingAs($sa)->get('/akun/ekspor-pdf?role=kader&status=aktif&komisariat_id='.$kom->id);
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());

        // Mode pratinjau inline juga menghasilkan PDF valid
        $resLihat = $this->actingAs($sa)->get('/akun/ekspor-pdf?role=kader&status=belum_ganti_sandi&mode=lihat');
        $resLihat->assertOk();
        $this->assertStringContainsString('inline;', (string) $resLihat->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $resLihat->getContent());
    }
}
