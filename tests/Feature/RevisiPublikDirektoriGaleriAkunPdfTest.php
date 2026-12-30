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
        Pengurus::create(['bidang' => 'pa', 'jabatan' => 'Ketua Bidang Pembinaan Anggota', 'nama' => 'Ketua PA Uji', 'urutan' => 1]);
        Pengurus::create(['bidang' => 'pa', 'jabatan' => 'Sekretaris Bidang Pembinaan Anggota', 'nama' => 'Sekretaris PA Uji', 'urutan' => 2]);

        $res = $this->get('/');
        $res->assertOk()
            // Poin 1 & 2: Materi LK I, Sambutan "Sambutan", Follow Up revisi, Jenjang Formal & Non-Formal
            ->assertSee('<h2 id="judul-sambutan">Sambutan</h2>', false)
            ->assertSee('Ihsan Nur Hidayatullah')
            ->assertSee('Nilai-nilai Dasar Perjuangan (NDP)')
            ->assertSee('Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)')
            ->assertSee('Kepemimpinan, Manajemen, dan Organisasi (KMO)')
            ->assertSee('Training Formal')
            ->assertSee('Latihan Non-Formal')
            ->assertSee('Latihan Kader I (Basic Training) yang diadakan oleh Komisariat')
            ->assertSee('Latihan Kader II (Intermediate Training) yang diadakan oleh Cabang')
            ->assertSee('Latihan Kader III (Advance Training) yang diadakan oleh Badan Koordinasi (BADKO)')
            ->assertSee('Pelatihan untuk mencetak pengelola latihan dan pemateri agar mampu menyusun serta menyampaikan kurikulum perkaderan sesuai pedoman.')
            ->assertSee('Training berjenjang khusus kader perempuan (HMI-Wati) yang berfokus pada kepemimpinan, analisis gender, dan peran keperempuanan.')
            ->assertSee('Badan khusus di dalam tubuh HMI yang berfungsi mewadahi serta mengembangkan minat, bakat, keilmuan, dan keahlian profesional kader sesuai bidang spesifiknya.')
            ->assertSee('Agenda pembinaan lanjutan pasca-Training untuk menjaga kesinambungan pemahaman materi.')
            ->assertSee('Himpunan Mahasiswa Islam')
            ->assertSee('Cabang (P) Kab. Bekasi')
            ->assertDontSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik')
            ->assertDontSee('Laman Resmi Perkaderan')
            ->assertSee('pb-menu-liquid', false)
            ->assertSee('pb-menu-thumb', false)
            ->assertSee('pb-shimmer', false)
            ->assertSee('pb-kepala-box', false)
            ->assertSee('pb-subkepala-box', false)
            ->assertSee('pb-lk1-hero-box', false)
            ->assertSee("pilihHalaman('beranda')", false)
            ->assertSee("pilihHalaman('tentang-lk1')", false)
            ->assertSee("pilihHalaman('bantuan-surat')", false)
            ->assertSee('tampilProfilIns: false', false)
            ->assertSee('class="pb-kartu pb-alur-kartu"', false)
            ->assertSee('class="pb-jenis-kegiatan"', false)
            ->assertSee('bplkab.bekasisatu@gmail.com')
            ->assertSee('@hmikabupatenbekasi')
            ->assertSee('@bplkabekasi')
            ->assertSee('data-lambang-hidup', false)
            ->assertSee('Arti di Balik Lambang HMI')
            ->assertSee('pb-spark-burst', false)
            // Poin 3, 6, 7: Tanpa card statistik/navigasi, bagan pohon PA & BPL, Sirojudin Rumadedey, Profil Instruktur & Spesialisasi Sindikat
            ->assertDontSee('class="pb-dir-stats"', false)
            ->assertDontSee('class="pb-dir-nav"', false)
            ->assertSee('pb-org-tree-pa', false)
            ->assertSee('pb-org-tree-bpl', false)
            ->assertSee('<h3>Profil Instruktur</h3>', false)
            ->assertSee('Spesialisasi Sindikat')
            ->assertDontSee('Sindikat Keahlian')
            ->assertDontSee("pilihJenjang('LK II')", false)
            ->assertDontSee("pilihJenjang('SC')", false)
            ->assertSee("pilihJenjang('LK III')", false)
            ->assertSee("pilihJenjang('LKK')", false)
            ->assertSee('Faris Muammar')
            ->assertSee('Sirojudin Rumadedey')
            ->assertSee('Bendahara Umum BPL')
            ->assertSee('Nabila Syahara Afianti')
            ->assertSee('Husni Kurniawan')
            ->assertDontSee('Ajukan sebagai Pemateri')
            ->assertDontSee('Buka dashboard')
            // Poin 4: Galeri Kegiatan hadir dan ditukar di atas Butuh Bantuan (sebelum footer)
            ->assertSee('id="galeri-kegiatan"', false)
            ->assertSee('Galeri Kegiatan');

        // Poin 4: Pastikan urutan #profil -> #galeri-kegiatan -> #surat-permohonan -> footer
        $html = (string) $res->getContent();
        $posProfil = strpos($html, 'id="profil"');
        $posGaleri = strpos($html, 'id="galeri-kegiatan"');
        $posBantuan = strpos($html, 'id="surat-permohonan"');
        $posFooter = strpos($html, '<footer class="pb-kaki"');
        $this->assertNotFalse($posProfil);
        $this->assertNotFalse($posGaleri);
        $this->assertNotFalse($posBantuan);
        $this->assertNotFalse($posFooter);
        $this->assertLessThan($posGaleri, $posProfil);
        $this->assertLessThan($posBantuan, $posGaleri);
        $this->assertLessThan($posFooter, $posBantuan);
    }

    public function test_admin_bpl_kelola_direktori_instruktur_di_database_dan_rbac(): void
    {
        Storage::fake('private_docs');
        [$kom, $sa, $pa, $bpl, $komUser] = $this->buatPenggunaDasar();

        // Admin BPL melihat tab Direktori & Bagan BPL dengan 14 data bawaan termasuk Sirojudin Rumadedey
        $this->actingAs($bpl)->get('/profil-struktur?tab=direktori')
            ->assertOk()
            ->assertSee('Direktori &amp; Bagan BPL', false)
            ->assertSee('Sirojudin Rumadedey')
            ->assertSee('Bendahara Umum BPL');

        // Admin Pembinaan Anggota & Komisariat dilarang mengubah direktori BPL (403)
        $this->actingAs($pa)->post('/direktori-instruktur', ['nama' => 'Ditolak'])->assertForbidden();
        $this->actingAs($komUser)->post('/direktori-instruktur', ['nama' => 'Ditolak'])->assertForbidden();

        // Admin BPL tambah entri baru dengan foto & langsung tampil di halaman publik
        $jpg = UploadedFile::fake()->createWithContent('instruktur.jpg', "\xFF\xD8\xFF\xE0".str_repeat('X', 64));
        $this->actingAs($bpl)->post('/direktori-instruktur', [
            'nama' => 'rahmad hidayat',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'urutan' => 20,
            'tampil_bagan' => '0',
            'aktif' => '1',
            'jenjang_lk2' => 'cabang bandung',
            'jenjang_sc' => 'cabang bekasi',
            'sindikat' => ['Nilai-nilai Dasar Perjuangan (NDP)'],
            'foto' => $jpg,
        ])->assertRedirect('/profil-struktur?tab=direktori');

        $this->assertDatabaseHas('direktori_instruktur', [
            'nama' => 'Rahmad Hidayat',
            'jabatan' => 'Anggota Instruktur',
        ]);

        $entri = \App\Models\DirektoriInstruktur::where('nama', 'Rahmad Hidayat')->firstOrFail();
        $this->get('/')->assertOk()->assertSee('Rahmad Hidayat')->assertSee('Cabang Bandung');
        $this->get(route('publik.direktori.foto', $entri))->assertOk();

        // Admin BPL ubah & hapus
        $this->actingAs($bpl)->put("/direktori-instruktur/{$entri->id}", [
            'nama' => 'Rahmad Hidayat',
            'jabatan' => 'Wakil Bendahara Umum BPL',
            'kelompok_bagan' => 'bendahara_umum',
            'urutan' => 4,
            'tampil_bagan' => '1',
            'aktif' => '1',
            'jenjang_lk2' => 'Cabang Bandung',
            'sindikat' => ['Konstitusi HMI'],
        ])->assertRedirect('/profil-struktur?tab=direktori');
        $this->assertDatabaseHas('direktori_instruktur', ['id' => $entri->id, 'jabatan' => 'Wakil Bendahara Umum BPL', 'tampil_bagan' => true]);

        $this->actingAs($bpl)->delete("/direktori-instruktur/{$entri->id}")->assertRedirect('/profil-struktur?tab=direktori');
        $this->assertDatabaseMissing('direktori_instruktur', ['id' => $entri->id]);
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
        Storage::fake('private_docs');
        [$kom, $sa, $pa, $bpl, $komUser] = $this->buatPenggunaDasar();

        // Super Admin (Master Data), Admin Pembinaan Anggota & Admin BPL (Profil & Struktur) melihat tab Galeri + opsi Pilih dari Perangkat
        $this->actingAs($sa)->get('/master?tab=galeri')->assertOk()
            ->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false)
            ->assertSee('Pilih dari Perangkat');
        $this->actingAs($pa)->get('/profil-struktur?tab=galeri')->assertOk()
            ->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false)
            ->assertSee('Pilih dari Perangkat');
        $this->actingAs($bpl)->get('/profil-struktur?tab=galeri')->assertOk()
            ->assertSee('Galeri Foto &amp; Video Kegiatan Publik', false)
            ->assertSee('Pilih dari Perangkat');

        // Komisariat ditolak (403) baik simpan maupun unggah gambar
        $this->actingAs($komUser)->post('/galeri-publik', ['items' => []])->assertForbidden();
        $pngHeader = "\x89PNG\r\n\x1A\n".str_repeat('A', 64);
        $fileUnggah = UploadedFile::fake()->createWithContent('kegiatan_bpl.png', $pngHeader);
        $this->actingAs($komUser)->post('/galeri-publik/unggah-gambar', ['gambar' => $fileUnggah])->assertForbidden();

        // Admin BPL mengunggah foto dari perangkat (Choose from Device) -> dapat langsung dipratinjau admin, tapi belum publik sebelum disimpan
        $fileBpl = UploadedFile::fake()->createWithContent('rapat_bpl.png', $pngHeader);
        $resUpload = $this->actingAs($bpl)->postJson('/galeri-publik/unggah-gambar', ['gambar' => $fileBpl]);
        $resUpload->assertOk()->assertJsonPath('ok', true);
        $urlUnggahan = (string) $resUpload->json('url');
        $this->assertMatchesRegularExpression('#^/publik/galeri/\d+$#', $urlUnggahan);

        // Pengunggah (Admin BPL) dapat mempratinjau foto sebelum disimpan
        $this->actingAs($bpl)->get($urlUnggahan)->assertOk();
        // Tamu publik belum bisa mengakses berkas yang belum disimpan di GALERI_PUBLIK (cegah IDOR foto privat)
        auth()->logout();
        $this->get($urlUnggahan)->assertNotFound();

        // Admin Pembinaan Anggota menyimpan link foto, foto unggahan perangkat, & video YouTube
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
                    'tipe' => 'image',
                    'judul' => 'Foto Unggahan Perangkat BPL',
                    'url' => $urlUnggahan,
                ],
                [
                    'urutan' => 3,
                    'publish' => '1',
                    'tipe' => 'video',
                    'judul' => 'Dokumentasi Video LK I',
                    'url' => 'https://youtu.be/dQw4w9WgXcQ',
                ],
                [
                    'urutan' => 4,
                    'publish' => '0',
                    'tipe' => 'image',
                    'judul' => 'Item Draf Tidak Tayang',
                    'url' => 'https://images.unsplash.com/photo-1517486808906-6ca8b3f04846',
                ],
            ],
        ])->assertRedirect();

        auth()->logout();
        // Setelah disimpan di GALERI_PUBLIK, foto unggahan perangkat tampil di publik dan dapat diakses HTTP 200
        $this->get($urlUnggahan)->assertOk();
        $this->get('/')->assertOk()
            ->assertSee('Pelantikan Pengurus HMI Bekasi')
            ->assertSee('Foto Unggahan Perangkat BPL')
            ->assertSee($urlUnggahan, false)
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

        // Validasi wajib angkatan, email, dan no HP pada tambah data kader
        $this->actingAs($pa)->post('/kader', [
            'nama' => 'tanpa kontak',
            'nik' => '3216000000000098',
            'nim' => 'NIM99000',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $kom->id,
        ])->assertSessionHasErrors(['angkatan', 'hp', 'email']);

        // Input kader lengkap dengan huruf kecil tidak seragam otomatis diseragamkan PUEBI saat disimpan
        $this->actingAs($pa)->post('/kader', [
            'nama' => 'achmad rasyid',
            'nik' => '3216000000000099',
            'nim' => 'NIM99001',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'kab. bekasi',
            'alamat' => 'Cikarang Barat',
            'hp' => '081299001122',
            'email' => 'achmad.rasyid@contoh.id',
            'angkatan' => 2023,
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
            'hp' => '081299001122',
            'email' => 'achmad.rasyid@contoh.id',
            'angkatan' => 2023,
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
