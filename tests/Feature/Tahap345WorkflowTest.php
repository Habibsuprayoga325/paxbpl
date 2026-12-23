<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\RiwayatPengelolaan;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Tahap345WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nama = 'dok.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF"
        );
    }

    public function test_tahap3_agenda_instruktur_absensi_grafik_followup_dan_berita_acara_rahar(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT STEBI', 'kampus' => 'STEBI', 'aktif' => true]);
        Materi::create(['kategori' => Materi::KATEGORI_FOLLOW_UP, 'nama' => 'Mission HMI', 'urutan' => 1, 'aktif' => true]);

        $adminBpl = User::create(['username' => 'adminbpl', 'nama' => 'Admin BPL', 'role' => User::ROLE_ADMIN_BPL, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);
        $kaderIns = Kader::create(['nama' => 'Yoga Ins', 'nim' => '1701', 'jenis_kelamin' => 'L', 'alamat' => 'Bekasi', 'kampus' => 'STEBI', 'fakultas' => 'FE', 'jurusan' => 'Manajemen', 'komisariat_id' => $kom->id, 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $userIns = User::create(['username' => 'yoga.ins', 'nama' => $kaderIns->nama, 'role' => User::ROLE_KADER, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false, 'kader_id' => $kaderIns->id]);

        $kaderBiasa = Kader::create(['nama' => 'Rizky Kader', 'nim' => '2301', 'jenis_kelamin' => 'L', 'alamat' => 'Bekasi', 'kampus' => 'STEBI', 'fakultas' => 'FE', 'jurusan' => 'Manajemen', 'komisariat_id' => $kom->id]);
        $userKader = User::create(['username' => 'rizky.kader', 'nama' => $kaderBiasa->nama, 'role' => User::ROLE_KADER, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false, 'kader_id' => $kaderBiasa->id]);

        // Instruktur membuat agenda Follow Up -> status menunggu_bpl
        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post('/agenda', [
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'Mission HMI',
            'tanggal' => now()->addDay()->format('Y-m-d'),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Sekretariat',
            'sasaran_tipe' => 'semua_kader',
        ])->assertRedirect('/agenda');

        $agenda = Agenda::firstOrFail();
        $this->assertEquals(Agenda::STATUS_MENUNGGU_BPL, $agenda->status);

        // Admin BPL menyetujui -> terbit & tampil di halaman publik Jadwal Kegiatan
        $this->actingAs($adminBpl)->post("/agenda/{$agenda->id}/tinjau-bpl", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertEquals(Agenda::STATUS_TERBIT, $agenda->fresh()->status);
        $this->get('/')->assertOk()->assertSee('Follow Up: Mission HMI');

        // Kader konfirmasi hadir -> Instruktur verifikasi + isi kualitatif + sahkan absensi
        $this->actingAs($userKader)->post("/agenda/{$agenda->id}/konfirmasi", ['konfirmasi' => 'hadir'])->assertRedirect();
        $penerima = $agenda->penerima()->where('kader_id', $kaderBiasa->id)->firstOrFail();

        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$agenda->id}/simpan", [
            'verifikasi' => [$penerima->id => 'hadir'],
            'kualitatif' => [$penerima->id => 'Pemahaman Mission HMI sangat baik'],
        ])->assertRedirect();

        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/absensi-nilai/{$agenda->id}/sahkan")->assertRedirect();

        // Kader melihat grafik follow up (1 hadir) & Admin BPL melihat arsip penilaian kualitatif di biodata kader
        $this->actingAs($userKader)->get('/follow-up')->assertOk()->assertSee('Mission HMI')->assertSee('1 kali');
        $this->actingAs($adminBpl)->get("/kader/{$kaderBiasa->id}")->assertOk()->assertSee('Pemahaman Mission HMI sangat baik');

        // Terbitkan Berita Acara Kegiatan PDF -> masuk Arsip Dokumen BPL
        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/agenda/{$agenda->id}/notulensi", [
            'mode' => 'terbitkan',
            'ringkasan' => 'Diskusi pendalaman Mission HMI berjalan interaktif.',
            'poin_penting' => 'Peserta memahami lima kualitas insan cita secara utuh.',
            'tindak_lanjut' => 'Pendampingan kajian lanjutan pekan depan.',
        ])->assertRedirect();
        $this->assertNotNull($agenda->fresh()->beritaAcara);
        $this->actingAs($adminBpl)->get('/arsip?tab=notulensi')->assertOk()->assertSee('Follow Up: Mission HMI');

        // E2: Admin BPL buat Rapat Harian & terbitkan Berita Acara Rapat Harian PDF
        $this->actingAs($adminBpl)->post('/agenda', [
            'jenis' => Agenda::JENIS_RAPAT_HARIAN,
            'judul' => 'Rapat Harian BPL Bulanan',
            'tanggal' => now()->format('Y-m-d'),
            'jam_mulai' => '19:30',
            'jam_selesai' => '21:00',
            'tempat' => 'Ruang Rapat BPL',
        ])->assertRedirect('/agenda');

        $rahar = Agenda::where('jenis', Agenda::JENIS_RAPAT_HARIAN)->firstOrFail();
        $this->actingAs($adminBpl)->post("/agenda/{$rahar->id}/notulensi", [
            'mode' => 'terbitkan',
            'pimpinan' => 'Ketua Umum BPL',
            'notulis' => 'Sekretaris BPL',
            'ringkasan' => 'Evaluasi penugasan instruktur semester berjalan.',
            'poin_penting' => 'Distribusi MoT LK I merata antar instruktur aktif.',
            'tindak_lanjut' => 'Pembagian jadwal memandu bulan berikutnya.',
        ])->assertRedirect();
        $this->assertNotNull($rahar->fresh()->beritaAcara);
        $this->actingAs($adminBpl)->get('/arsip?tab=rahar')->assertOk()->assertSee('Rapat Harian BPL Bulanan');
    }

    public function test_tahap4_dan_tahap5_mandat_surat_masuk_riwayat_profil_kop_dan_backup(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $sa = User::create(['username' => 'sa', 'nama' => 'Super Admin', 'role' => User::ROLE_SUPER_ADMIN, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);
        $adminPa = User::create(['username' => 'pa', 'nama' => 'Admin PA', 'role' => User::ROLE_ADMIN_PA, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);
        $adminBpl = User::create(['username' => 'bpl', 'nama' => 'Admin BPL', 'role' => User::ROLE_ADMIN_BPL, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);

        $kader = Kader::create(['nama' => 'Intan Kader', 'nim' => '2201', 'jenis_kelamin' => 'P', 'alamat' => 'Bekasi', 'kampus' => 'UPB', 'fakultas' => 'FE', 'jurusan' => 'Akuntansi', 'komisariat_id' => $kom->id, 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $userKader = User::create(['username' => 'intan', 'nama' => $kader->nama, 'role' => User::ROLE_KADER, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false, 'kader_id' => $kader->id]);

        // D: Kader ajukan Surat Mandat LK II -> Admin PA setujui dengan PDF
        $this->actingAs($userKader)->post('/surat-mandat', [
            'jenjang' => 'LK II',
            'penyelenggara' => 'HMI Cabang Bogor',
            'tanggal_mulai' => now()->addDays(14)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(20)->format('Y-m-d'),
        ])->assertRedirect('/surat-mandat');

        $mandat = SuratMandat::firstOrFail();
        $this->actingAs($adminPa)->post("/surat-mandat/{$mandat->id}/putuskan", [
            'keputusan' => 'disetujui',
            'berkas' => $this->pdf('mandat_lk2.pdf'),
        ])->assertRedirect('/tugas');
        $this->actingAs($userKader)->get("/berkas/dokumen/{$mandat->fresh()->berkas_id}")->assertOk();

        // G: Instruktur ajukan Riwayat Pengelolaan -> Admin BPL verifikasi & ekspor Excel
        $this->actingAs($userKader)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post('/riwayat-pengelolaan', [
            'jenjang' => 'LK II',
            'peran' => 'Anggota',
            'pelaksana' => 'Cab. Bekasi',
            'tanggal_mulai' => '2026-01-10',
            'sk_berkas' => $this->pdf('sk_tugas.pdf'),
        ])->assertRedirect('/riwayat-pengelolaan');

        $rw = RiwayatPengelolaan::firstOrFail();
        $this->actingAs($adminBpl)->post("/riwayat-pengelolaan/{$rw->id}/verifikasi", ['keputusan' => 'diverifikasi'])->assertRedirect('/tugas');
        $this->assertEquals('diverifikasi', $rw->fresh()->status);
        $this->actingAs($adminBpl)->get('/instruktur/ekspor')->assertOk();

        // Surat Permohonan Publik -> Surat Masuk Admin BPL (Admin PA dilarang 403)
        $this->post('/surat-permohonan', [
            'dari' => 'BEM Universitas Pelita Bangsa',
            'kontak' => '081200001111',
            'perihal' => 'Permohonan Delegasi Diskusi Publik',
            'isi' => 'Mohon kesediaan pengurus BPL hadir sebagai narasumber.',
        ])->assertRedirect();

        $sm = SuratMasuk::firstOrFail();
        $this->actingAs($adminPa)->post("/surat-masuk/{$sm->id}/tindaklanjuti", [
            'status' => 'ditindaklanjuti',
            'catatan' => 'Coba dari PA.',
        ])->assertForbidden();
        $this->actingAs($adminBpl)->post("/surat-masuk/{$sm->id}/tindaklanjuti", [
            'status' => 'ditindaklanjuti',
            'catatan' => 'Sudah dijadwalkan delegasi BPL.',
        ])->assertRedirect();
        $this->assertEquals('ditindaklanjuti', $sm->fresh()->status);

        // Tahap 5: Profil & Struktur Bidang PA -> tampil di halaman publik
        $this->actingAs($adminPa)->post('/profil-struktur/profil', [
            'periode' => '2026–2027',
            'profil' => 'Profil Bidang PA Resmi Terbaru',
            'nama_ketum' => 'Ketua Umum Cabang Bekasi',
            'kontak_email' => 'pa@hmi-bekasi.or.id',
        ])->assertRedirect('/profil-struktur');
        $this->get('/')->assertOk()->assertSee('Profil Bidang PA Resmi Terbaru');

        // Tahap 5: Super Admin Kop Surat (sekarang berada di tab Workspace), Arsip, dan Backup JSON
        $this->actingAs($sa)->post('/kop-surat', [
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM',
            'baris2' => 'CABANG (P) KABUPATEN BEKASI',
            'baris3' => 'BIDANG PA × BPL',
            'alamat' => 'Cikarang, Kab. Bekasi',
            'kontak' => 'admin@hmi-bekasi.or.id',
        ])->assertRedirect('/workspace?tampilan=kop_surat');

        $this->actingAs($sa)->get('/arsip?tab=mandat')->assertOk()->assertSee('Intan Kader');
        $this->actingAs($userKader)->get('/arsip')->assertForbidden();

        $backupRes = $this->actingAs($sa)->get('/backup/unduh');
        $backupRes->assertOk();
        $this->assertStringContainsString('application/json', (string) $backupRes->headers->get('Content-Type'));
    }
}
