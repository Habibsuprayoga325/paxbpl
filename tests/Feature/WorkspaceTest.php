<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $extra = []): User
    {
        return User::create(array_merge([
            'username' => $role.'_'.uniqid(),
            'nama' => 'User '.$role,
            'role' => $role,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    private function pngMinimal(string $nama = 'gambar.png'): UploadedFile
    {
        // PNG 1x1 transparan valid
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png);
    }

    public function test_workspace_super_admin_kunci_header_footer_dan_ekspor_pdf_csv(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kaderUser = $this->buatUser(User::ROLE_KADER);

        // 1. Menu Workspace & Admin Surat terpisah rapi: SA/PA/BPL/Komisariat melihat keduanya; Kader hanya Workspace
        $this->actingAs($sa)->get('/beranda')->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Admin Surat')
            ->assertDontSee('<span>Kop surat</span>', false);
        $this->actingAs($pa)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat');
        $this->actingAs($bpl)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat')->assertDontSee('Template SK');
        $this->actingAs($kaderUser)->get('/beranda')->assertOk()->assertSee('Workspace')->assertDontSee('Admin Surat');
        $this->actingAs($bpl)->get('/template-sk')->assertNotFound();

        // 2. Workspace (/workspace) khusus Buku Agenda; Admin Surat (/workspace/admin) khusus 7 tab pengaturan
        $this->actingAs($sa)->get('/workspace')->assertOk()
            ->assertSee('Buku agenda')
            ->assertSee('Surat baru')
            ->assertDontSee('onsubmit="return confirm', false);
        $this->actingAs($sa)->get('/workspace/admin')->assertOk()
            ->assertSee('Pedoman Format')
            ->assertSee('Jenis Surat')
            ->assertSee('Kop Surat')
            ->assertSee('Penanda Tangan')
            ->assertSee('Penomoran')
            ->assertSee('Keamanan &amp; Data', false)
            ->assertDontSee('onsubmit="return confirm', false);
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=pa')->assertOk()
            ->assertSee('Kop Surat — Bidang PA');
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=bpl')->assertOk()
            ->assertSee('Kop Surat — BPL');
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=komisariat')->assertOk()
            ->assertSee('Kop Surat — Komisariat');

        $this->actingAs($pa)->get('/workspace/admin?tab=pedoman')->assertOk()->assertSee('Pedoman Format');
        $this->actingAs($bpl)->get('/workspace/admin?tab=jenis')->assertOk()->assertSee('Jenis Surat')->assertSee('rt-icon-x')->assertDontSee('return confirm');
        $this->actingAs($kaderUser)->get('/workspace')->assertOk()->assertSee('Buku agenda')->assertDontSee('Pedoman Format');
        $this->actingAs($kaderUser)->get('/workspace/admin')->assertForbidden();
        $this->actingAs($kaderUser)->get('/workspace?tampilan=pedoman')->assertForbidden();
        $this->actingAs($kaderUser)->post('/workspace/kop-surat', ['bidang' => 'pa'])->assertForbidden();
        $this->actingAs($kaderUser)->post('/workspace/pedoman/kunci', ['kunci_format' => 1])->assertForbidden();

        // Super Admin simpan Kop Surat 3 Unit (Bidang PA, BPL, Komisariat) secara terpisah
        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'pa',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG (P) KABUPATEN BEKASI',
            'baris3' => 'BIDANG PEMBINAAN ANGGOTA (PA)',
            'alamat' => 'Sekretariat PA Kab. Bekasi',
            'kontak' => 'pa@hmi-bekasi.or.id',
            'logo_width' => 64,
            'logo_height' => 64,
        ])->assertRedirect('/workspace/admin?tab=kop_surat&kop=pa&unit=pa');

        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'bpl',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG (P) KABUPATEN BEKASI',
            'baris3' => 'BADAN PENGELOLA LATIHAN (BPL)',
            'alamat' => 'Sekretariat BPL Kab. Bekasi',
            'kontak' => 'bpl@hmi-bekasi.or.id',
            'logo_width' => 60,
            'logo_height' => 60,
        ])->assertRedirect('/workspace/admin?tab=kop_surat&kop=bpl&unit=bpl');

        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'komisariat',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG (P) KABUPATEN BEKASI',
            'baris3' => 'KOMISARIAT PELITA BANGSA',
            'alamat' => 'Sekretariat Komisariat Bekasi',
            'kontak' => 'komisariat@hmi-bekasi.or.id',
            'logo_width' => 58,
            'logo_height' => 58,
        ])->assertRedirect('/workspace/admin?tab=kop_surat&kop=komisariat&unit=komisariat');

        $kopPaSaved = app(WorkspaceService::class)->kopSuratBidang('pa');
        $kopBplSaved = app(WorkspaceService::class)->kopSuratBidang('bpl');
        $kopKomSaved = app(WorkspaceService::class)->kopSuratBidang('komisariat');
        $this->assertSame('BIDANG PEMBINAAN ANGGOTA (PA)', $kopPaSaved['baris3']);
        $this->assertSame('BADAN PENGELOLA LATIHAN (BPL)', $kopBplSaved['baris3']);
        $this->assertSame('KOMISARIAT PELITA BANGSA', $kopKomSaved['baris3']);
        $this->assertSame(64, $kopPaSaved['logo_width']);
        $this->assertSame(60, $kopBplSaved['logo_width']);

        // 3. Super Admin buka Studio Header & Footer Terkunci (kanvas rich-text bebas kotak + garis kop manual + 6-handle resize + auto-close menu)
        $this->actingAs($sa)->get('/workspace?tampilan=header_footer')
            ->assertOk()
            ->assertSee('workspaceHeaderFooterStudio')
            ->assertSee('ws-kop-editor')
            ->assertSee('hapusKotakTabelKop')
            ->assertSee('Garis Kop')
            ->assertSee('ws-resize-box')
            ->assertSee('mulaiResizeAset')
            ->assertSee('Kop BPL')
            ->assertSee('Kop Bidang PA')
            ->assertSee('Layout &amp; Margins', false)
            ->assertSee('Penggaris')
            ->assertSee('toggleDarkMode()')
            ->assertSee('Ukuran Aset')
            ->assertSee('Auto Save')
            ->assertSee('Pratinjau:')
            ->assertDontSee('border-bottom: 1px solid #141A17')
            ->assertDontSee('1. Header Terkunci (Kop Surat &amp; Bismillah)', false);

        // Super Admin simpan Header rich-text (ukuran teks beda tiap baris) + Garis Kop tebal-tipis manual + ukuran gambar bebas
        $this->actingAs($sa)->post('/workspace/header-footer', [
            'kop_aktif' => 'bpl',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG BEKASI',
            'baris3' => 'BADAN PENGELOLA LATIHAN',
            'alamat' => 'Jl. Sekretariat Bekasi No. 1',
            'kontak' => 'bpl@hmi-bekasi.or.id',
            'kop_html' => '<p style="text-align:center;"><span style="font-size:16px;font-weight:bold;">BADAN PENGELOLA LATIHAN</span></p><p style="text-align:center;"><span style="font-size:14px;">(HMI) CABANG BEKASI</span></p><script>alert(1)</script>',
            'garis_gaya' => 'tebal_tipis',
            'garis_atas_px' => 4,
            'garis_bawah_px' => 1,
            'garis_jarak_px' => 2,
            'garis_warna' => '#000000',
            'garis_kiri_px' => 24,
            'garis_lebar_pct' => 92,
            'tampilkan_kop' => 1,
            'tampilkan_bismillah' => 1,
            'logo_width' => 72,
            'logo_height' => 72,
            'bismillah_width' => 260,
            'bismillah_height' => 68,
            'header_font_family' => 'tahoma',
            'header_font_size' => 15,
            'header_color' => '#0B3B21',
            'salam_penutup' => 'Billahittaufiq wal hidayah',
            'tempat_default' => 'Bekasi',
            'penandatangan_instansi' => 'BADAN PENGELOLA LATIHAN HMI CABANG BEKASI',
            'ketua_nama' => 'DEVA FAHREZA',
            'ketua_jabatan' => 'KETUA UMUM',
            'sekretaris_nama' => 'M. SIDIQ HIDAYAT',
            'sekretaris_jabatan' => 'SEKRETARIS UMUM',
            'stempel_width' => 130,
            'stempel_height' => 130,
            'ttd_ketua_width' => 150,
            'ttd_sekretaris_width' => 155,
            'ttd_height' => 78,
            'bismillah' => $this->pngMinimal('bismillah.png'),
            'stempel' => $this->pngMinimal('stempel.png'),
            'ttd_ketua' => $this->pngMinimal('ttd_ketua.png'),
            'ttd_sekretaris' => $this->pngMinimal('ttd_sekretaris.png'),
        ])->assertRedirect('/workspace/admin?tab=header_footer&kop=bpl');

        $kopSynced = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai;
        $this->assertEquals('CABANG BEKASI', $kopSynced['baris2']);

        $hf = app(WorkspaceService::class)->headerFooter('bpl');
        $this->assertEquals('DEVA FAHREZA', $hf['ketua_nama']);
        $this->assertStringContainsString('font-size: 16px', (string) $hf['kop_html']);
        $this->assertStringContainsString('font-size: 14px', (string) $hf['kop_html']);
        $this->assertStringNotContainsString('<script', (string) $hf['kop_html']);
        $this->assertSame('tebal_tipis', $hf['garis_gaya']);
        $this->assertSame(4, $hf['garis_atas_px']);
        $this->assertSame(1, $hf['garis_bawah_px']);
        $this->assertSame('#000000', $hf['garis_warna']);
        $this->assertSame(24, $hf['garis_kiri_px']);
        $this->assertSame(92, $hf['garis_lebar_pct']);
        $this->assertEquals(72, $hf['logo_width']);
        $this->assertEquals(260, $hf['bismillah_width']);
        $this->assertEquals(68, $hf['bismillah_height']);
        $this->assertEquals('tahoma', $hf['header_font_family']);
        $this->assertEquals(15, $hf['header_font_size']);
        $this->assertEquals(130, $hf['stempel_width']);
        $this->assertEquals(130, $hf['stempel_height']);
        $this->assertEquals(150, $hf['ttd_ketua_width']);
        $this->assertEquals(155, $hf['ttd_sekretaris_width']);
        $this->assertEquals(78, $hf['ttd_height']);
        $this->assertNotNull($hf['stempel_base64']);
        $this->assertNotNull($hf['ttd_ketua_base64']);
        $this->assertNotNull($hf['ttd_sekretaris_base64']);

        // Auto-save JSON endpoint untuk Studio Header & Footer
        $this->actingAs($sa)->postJson('/workspace/header-footer', [
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG BEKASI',
            'baris3' => 'BADAN PENGELOLA LATIHAN',
            'alamat' => 'Jl. Sekretariat Bekasi No. 1',
            'kontak' => 'bpl@hmi-bekasi.or.id',
            'tampilkan_kop' => 1,
            'tampilkan_bismillah' => 1,
            'salam_penutup' => 'Billahittaufiq wal hidayah',
            'tempat_default' => 'Bekasi',
            'penandatangan_instansi' => 'BADAN PENGELOLA LATIHAN HMI CABANG BEKASI',
            'ketua_nama' => 'DEVA FAHREZA',
            'ketua_jabatan' => 'KETUA UMUM',
            'sekretaris_nama' => 'M. SIDIQ HIDAYAT',
            'sekretaris_jabatan' => 'SEKRETARIS UMUM',
        ])->assertOk()->assertJson(['ok' => true]);

        // 4. Super Admin buka & simpan format baku keempat jenis dokumen di Editor Ruang Tulis (persis Gambar 2 & 7), lalu ekspor PDF & CSV
        foreach (WorkspaceDokumen::SEMUA_JENIS as $jenis) {
            $this->actingAs($sa)->get("/workspace/editor/{$jenis}")
                ->assertOk()
                ->assertSee('id="editor"', false)
                ->assertSee('Tulis + Pratinjau')
                ->assertSee('Data Surat')
                ->assertSee('Mode Fokus')
                ->assertSee('Tarik Data')
                ->assertSee('Kalimat baku')
                ->assertSee('Panduan Menulis')
                ->assertSee('Nama : Budi')
                ->assertSee('Menimbang : a. bahwa ...')
                ->assertSee('Legal (21,59')
                ->assertSee('sysConfirmModal')
                ->assertDontSee('STRUKTUR DOKUMEN')
                ->assertDontSee('Cari di preview...');

            $konten = app(WorkspaceService::class)->kontenBawaan($jenis);
            $konten['nomor'] = '009/KPTS/A/VII/1446';

            $this->actingAs($sa)->post("/workspace/editor/{$jenis}/simpan", [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
                'sumber_id' => 0,
                'judul_workspace' => 'Master '.$jenis,
                'konten_json' => json_encode($konten),
            ])->assertRedirect();

            $resPdf = $this->actingAs($sa)->post("/workspace/editor/{$jenis}/pdf", [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
                'sumber_id' => 0,
                'konten_json' => json_encode($konten),
            ]);
            $resPdf->assertOk();
            $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());

            $resCsv = $this->actingAs($sa)->post("/workspace/editor/{$jenis}/csv", [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
                'sumber_id' => 0,
                'konten_json' => json_encode($konten),
            ]);
            $resCsv->assertOk();
            $this->assertStringStartsWith("\xEF\xBB\xBF", (string) $resCsv->getContent());
        }

        // 5. Uji Auto-Save JSON, sanitasi XSS ketat pada body_html Word, & ekstraksi tabel HTML -> CSV
        $resJson = $this->actingAs($sa)->postJson('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'judul_workspace' => 'Master SK MoT Word',
            'konten_json' => json_encode([
                'body_html' => '<p><strong>SURAT KEPUTUSAN RESMI</strong></p><script>alert(1)</script><p onclick="evil()">Paragraf Aman</p>',
                'lampiran_html' => '<p>Lampiran</p><table class="ws-table"><thead><tr><th>No</th><th>Nama</th><th>Peran</th></tr></thead><tbody><tr><td>1.</td><td>Iswandi Tahwa</td><td>Koordinator MOT</td></tr><tr><td>2.</td><td>Ahmad Jazuli</td><td>Anggota</td></tr></tbody></table>',
                'tempat_tetap' => 'Bekasi',
                'tanggal_hijriah' => '24 Rajab 1446 H',
                'tanggal_masehi' => '24 Januari 2025 M',
                'layout' => ['font_size' => 11, 'line_height' => 1.5, 'font_family' => 'serif'],
            ]),
        ]);
        $resJson->assertOk()->assertJson(['ok' => true]);
        $bodySaved = (string) $resJson->json('body_html');
        $this->assertStringContainsString('<strong>SURAT KEPUTUSAN RESMI</strong>', $bodySaved);
        $this->assertStringContainsString('Paragraf Aman', $bodySaved);
        $this->assertStringNotContainsString('<script', $bodySaved);
        $this->assertStringNotContainsString('onclick', $bodySaved);

        $csvWord = (string) $this->actingAs($sa)->post('/workspace/editor/sk_mot/csv', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode([
                'body_html' => $bodySaved,
                'lampiran_html' => (string) $resJson->json('lampiran_html'),
            ]),
        ])->assertOk()->getContent();
        $this->assertStringContainsString('Iswandi Tahwa', $csvWord);
        $this->assertStringContainsString('Koordinator MOT', $csvWord);
        $this->assertStringContainsString('Ahmad Jazuli', $csvWord);

        // Non-Admin (Kader) DILARANG membuka format baku (template); Admin PA & Admin BPL kini punya akses pengelola Workspace
        $this->actingAs($kaderUser)->get('/workspace/editor/sk_mot')->assertForbidden();
        $this->actingAs($pa)->get('/workspace/editor/sk_mot')->assertOk();
        $this->actingAs($bpl)->get('/workspace/editor/sk_mot')->assertOk();
    }

    public function test_rbac_buka_di_workspace_untuk_admin_pa_dan_admin_bpl(): void
    {
        Storage::fake('private_docs');

        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kader = Kader::create([
            'nama' => 'Rizky Pratama',
            'nim' => '24100001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // Buat data nyata: Pengajuan LK I + SK MoT, Surat Mandat LK II (PA) & SC (BPL), Agenda Berita Acara
        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(7),
            'tempat' => 'Villa Cisarua',
        ]);
        $skMot = SkLk1::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => 'mot',
            'nomor' => '009/KPTS/A/VII/1446',
            'anggota' => ['koordinator_nama' => 'Iswandi Tahwa', 'anggota_nama' => ['Ahmad Jazuli', 'Meta Firdayanti']],
        ]);

        $mandatLk2 = SuratMandat::create([
            'kader_id' => $kader->id,
            'jenjang' => 'LK II',
            'penyelenggara' => 'Cab. Bandung',
            'tanggal_mulai' => now()->addDays(10),
            'tanggal_selesai' => now()->addDays(15),
            'status' => 'menunggu',
        ]);
        $mandatSc = SuratMandat::create([
            'kader_id' => $kader->id,
            'jenjang' => 'SC',
            'penyelenggara' => 'Cab. Aceh',
            'tanggal_mulai' => now()->addDays(10),
            'tanggal_selesai' => now()->addDays(15),
            'status' => 'menunggu',
        ]);

        $agenda = Agenda::create([
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'jenis' => Agenda::JENIS_RAPAT_KOORDINASI,
            'sub' => 'Rapat Koordinasi',
            'sasaran' => 'semua',
            'judul' => 'Rakor Persiapan LK I',
            'tanggal' => now(),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'tempat' => 'Sekretariat',
            'status' => Agenda::STATUS_SELESAI,
            'notulensi' => ['ringkasan' => 'Pembahasan berjalan lancar', 'poin_penting' => 'Siapkan MoT', 'tindak_lanjut' => 'Terbitkan SK'],
        ]);

        // 1. SK MoT nyata: BPL boleh buka + edit + simpan (PDF SK otomatis dibuat/diperbarui!) + CSV; Admin PA 403!
        $this->actingAs($pa)->get("/workspace/editor/sk_mot?sumber=sk_lk1&id={$skMot->id}")->assertForbidden();
        $this->actingAs($bpl)->get("/workspace/editor/sk_mot?sumber=sk_lk1&id={$skMot->id}")
            ->assertOk()
            ->assertSee('Iswandi Tahwa')
            ->assertSee('009/KPTS/A/VII/1446');

        $kontenSk = app(WorkspaceService::class)->muatKonten('sk_mot', 'sk_lk1', $skMot->id)['konten'];
        $kontenSk['nomor'] = '010/KPTS/A/VII/1446';
        $this->actingAs($bpl)->post('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => 'sk_lk1',
            'sumber_id' => $skMot->id,
            'judul_workspace' => 'SK MoT Pelita Bangsa',
            'konten_json' => json_encode($kontenSk),
        ])->assertRedirect();

        $skFresh = $skMot->fresh();
        $this->assertEquals('010/KPTS/A/VII/1446', $skFresh->nomor);
        $this->assertNotNull($skFresh->pdf_berkas_id);

        $csvSk = $this->actingAs($bpl)->post('/workspace/editor/sk_mot/csv', [
            'sumber_tipe' => 'sk_lk1',
            'sumber_id' => $skMot->id,
            'konten_json' => json_encode($kontenSk),
        ])->assertOk()->getContent();
        $this->assertStringContainsString('Iswandi Tahwa', (string) $csvSk);
        $this->assertStringContainsString('Ahmad Jazuli', (string) $csvSk);

        // 2. Surat Mandat: PA boleh buka LK II, dilarang SC; BPL boleh buka SC, dilarang LK II!
        $this->actingAs($pa)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandatLk2->id}")
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('Cab. Bandung');
        $this->actingAs($pa)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandatSc->id}")->assertForbidden();

        $this->actingAs($bpl)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandatSc->id}")
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('Cab. Aceh');
        $this->actingAs($bpl)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandatLk2->id}")->assertForbidden();

        // 3. Berita Acara Agenda & LK I: PA dan BPL memakai Editor Ruang Tulis 1:1 (tanpa clutter Word); Kader 403 pada agenda orang lain!
        $this->actingAs($pa)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")
            ->assertOk()
            ->assertSee('Rakor Persiapan LK I')
            ->assertSee('Data Surat')
            ->assertSee('Mode Fokus')
            ->assertSee('Tarik Data')
            ->assertSee('Panduan Menulis')
            ->assertSee('Legal (21,59')
            ->assertDontSee('STRUKTUR DOKUMEN');
        $this->actingAs($bpl)->get("/workspace/editor/berita_acara?sumber=pengajuan_lk1&id={$pengajuan->id}")
            ->assertOk()
            ->assertSee('KOMISARIAT PELITA BANGSA')
            ->assertSee('Data Surat')
            ->assertSee('Panduan Menulis')
            ->assertSee('Tarik Data');
        $this->actingAs($uKader)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")->assertForbidden();

        // 4. Penentuan Kop Surat otomatis: PA untuk Mandat LK II & Agenda PA; BPL untuk SK MoT, Mandat SC, & Pengajuan LK I
        $ws = app(WorkspaceService::class);
        $this->assertSame('bpl', $ws->tentukanKopOtomatis('sk_mot', 'sk_lk1', $skMot->id));
        $this->assertSame('pa', $ws->tentukanKopOtomatis('surat_mandat', 'surat_mandat', $mandatLk2->id));
        $this->assertSame('bpl', $ws->tentukanKopOtomatis('surat_mandat', 'surat_mandat', $mandatSc->id));
        $this->assertSame('pa', $ws->tentukanKopOtomatis('berita_acara', 'agenda', $agenda->id));
        $this->assertSame('bpl', $ws->tentukanKopOtomatis('berita_acara', 'pengajuan_lk1', $pengajuan->id));
    }

    public function test_footer_bebas_upload_gambar_drag_drop_margin_dan_rbac_edit_kanvas(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kaderUser = $this->buatUser(User::ROLE_KADER);

        $kom = Komisariat::create(['nomor' => 2, 'nama' => 'KOMISARIAT AT-TAQWA', 'kampus' => 'STAI', 'aktif' => true]);
        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(7),
            'tempat' => 'Bekasi',
        ]);
        $skMot = SkLk1::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => 'mot',
            'nomor' => '012/KPTS/A/I/1448',
            'anggota' => ['koordinator_nama' => 'Fajar Ramadhan', 'anggota_nama' => ['Intan Permata']],
        ]);

        // 1. Default kertas Legal + Footer bebas diedit langsung di kanvas (Sekretaris sejajar kiri di kolom kanan & TANPA garis horizontal sel pada tanggal Hijriah)
        $muatanAwal = app(WorkspaceService::class)->muatKonten('sk_mot');
        $this->assertSame('legal', $muatanAwal['konten']['layout']['paper_size']);
        $this->assertSame('portrait', $muatanAwal['konten']['layout']['orientation']);
        $this->assertStringContainsString('Billahittaufiq wal hidayah', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('Ditetapkan di', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('width: 52%; text-align: left', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringNotContainsString('border-bottom: 1px solid #141A17', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('<u>', (string) $muatanAwal['konten']['body_html']);
        $this->assertTrue((bool) ($muatanAwal['konten']['footer_di_kanvas'] ?? false));

        // Editor Super Admin memuat font Tahoma & Bookman Old Style, kertas Legal presisi, drawer Format, Panduan Menulis Ruang Tulis, & dialog konfirmasi sistem
        $this->actingAs($sa)->get('/workspace/editor/sk_mot')
            ->assertOk()
            ->assertSee('Tahoma')
            ->assertSee('Bookman Old Style')
            ->assertSee('Legal (21,59')
            ->assertSee('rt-formatter.js')
            ->assertSee('rt-toolbar.js')
            ->assertSee('rt-stylebar.js')
            ->assertSee('rt-editor.js')
            ->assertSee('sysConfirmModal');

        // 2. Upload gambar kanvas (Drag & Drop / tombol + Gambar / + Grafik): tersedia untuk seluruh peran terkorelasi Workspace (SA, PA, BPL, & Kader)
        $this->actingAs($pa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('pa.png')])->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($bpl)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('bpl.png')])->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($kaderUser)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('kader.png')])->assertOk()->assertJson(['ok' => true]);

        // File palsu (teks menyamar sebagai PNG) harus ditolak Magic Bytes / validasi image
        $palsu = UploadedFile::fake()->createWithContent('palsu.png', 'Bukan gambar PNG sungguhan');
        $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $palsu])->assertUnprocessable();

        // Super Admin unggah PNG valid -> 200 OK & dapat dilihat seluruh pengguna terautentikasi di Workspace
        $up = $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('bagan.png')])
            ->assertOk()
            ->assertJson(['ok' => true]);
        $asetId = (int) $up->json('id');
        $asetUrl = (string) $up->json('url');
        $this->assertSame('/workspace/aset/'.$asetId, $asetUrl);

        $this->actingAs($sa)->get($asetUrl)->assertOk();
        $this->actingAs($pa)->get($asetUrl)->assertOk();
        $this->actingAs($bpl)->get($asetUrl)->assertOk();
        $this->actingAs($kaderUser)->get($asetUrl)->assertOk();

        // 3. Super Admin simpan layout kustom (Legal + Tahoma + margin), Referensi, Revisi, Rumus LaTeX, Numbering Library & posisi stempel aman
        $resSaveSa = $this->actingAs($sa)->postJson('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'judul_workspace' => 'Master Kustom Legal',
            'konten_json' => json_encode([
                'body_html' => '<div class="ws-cover"><p>COVER SK</p></div>'
                    .'<div class="ws-toc"><p>DAFTAR ISI</p></div>'
                    .'<ol start="5" class="ws-list-paren"><li>Item Lima</li></ol>'
                    .'<p>Rumus: <span class="ws-eq"><span class="ws-eq-frac"><span class="ws-eq-num">a</span><span class="ws-eq-den">b</span></span></span></p>'
                    .'<div style="position: relative;"><img src="'.$asetUrl.'" alt="Stempel" style="position: absolute; left: 42px; top: -18px; width: 96px; z-index: 1; opacity: 0.85;"></div>'
                    .'<div style="position: fixed; top: 0px;">Overlay Terlarang</div>'
                    .'<img src="https://evil.example/pixel.png" alt="Jahat">'
                    .'<img src="javascript:alert(1)" alt="XSS">',
                'lampiran_html' => '',
                'layout' => [
                    'paper_size' => 'legal',
                    'orientation' => 'portrait',
                    'font_family' => 'tahoma',
                    'font_size' => 12,
                    'line_height' => 1.75,
                    'margin_top' => 25,
                    'margin_right' => 22,
                    'margin_bottom' => 24,
                    'margin_left' => 26,
                ],
                'referensi' => [
                    ['id' => 'ref_1', 'tipe' => 'AD/ART HMI', 'penulis' => 'PB HMI', 'tahun' => '2024', 'judul' => 'Anggaran Dasar HMI', 'sumber' => 'Kongres XXXII'],
                ],
                'revisi' => [
                    ['id' => 'rev_1', 'bagian' => 'Diktum', 'catatan' => 'Sesuaikan nomor surat', 'penulis' => 'Super Admin', 'peran' => 'super_admin', 'waktu' => '19/12/2026 03:20 WIB', 'selesai' => false],
                ],
            ]),
        ])->assertOk();

        $bodySa = (string) $resSaveSa->json('body_html');
        $this->assertStringContainsString($asetUrl, $bodySa);
        $this->assertStringContainsString('ws-cover', $bodySa);
        $this->assertStringContainsString('ws-toc', $bodySa);
        $this->assertStringContainsString('start="5"', $bodySa);
        $this->assertStringContainsString('ws-list-paren', $bodySa);
        $this->assertStringContainsString('ws-eq-frac', $bodySa);
        $this->assertStringContainsString('position: absolute', $bodySa);
        $this->assertStringContainsString('left: 42px', $bodySa);
        $this->assertStringContainsString('top: -18px', $bodySa);
        $this->assertStringContainsString('z-index: 1', $bodySa);
        $this->assertStringNotContainsString('position: fixed', $bodySa);
        $this->assertStringNotContainsString('evil.example', $bodySa);
        $this->assertStringNotContainsString('javascript:', $bodySa);

        $savedMaster = WorkspaceDokumen::where('jenis', 'sk_mot')->where('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE)->first();
        $this->assertSame('legal', $savedMaster->konten['layout']['paper_size']);
        $this->assertCount(1, $savedMaster->konten['referensi']);
        $this->assertCount(1, $savedMaster->konten['revisi']);

        // Ekspor PDF A4 berhasil merender gambar /workspace/aset/{id} sebagai base64 luring & margin kustom
        $pdfBytes = $this->actingAs($sa)->post('/workspace/editor/sk_mot/pdf', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode([
                'body_html' => $bodySa,
                'layout' => [
                    'font_family' => 'tahoma',
                    'font_size' => 12,
                    'line_height' => 1.75,
                    'margin_top' => 25,
                    'margin_right' => 22,
                    'margin_bottom' => 24,
                    'margin_left' => 26,
                ],
            ]),
        ])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', (string) $pdfBytes);

        // 4. Sinkronisasi fitur Custom Margins Word (desimal + gutter + satuan) untuk Admin BPL pada dokumen wewenangnya,
        //    sementara Header/Kop Surat & master template tetap terkunci untuk Super Admin saja!
        $this->actingAs($bpl)->postJson('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_LK1,
            'sumber_id' => $skMot->id,
            'judul_workspace' => 'SK MoT BPL Custom Margins',
            'konten_json' => json_encode([
                'body_html' => '<p style="margin-left: 36px; text-indent: 24px; margin-top: 0.2pt; margin-bottom: 6pt; line-height: 1.5;">Isi SK MoT BPL</p>',
                'layout' => [
                    'font_family' => 'tahoma',
                    'font_size' => 11,
                    'line_height' => 1.5,
                    'margin_top' => 37.8,
                    'margin_right' => 23.6,
                    'margin_bottom' => 4.8,
                    'margin_left' => 23.6,
                    'gutter' => 5.5,
                    'gutter_pos' => 'left',
                    'margin_unit' => 'in',
                ],
            ]),
        ])->assertOk();

        $savedBpl = WorkspaceDokumen::where('jenis', 'sk_mot')
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_SK_LK1)
            ->where('sumber_id', $skMot->id)
            ->first();
        $this->assertNotNull($savedBpl);
        $this->assertSame('tahoma', $savedBpl->konten['layout']['font_family']);
        $this->assertEquals(37.8, $savedBpl->konten['layout']['margin_top']);
        $this->assertEquals(4.8, $savedBpl->konten['layout']['margin_bottom']);
        $this->assertEquals(23.6, $savedBpl->konten['layout']['margin_left']);
        $this->assertEquals(5.5, $savedBpl->konten['layout']['gutter']);
        $this->assertSame('in', $savedBpl->konten['layout']['margin_unit']);

        // PDF ekspor dengan Custom Margins desimal + gutter tetap sukses
        $pdfBpl = $this->actingAs($bpl)->post('/workspace/editor/sk_mot/pdf', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_LK1,
            'sumber_id' => $skMot->id,
            'konten_json' => json_encode($savedBpl->konten),
        ])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', (string) $pdfBpl);

        // Non-Admin (Kader) tetap DILARANG mengubah Header Terkunci atau master template
        $this->actingAs($kaderUser)->post('/workspace/header-footer', ['baris1' => 'Hack'])->assertForbidden();
        $this->actingAs($kaderUser)->post('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode(['body_html' => '<p>Hack</p>']),
        ])->assertForbidden();
    }

    public function test_bookman_old_style_header_polosan_dan_posisi_gambar_bebas(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        // 1. Verifikasi CSS Bookman Old Style, borderless Header Studio, dan fitur geser bebas gambar tersedia
        $this->actingAs($sa)->get('/workspace?tampilan=header_footer')
            ->assertOk()
            ->assertSee('bookman-font.css')
            ->assertSee('Bookman Old Style')
            ->assertSee('border: 0 !important;', false)
            ->assertSee('mulaiGeserAset');

        $this->actingAs($sa)->get('/workspace/editor/sk_mot')
            ->assertOk()
            ->assertSee('bookman-font.css')
            ->assertSee('Bookman Old Style');

        // 2. Simpan pengaturan Header dengan font Bookman Old Style & koordinat gambar bebas X/Y/Z
        $this->actingAs($sa)->postJson('/workspace/header-footer', [
            'kop_aktif' => 'bpl',
            'kop_html' => '<p style="text-align: center; font-family: \'Bookman Old Style\', Georgia, serif; font-size: 14px; font-weight: bold;">BADAN PENGELOLA LATIHAN</p>',
            'logo_width' => 70,
            'logo_height' => 70,
            'logo_x' => 45,
            'logo_y' => -12,
            'logo_z' => 1,
            'bismillah_width' => 220,
            'bismillah_x' => -30,
            'bismillah_y' => 18,
            'bismillah_z' => 10,
            'stempel_x' => 15,
            'stempel_y' => -8,
            'ttd_ketua_x' => 12,
            'ttd_ketua_y' => -6,
            'ttd_sekretaris_x' => -10,
            'ttd_sekretaris_y' => 5,
            'header_font_family' => 'bookman',
            'tampilkan_kop' => 1,
            'tampilkan_bismillah' => 1,
            'salam_penutup' => 'Billahittaufiq wal hidayah',
            'tempat_default' => 'Kabupaten Bekasi',
            'penandatangan_instansi' => 'BADAN PENGELOLA LATIHAN HMI CABANG (P) KABUPATEN BEKASI',
            'ketua_nama' => 'KETUA UMUM',
            'ketua_jabatan' => 'KETUA UMUM',
            'sekretaris_nama' => 'SEKRETARIS UMUM',
            'sekretaris_jabatan' => 'SEKRETARIS UMUM',
        ])->assertOk()->assertJson(['ok' => true]);

        $hf = app(WorkspaceService::class)->headerFooter('bpl');
        $this->assertSame('bookman', $hf['header_font_family']);
        $this->assertSame(45, $hf['logo_x']);
        $this->assertSame(-12, $hf['logo_y']);
        $this->assertSame(1, $hf['logo_z']);
        $this->assertSame(-30, $hf['bismillah_x']);
        $this->assertSame(18, $hf['bismillah_y']);
        $this->assertSame(15, $hf['stempel_x']);
        $this->assertSame(-8, $hf['stempel_y']);
        $this->assertSame(12, $hf['ttd_ketua_x']);
        $this->assertSame(-10, $hf['ttd_sekretaris_x']);

        // 3. Simpan & ekspor PDF dengan font utama Bookman Old Style (DomPDF memuat TTF Bookman)
        $this->actingAs($sa)->postJson('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'judul_workspace' => 'SK MoT Bookman',
            'konten_json' => json_encode([
                'body_html' => '<p style="font-family: \'Bookman Old Style\', Georgia, serif;"><strong>SURAT KEPUTUSAN</strong> <em>Bookman Old Style</em></p>',
                'layout' => ['font_family' => 'bookman', 'font_size' => 11, 'line_height' => 1.5],
            ]),
        ])->assertOk();

        $saved = WorkspaceDokumen::where('jenis', 'sk_mot')->where('sumber_tipe', WorkspaceDokumen::SUMBER_TEMPLATE)->firstOrFail();
        $this->assertSame('bookman', $saved->konten['layout']['font_family']);

        $pdfBytes = $this->actingAs($sa)->post('/workspace/editor/sk_mot/pdf', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($saved->konten),
        ])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', (string) $pdfBytes);
    }

    public function test_ruang_tulis_hybrid_10_jenis_3_unit_penomoran_pedoman_pejabat_docx_dan_rbac(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kom = $this->buatUser(User::ROLE_KOMISARIAT);
        $kaderA = $this->buatUser(User::ROLE_KADER);
        $kaderB = $this->buatUser(User::ROLE_KADER);

        // 1. Pemisahan Menu Workspace & Admin Surat + RBAC per peran:
        //    - SA, Admin PA, Admin BPL: akses penuh 7 tab Admin Surat
        //    - Komisariat: tampil menu Admin Surat khusus unit Komisariat (kop_surat, pejabat, penomoran, header_footer -> 200),
        //      tetapi 403 pada tab global (pedoman, jenis, pengguna, keamanan) & 403 bila mencoba ubah unit BPL/PA!
        //    - Kader: 403 pada seluruh Admin Surat!
        $this->actingAs($kom)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat');
        foreach (['pedoman', 'jenis', 'kop_surat', 'pejabat', 'penomoran', 'pengguna', 'keamanan'] as $tab) {
            $this->actingAs($sa)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($bpl)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($pa)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($kaderA)->get("/workspace/admin?tab={$tab}")->assertForbidden();
        }
        foreach (['kop_surat', 'pejabat', 'penomoran', 'header_footer'] as $tabKom) {
            $this->actingAs($kom)->get("/workspace/admin?tab={$tabKom}")->assertOk();
        }
        foreach (['pedoman', 'jenis', 'pengguna', 'keamanan'] as $tabGlobal) {
            $this->actingAs($kom)->get("/workspace/admin?tab={$tabGlobal}")->assertForbidden();
        }
        // Komisariat boleh simpan Kop Komisariat, tetapi DILARANG menimpa Kop BPL / Bidang PA!
        $this->actingAs($kom)->post('/workspace/kop-surat', [
            'bidang' => 'komisariat',
            'alamat' => 'Sekretariat Komisariat',
            'kontak' => 'kom@hmi-bekasi.or.id',
        ])->assertRedirect();
        $this->actingAs($kom)->post('/workspace/kop-surat', [
            'bidang' => 'bpl',
            'alamat' => 'Hack BPL',
            'kontak' => 'hack@example.com',
        ])->assertForbidden();
        $this->actingAs($kom)->post('/workspace/penomoran/pola', [
            'unit' => 'pa',
            'pola_umum' => '{urut}/HACK',
            'digit' => 3,
            'kode_internal' => 'A',
            'kode_eksternal' => 'B',
            'reset_tahunan' => 'hijriah',
            'koreksi_hijriah' => 0,
        ])->assertForbidden();

        // 2. Verifikasi 10 jenis surat Ruang Tulis tersedia + buat & hapus jenis kustom
        $rt = app(\App\Services\WorkspaceRuangTulisService::class);
        $ids = array_column($rt->daftarJenisSurat(), 'id');
        foreach (WorkspaceDokumen::JENIS_RUANG_TULIS as $wajib) {
            $this->assertContains($wajib, $ids);
        }

        $this->actingAs($bpl)->post('/workspace/jenis-surat', [
            'nama' => 'Surat Rekomendasi',
            'kode' => 'REK',
            'keterangan' => 'Rekomendasi kader',
            'bentuk' => 'surat_bersalam',
            'pakai_kop' => 1,
            'sifat' => 'Biasa',
            'instansi_bawaan' => 'eksternal',
            'pedoman_id' => 'undangan',
            'jumlah_ttd' => 2,
            'letak_jabatan' => 'bawah',
            'isi_baku' => 'Dengan ini kami merekomendasikan kader terbaik.',
        ])->assertRedirect();
        $this->assertTrue($rt->jenisValid('surat_rekomendasi'));
        $this->actingAs($bpl)->delete('/workspace/jenis-surat/surat_rekomendasi')->assertRedirect();
        $this->assertFalse($rt->jenisValid('surat_rekomendasi'));

        // 3. Penanda Tangan & Penomoran per 3 unit (BPL & Komisariat terpisah, atomik 001 -> 002)
        $this->actingAs($pa)->post('/workspace/penanda-tangan', [
            'unit' => 'pa',
            'nama' => 'Ahmad Fauzi',
            'jabatan' => 'Ketua Bidang PA',
            'ttd' => $this->pngMinimal('ttd_pa.png'),
        ])->assertRedirect();
        $this->assertSame('Ahmad Fauzi', collect($rt->daftarPenandaTangan('pa'))->last()['nama']);

        $n1 = $this->actingAs($bpl)->postJson('/workspace/ambil-nomor', [
            'unit' => 'bpl',
            'jenis' => 'undangan',
            'instansi' => 'internal',
        ])->assertOk()->assertJson(['ok' => true, 'urut' => 1, 'kode' => 'UND']);
        $n2 = $this->actingAs($bpl)->postJson('/workspace/ambil-nomor', [
            'unit' => 'bpl',
            'jenis' => 'undangan',
            'instansi' => 'internal',
        ])->assertOk()->assertJson(['ok' => true, 'urut' => 2, 'kode' => 'UND']);
        $this->assertNotSame($n1->json('nomor'), $n2->json('nomor'));

        // Nomor Komisariat terpisah, mulai dari 001 sendiri
        $this->actingAs($kom)->postJson('/workspace/ambil-nomor', [
            'unit' => 'komisariat',
            'jenis' => 'undangan',
            'instansi' => 'internal',
        ])->assertOk()->assertJson(['ok' => true, 'urut' => 1, 'kode' => 'UND']);

        // 4. Buat Surat Baru (Kader A) -> edit + ekspor Word (.docx) + PDF + Teks (.txt) + Agenda CSV + proteksi IDOR Kader B
        $this->actingAs($kaderA)->post('/workspace/surat-baru', [
            'jenis' => 'undangan',
            'perihal' => 'Undangan Diskusi Kader',
            'kepada' => "Seluruh Kader\ndi Tempat",
            'tanggal' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $docKader = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $kaderA->id)
            ->firstOrFail();
        $this->assertSame('komisariat', $docKader->unit);
        $this->assertSame('undangan', $docKader->jenis);

        // Kader A boleh buka & ekspor Word (.docx) + Teks (.txt) + Agenda CSV
        $this->actingAs($kaderA)->get("/workspace/editor/undangan?sumber=mandiri&id={$docKader->sumber_id}")
            ->assertOk()
            ->assertSee('Undangan Diskusi Kader')
            ->assertSee('Data Surat')
            ->assertSee('Word (.docx)');

        $docxBytes = $this->actingAs($kaderA)->post('/workspace/editor/undangan/docx', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKader->sumber_id,
            'konten_json' => json_encode($docKader->konten),
        ])->assertOk()->getContent();
        $this->assertStringStartsWith('PK', (string) $docxBytes); // Signature ZIP / OOXML valid

        $txtOut = (string) $this->actingAs($kaderA)->post('/workspace/editor/undangan/txt', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKader->sumber_id,
            'konten_json' => json_encode($docKader->konten),
        ])->assertOk()->getContent();
        $this->assertStringContainsString('HIMPUNAN MAHASISWA ISLAM', $txtOut);

        $agendaCsv = (string) $this->actingAs($kaderA)->get('/workspace/agenda-csv')->assertOk()->getContent();
        $this->assertStringContainsString('Undangan Diskusi Kader', $agendaCsv);

        // Proteksi IDOR: Kader B dilarang membuka atau menghapus draf milik Kader A!
        $this->actingAs($kaderB)->get("/workspace/editor/undangan?sumber=mandiri&id={$docKader->sumber_id}")->assertForbidden();
        $this->actingAs($kaderB)->delete("/workspace/hapus/{$docKader->id}")->assertForbidden();

        // 5. Uji Kunci Format server-side: Admin aktifkan kunci format -> simpan dari Kader A tetap terkunci ke Pedoman Undangan!
        $this->actingAs($bpl)->post('/workspace/pedoman/kunci', ['kunci_format' => 1])->assertRedirect();
        $this->actingAs($kaderA)->postJson('/workspace/editor/undangan/simpan', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKader->sumber_id,
            'judul_workspace' => 'Undangan Terkunci',
            'konten_json' => json_encode([
                'body_html' => '<p>Isi surat</p>',
                'layout' => ['font_family' => 'arial', 'font_size' => 16, 'paper_size' => 'a4'],
            ]),
        ])->assertOk();
        $docRefreshed = $docKader->fresh();
        $this->assertSame('tahoma', $docRefreshed->konten['layout']['font_family']);
        $this->assertSame('legal', $docRefreshed->konten['layout']['paper_size']);

        // 6. Ekspor & Impor JSON pengaturan Workspace
        $jsonStr = (string) $this->actingAs($sa)->get('/workspace/pengaturan/ekspor')->assertOk()->getContent();
        $decoded = json_decode($jsonStr, true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('pedoman_format', $decoded);
        $this->assertArrayHasKey('jenis_surat', $decoded);
        $this->actingAs($sa)->post('/workspace/pengaturan/impor', ['teks_json' => $jsonStr])->assertRedirect();
    }

    public function test_tarik_data_otomatis_surat_permohonan_lintas_modul_dan_proteksi_idor(): void
    {
        $komA = Komisariat::create(['nomor' => 11, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $komB = Komisariat::create(['nomor' => 12, 'nama' => 'KOMISARIAT PRESIDEN', 'kampus' => 'President Univ', 'aktif' => true]);

        $kaderA = Kader::create([
            'nama' => 'Habib Suprayoga',
            'nim' => '312210099',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Selatan',
            'hp' => '081299990001',
            'kampus' => 'Universitas Pelita Bangsa',
            'fakultas' => 'Teknik',
            'jurusan' => 'Teknik Informatika',
            'komisariat_id' => $komA->id,
            'status' => 'aktif',
        ]);
        \App\Models\Sertifikat::create([
            'kader_id' => $kaderA->id,
            'jenjang' => 'LK I',
            'pelaksana' => 'Komisariat Pelita Bangsa',
            'tahun' => 2024,
            'status' => 'sertifikat',
        ]);
        \App\Models\Sertifikat::create([
            'kader_id' => $kaderA->id,
            'jenjang' => 'LK II',
            'pelaksana' => 'Cabang Bandung',
            'tahun' => 2025,
            'status' => 'sertifikat',
        ]);
        $kaderB = Kader::create([
            'nama' => 'Budi Komisariat Lain',
            'nim' => '312210088',
            'jenis_kelamin' => 'L',
            'alamat' => 'Cikarang Utara',
            'kampus' => 'President Univ',
            'komisariat_id' => $komB->id,
            'status' => 'aktif',
        ]);

        $uKaderA = $this->buatUser(User::ROLE_KADER, ['nama' => 'Habib Suprayoga', 'kader_id' => $kaderA->id]);
        $uKomA = $this->buatUser(User::ROLE_KOMISARIAT, ['nama' => 'Komisariat UPB', 'komisariat_id' => $komA->id]);
        $uPa = $this->buatUser(User::ROLE_ADMIN_PA);

        $lk1A = PengajuanLk1::create([
            'komisariat_id' => $komA->id,
            'status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR2,
            'tanggal_mulai' => now()->addDays(10),
            'tanggal_selesai' => now()->addDays(12),
            'tempat' => 'Bumi Perkemahan Bekasi',
        ]);
        $suratMasuk = \App\Models\SuratMasuk::create([
            'dari' => 'BEM Universitas Pelita Bangsa',
            'kontak' => '081200001111',
            'perihal' => 'Permohonan Delegasi Diskusi Publik',
            'isi' => 'Mohon mengirimkan delegasi kader HMI.',
            'status' => 'baru',
        ]);

        // 1. Kader A membuat Surat Permohonan -> data pribadi akun login (Nama, Komisariat, No. HP) otomatis tertarik ke isi surat!
        $this->actingAs($uKaderA)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'tanggal' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $docPermohonan = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_PERMOHONAN)
            ->where('created_by', $uKaderA->id)
            ->firstOrFail();
        $bodyText = (string) ($docPermohonan->konten['body_text'] ?? '');
        $this->assertStringContainsString('Nama : Habib Suprayoga', $bodyText);
        $this->assertStringContainsString('Komisariat : KOMISARIAT PELITA BANGSA', $bodyText);
        $this->assertStringContainsString('No. HP : 081299990001', $bodyText);

        // 2. Komisariat A membuat Surat Permohonan MoT/Screener terhubung ke Pengajuan LK I miliknya -> data LK I otomatis terisi!
        $this->actingAs($uKomA)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber_data_tipe' => 'pengajuan_lk1',
            'sumber_data_id' => $lk1A->id,
        ])->assertRedirect();

        $docLk1 = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_PERMOHONAN)
            ->where('created_by', $uKomA->id)
            ->firstOrFail();
        $this->assertStringContainsString('Bumi Perkemahan Bekasi', (string) ($docLk1->konten['body_text'] ?? ''));
        $this->assertStringContainsString('KOMISARIAT PELITA BANGSA', (string) ($docLk1->konten['perihal'] ?? ''));

        // 3. Admin PA menarik data Surat Masuk ke surat balasan -> pengirim & perihal otomatis terisi!
        $this->actingAs($uPa)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            'unit' => 'pa',
            'sumber_data_tipe' => 'surat_masuk',
            'sumber_data_id' => $suratMasuk->id,
        ])->assertRedirect();

        $docBalas = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_PEMBERITAHUAN)
            ->where('created_by', $uPa->id)
            ->firstOrFail();
        $this->assertStringContainsString('BEM Universitas Pelita Bangsa', (string) ($docBalas->konten['kepada'] ?? ''));
        $this->assertStringContainsString('Permohonan Delegasi Diskusi Publik', (string) ($docBalas->konten['perihal'] ?? ''));

        // 4. Proteksi IDOR ketat pada endpoint /workspace/sumber-data:
        //    - Kader A dilarang menarik data Kader B atau Surat Masuk
        //    - Komisariat A dilarang menarik data Kader B (komisariat lain) atau Surat Masuk
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderA->id}")->assertOk();
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderB->id}")->assertForbidden();
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=surat_masuk&id={$suratMasuk->id}")->assertForbidden();
        $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderB->id}")->assertForbidden();
        $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=surat_masuk&id={$suratMasuk->id}")->assertForbidden();
        // Komisariat tidak mendapat kolom NIM kader sesuai aturan Flowchart, dan jenjang sertifikat terhidrasi rapi
        $resKomKader = $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderA->id}")->assertOk();
        $this->assertArrayNotHasKey('NIM', (array) $resKomKader->json('data.rincian'));
        $this->assertSame('LK I, LK II', $resKomKader->json('data.rincian.Jenjang Training'));

        // Halaman Buku Agenda (/workspace) berjalan mulus 200 OK dengan kader bersertifikat
        $this->actingAs($uKaderA)->get('/workspace')->assertOk()->assertSee('Workspace');
        $this->actingAs($uPa)->get('/workspace')->assertOk()->assertSee('Tarik Data Otomatis');
    }
}
