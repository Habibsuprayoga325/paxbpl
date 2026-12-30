<?php

namespace Tests\Feature;

use App\Mail\BalasanSuratMasukMail;
use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\BerkasService;
use App\Services\DokumenGeneratorService;
use App\Services\ExcelService;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class Revisi16PoinTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $extra = []): User
    {
        return User::create(array_merge([
            'nama' => 'User '.strtoupper($role).' '.uniqid(),
            'username' => 'u_'.strtolower($role).'_'.uniqid(),
            'email' => 'u_'.uniqid().'@test.local',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    private function pngMinimal(string $nama = 'img.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($nama, $png);
    }

    public function test_poin_1_2_3_5_6_mandat_tanpa_upload_tarik_data_hapus_pedoman_kop_garis_dan_docx_presisi(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kom = Komisariat::create(['nomor' => 51, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'Universitas Pelita Bangsa', 'aktif' => true]);
        $kader = Kader::create([
            'komisariat_id' => $kom->id,
            'nama' => 'Rizky Pratama',
            'nim' => '2201101',
            'jenis_kelamin' => 'L',
            'kampus' => 'Universitas Pelita Bangsa',
            'status' => 'aktif',
        ]);
        $mandat = SuratMandat::create([
            'kader_id' => $kader->id,
            'jenjang' => 'LK II',
            'penyelenggara' => 'Cab. Aceh',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
            'status' => 'menunggu',
        ]);

        // Poin 1: Admin PA di menu Tugas & Surat Mandat Training tidak memiliki form unggah PDF manual, cukup Workspace & Tolak
        $this->actingAs($pa)->get('/tugas')
            ->assertOk()
            ->assertSee('Susun di Workspace')
            ->assertSee('Tolak permohonan')
            ->assertDontSee('PDF surat mandat (pindaian)')
            ->assertDontSee('name="berkas"', false);
        $this->actingAs($pa)->get('/surat-mandat')
            ->assertOk()
            ->assertSee('Susun Workspace')
            ->assertDontSee('PDF surat mandat (pindaian)')
            ->assertDontSee('name="berkas"', false);

        // Poin 2: Fitur & kotak Tarik Data sudah dihapus dari modal Surat Baru dan Editor Workspace
        $this->actingAs($pa)->get('/workspace')
            ->assertOk()
            ->assertDontSee('Tarik Data Otomatis')
            ->assertDontSee('sumber_data_tipe');

        $this->actingAs($pa)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandat->id}")
            ->assertOk()
            ->assertDontSee('id="btnTarikData"', false)
            ->assertDontSee('id="tarikModal"', false)
            ->assertDontSee('Tarik Data');

        // Poin 3: Pratinjau Pedoman Format & modal Perbesar memuat tanggal Hijriah/Masehi sejajar serta blok tanda tangan lengkap via RTFormatter (tidak terpotong & dapat digeser manual)
        $resPedoman = $this->actingAs($pa)->get('/workspace/admin?tab=pedoman&unit=pa')->assertOk();
        $resPedoman->assertSee('x-show="perbesar"', false)
            ->assertSee('Pratinjau Pedoman:')
            ->assertSee('max-height: 76vh; overflow-y: auto;', false)
            ->assertSee('data-drag-preview="pedoman"', false)
            ->assertSee('data-drag-preview="pedoman-modal"', false)
            ->assertSee('Kabupaten Bekasi')
            ->assertSee('1448')
            ->assertSee('KETUA Bidang Pembinaan Anggota');

        // Poin 5: Kop Surat memiliki handle tarik garis interaktif dan menerima batas garis_kiri_px (0..450) & garis_lebar_pct (10..100)
        $this->actingAs($pa)->get('/workspace/admin?tab=kop_surat&unit=pa')
            ->assertOk()
            ->assertSee('rt-line-handle', false)
            ->assertSee('garis_kiri_px')
            ->assertSee('garis_lebar_pct');

        $this->actingAs($pa)->post('/workspace/kop-surat', [
            'bidang' => 'pa',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG (P) KABUPATEN BEKASI',
            'baris3' => 'BIDANG PEMBINAAN ANGGOTA (PA)',
            'alamat' => 'Jl. Raya Cikarang Bekasi',
            'kontak' => 'Email: pa@hmi-bekasi.or.id',
            'garis_gaya' => 'tebal_tipis',
            'garis_kiri_px' => 120,
            'garis_lebar_pct' => 65,
            'bismillah_show' => '1',
            'logo' => $this->pngMinimal('kiri-pa.png'),
            'stempel_unit' => $this->pngMinimal('stempel-pa2.png'),
            'bismillah' => $this->pngMinimal('bism-pa2.png'),
        ])->assertRedirect();

        $kopPa = app(WorkspaceService::class)->kopSuratBidang('pa');
        $this->assertSame(120, $kopPa['garis_kiri_px']);
        $this->assertSame(65, $kopPa['garis_lebar_pct']);
        $this->assertNotNull($kopPa['logo_berkas_id']);
        $this->assertNotNull($kopPa['stempel_berkas_id']);
        $this->assertNotNull($kopPa['bismillah_berkas_id']);

        // Poin 6: Ekspor Word (.docx) memuat logo Kop, kaligrafi Bismillah, tabel tanggal Hijriah/Masehi (l-penetapan), tanda tangan & stempel behindDoc="1"
        $muatan = app(WorkspaceService::class)->muatKonten('surat_mandat', 'surat_mandat', $mandat->id);
        $konten = $muatan['konten'];
        $stempelUrl = '/workspace/aset/'.$kopPa['stempel_berkas_id'];
        $konten['body_html'] = '<div class="l-title">SURAT MANDAT</div>'
            .'<p class="l-no">Nomor: 001/A/Sek/I/1448</p>'
            .'<p>Dengan ini memberikan mandat kepada kader berikut.</p>'
            .'<table class="l-close"><tr><td></td><td>'
            .'<table class="l-penetapan"><tr><td class="l-pl">Kabupaten Bekasi,</td><td class="l-pu">14 Rajab 1448 H</td></tr>'
            .'<tr><td class="l-pl"></td><td class="l-py">23 Desember 2026 M</td></tr></table>'
            .'<div class="l-inst">BIDANG PEMBINAAN ANGGOTA (PA)</div>'
            .'</td></tr></table>'
            .'<table class="l-close"><tr><td><div class="l-sign-gap"></div><div class="l-nm">KETUA BIDANG PA</div><div class="l-jb">Ketua Bidang PA</div></td>'
            .'<td><div class="l-sign-gap"><img class="l-mark l-mark-stamp" src="'.$stempelUrl.'" alt="Stempel" style="width:2.8cm;"></div><div class="l-nm">SEKRETARIS BIDANG PA</div><div class="l-jb">Sekretaris Bidang PA</div></td></tr></table>';

        $docxBytes = (string) $this->actingAs($pa)->post('/workspace/editor/surat_mandat/docx', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SURAT_MANDAT,
            'sumber_id' => $mandat->id,
            'judul_workspace' => 'Mandat Rizky',
            'konten_json' => json_encode($konten),
        ])->assertOk()->getContent();

        $tmpZip = tempnam(sys_get_temp_dir(), 'docx_test_');
        file_put_contents($tmpZip, $docxBytes);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpZip) === true, 'Output .docx harus berupa berkas ZIP OOXML valid');

        $docXml = (string) $zip->getFromName('word/document.xml');
        $relsXml = (string) $zip->getFromName('word/_rels/document.xml.rels');

        // Verifikasi elemen utama Word: gambar tertanam, stempel di belakang teks, tanggal Hijriah bergaris bawah + Masehi terpisah baris, penandatangan
        $this->assertStringContainsString('<w:drawing>', $docXml);
        $this->assertStringContainsString('behindDoc="1"', $docXml);
        $this->assertStringContainsString('14 Rajab 1448 H', $docXml);
        $this->assertStringContainsString('23 Desember 2026 M', $docXml);
        $this->assertStringContainsString('KETUA BIDANG PA', $docXml);
        $this->assertStringContainsString('SEKRETARIS BIDANG PA', $docXml);
        $this->assertStringContainsString('media/image', $relsXml);

        $mediaCount = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (str_starts_with((string) $zip->getNameIndex($i), 'word/media/')) {
                $mediaCount++;
            }
        }
        $zip->close();
        @unlink($tmpZip);

        // Minimal 3 gambar tertanam: Logo Kop + Kaligrafi Bismillah + Stempel
        $this->assertGreaterThanOrEqual(3, $mediaCount);
    }

    public function test_poin_4_8_11_13_14_15_16_pendaftar_lk1_agenda_sinkron_berita_acara_arsip_akun_kader(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $komHumtek = Komisariat::create(['nomor' => 60, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'Universitas Pelita Bangsa', 'aktif' => true]);
        $komLain = Komisariat::create(['nomor' => 61, 'nama' => 'KOMISARIAT STEBI', 'kampus' => 'STEBI Global Mulia', 'aktif' => true]);
        $uKomHumtek = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komHumtek->id]);
        $uKomLain = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komLain->id]);

        $kaderBiasa = Kader::create([
            'komisariat_id' => $komHumtek->id,
            'nama' => 'Kader Biasa Uji',
            'nim' => '20260001',
            'jenis_kelamin' => 'L',
            'kampus' => 'UPB',
            'status' => 'aktif',
        ]);
        $kaderIns = Kader::create([
            'komisariat_id' => $komHumtek->id,
            'nama' => 'Fajar Instruktur Uji',
            'nim' => '20260002',
            'jenis_kelamin' => 'L',
            'kampus' => 'UPB',
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['nama' => 'Kader Biasa Uji', 'kader_id' => $kaderBiasa->id]);
        $uKaderMerangkapIns = $this->buatUser(User::ROLE_KADER, ['nama' => 'Fajar Instruktur Uji', 'kader_id' => $kaderIns->id]);
        $uInsMurni = $this->buatUser(User::ROLE_INSTRUKTUR, ['nama' => 'Intan Instruktur Murni']);

        // Poin 4: Pendaftaran LK I di halaman publik masuk ke Komisariat pelaksana (Humtek), tolak NIM duplikat case-insensitive, tanpa hapus
        $pengajuanHumtek = PengajuanLk1::create([
            'komisariat_id' => $komHumtek->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(13)->toDateString(),
            'tempat' => 'Kampus UPB Cikarang',
        ]);

        $this->post('/daftar-lk1', [
            'pengajuan_id' => $pengajuanHumtek->id,
            'nama' => 'Calon Kader Humtek',
            'nik' => '3216011001030001',
            'nim' => 'HTK-2026-01',
            'jenis_kelamin' => 'L',
            'hp' => '081234567890',
            'email' => 'calon.humtek@contoh.id',
            'alamat' => 'Cikarang Pusat',
            'jurusan' => 'Hukum',
            'fakultas' => 'Hukum & Teknik',
            'kampus' => 'Universitas Pelita Bangsa',
            'angkatan' => 2024,
            'semester' => 3,
        ])->assertRedirect();

        // Duplikat NIM beda huruf besar-kecil ditolak
        $this->post('/daftar-lk1', [
            'pengajuan_id' => $pengajuanHumtek->id,
            'nama' => 'Calon Duplikat',
            'nik' => '3216011001030002',
            'nim' => 'htk-2026-01',
            'jenis_kelamin' => 'L',
            'hp' => '081234567891',
            'email' => 'duplikat.humtek@contoh.id',
            'alamat' => 'Cikarang',
            'jurusan' => 'Hukum',
            'fakultas' => 'Hukum',
            'kampus' => 'UPB',
            'angkatan' => 2024,
            'semester' => 3,
        ])->assertRedirect()->assertSessionHas('galat_publik');
        $this->assertSame(1, PendaftarLk1::where('pengajuan_id', $pengajuanHumtek->id)->count());

        // Masuk ke menu Pendaftar LK I milik Humtek (tidak bocor ke Komisariat lain), tanpa tombol Hapus
        $this->actingAs($uKomHumtek)->get('/pendaftar-lk1')
            ->assertOk()
            ->assertSee('Calon Kader Humtek')
            ->assertSee('tidak dapat dihapus')
            ->assertDontSee('Hapus pendaftar');
        $this->actingAs($uKomLain)->get('/pendaftar-lk1')
            ->assertOk()
            ->assertDontSee('Calon Kader Humtek');

        // Poin 8: Agenda terdekat di Beranda sinkron dengan Kalender & seluruh agenda non-internal (PA, BPL, Komisariat, Instruktur) tampil di Halaman Publik
        $agendaPa = Agenda::create([
            'jenis' => Agenda::JENIS_UPGRADING,
            'sub' => 'Perkaderan',
            'judul' => 'Upgrading PA Publik Sinkron',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '12:00',
            'tempat' => 'Sekretariat PA',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);
        $agendaBpl = Agenda::create([
            'jenis' => Agenda::JENIS_DISKUSI,
            'sub' => 'Keislaman',
            'judul' => 'Diskusi BPL Publik Sinkron',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Ruang BPL',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $bpl->id,
            'pembuat_role' => User::ROLE_ADMIN_BPL,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);
        $agendaRapatInternal = Agenda::create([
            'jenis' => Agenda::JENIS_RAPAT_KOORDINASI,
            'sub' => 'Internal',
            'judul' => 'Rapat Internal Rahasia PA',
            'tanggal' => now()->addDays(4)->toDateString(),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Sekretariat',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);

        foreach ([$agendaPa, $agendaBpl] as $agDist) {
            AgendaPenerima::create([
                'agenda_id' => $agDist->id,
                'penerima_key' => 'kader:'.$kaderBiasa->id,
                'kader_id' => $kaderBiasa->id,
            ]);
            AgendaPenerima::create([
                'agenda_id' => $agDist->id,
                'penerima_key' => 'kom:'.$komHumtek->id,
                'kader_id' => null,
            ]);
        }

        // Halaman publik menampilkan agenda PA & BPL non-internal, menyembunyikan rapat internal
        $this->get('/')
            ->assertOk()
            ->assertSee('Upgrading PA Publik Sinkron')
            ->assertSee('Diskusi BPL Publik Sinkron')
            ->assertDontSee('Rapat Internal Rahasia PA');

        // Beranda PA, BPL, Komisariat, dan Kader sinkron menampilkan Agenda Terdekat
        foreach ([$pa, $bpl, $uKomHumtek, $uKader] as $actor) {
            $this->actingAs($actor)->get('/beranda')
                ->assertOk()
                ->assertSee('Upgrading PA Publik Sinkron')
                ->assertSee('Diskusi BPL Publik Sinkron');
        }

        // Poin 11: Berita Acara Agenda PDF memakai struktur Ruang Tulis & Kop Unit yang sesuai
        $agendaPa->update([
            'status' => Agenda::STATUS_SELESAI,
            'notulensi_poin' => 'Evaluasi perkaderan semester berjalan.',
            'notulensi_tindak_lanjut' => 'Penyusunan jadwal follow up cabang.',
        ]);
        $baBerkas = app(DokumenGeneratorService::class)->buatBeritaAcaraAgenda($agendaPa->fresh(), $pa);
        $this->assertNotNull($baBerkas->id);
        $this->assertGreaterThan(1000, $baBerkas->ukuran);
        $baHtml = (string) (app(WorkspaceService::class)->muatKonten('berita_acara', 'agenda', $agendaPa->id)['konten']['body_html'] ?? '');
        $this->assertStringContainsString('l-title', $baHtml);
        $this->assertStringContainsString('f-detail', $baHtml);
        $this->assertStringContainsString('l-penetapan', $baHtml);

        // Poin 13: Arsip Dokumen filter tahun mulai 2025 hingga tahun aktif
        $this->actingAs($pa)->get('/arsip')
            ->assertOk()
            ->assertSee('value="2025"', false)
            ->assertSee('value="'.now()->year.'"', false)
            ->assertDontSee('value="2024"', false)
            ->assertDontSee('value="2023"', false);

        // Poin 14: Super Admin Akun & Hak Akses memiliki filter "Instruktur" yang menjaring role instruktur & kader berstatus instruktur
        $this->actingAs($sa)->get('/akun?role=instruktur')
            ->assertOk()
            ->assertSee('value="instruktur"', false)
            ->assertSee('Intan Instruktur Murni')
            ->assertSee('Fajar Instruktur Uji')
            ->assertDontSee('Kader Biasa Uji');

        // Poin 15: Dashboard Kader tidak memiliki menu Workspace & rute /workspace diblokir 403
        $this->actingAs($uKader)->get('/beranda')->assertOk()->assertDontSee('Workspace');
        $this->actingAs($uKader)->get('/workspace')->assertForbidden();
        $this->actingAs($uKader)->get('/workspace/editor/undangan')->assertForbidden();

        // Poin 16: Konfirmasi "Tidak hadir" oleh Kader di menu Agenda terkunci permanen (tidak bisa diubah ke hadir oleh Kader)
        $agendaBpl->update(['status' => Agenda::STATUS_TERBIT, 'minta_konfirmasi' => true]);
        $this->actingAs($uKader)->post("/agenda/{$agendaBpl->id}/konfirmasi", [
            'konfirmasi' => 'tidak_hadir',
            'alasan' => 'Berhalangan karena ujian kampus',
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertDatabaseHas('agenda_penerima', [
            'agenda_id' => $agendaBpl->id,
            'kader_id' => $kaderBiasa->id,
            'konfirmasi' => 'tidak_hadir',
        ]);

        // Percobaan mengubah kembali ke 'hadir' wajib ditolak & status tetap 'tidak_hadir'
        $this->actingAs($uKader)->post("/agenda/{$agendaBpl->id}/konfirmasi", [
            'konfirmasi' => 'hadir',
        ])->assertRedirect()->assertSessionHas('galat');

        $this->assertSame('tidak_hadir', AgendaPenerima::where('agenda_id', $agendaBpl->id)
            ->where('kader_id', $kaderBiasa->id)
            ->value('konfirmasi'));

        // Halaman agenda menyembunyikan tombol Saya hadir / Tidak hadir dan menampilkan status terkunci
        $this->actingAs($uKader)->get('/agenda')
            ->assertOk()
            ->assertSee('Konfirmasi kehadiran Anda sudah terkunci')
            ->assertDontSee('Saya hadir');
    }

    public function test_poin_10_loading_ekspor_dan_filter_duplikat_impor_data_kader(): void
    {
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $kom = Komisariat::create(['nomor' => 70, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'Universitas Pelita Bangsa', 'aktif' => true]);

        Kader::create([
            'komisariat_id' => $kom->id,
            'nama' => 'Budi Santoso',
            'nim' => 'NIM-1001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'jurusan' => 'TI',
            'fakultas' => 'Teknik',
            'kampus' => 'UPB',
            'email' => 'budi@example.test',
            'status' => 'aktif',
        ]);

        // UI Data Kader memuat state loading anti-klik ganda pada tombol Unduh Excel & Impor
        $this->actingAs($pa)->get('/kader')
            ->assertOk()
            ->assertSee('sedangEkspor')
            ->assertSee('sedangImpor');

        // Buat file XLSX berisi 1 baris baru + 4 kasus duplikat (NIM case-insensitive, Email eksisting, Nama+Komisariat eksisting, duplikat dalam file)
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Data Kader');
        $ws->fromArray([
            ['Nama', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan'],
            ['Kader Baru Valid', 'NIM-2001', 'L', 'Bekasi', 'TI', 'Teknik', 'UPB', 'Pelita Bangsa', '08120001', 'baru@example.test', '2025'],
            ['Nama Beda NIM Sama', 'nim-1001', 'L', 'Bekasi', 'TI', 'Teknik', 'UPB', 'Pelita Bangsa', '08120002', 'beda@example.test', '2025'],
            ['Nama Beda Email Sama', 'NIM-2002', 'P', 'Bekasi', 'TI', 'Teknik', 'UPB', 'Pelita Bangsa', '08120003', 'BUDI@EXAMPLE.TEST', '2025'],
            ['  budi   santoso ', 'NIM-2003', 'L', 'Bekasi', 'TI', 'Teknik', 'UPB', 'Pelita Bangsa', '08120004', 'lain@example.test', '2025'],
            ['Kader Baru Valid', 'NIM-2004', 'L', 'Bekasi', 'TI', 'Teknik', 'UPB', 'Pelita Bangsa', '08120005', 'baru2@example.test', '2025'],
        ]);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'kader_imp_').'.xlsx';
        (new Xlsx($ss))->save($tmpXlsx);

        $uploaded = new UploadedFile($tmpXlsx, 'impor.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        // Mode ketat (tanpa timpa): 4 baris duplikat tersaring di gagal
        $hasilKetat = app(ExcelService::class)->parseImporKader($uploaded, null, false);
        $this->assertCount(1, $hasilKetat['siap'], 'Hanya 1 baris kader baru yang boleh lolos impor pada mode tanpa timpa');
        $this->assertSame('NIM-2001', $hasilKetat['siap'][0]['nim']);
        $this->assertCount(4, $hasilKetat['gagal'], 'Keempat baris duplikat (NIM, Email, Nama+Komisariat DB & dalam file) wajib tersaring');

        // Mode timpa bawaan (upsert): baris 1 baru (siap), baris 2 menimpa Budi Santoso (perbarui), 3 baris konflik lainnya tetap ditolak (gagal)
        $hasilTimpa = app(ExcelService::class)->parseImporKader($uploaded, null, true);
        @unlink($tmpXlsx);

        $this->assertCount(1, $hasilTimpa['siap']);
        $this->assertCount(1, $hasilTimpa['perbarui']);
        $this->assertCount(3, $hasilTimpa['gagal']);
    }

    public function test_poin_12_surat_masuk_terkoneksi_workspace_kembali_dan_kirim_email_pdf(): void
    {
        Storage::fake('private_docs');
        Mail::fake();

        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $surat = SuratMasuk::create([
            'dari' => 'Muammar Faris (BEM UPB)',
            'kontak' => 'muammarfaris007@gmail.com',
            'perihal' => 'Permohonan Pemateri Pelatihan',
            'isi' => 'Mohon kesediaan pengiriman pemateri pada kegiatan mahasiswa.',
            'status' => 'baru',
        ]);

        // Admin PA dilarang mengakses Surat Masuk (sekarang wewenang Admin BPL)
        $this->actingAs($pa)->get('/surat-masuk')->assertForbidden();

        // 1. Halaman Surat Masuk di Admin BPL menyediakan tautan langsung ke Workspace (sumber=surat_masuk&kembali=/surat-masuk)
        $this->actingAs($bpl)->get('/surat-masuk')
            ->assertOk()
            ->assertSee('Buat Surat Balasan di Workspace')
            ->assertSee('Verifikasi &amp; Kirim Balasan', false);

        // 2. Buka Editor Workspace untuk Surat Masuk -> tombol kembali mengarah ke /surat-masuk berlabel "Surat Masuk"
        $this->actingAs($bpl)->get("/workspace/editor/pemberitahuan?sumber=surat_masuk&id={$surat->id}&kembali=/surat-masuk")
            ->assertOk()
            ->assertSee('Surat Masuk')
            ->assertSee('/surat-masuk')
            ->assertSee('Simpan Balasan & Kembali');

        // 3. Simpan & lampirkan surat balasan -> PDF tersimpan ke surat_masuk.berkas_balasan_id
        $resSave = $this->actingAs($bpl)->postJson('/workspace/editor/pemberitahuan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SURAT_MASUK,
            'sumber_id' => $surat->id,
            'judul_workspace' => 'Balasan Permohonan Pemateri',
            'lampirkan' => 1,
            'konten_json' => json_encode([
                'nomor' => '015/B/Sek/I/1448',
                'perihal' => 'Balasan: Permohonan Pemateri Pelatihan',
                'kepada' => "Yth. Muammar Faris\ndi Tempat",
                'body_text' => 'Dengan ini BPL HMI Cabang Kabupaten Bekasi menyetujui permohonan pemateri tersebut.',
            ]),
        ])->assertOk()->assertJson(['ok' => true]);

        $berkasId = (int) $resSave->json('berkas_id');
        $this->assertGreaterThan(0, $berkasId);
        $this->assertSame($berkasId, $surat->fresh()->berkas_balasan_id);

        // 4. Verifikasi & Kirim Balasan -> status menjadi ditindaklanjuti, email + lampiran PDF terkirim ke muammarfaris007@gmail.com
        $this->actingAs($bpl)->post("/surat-masuk/{$surat->id}/tindaklanjuti", [
            'status' => 'ditindaklanjuti',
            'catatan' => 'Pemateri dijadwalkan hadir pukul 09.00 WIB.',
            'kirim_otomatis' => 1,
        ])->assertRedirect()->assertSessionHas('sukses');

        Mail::assertSent(BalasanSuratMasukMail::class, function (BalasanSuratMasukMail $mail) {
            return $mail->hasTo('muammarfaris007@gmail.com')
                && count($mail->attachments()) === 1;
        });

        $surat->refresh();
        $this->assertSame('ditindaklanjuti', $surat->status);
        $this->assertNotNull($surat->balasan_dikirim_at);
        $this->assertSame('email', $surat->balasan_saluran);
        $this->assertSame('simulasi', $surat->balasan_status); // Di mode test MAIL_MAILER=array, sistem jujur menandai simulasi

        // 5. Setelah diverifikasi, tombol "Simpan status" / "Verifikasi & Kirim Balasan" berganti menjadi status final + Kirim Ulang Balasan
        $this->actingAs($bpl)->get('/surat-masuk')
            ->assertOk()
            ->assertSee('Sudah Ditindaklanjuti')
            ->assertSee('Kirim Ulang Balasan')
            ->assertDontSee('Simpan status')
            ->assertDontSee('Verifikasi &amp; Kirim Balasan', false);

        // 6. Uji tombol Kirim Ulang Balasan dengan driver SMTP aktif -> status tercatat 'terkirim'
        config(['mail.default' => 'smtp']);
        $this->actingAs($bpl)->post("/surat-masuk/{$surat->id}/kirim-balasan", [
            'tujuan_override' => 'muammarfaris007@gmail.com',
        ])->assertRedirect()->assertSessionHas('sukses');

        Mail::assertSentCount(2);
        $this->assertSame('terkirim', $surat->fresh()->balasan_status);
    }

    public function test_agenda_menampilkan_penyelenggara_di_menu_agenda_kalender_beranda_publik_dan_notifikasi(): void
    {
        $kom = Komisariat::create([
            'nomor' => 3,
            'nama' => 'KOMISARIAT HUMTEK UPB',
            'kampus' => 'Universitas Pelita Bangsa',
            'aktif' => true,
        ]);

        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, [
            'nama' => 'KOMISARIAT HUMTEK UPB',
            'komisariat_id' => $kom->id,
        ]);

        $kader = Kader::create([
            'nama' => 'Habib Suprayoga',
            'nim' => '312310608',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'jurusan' => 'Informatika',
            'fakultas' => 'Teknik',
            'kampus' => 'Universitas Pelita Bangsa',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        $userKader = $this->buatUser(User::ROLE_KADER, [
            'nama' => 'Habib Suprayoga',
            'kader_id' => $kader->id,
        ]);

        $tglAgenda = now()->addDays(2)->format('Y-m-d');

        // Komisariat HUMTEK menerbitkan agenda Diskusi Publik
        $this->actingAs($userKom)->post('/agenda', [
            'jenis' => Agenda::JENIS_DISKUSI,
            'judul' => 'Diskusi Publik',
            'tanggal' => $tglAgenda,
            'jam_mulai' => '14:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Kampus Universitas Pelita Bangsa',
            'minta_konfirmasi' => 1,
        ])->assertRedirect('/agenda');

        $agenda = Agenda::where('judul', 'Diskusi Publik')->firstOrFail();
        $this->assertSame('KOMISARIAT HUMTEK UPB', $agenda->namaPenyelenggara());

        // 1. Notifikasi kader mencantumkan nama penyelenggara
        $notif = \App\Models\Notifikasi::where('user_id', $userKader->id)->latest()->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('KOMISARIAT HUMTEK UPB', $notif->pesan);

        // 2. Menu Agenda (tab Aktif) di dashboard Kader menampilkan Penyelenggara
        $this->actingAs($userKader)->get('/agenda')
            ->assertOk()
            ->assertSee('Diskusi Publik')
            ->assertSee('Penyelenggara:')
            ->assertSee('KOMISARIAT HUMTEK UPB');

        // 3. Menu Agenda (tab Kalender) di dashboard Kader memuat Penyelenggara pada rincian kalender
        $this->actingAs($userKader)->get('/agenda?tampilan=kalender&bulan='.substr($tglAgenda, 0, 7))
            ->assertOk()
            ->assertSee('Penyelenggara')
            ->assertSee('KOMISARIAT HUMTEK UPB');

        // 4. Beranda Kader (Agenda terdekat) menampilkan Penyelenggara
        $this->actingAs($userKader)->get('/beranda')
            ->assertOk()
            ->assertSee('Diskusi Publik')
            ->assertSee('Penyelenggara: KOMISARIAT HUMTEK UPB');

        // 5. Halaman Publik (Jadwal Kegiatan) juga menampilkan Penyelenggara
        $this->get('/')
            ->assertOk()
            ->assertSee('Diskusi Publik')
            ->assertSee('Penyelenggara: KOMISARIAT HUMTEK UPB');

        // 6. Cek label penyelenggara untuk peran lainnya (Admin PA, Admin BPL, Instruktur)
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $ins = $this->buatUser(User::ROLE_KADER, ['nama' => 'Fajar Ramadhan']);

        $agPa = new Agenda(['pembuat_id' => $pa->id, 'pembuat_role' => User::ROLE_ADMIN_PA]);
        $agPa->setRelation('pembuat', $pa);
        $this->assertSame('Bidang Pembinaan Anggota', $agPa->namaPenyelenggara());

        $agBpl = new Agenda(['pembuat_id' => $bpl->id, 'pembuat_role' => User::ROLE_ADMIN_BPL]);
        $agBpl->setRelation('pembuat', $bpl);
        $this->assertSame('Badan Pengelola Latihan (BPL)', $agBpl->namaPenyelenggara());

        $agIns = new Agenda(['pembuat_id' => $ins->id, 'pembuat_role' => User::ROLE_INSTRUKTUR]);
        $agIns->setRelation('pembuat', $ins);
        $this->assertSame('Fajar Ramadhan (Instruktur)', $agIns->namaPenyelenggara());
    }

    public function test_admin_surat_memiliki_peringatan_sistem_belum_simpan_dan_notifikasi_massal_mengantrekan_whatsapp(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        // 1. Semua tab konfigurasi Admin Surat memuat modal sistem perubahan belum disimpan & penanda form simpan
        foreach ([
            'pedoman' => 'Pedoman Format',
            'jenis' => 'Jenis Surat',
            'kop_surat' => 'Kop Surat',
            'pejabat' => 'Penanda Tangan',
            'penomoran' => 'Pola Nomor Surat',
        ] as $tab => $labelForm) {
            $this->actingAs($sa)->get("/workspace/admin?tab={$tab}&unit=bpl")
                ->assertOk()
                ->assertSee('id="admin-surat-guard-modal"', false)
                ->assertSee('Perubahan Belum Disimpan')
                ->assertSee('Simpan Perubahan')
                ->assertSee('Pindah Tanpa Simpan')
                ->assertSee('data-admin-simpan="'.$labelForm.'"', false);
        }

        // Tab pengguna mendukung pencarian & paginasi server-side agar ringan saat akun ratusan
        $this->actingAs($sa)->get('/workspace/admin?tab=pengguna&unit=bpl')
            ->assertOk()
            ->assertSee('name="q_pengguna"', false);

        // 2. Pengiriman notifikasi massal menggunakan batch INSERT + antrean KirimWhatsappJob (tidak blocking)
        \Illuminate\Support\Facades\Queue::fake();
        config(['pabpl.whatsapp.enabled' => true]);

        $kom = Komisariat::create(['nomor' => 9, 'nama' => 'KOMISARIAT UJI QUEUE', 'kampus' => 'UPB', 'aktif' => true]);
        $userIds = [];
        for ($i = 1; $i <= 5; $i++) {
            $k = Kader::create([
                'nama' => "Kader Queue {$i}",
                'nim' => "31239000{$i}",
                'jenis_kelamin' => 'L',
                'alamat' => 'Bekasi',
                'hp' => "08123456000{$i}",
                'kampus' => 'UPB',
                'fakultas' => 'FT',
                'jurusan' => 'TI',
                'komisariat_id' => $kom->id,
                'status' => 'aktif',
            ]);
            $u = $this->buatUser(User::ROLE_KADER, ['nama' => $k->nama, 'kader_id' => $k->id]);
            $userIds[] = $u->id;
        }

        app(\App\Services\NotifikasiService::class)->kirimKeBanyakUser($userIds, 'Uji notifikasi massal cepat', '/agenda');

        $this->assertSame(5, \App\Models\Notifikasi::whereIn('user_id', $userIds)->count());
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\KirimWhatsappJob::class, 5);
    }

    public function test_workspace_editor_memiliki_handle_hijau_tata_letak_dan_menyimpan_perubahan_ke_db(): void
    {
        $kom = Komisariat::create(['nomor' => 4, 'nama' => 'KOMISARIAT HANDLE HIJAU', 'kampus' => 'UPB', 'aktif' => true]);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, [
            'nama' => 'KOMISARIAT HANDLE HIJAU',
            'komisariat_id' => $kom->id,
        ]);

        $doc = WorkspaceDokumen::create([
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => 901,
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'judul' => 'Permohonan Uji Handle',
            'status_surat' => WorkspaceDokumen::STATUS_DRAF,
            'konten' => ['nomor' => '001/A/SEK/VII/1448'],
            'created_by' => $userKom->id,
            'updated_by' => $userKom->id,
        ]);

        // 1. Halaman editor Tulis + Pratinjau menampilkan bilah & kontrol handle hijau langsung di kertas
        $this->actingAs($userKom)->get('/workspace/editor/permohonan?sumber=mandiri&id=901')
            ->assertOk()
            ->assertSee('Tarik handle hijau langsung di kertas:')
            ->assertSee('id="btnToggleHandles"', false)
            ->assertSee('id="btnResetHandles"', false)
            ->assertSee('id="dragLiveInfo"', false);

        // 2. Simpan hasil seret handle hijau (blok kanan, TTD kiri, ruang TTD, jarak salam, spasi paragraf) -> tersimpan di DB & termuat ulang 1:1

        $this->actingAs($userKom)->postJson('/workspace/editor/permohonan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => 901,
            'judul_workspace' => 'Permohonan Uji Handle',
            'konten_json' => json_encode([
                'nomor' => '001/A/SEK/VII/1448',
                'perihal' => 'Permohonan Peminjaman Tempat',
                'kepada' => "Ketua Umum\ndi\nTempat",
                'body_text' => 'Isi surat uji handle hijau.',
                'salam_gap' => 3,
                'rt_sign_layout' => [
                    'rightStart' => 11.6,
                    'leftIndent' => 1.4,
                    'gap' => 2.9,
                ],
                'rt_spacing' => [
                    'judulBism' => 10,
                ],
                'rt_style' => [
                    'isi' => ['before' => 4, 'after' => 8],
                ],
            ]),
        ])->assertOk()->assertJson(['ok' => true]);

        $kontenSaved = $doc->fresh()->konten;
        $this->assertSame(3, $kontenSaved['salam_gap'] ?? null);
        $this->assertEquals(11.6, $kontenSaved['rt_sign_layout']['rightStart'] ?? null);
        $this->assertEquals(1.4, $kontenSaved['rt_sign_layout']['leftIndent'] ?? null);
        $this->assertEquals(2.9, $kontenSaved['rt_sign_layout']['gap'] ?? null);
        $this->assertSame(10, $kontenSaved['rt_spacing']['judulBism'] ?? null);

        // 3. Buka ulang editor -> payload mengembalikan nilai handle yang sudah diseret
        $this->actingAs($userKom)->get('/workspace/editor/permohonan?sumber=mandiri&id=901')
            ->assertOk()
            ->assertSee('"rightStart":11.6', false)
            ->assertSee('"leftIndent":1.4', false)
            ->assertSee('"gap":2.9', false)
            ->assertSee('"salamGap":3', false);
    }
}
