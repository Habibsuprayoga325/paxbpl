<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\PenilaianLk1;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Tahap2Lk1WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nama = 'dok.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF"
        );
    }

    public function test_alur_lengkap_lk1_dari_ajuan_hingga_selesai_sk_berita_acara_dan_zip(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'UPB', 'aktif' => true]);
        $userKom = User::create(['username' => 'kom1.bekasi', 'nama' => $kom->nama, 'role' => User::ROLE_KOMISARIAT, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false, 'komisariat_id' => $kom->id]);
        $adminPa = User::create(['username' => 'adminpa', 'nama' => 'Admin PA', 'role' => User::ROLE_ADMIN_PA, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);
        $adminBpl = User::create(['username' => 'adminbpl', 'nama' => 'Admin BPL', 'role' => User::ROLE_ADMIN_BPL, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false]);

        $insKader = Kader::create([
            'nama' => 'Fajar Instruktur',
            'nim' => '1801001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $userIns = User::create(['username' => 'fajar.ins', 'nama' => $insKader->nama, 'role' => User::ROLE_KADER, 'password' => 'Rahasia123', 'aktif' => true, 'wajib_ganti_sandi' => false, 'kader_id' => $insKader->id]);

        // C1a (Tahap 1): Komisariat ajukan 3 dokumen Ajuan Awal
        $this->actingAs($userKom)->post('/pengajuan-lk1/ajuan', [
            'surat_pengajuan' => $this->pdf('surat.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('ba_pengenalan.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('ba_rahar.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        $pengajuan = PengajuanLk1::firstOrFail();
        $this->assertEquals(PengajuanLk1::STATUS_AJUAN, $pengajuan->status);

        // C1b: Admin PA setujui ajuan di Tugas -> lanjut ke Tahap 2 (Pendukung Rakor 1)
        $this->actingAs($adminPa)->get('/tugas')->assertOk()->assertSee('KOMISARIAT HUMTEK UPB');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1, $pengajuan->fresh()->status);

        // Tahap 2: Pendukung Rakor 1 (Proposal PDF-only, Susunan Panitia, Pengajuan Delegasi, Permohonan SK SC/OC)
        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/pendukung-rakor1", [
            'proposal_lk1' => $this->pdf('proposal.pdf'),
            'susunan_panitia' => $this->pdf('panitia.pdf'),
            'pengajuan_delegasi' => $this->pdf('delegasi.pdf'),
            'permohonan_sk_sc_oc' => $this->pdf('sk_sc_oc.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_ISI_RAKOR1, $pengajuan->fresh()->status);

        // C1d + C2a: Rencana Rakor I -> disetujui Admin PA
        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/1/rencana", [
            'tanggal' => now()->addDays(2)->format('Y-m-d'),
            'waktu' => '14:00 WIB',
            'tempat' => 'Sekretariat Cabang',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // C2d + C2e: Berita Acara Rakor I + tanggal LK I -> disetujui Admin PA -> otomatis buka pendaftaran publik
        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/1/lapor", [
            'hasil' => 'terlaksana',
            'dokumen_hasil' => $this->pdf('hasil_r1.pdf'),
            'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(13)->format('Y-m-d'),
            'tempat' => 'Villa Cikarang',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        $pengajuan->refresh();
        $this->assertTrue($pengajuan->pendaftaranTerbuka());

        // C2b: Tamu daftar LK I di halaman publik (termasuk NIK 16 digit) & cek status pakai NIM
        $this->get('/')->assertOk()->assertSee('Daftar LK I Sekarang');
        $this->post('/daftar-lk1', [
            'pengajuan_id' => $pengajuan->id,
            'nama' => 'Calon Kader Baru',
            'nik' => '3216011505040001',
            'nim' => '2601999',
            'jenis_kelamin' => 'L',
            'hp' => '08123456789',
            'email' => 'calon.kader@contoh.id',
            'alamat' => 'Cikarang Utara',
            'kampus' => 'Universitas Pelita Bangsa',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'angkatan' => 2024,
            'semester' => 3,
        ])->assertRedirect();

        $pendaftar = PendaftarLk1::where('nim', '2601999')->firstOrFail();
        $this->assertSame('3216011505040001', $pendaftar->nik);
        $this->get('/?cek_nim=2601999')->assertOk()->assertSee($pendaftar->nomor);

        // Komisariat verifikasi pendaftar -> Diterima -> otomatis masuk penilaian_lk1
        $this->actingAs($userKom)->post("/pendaftar-lk1/{$pendaftar->id}/verifikasi", [
            'keputusan' => 'diterima',
        ])->assertRedirect();
        $penilaian = PenilaianLk1::where('pendaftar_id', $pendaftar->id)->firstOrFail();

        // Tahap 4: Pendukung Rakor II (tanpa surat pemberitahuan PA + dengan daftar mentor) -> Rakor II -> Berita Acara Rakor II -> Menunggu SK BPL
        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/pendukung-rakor2", [
            'fiksasi_peserta' => 25,
            'mentor_ids' => [$insKader->id],
            'konsep_lk1' => $this->pdf('konsep.pdf'),
            'surat_permohonan_mot' => $this->pdf('mot.pdf'),
            'surat_permohonan_screener' => $this->pdf('scr.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/2/rencana", [
            'tanggal' => now()->addDays(5)->format('Y-m-d'),
            'waktu' => '15:00 WIB',
            'tempat' => 'Sekretariat',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/rakor/2/lapor", [
            'hasil' => 'terlaksana',
            'dokumen_hasil' => $this->pdf('hasil_r2.pdf'),
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertEquals(PengajuanLk1::STATUS_MENUNGGU_SK, $pengajuan->fresh()->status);

        // C4d: Admin BPL terbitkan SK MoT & SK Screener (PDF + Word + auto Riwayat Pengelolaan)
        $this->actingAs($adminBpl)->post("/pengajuan-lk1/{$pengajuan->id}/terbitkan-sk", [
            'nomor_sk_mot' => '01/KPTS/BPL/2026',
            'nomor_sk_screener' => '02/KPTS/BPL/2026',
            'koordinator_id' => $insKader->id,
            'screener_ids' => [$insKader->id],
        ])->assertRedirect('/tugas');

        $pengajuan->refresh();
        $this->assertEquals(PengajuanLk1::STATUS_BERJALAN, $pengajuan->status);
        $this->assertNotNull($pengajuan->skMot()?->pdfBerkas);
        $this->assertNotNull($pengajuan->skMot()?->docxBerkas);
        Storage::disk('private_docs')->assertExists($pengajuan->skMot()->pdfBerkas->path);
        Storage::disk('private_docs')->assertExists($pengajuan->skMot()->docxBerkas->path);
        $this->assertDatabaseHas('riwayat_pengelolaan', ['kader_id' => $insKader->id, 'peran' => 'Koordinator', 'status' => 'diverifikasi']);

        // C5 (M1–M2): Instruktur (Koordinator MoT) menilai, mengunci (auto buat Kader + Akun), dan upload SK Kelulusan
        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get('/peserta-lk1')->assertOk();
        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/nilai/{$penilaian->id}", [
            'afektif' => 80,
            'tugas' => 75,
            'tes' => 80,
            'hafalan' => 85,
            'psikomotorik' => 70,
            'kual_afektif' => 'Sangat aktif dalam forum',
            'kual_rekomendasi' => 'Direkomendasikan ikut Follow Up NDP',
        ])->assertRedirect();

        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$pengajuan->id}/kunci")->assertRedirect();
        $kaderBaru = Kader::where('nim', '2601999')->firstOrFail();
        $this->assertDatabaseHas('users', ['kader_id' => $kaderBaru->id, 'role' => User::ROLE_KADER]);

        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$pengajuan->id}/sk-kelulusan", [
            'sk_kelulusan' => $this->pdf('sk_lulus.pdf'),
        ])->assertRedirect();

        // C5 (M3): Komisariat upload Sertifikat LK I peserta lulus -> kirim Laporan Pelaksanaan
        $sertBaru = Sertifikat::where('kader_id', $kaderBaru->id)->where('jenjang', 'LK I')->firstOrFail();
        $this->actingAs($userKom)->post("/pengajuan-lk1/sertifikat/{$sertBaru->id}", [
            'berkas' => $this->pdf('sertifikat_lk1.pdf'),
        ])->assertRedirect();
        $this->assertEquals('sertifikat', $sertBaru->fresh()->status);

        $this->actingAs($userKom)->post("/pengajuan-lk1/{$pengajuan->id}/laporan", [
            'catatan_pelaksanaan' => 'Pelaksanaan LK I berjalan lancar dan tertib dari pembukaan hingga penutupan.',
            'kendala' => 'Hujan deras pada hari kedua sedikit menunda sesi lapangan.',
            'saran' => 'Siapkan ruang cadangan dalam gedung untuk kegiatan di musim hujan.',
            'dokumen_laporan' => $this->pdf('laporan_lk1.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        // Admin PA menyetujui laporan -> Selesai, Berita Acara PDF terbit, ZIP bisa diunduh, akses MoT berakhir (403)
        $this->actingAs($adminPa)->post("/pengajuan-lk1/{$pengajuan->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $pengajuan->refresh();
        $this->assertEquals(PengajuanLk1::STATUS_SELESAI, $pengajuan->status);
        $this->assertNotNull($pengajuan->beritaAcaraBerkas);
        Storage::disk('private_docs')->assertExists($pengajuan->beritaAcaraBerkas->path);

        // Akses sementara MoT otomatis dicabut setelah LK I selesai
        $this->actingAs($userIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->get('/peserta-lk1')->assertForbidden();

        // Admin PA bisa unduh ZIP paket lengkap LK I
        $this->actingAs($adminPa)->get("/pengajuan-lk1/{$pengajuan->id}/zip")->assertOk();
    }
}
