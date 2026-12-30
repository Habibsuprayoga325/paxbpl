<?php

namespace Tests\Feature;

use App\Mail\BalasanSuratMasukMail;
use App\Models\Agenda;
use App\Models\DokumenTahap;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Notifikasi;
use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\PenilaianLk1;
use App\Models\Sertifikat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RevisiLk1SpreadsheetNikBplTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $nama = 'dok.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF"
        );
    }

    private function buatUser(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge([
            'username' => "{$role}.rev{$n}",
            'nama' => ucfirst($role)." Rev {$n}",
            'role' => $role,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    public function test_pengajuan_lk1_8_tahap_delegasi_lintas_komisariat_mentor_ubah_agenda_dan_bpl_sk_workspace(): void
    {
        Storage::fake('private_docs');

        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $kom2 = Komisariat::create(['nomor' => 2, 'nama' => 'KOMISARIAT HUMTEK', 'kampus' => 'UPB', 'aktif' => true]);

        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id, 'nama' => $kom1->nama]);
        $uKom2 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom2->id, 'nama' => $kom2->nama]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $koord = Kader::create([
            'nama' => 'Fajar Koordinator',
            'nik' => '3216011001990001',
            'nim' => '1901001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom1->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $anggota = Kader::create([
            'nama' => 'Intan Anggota MoT',
            'nik' => '3216011001990002',
            'nim' => '1901002',
            'jenis_kelamin' => 'P',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom2->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $mentor = Kader::create([
            'nama' => 'Rizky Mentor Senior',
            'nik' => '3216011001990003',
            'nim' => '1901003',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FE',
            'jurusan' => 'Manajemen',
            'komisariat_id' => $kom1->id,
        ]);
        $uKoord = $this->buatUser(User::ROLE_KADER, ['kader_id' => $koord->id, 'nama' => $koord->nama]);

        // 1. Halaman Pengajuan LK I menampilkan 8 tahap, Surat Pemberitahuan Cabang, tanpa Catatan tambahan Admin PA
        $this->actingAs($uKom1)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('8 tahap')
            ->assertSee('Surat Pemberitahuan Cabang')
            ->assertSee('Berita Acara Pengenalan HMI')
            ->assertSee('Berita Acara Rapat Harian LK I')
            ->assertDontSee('Catatan tambahan untuk Admin PA');

        // Tahap 1: Kirim 3 dokumen baru
        $this->actingAs($uKom1)->post('/pengajuan-lk1/ajuan', [
            'surat_pengajuan' => $this->pdf('surat_pemberitahuan.pdf'),
            'ba_pengenalan_hmi' => $this->pdf('ba_pengenalan.pdf'),
            'ba_rapat_harian_lk1' => $this->pdf('ba_rahar.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        $this->actingAs($uKom1)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('Pendukung Rakor 1');

        $p = PengajuanLk1::firstOrFail();
        $this->assertSame(1, $p->nomorTahap());
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertSame(PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1, $p->fresh()->status);
        $this->assertSame(2, $p->fresh()->nomorTahap());

        // Tahap 2 (Pendukung Rakor 1): Proposal LK I WAJIB unggah PDF (diblokir 403 di Workspace)
        $encProposal = WorkspaceDokumen::encodeSlotLk1($p->id, 'proposal_lk1');
        $this->actingAs($uKom1)->get("/workspace/editor/lk1_proposal?sumber=dokumen_lk1&id={$encProposal}")->assertForbidden();

        $this->actingAs($uKom1)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('Proposal Kegiatan LK I')
            ->assertSee('Unggah PDF Proposal Kegiatan')
            ->assertSee('Pengajuan Delegasi')
            ->assertSee('Permohonan SK SC/OC');

        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/pendukung-rakor1", [
            'proposal_lk1' => $this->pdf('proposal.pdf'),
            'susunan_panitia' => $this->pdf('panitia.pdf'),
            'pengajuan_delegasi' => $this->pdf('delegasi.pdf'),
            'permohonan_sk_sc_oc' => $this->pdf('sk_sc_oc.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        // Cek aturan khusus Pengajuan Delegasi: dikirim ke Komisariat lain (uKom2 dapat notifikasi + akses berkas), sedangkan dokumen lain 403 untuk uKom2!
        $this->assertTrue(
            Notifikasi::where('user_id', $uKom2->id)->where('pesan', 'like', '%Pengajuan Delegasi LK I%')->exists()
        );
        $this->actingAs($uKom2)->get('/pengajuan-lk1?tab=delegasi')
            ->assertOk()
            ->assertSee('KOMISARIAT PELITA BANGSA');

        $dokDelegasi = DokumenTahap::where('pengajuan_id', $p->id)->where('jenis', 'pengajuan_delegasi')->firstOrFail();
        $dokProposal = DokumenTahap::where('pengajuan_id', $p->id)->where('jenis', 'proposal_lk1')->firstOrFail();
        $this->actingAs($uKom2)->get(route('berkas.dokumen', $dokDelegasi->berkas_id))->assertOk();
        $this->actingAs($uKom2)->get(route('berkas.dokumen', $dokProposal->berkas_id))->assertForbidden();

        // Admin PA menyetujui Pendukung Rakor 1 -> lanjut ke Tahap 3 (Rakor 1)
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertSame(PengajuanLk1::STATUS_ISI_RAKOR1, $p->fresh()->status);
        $this->assertSame(3, $p->fresh()->nomorTahap());

        // Tahap 3 (Rakor 1): rencana -> setuju -> lapor Berita Acara Rakor 1 -> setuju
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/rencana", [
            'tanggal' => now()->addDays(2)->format('Y-m-d'),
            'waktu' => '13:00',
            'tempat' => 'Sekretariat',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->actingAs($uKom1)->get('/pengajuan-lk1')->assertOk()->assertSee('Berita Acara Rakor 1');

        $tglAwal = now()->addDays(14)->format('Y-m-d');
        $tglAkhirAwal = now()->addDays(17)->format('Y-m-d');
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/1/lapor", [
            'hasil' => 'terlaksana',
            'dokumen_hasil' => $this->pdf('ba_rakor1.pdf'),
            'tanggal_mulai' => $tglAwal,
            'tanggal_selesai' => $tglAkhirAwal,
            'tempat' => 'Villa Awal',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // Cek agenda LK I tercatat di kalender
        $agendaLk1 = Agenda::where('pengajuan_lk1_id', $p->id)->first();
        $this->assertNotNull($agendaLk1);
        $this->assertSame($tglAwal, $agendaLk1->tanggal->format('Y-m-d'));

        // Tahap 4 (Pendukung Rakor 2): tanpa surat pemberitahuan PA + dengan File List Mentor (dropdown Kader -> auto PDF)
        $this->actingAs($uKom1)->get('/pengajuan-lk1')
            ->assertOk()
            ->assertSee('File List Mentor')
            ->assertSee('Rizky Mentor Senior')
            ->assertDontSee('Surat pemberitahuan pelaksanaan LK I ke Bidang PA');

        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/pendukung-rakor2", [
            'fiksasi_peserta' => 15,
            'mentor_ids' => [$mentor->id],
            'konsep_lk1' => $this->pdf('konsep.pdf'),
            'surat_permohonan_mot' => $this->pdf('mot.pdf'),
            'surat_permohonan_screener' => $this->pdf('scr.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        $this->assertDatabaseHas('dokumen_tahap', ['pengajuan_id' => $p->id, 'jenis' => 'daftar_mentor']);
        $this->assertSame([$mentor->id], $p->fresh()->data['mentor_ids']);

        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        // Tahap 5 (Rakor 2): Berita Acara Rakor 2 + Ubah Agenda/Tanggal Pelaksanaan opsional -> sinkron ke Kalender!
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/2/rencana", [
            'tanggal' => now()->addDays(6)->format('Y-m-d'),
            'waktu' => '15:00',
            'tempat' => 'Sekretariat',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->actingAs($uKom1)->get('/pengajuan-lk1')->assertOk()->assertSee('Berita Acara Rakor 2');

        $tglBaru = now()->addDays(21)->format('Y-m-d');
        $tglAkhirBaru = now()->addDays(24)->format('Y-m-d');
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/rakor/2/lapor", [
            'hasil' => 'terlaksana',
            'dokumen_hasil' => $this->pdf('ba_rakor2.pdf'),
            'ubah_agenda' => 1,
            'tanggal_mulai' => $tglBaru,
            'tanggal_selesai' => $tglAkhirBaru,
            'tempat' => 'Villa Baru Hasil Rakor 2',
        ])->assertRedirect('/pengajuan-lk1');
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');

        $p->refresh();
        $this->assertSame(PengajuanLk1::STATUS_MENUNGGU_SK, $p->status);
        $this->assertSame($tglBaru, $p->tanggal_mulai->format('Y-m-d'));
        $this->assertSame('Villa Baru Hasil Rakor 2', $p->tempat);
        $this->assertSame($tglBaru, $agendaLk1->fresh()->tanggal->format('Y-m-d'));
        $this->assertSame('Villa Baru Hasil Rakor 2', $agendaLk1->fresh()->tempat);

        // Tahap 6 (BPL Penerbitan SK): Koordinator MoT DILARANG masuk Anggota MoT
        $this->actingAs($bpl)->post("/pengajuan-lk1/{$p->id}/terbitkan-sk", [
            'nomor_sk_mot' => '01/KPTS/BPL/2026',
            'nomor_sk_screener' => '02/KPTS/BPL/2026',
            'koordinator_id' => $koord->id,
            'anggota_ids' => [$koord->id], // duplikat!
            'screener_ids' => [$anggota->id],
        ])->assertSessionHasErrors('anggota_ids');

        // BPL buka Workspace SK MoT (menyiapkan SK dari lampiran susunan tim)
        $resSiap = $this->actingAs($bpl)->post("/pengajuan-lk1/{$p->id}/siapkan-sk", [
            'jenis_sk' => 'mot',
            'nomor_sk_mot' => '11/KPTS/BPL/2026',
            'nomor_sk_screener' => '12/KPTS/BPL/2026',
            'koordinator_id' => $koord->id,
            'anggota_ids' => [$anggota->id],
            'screener_ids' => [$anggota->id],
        ]);
        $resSiap->assertRedirect();
        $this->assertStringContainsString('/workspace/editor/sk_mot', (string) $resSiap->headers->get('Location'));

        $skMotDraft = $p->fresh()->skMot();
        $this->assertNotNull($skMotDraft);
        $wsMot = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_SK_LK1)
            ->where('sumber_id', $skMotDraft->id)
            ->firstOrFail();
        $this->assertStringContainsString('Fajar Koordinator', json_encode($wsMot->konten));
        $this->assertStringContainsString('Intan Anggota MoT', json_encode($wsMot->konten));

        // BPL sahkan & kirim SK MoT dan SK Screener
        $this->actingAs($bpl)->post("/pengajuan-lk1/{$p->id}/terbitkan-sk", [
            'nomor_sk_mot' => '11/KPTS/BPL/2026',
            'nomor_sk_screener' => '12/KPTS/BPL/2026',
            'koordinator_id' => $koord->id,
            'anggota_ids' => [$anggota->id],
            'screener_ids' => [$anggota->id],
        ])->assertRedirect('/tugas');
        $this->assertSame(PengajuanLk1::STATUS_BERJALAN, $p->fresh()->status);

        // Tahap 7-8: Berita Acara Pelaksanaan LK I TERKUNCI di Workspace (403) sebelum 4 syarat terpenuhi!
        $encBaAkhir = WorkspaceDokumen::encodeSlotLk1($p->id, 'laporan_pelaksanaan');
        $this->actingAs($uKom1)->get("/workspace/editor/berita_acara?sumber=dokumen_lk1&id={$encBaAkhir}")->assertForbidden();

        // Daftar 1 peserta -> terima -> nilai -> kunci -> upload SK Kelulusan -> upload Sertifikat LK I
        $this->post('/daftar-lk1', [
            'pengajuan_id' => $p->id,
            'nama' => 'Peserta Lulus Lengkap',
            'nik' => '3216012002050001',
            'nim' => '2611001',
            'jenis_kelamin' => 'L',
            'hp' => '081211112222',
            'email' => 'peserta.lulus@contoh.id',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'angkatan' => 2024,
            'semester' => 2,
        ])->assertRedirect();
        $pd = PendaftarLk1::where('nim', '2611001')->firstOrFail();
        $this->actingAs($uKom1)->post("/pendaftar-lk1/{$pd->id}/verifikasi", ['keputusan' => 'diterima'])->assertRedirect();
        $pen = PenilaianLk1::where('pendaftar_id', $pd->id)->firstOrFail();

        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/nilai/{$pen->id}", [
            'afektif' => 85, 'tugas' => 80, 'tes' => 80, 'hafalan' => 80, 'psikomotorik' => 80,
        ])->assertRedirect();
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/kunci")->assertRedirect();
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post("/peserta-lk1/{$p->id}/sk-kelulusan", [
            'sk_kelulusan' => $this->pdf('sk_lulus.pdf'),
        ])->assertRedirect();

        $kaderBaru = Kader::where('nim', '2611001')->firstOrFail();
        $this->assertSame('3216012002050001', $kaderBaru->nik);
        $sert = Sertifikat::where('kader_id', $kaderBaru->id)->where('jenjang', 'LK I')->firstOrFail();
        $this->actingAs($uKom1)->post("/pengajuan-lk1/sertifikat/{$sert->id}", [
            'berkas' => $this->pdf('sertifikat_lk1.pdf'),
        ])->assertRedirect();

        // Kini 4 syarat terpenuhi -> Berita Acara Pelaksanaan LK I TERBUKA di Workspace & dapat dikirim tanpa 3 textarea lama!
        $this->assertTrue($p->fresh()->semuaSyaratPenyelesaianTerpenuhi());
        $this->actingAs($uKom1)->get("/workspace/editor/berita_acara?sumber=dokumen_lk1&id={$encBaAkhir}")->assertOk();
        $this->actingAs($uKom1)->post("/pengajuan-lk1/{$p->id}/laporan", [
            'dokumen_laporan' => $this->pdf('ba_pelaksanaan.pdf'),
        ])->assertRedirect('/pengajuan-lk1');

        // Admin PA sahkan -> Berita Acara LK I resmi pakai Kop Admin PA + Arsip Dokumen tampil rapi terkelompok
        $this->actingAs($pa)->post("/pengajuan-lk1/{$p->id}/tinjau", ['keputusan' => 'setuju'])->assertRedirect('/tugas');
        $this->assertSame(PengajuanLk1::STATUS_SELESAI, $p->fresh()->status);
        $this->assertSame(WorkspaceDokumen::UNIT_PA, app(WorkspaceService::class)->tentukanKopOtomatis('berita_acara', 'pengajuan_lk1', $p->id));

        $this->actingAs($pa)->get('/arsip?tab=lk1')
            ->assertOk()
            ->assertSee('Dokumen Pengajuan &amp; Rakor', false)
            ->assertSee('Surat Keputusan (SK BPL &amp; Kelulusan)', false);
    }

    public function test_instruktur_mot_spreadsheet_csv_formula_akun_pdf_csv_dan_sk_kelulusan_workspace_only(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PB', 'kampus' => 'UPB', 'aktif' => true]);
        $koord = Kader::create([
            'nama' => 'Koordinator MoT CSV',
            'nim' => '1800111',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $uKoord = $this->buatUser(User::ROLE_KADER, ['kader_id' => $koord->id, 'nama' => $koord->nama]);

        $p = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_selesai' => now()->addDay(),
            'tempat' => 'Aula UPB',
        ]);
        $p->sk()->create([
            'jenis' => 'mot',
            'nomor' => '05/KPTS/BPL/2026',
            'anggota' => ['koordinator_id' => $koord->id, 'anggota_ids' => []],
            'diterbitkan_at' => now(),
        ]);

        $pd = PendaftarLk1::create([
            'nomor' => 'LK1-2026-01-AAAAA',
            'pengajuan_id' => $p->id,
            'komisariat_id' => $kom->id,
            'nama' => 'Habib Spreadsheet',
            'nik' => '3216013003040009',
            'nim' => '2500999',
            'jenis_kelamin' => 'L',
            'hp' => '081233334444',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'semester' => 3,
            'status' => 'diterima',
        ]);
        $pen = PenilaianLk1::create([
            'pengajuan_id' => $p->id,
            'pendaftar_id' => $pd->id,
            'peserta_key' => 'pendaftar:'.$pd->id,
            'nilai' => [],
            'total_nilai' => 0,
            'lulus' => false,
        ]);

        // 1. Halaman Peserta LK I memakai Spreadsheet multi-sheet (tanpa unggah PDF eksternal di SK Kelulusan)
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/peserta-lk1')
            ->assertOk()
            ->assertSee('1. Afektif (50%)')
            ->assertSee('2. Kognitif (20%)')
            ->assertSee('3. Psikomotorik (30%)')
            ->assertSee('4. Rekap &amp; Status', false)
            ->assertSee('Template CSV')
            ->assertDontSee('Atau unggah PDF pindaian eksternal');

        // 2. Uji rumus spreadsheet persis referensi CSV Penilaian_LK_I_Kom_PB.xlsx:
        //    Afektif: 100 - (5+5+0+5+5) = 80 -> 50% = 40.00
        //    Kognitif: tugas [80,90,70,80,80] avg 80, tes1 70, tes2 90 -> (80+70+90)/3 = 80 -> 20% = 16.00
        //    Psikomotorik: total keaktifan 80 (16 per materi) -> 30% = 24.00
        //    Total = 80.00 -> Predikat BAIK -> LULUS
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/{$p->id}/simpan-massal", [
                'baris' => [
                    $pen->id => [
                        'afektif_materi' => ['spi_sph' => 5, 'ndp' => 5, 'mission' => 0, 'konstitusi' => 5, 'kmo' => 5],
                        'tugas_materi' => ['spi_sph' => 80, 'ndp' => 90, 'mission' => 70, 'konstitusi' => 80, 'kmo' => 80],
                        'tes1' => 70,
                        'tes2' => 90,
                        'psiko_materi' => ['spi_sph' => 16, 'ndp' => 16, 'mission' => 16, 'konstitusi' => 16, 'kmo' => 16],
                    ],
                ],
            ])->assertRedirect();

        $pen->refresh();
        $this->assertEquals(80.0, (float) $pen->total_nilai);
        $this->assertTrue($pen->lulus);
        $this->assertSame('BAIK', PenilaianLk1::predikat((float) $pen->total_nilai));

        // 3. Unduh Template CSV & Ekspor CSV
        $tplCsv = $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get("/peserta-lk1/{$p->id}/template-csv")
            ->assertOk();
        $this->assertStringContainsString('Habib Spreadsheet', $tplCsv->streamedContent());

        // 4. Impor CSV memperbarui nilai
        $csvContent = "ID,No,Nama Peserta,NIM,Program Studi,Fakultas/Universitas,Afektif_SPI_SPH,Afektif_NDP,Afektif_MISSION,Afektif_KONSTITUSI,Afektif_KMO,Tugas_SPI_SPH,Tugas_NDP,Tugas_MISSION,Tugas_KONSTITUSI,Tugas_KMO,Nilai_Tes_1,Nilai_Tes_2,Psiko_SPI_SPH,Psiko_NDP,Psiko_MISSION,Psiko_KONSTITUSI,Psiko_KMO,Catatan_Rekomendasi\n"
            ."{$pen->id},1,Habib Spreadsheet,2500999,TI,FT / UPB,0,0,0,0,0,90,90,90,90,90,90,90,18,18,18,18,18,Lulus sangat baik\n";
        $csvFile = UploadedFile::fake()->createWithContent('nilai.csv', $csvContent);

        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/{$p->id}/impor-csv", ['file_csv' => $csvFile])
            ->assertRedirect();
        $pen->refresh();
        // Afektif 100*0.5=50 + Kognitif 90*0.2=18 + Psikomotorik 90*0.3=27 = 95.00 (ISTIMEWA)
        $this->assertEquals(95.0, (float) $pen->total_nilai);
        $this->assertSame('ISTIMEWA', PenilaianLk1::predikat((float) $pen->total_nilai));

        $expCsv = $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get("/peserta-lk1/{$p->id}/ekspor-csv")
            ->assertOk();
        $expCsvText = $expCsv->streamedContent();
        $this->assertStringContainsString('ISTIMEWA', $expCsvText);
        $this->assertStringContainsString('=""3216013003040009""', $expCsvText);

        // 5. Kunci penilaian -> otomatis buat Kader (termasuk NIK) + tombol Unduh PDF Akun & Unduh CSV Akun bekerja
        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/peserta-lk1/{$p->id}/kunci")
            ->assertRedirect();
        $this->assertDatabaseHas('kader', ['nim' => '2500999', 'nik' => '3216013003040009']);

        $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get('/peserta-lk1')
            ->assertOk()
            ->assertSee('Unduh PDF Akun')
            ->assertSee('Unduh CSV Akun')
            ->assertSee('Buat SK Kelulusan di Workspace')
            ->assertDontSee('Atau unggah PDF pindaian eksternal');

        $akunPdf = $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get("/peserta-lk1/{$p->id}/akun-baru/pdf")
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', $akunPdf->getContent());

        $akunCsv = $this->actingAs($uKoord)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get("/peserta-lk1/{$p->id}/akun-baru/csv")
            ->assertOk();
        $csvAkunText = $akunCsv->streamedContent();
        $this->assertStringContainsString('Habib Spreadsheet', $csvAkunText);
        $this->assertStringContainsString('3216013003040009', $csvAkunText);
    }

    public function test_nik_data_kader_komisariat_kelola_dan_sakelar_super_admin(): void
    {
        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $kom2 = Komisariat::create(['nomor' => 2, 'nama' => 'KOMISARIAT DUA', 'kampus' => 'PresUniv', 'aktif' => true]);

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $uKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);

        // Default sakelar Super Admin = AKTIF -> Komisariat 1 boleh Tambah, Impor, Ekspor Excel, dan Ekspor CSV (terkunci ke komisariatnya sendiri)
        $this->assertTrue(Pengaturan::komisariatBolehKelolaKader());

        $this->actingAs($uKom1)->get('/kader')
            ->assertOk()
            ->assertSee('Tambah kader')
            ->assertSee('Impor Excel')
            ->assertSee('Ekspor PDF')
            ->assertSee('NIK');

        // Komisariat 1 menambah kader (meski mencoba kirim komisariat_id = kom2, tetap dipaksa ke kom1!)
        $this->actingAs($uKom1)->post('/kader', [
            'nama' => 'Kader Baru Komisariat',
            'nik' => '3216011111040001',
            'nim' => '2401001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Barat',
            'hp' => '081211110001',
            'email' => 'kader.kom1@contoh.id',
            'angkatan' => 2024,
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom2->id, // akan dipaksa ke kom1
        ])->assertRedirect();

        $kaderKom1 = Kader::where('nim', '2401001')->firstOrFail();
        $this->assertSame($kom1->id, $kaderKom1->komisariat_id);
        $this->assertSame('3216011111040001', $kaderKom1->nik);

        // NIK tampil di Data Kader untuk Admin PA, Admin BPL, dan Komisariat
        foreach ([$pa, $bpl, $uKom1] as $actor) {
            $this->actingAs($actor)->get('/kader')
                ->assertOk()
                ->assertSee('3216011111040001');
        }

        // Unduh format template Excel dari Komisariat -> kolom NIK (B), NIM (C), No HP (J) wajib berformat Teks (@)
        $tplRes = $this->actingAs($uKom1)->get('/kader/template')->assertOk();
        $tmpTpl = tempnam(sys_get_temp_dir(), 'tpl_kom_').'.xlsx';
        file_put_contents($tmpTpl, $tplRes->streamedContent());
        $wbTpl = IOFactory::load($tmpTpl);
        $wsTpl = $wbTpl->getSheetByName('Data Kader');
        $this->assertNotNull($wsTpl);
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('B:B')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('B2')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('B3')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('B100')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('C2')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $wsTpl->getStyle('J2')->getNumberFormat()->getFormatCode());
        $this->assertSame(DataType::TYPE_STRING, $wsTpl->getCell('B2')->getDataType());
        $this->assertSame('3216014502030001', (string) $wsTpl->getCell('B2')->getValue());
        @unlink($tmpTpl);

        // Impor Excel dari Komisariat (NIK berawalan apostrof tetap bersih, notasi ilmiah ditolak dengan pesan jelas)
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Data Kader');
        $ws->fromArray([
            ['Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan'],
            ['Kader Impor Kom1', "'3216012222040002", '2401002', 'P', 'Cikarang', 'TI', 'FT', 'UPB', 'KOMISARIAT DUA', '081222220002', 'impor.kom1@contoh.id', '2024'],
            ['Kader Ilmiah Gagal', '3.21601E+15', '2401099', 'L', 'Cikarang', 'TI', 'FT', 'UPB', 'KOMISARIAT DUA', '081222220099', 'ilmiah@contoh.id', '2024'],
        ]);
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'imp_kom_').'.xlsx';
        (new Xlsx($ss))->save($tmpXlsx);
        $upload = new UploadedFile($tmpXlsx, 'impor.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $resImpor = $this->actingAs($uKom1)->post('/kader/impor', ['file_excel' => $upload])->assertRedirect('/kader');
        @unlink($tmpXlsx);

        $hasilImpor = session('hasil_impor');
        $this->assertCount(1, $hasilImpor['gagal'] ?? []);
        $this->assertStringContainsString('angka ilmiah Excel', implode(' ', $hasilImpor['gagal'][0]['errors'] ?? []));

        $kaderImp = Kader::where('nim', '2401002')->firstOrFail();
        $this->assertSame($kom1->id, $kaderImp->komisariat_id);
        $this->assertSame('3216012222040002', $kaderImp->nik);
        $idAkunAwal = $kaderImp->akun?->id;
        $jumlahKaderAwal = Kader::count();

        // Impor ulang Excel oleh Komisariat 1 dengan NIM/Nama/Email sama tetapi NIK, Alamat, & HP BARU -> harus MENIMPA data lama (tanpa duplikasi & tanpa reset akun)
        $kaderKom2 = Kader::create([
            'nama' => 'Kader Komisariat Dua',
            'nik' => '3216099999040009',
            'nim' => '2409999',
            'jenis_kelamin' => 'L',
            'alamat' => 'Tambun',
            'kampus' => 'STEBI',
            'fakultas' => 'FE',
            'jurusan' => 'Akuntansi',
            'angkatan' => 2024,
            'hp' => '081299990009',
            'email' => 'kom2@contoh.id',
            'komisariat_id' => $kom2->id,
            'status' => 'aktif',
        ]);

        $ssTimpa = new Spreadsheet;
        $wsTimpa = $ssTimpa->getActiveSheet();
        $wsTimpa->setTitle('Data Kader');
        $wsTimpa->fromArray([
            ['Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan'],
            ['Kader Impor Kom1', "'3216012222040999", '2401002', 'P', 'Cikarang Selatan Baru', 'Teknik Informatika', 'Fakultas Teknik', 'UPB', 'KOMISARIAT SATU', '081222220999', 'impor.kom1@contoh.id', '2024'],
            // Upaya menimpa kader milik Komisariat 2 dari akun Komisariat 1 wajib ditolak
            ['Kader Komisariat Dua', "'3216099999040888", '2409999', 'L', 'Coba Timpa', 'Akuntansi', 'FE', 'STEBI', 'KOMISARIAT SATU', '081299990888', 'kom2@contoh.id', '2024'],
        ]);
        $tmpTimpa = tempnam(sys_get_temp_dir(), 'timpa_kom_').'.xlsx';
        (new Xlsx($ssTimpa))->save($tmpTimpa);
        $uploadTimpa = new UploadedFile($tmpTimpa, 'timpa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($uKom1)->post('/kader/impor', [
            'file_excel' => $uploadTimpa,
            'timpa_data_ada' => '1',
        ])->assertRedirect('/kader');
        @unlink($tmpTimpa);

        $hasilTimpa = session('hasil_impor');
        $this->assertCount(0, $hasilTimpa['berhasil'] ?? []);
        $this->assertCount(1, $hasilTimpa['diperbarui'] ?? [], 'Baris kader eksisting Komisariat 1 dengan NIK baru harus diperbarui');
        $this->assertCount(1, $hasilTimpa['gagal'] ?? [], 'Upaya menimpa kader komisariat lain harus ditolak');
        $this->assertStringContainsString('komisariat lain', implode(' ', $hasilTimpa['gagal'][0]['errors'] ?? []));

        $kaderImp->refresh();
        $this->assertSame('3216012222040999', $kaderImp->nik, 'NIK baru dari impor Excel wajib tersimpan menimpa NIK lama');
        $this->assertSame('Cikarang Selatan Baru', $kaderImp->alamat);
        $this->assertSame('081222220999', $kaderImp->hp);
        $this->assertSame($idAkunAwal, $kaderImp->akun?->id, 'Akun login kader lama tidak boleh dibuat ulang');
        $this->assertSame($jumlahKaderAwal + 1, Kader::count(), 'Tidak boleh muncul baris kader duplikat');
        $this->assertSame('3216099999040009', $kaderKom2->fresh()->nik, 'Kader komisariat lain tidak boleh ikut berubah');

        // Kasus nyata: mengganti NIK DAN NIM sekaligus pada kader eksisting saat kolom Angkatan kosong / file dari Ekspor Excel
        $habib = Kader::create([
            'nama' => 'Habib Suprayoga',
            'nik' => '0000000000000110',
            'nim' => '312310001',
            'jenis_kelamin' => 'L',
            'alamat' => 'BELUM DIISI',
            'kampus' => 'Universitas Pelita Bangsa',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'angkatan' => 2026,
            'hp' => '080000000000',
            'email' => 'belumdiisi110@example.com',
            'komisariat_id' => $kom1->id,
            'status' => 'aktif',
        ]);

        // Ekspor Excel sekarang menyertakan kolom Angkatan
        $eksporRes = $this->actingAs($uKom1)->post('/kader/ekspor', ['komisariat_ids' => [$kom1->id]])->assertOk();
        $tmpExp = tempnam(sys_get_temp_dir(), 'exp_kom_').'.xlsx';
        file_put_contents($tmpExp, $eksporRes->streamedContent());
        $wbExp = IOFactory::load($tmpExp);
        $rawExp = $wbExp->getActiveSheet()->toArray('', true, false, false);
        $this->assertContains('Angkatan', $rawExp[0], 'File Ekspor Excel wajib menyertakan kolom Angkatan');
        @unlink($tmpExp);

        // Impor ulang Excel tanpa kolom Angkatan (atau kosong) sambil mengganti NIK & NIM sekaligus
        $ssHabib = new Spreadsheet;
        $wsHabib = $ssHabib->getActiveSheet();
        $wsHabib->setTitle('HUMTEK UPB');
        $wsHabib->fromArray([
            ['No', 'Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email'],
            [1, 'Habib Suprayoga', "'3216011205030099", '312310608', 'Laki-laki', 'BELUM DIISI', 'Informatika', 'Teknik', 'Universitas Pelita Bangsa', 'KOMISARIAT SATU', '080000000000', 'belumdiisi110@example.com'],
        ]);
        $tmpHabib = tempnam(sys_get_temp_dir(), 'imp_habib_').'.xlsx';
        (new Xlsx($ssHabib))->save($tmpHabib);
        $uploadHabib = new UploadedFile($tmpHabib, 'habib_update.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($uKom1)->post('/kader/impor', [
            'file_excel' => $uploadHabib,
            'timpa_data_ada' => '1',
        ])->assertRedirect('/kader');
        @unlink($tmpHabib);

        $hasilHabib = session('hasil_impor');
        $this->assertCount(1, $hasilHabib['diperbarui'] ?? [], 'Baris Habib tanpa kolom Angkatan wajib berhasil memperbarui data lama');
        $this->assertCount(0, $hasilHabib['gagal'] ?? [], 'Tidak boleh gagal karena Kolom Angkatan kosong saat memperbarui kader eksisting');

        $habib->refresh();
        $this->assertSame('3216011205030099', $habib->nik);
        $this->assertSame('312310608', $habib->nim);
        $this->assertSame(2026, (int) $habib->angkatan, 'Angkatan lama di database wajib dipertahankan');

        // Halaman Detail Kader (Biodata) & Daftar Kader untuk Komisariat menampilkan NIM terbaru
        $this->actingAs($uKom1)->get("/kader/{$habib->id}")
            ->assertOk()
            ->assertSee('NIM')
            ->assertSee('312310608')
            ->assertSee('3216011205030099');
        $this->actingAs($uKom1)->get('/kader?q=312310608')
            ->assertOk()
            ->assertSee('Habib Suprayoga')
            ->assertSee('312310608');

        // Super Admin MENONAKTIFKAN sakelar Kelola Kader Komisariat di Master Data
        $this->actingAs($sa)->get('/master?tab=komisariat')
            ->assertOk()
            ->assertSee('Akses Tambah &amp; Impor Data Kader oleh Komisariat', false);
        $this->actingAs($sa)->post('/master/komisariat-kelola-kader')->assertRedirect('/master?tab=komisariat');
        $this->assertFalse(Pengaturan::komisariatBolehKelolaKader());

        // Setelah dinonaktifkan: Tambah, Template, & Impor untuk Komisariat -> 403, NAMUN Ekspor CSV tetap 200 OK!
        $this->actingAs($uKom1)->post('/kader', [
            'nama' => 'Harus Ditolak',
            'nik' => '3216013333040003',
            'nim' => '2401003',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang',
            'kampus' => 'UPB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
        ])->assertForbidden();
        $this->actingAs($uKom1)->get('/kader/template')->assertForbidden();
        $this->actingAs($uKom1)->post('/kader/impor', [])->assertForbidden();

        // Ekspor CSV Komisariat TETAP AKTIF & hanya memuat kader komisariatnya sendiri
        $csvRes = $this->actingAs($uKom1)->post('/kader/ekspor-csv')->assertOk();
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString('3216011111040001', $csvBody);
        $this->assertStringContainsString('Kader Baru Komisariat', $csvBody);

        // UI Komisariat saat nonaktif: sembunyikan Tambah & Impor, tetap tampilkan Ekspor PDF
        $this->actingAs($uKom1)->get('/kader')
            ->assertOk()
            ->assertDontSee('Tambah kader')
            ->assertDontSee('Impor Excel')
            ->assertSee('Ekspor PDF');
    }

    public function test_surat_masuk_publik_masuk_ke_admin_bpl_bukan_admin_pa(): void
    {
        Storage::fake('private_docs');
        Mail::fake();

        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        // Pengunjung publik kirim surat permohonan -> notifikasi ke Admin BPL (bukan Admin PA)
        $this->post('/surat-permohonan', [
            'dari' => 'BEM Pelita Bangsa',
            'kontak' => 'muammarfaris007@gmail.com',
            'perihal' => 'Permohonan Instruktur Pelatihan',
            'isi' => 'Mohon bantuan delegasi instruktur BPL untuk pelatihan kepemimpinan.',
        ])->assertRedirect();

        $surat = SuratMasuk::firstOrFail();
        $this->assertTrue(Notifikasi::where('user_id', $bpl->id)->where('tautan', '/surat-masuk')->exists());
        $this->assertFalse(Notifikasi::where('user_id', $pa->id)->where('tautan', '/surat-masuk')->exists());

        // Admin PA tidak punya akses ke Surat Masuk & Workspace Surat Masuk (403)
        $this->actingAs($pa)->get('/surat-masuk')->assertForbidden();
        $this->actingAs($pa)->get("/workspace/editor/pemberitahuan?sumber=surat_masuk&id={$surat->id}")->assertForbidden();

        // Admin BPL punya akses penuh + Kop BPL otomatis + email berlabel BPL
        $this->assertSame(
            WorkspaceDokumen::UNIT_BPL,
            app(WorkspaceService::class)->tentukanKopOtomatis('pemberitahuan', WorkspaceDokumen::SUMBER_SURAT_MASUK, $surat->id)
        );
        $this->actingAs($bpl)->get('/beranda')->assertOk()->assertSee('Surat masuk baru');
        $this->actingAs($bpl)->get('/surat-masuk')->assertOk()->assertSee('BEM Pelita Bangsa');
        $this->actingAs($bpl)->post("/surat-masuk/{$surat->id}/tindaklanjuti", [
            'status' => 'ditindaklanjuti',
            'catatan' => 'Disetujui oleh BPL.',
            'kirim_otomatis' => 1,
        ])->assertRedirect();

        Mail::assertSent(BalasanSuratMasukMail::class, function (BalasanSuratMasukMail $mail) {
            return $mail->hasTo('muammarfaris007@gmail.com')
                && str_contains((string) $mail->envelope()->subject, 'BPL HMI Kab. Bekasi');
        });
    }
}
