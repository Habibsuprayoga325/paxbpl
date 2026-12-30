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

        // 1. Menu Workspace & Admin Surat terpisah rapi: SA/PA/BPL/Komisariat melihat keduanya; Kader TIDAK melihat Workspace maupun Admin Surat
        $this->actingAs($sa)->get('/beranda')->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Admin Surat')
            ->assertDontSee('<span>Kop surat</span>', false);
        $this->actingAs($pa)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat');
        $this->actingAs($bpl)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat')->assertDontSee('Template SK');
        $this->actingAs($kaderUser)->get('/beranda')->assertOk()->assertDontSee('Workspace')->assertDontSee('Admin Surat');
        $this->actingAs($bpl)->get('/template-sk')->assertNotFound();

        // 2. Workspace (/workspace) khusus Buku Agenda; Admin Surat (/workspace/admin) khusus tab pengaturan (Keamanan & Data hanya Super Admin)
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
            ->assertSee('Kop Surat — Bidang Pembinaan Anggota');
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=bpl')->assertOk()
            ->assertSee('Kop Surat — BPL');
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=komisariat')->assertOk()
            ->assertSee('Kop Surat — Komisariat');

        $this->actingAs($pa)->get('/workspace/admin?tab=pedoman')->assertOk()->assertSee('Pedoman Format')->assertDontSee('Keamanan &amp; Data', false);
        $this->actingAs($bpl)->get('/workspace/admin?tab=jenis')->assertOk()->assertSee('Jenis Surat')->assertSee('rt-icon-x')->assertDontSee('Keamanan &amp; Data', false)->assertDontSee('return confirm');
        $this->actingAs($kaderUser)->get('/workspace')->assertForbidden();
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

        // 3. Tautan lama ?tampilan=header_footer otomatis dialihkan ke tab Kop Surat Ruang Tulis (pajan) tanpa Studio Header lama
        $this->actingAs($sa)->get('/workspace?tampilan=header_footer')
            ->assertRedirect(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'bpl', 'kop' => 'bpl']));

        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=bpl')
            ->assertOk()
            ->assertSee('Format Gambar (Wrap, Pangkas, Ukuran)')
            ->assertSee('Wrap Text (7 mode ala Word)')
            ->assertSee('Pangkas / Crop (%)')
            ->assertSee('Garis pembatas kop')
            ->assertSee('Lafaz Bismillah')
            ->assertSee('Otomatis transparan latar putih')
            ->assertSee('rt-formatter.js')
            ->assertDontSee('workspaceHeaderFooterStudio')
            ->assertDontSee('Studio Header &amp; Garis Bebas', false);

        // Super Admin simpan Kop Surat & Footer terstruktur (baris instansi + logo meta wrap/crop/cm + garis kop + Bismillah)
        $this->actingAs($sa)->post('/workspace/header-footer', [
            'kop_aktif' => 'bpl',
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG BEKASI',
            'baris3' => 'BADAN PENGELOLA LATIHAN',
            'alamat' => 'Jl. Sekretariat Bekasi No. 1',
            'kontak' => 'bpl@hmi-bekasi.or.id',
            'kop_html' => '<script>alert(1)</script><p>Abai raw HTML</p>',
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
        ])->assertRedirect(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'bpl', 'kop' => 'bpl']));

        $kopSynced = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai;
        $this->assertEquals('CABANG BEKASI', $kopSynced['baris2']);

        $hf = app(WorkspaceService::class)->headerFooter('bpl');
        $this->assertEquals('DEVA FAHREZA', $hf['ketua_nama']);
        $this->assertStringContainsString('BADAN PENGELOLA LATIHAN', (string) $hf['kop_html']);
        $this->assertStringNotContainsString('<script', (string) $hf['kop_html']);
        $this->assertStringNotContainsString('Abai raw HTML', (string) $hf['kop_html']);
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
                ->assertDontSee('Tarik Data')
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

        // 3. Berita Acara Agenda & LK I: PA dan BPL memakai Editor Ruang Tulis 1:1 (tanpa clutter Word & tanpa tombol Tarik Data); Kader 403!
        $this->actingAs($pa)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")
            ->assertOk()
            ->assertSee('Rakor Persiapan LK I')
            ->assertSee('Data Surat')
            ->assertSee('Mode Fokus')
            ->assertDontSee('Tarik Data')
            ->assertSee('Panduan Menulis')
            ->assertSee('Legal (21,59')
            ->assertDontSee('STRUKTUR DOKUMEN');
        $this->actingAs($bpl)->get("/workspace/editor/berita_acara?sumber=pengajuan_lk1&id={$pengajuan->id}")
            ->assertOk()
            ->assertSee('KOMISARIAT PELITA BANGSA')
            ->assertSee('Data Surat')
            ->assertSee('Panduan Menulis')
            ->assertDontSee('Tarik Data');
        $this->actingAs($uKader)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")->assertForbidden();

        // 4. Penentuan Kop Surat otomatis: PA untuk Mandat LK II, Agenda PA, & Berita Acara Pengajuan LK I; BPL untuk SK MoT & Mandat SC
        $ws = app(WorkspaceService::class);
        $this->assertSame('bpl', $ws->tentukanKopOtomatis('sk_mot', 'sk_lk1', $skMot->id));
        $this->assertSame('pa', $ws->tentukanKopOtomatis('surat_mandat', 'surat_mandat', $mandatLk2->id));
        $this->assertSame('bpl', $ws->tentukanKopOtomatis('surat_mandat', 'surat_mandat', $mandatSc->id));
        $this->assertSame('pa', $ws->tentukanKopOtomatis('berita_acara', 'agenda', $agenda->id));
        $this->assertSame('pa', $ws->tentukanKopOtomatis('berita_acara', 'pengajuan_lk1', $pengajuan->id));
    }

    public function test_footer_bebas_upload_gambar_drag_drop_margin_dan_rbac_edit_kanvas(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $komUser = $this->buatUser(User::ROLE_KOMISARIAT);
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

        // 1. Default kertas Legal + Footer Ruang Tulis 1:1 (blok penutup sejajar kiri di kolom kanan + tanggal Hijriah/Masehi presisi)
        $muatanAwal = app(WorkspaceService::class)->muatKonten('sk_mot');
        $this->assertSame('legal', $muatanAwal['konten']['layout']['paper_size']);
        $this->assertSame('portrait', $muatanAwal['konten']['layout']['orientation']);
        $this->assertStringContainsString('class="l-close l-close-salam"', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('Ditetapkan di', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('class="l-penetapan"', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringNotContainsString('border-bottom: 1px solid #141A17', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('<u style="text-decoration:underline">', (string) $muatanAwal['konten']['body_html']);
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

        // 2. Upload gambar kanvas: tersedia untuk SA, PA, BPL, Komisariat; Kader ditolak 403!
        $this->actingAs($pa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('pa.png')])->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($bpl)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('bpl.png')])->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($komUser)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('kom.png')])->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($kaderUser)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('kader.png')])->assertForbidden();

        // File palsu (teks menyamar sebagai PNG) harus ditolak Magic Bytes / validasi image
        $palsu = UploadedFile::fake()->createWithContent('palsu.png', 'Bukan gambar PNG sungguhan');
        $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $palsu])->assertUnprocessable();

        // Super Admin unggah PNG valid -> 200 OK & dapat dilihat peran berwenang Workspace (Kader 403)
        $up = $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('bagan.png')])
            ->assertOk()
            ->assertJson(['ok' => true]);
        $asetId = (int) $up->json('id');
        $asetUrl = (string) $up->json('url');
        $this->assertSame('/workspace/aset/'.$asetId, $asetUrl);

        $this->actingAs($sa)->get($asetUrl)->assertOk();
        $this->actingAs($pa)->get($asetUrl)->assertOk();
        $this->actingAs($bpl)->get($asetUrl)->assertOk();
        $this->actingAs($komUser)->get($asetUrl)->assertOk();
        $this->actingAs($kaderUser)->get($asetUrl)->assertForbidden();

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

        // 1. Verifikasi Kop Surat Ruang Tulis mendukung Bookman Old Style, drag/resize logo, & 7 wrap text (tautan lama diarahkan ke kop_surat)
        $this->actingAs($sa)->get('/workspace?tampilan=header_footer')
            ->assertRedirect(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'bpl', 'kop' => 'bpl']));

        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=bpl')
            ->assertOk()
            ->assertSee('Bookman Old Style')
            ->assertSee('startLogoPointer')
            ->assertSee('Format Gambar (Wrap, Pangkas, Ukuran)');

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
        $komB = $this->buatUser(User::ROLE_KOMISARIAT);
        $kaderA = $this->buatUser(User::ROLE_KADER);

        // 1. Pemisahan Menu Workspace & Admin Surat + RBAC per peran:
        //    - Super Admin: akses penuh semua tab Admin Surat termasuk Keamanan & Data
        //    - Admin PA, Admin BPL: akses tab Pedoman, Jenis, Kop, Pejabat, Penomoran, Pengguna; 403 pada tab & rute Keamanan & Data!
        //    - Komisariat: tampil menu Admin Surat khusus unit Komisariat (kop_surat, pejabat, penomoran -> 200),
        //      tetapi 403 pada tab global (pedoman, jenis, pengguna, keamanan) & 403 bila mencoba ubah unit BPL/PA!
        //    - Kader: 403 pada seluruh Workspace & Admin Surat!
        $this->actingAs($kom)->get('/beranda')->assertOk()->assertSee('Workspace')->assertSee('Admin Surat');
        foreach (['pedoman', 'jenis', 'kop_surat', 'pejabat', 'penomoran', 'pengguna'] as $tab) {
            $this->actingAs($sa)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($bpl)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($pa)->get("/workspace/admin?tab={$tab}")->assertOk();
            $this->actingAs($kaderA)->get("/workspace/admin?tab={$tab}")->assertForbidden();
        }
        // Tab Keamanan & Data dan endpoint ekspor/impor/reset HANYA untuk Super Admin
        $this->actingAs($sa)->get('/workspace/admin?tab=keamanan')->assertOk();
        foreach ([$pa, $bpl, $kom, $kaderA] as $nonSa) {
            $this->actingAs($nonSa)->get('/workspace/admin?tab=keamanan')->assertForbidden();
            $this->actingAs($nonSa)->get('/workspace/pengaturan/ekspor')->assertForbidden();
            $this->actingAs($nonSa)->post('/workspace/pengaturan/impor', ['teks_json' => '{}'])->assertForbidden();
            $this->actingAs($nonSa)->post('/workspace/pengaturan/reset')->assertForbidden();
        }
        foreach (['kop_surat', 'pejabat', 'penomoran'] as $tabKom) {
            $this->actingAs($kom)->get("/workspace/admin?tab={$tabKom}")->assertOk();
        }
        $this->actingAs($kom)->get('/workspace/admin?tab=header_footer')
            ->assertRedirect(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'komisariat', 'kop' => 'komisariat']));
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

        // 4. Kader ditolak membuat surat; Komisariat A membuat Surat Baru -> edit + ekspor Word (.docx) + Teks (.txt) + Agenda CSV + proteksi IDOR Komisariat B
        $this->actingAs($kaderA)->post('/workspace/surat-baru', [
            'jenis' => 'undangan',
            'perihal' => 'Dilarang Kader',
            'tanggal' => now()->format('Y-m-d'),
        ])->assertForbidden();

        $this->actingAs($kom)->post('/workspace/surat-baru', [
            'jenis' => 'undangan',
            'perihal' => 'Undangan Diskusi Komisariat',
            'kepada' => "Seluruh Kader\ndi Tempat",
            'tanggal' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $docKom = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $kom->id)
            ->firstOrFail();
        $this->assertSame('komisariat', $docKom->unit);
        $this->assertSame('undangan', $docKom->jenis);

        // Komisariat A boleh buka & ekspor Word (.docx) + Teks (.txt) + Agenda CSV
        $this->actingAs($kom)->get("/workspace/editor/undangan?sumber=mandiri&id={$docKom->sumber_id}")
            ->assertOk()
            ->assertSee('Undangan Diskusi Komisariat')
            ->assertSee('Data Surat')
            ->assertSee('Word (.docx)');

        $docxBytes = $this->actingAs($kom)->post('/workspace/editor/undangan/docx', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKom->sumber_id,
            'konten_json' => json_encode($docKom->konten),
        ])->assertOk()->getContent();
        $this->assertStringStartsWith('PK', (string) $docxBytes); // Signature ZIP / OOXML valid

        $txtOut = (string) $this->actingAs($kom)->post('/workspace/editor/undangan/txt', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKom->sumber_id,
            'konten_json' => json_encode($docKom->konten),
        ])->assertOk()->getContent();
        $this->assertStringContainsString('HIMPUNAN MAHASISWA ISLAM', $txtOut);

        $agendaCsv = (string) $this->actingAs($kom)->get('/workspace/agenda-csv')->assertOk()->getContent();
        $this->assertStringContainsString('Undangan Diskusi Komisariat', $agendaCsv);

        // Proteksi IDOR: Komisariat B dilarang membuka atau menghapus draf milik Komisariat A!
        $this->actingAs($komB)->get("/workspace/editor/undangan?sumber=mandiri&id={$docKom->sumber_id}")->assertForbidden();
        $this->actingAs($komB)->delete("/workspace/hapus/{$docKom->id}")->assertForbidden();

        // 5. Uji Kunci Format server-side: Admin aktifkan kunci format -> simpan dari Komisariat tetap terkunci ke Pedoman Undangan!
        $this->actingAs($bpl)->post('/workspace/pedoman/kunci', ['kunci_format' => 1])->assertRedirect();
        $this->actingAs($kom)->postJson('/workspace/editor/undangan/simpan', [
            'sumber_tipe' => 'mandiri',
            'sumber_id' => $docKom->sumber_id,
            'judul_workspace' => 'Undangan Terkunci',
            'konten_json' => json_encode([
                'nomor' => '001/UND/A/VII/1448',
                'body_html' => '<p>Isi surat</p>',
                'layout' => ['font_family' => 'arial', 'font_size' => 16, 'paper_size' => 'a4'],
            ]),
        ])->assertOk();
        $docRefreshed = $docKom->fresh();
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

        $uKaderA = $this->buatUser(User::ROLE_KADER, ['nama' => 'Kader Biasa Uji']);
        $uInsA = $this->buatUser(User::ROLE_INSTRUKTUR, ['nama' => 'Habib Suprayoga', 'kader_id' => $kaderA->id]);
        $uKomA = $this->buatUser(User::ROLE_KOMISARIAT, ['nama' => 'Komisariat UPB', 'komisariat_id' => $komA->id]);
        $uPa = $this->buatUser(User::ROLE_ADMIN_PA);
        $uBpl = $this->buatUser(User::ROLE_ADMIN_BPL);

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

        // 1. Kader A ditolak dari Workspace (403); Instruktur A membuat Surat Permohonan -> data profil akun login otomatis terisi!
        $this->actingAs($uKaderA)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'tanggal' => now()->format('Y-m-d'),
        ])->assertForbidden();

        $this->actingAs($uInsA)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'tanggal' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $docPermohonan = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_PERMOHONAN)
            ->where('created_by', $uInsA->id)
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

        // 3. Admin BPL membuat surat balasan terhubung Surat Masuk -> pengirim & perihal otomatis terisi (Admin PA ditolak 403)!
        $this->actingAs($uPa)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            'unit' => 'pa',
            'sumber_data_tipe' => 'surat_masuk',
            'sumber_data_id' => $suratMasuk->id,
        ])->assertForbidden();

        $this->actingAs($uBpl)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            'unit' => 'bpl',
            'sumber_data_tipe' => 'surat_masuk',
            'sumber_data_id' => $suratMasuk->id,
        ])->assertRedirect();

        $docBalas = WorkspaceDokumen::where('jenis', WorkspaceDokumen::JENIS_PEMBERITAHUAN)
            ->where('created_by', $uBpl->id)
            ->firstOrFail();
        $this->assertStringContainsString('BEM Universitas Pelita Bangsa', (string) ($docBalas->konten['kepada'] ?? ''));
        $this->assertStringContainsString('Permohonan Delegasi Diskusi Publik', (string) ($docBalas->konten['perihal'] ?? ''));

        // 4. Proteksi IDOR ketat pada endpoint /workspace/sumber-data:
        //    - Kader A ditolak 403 seluruhnya dari Workspace
        //    - Komisariat A dilarang menarik data Kader B (komisariat lain) atau Surat Masuk
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderA->id}")->assertForbidden();
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderB->id}")->assertForbidden();
        $this->actingAs($uKaderA)->getJson("/workspace/sumber-data?tipe=surat_masuk&id={$suratMasuk->id}")->assertForbidden();
        $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderB->id}")->assertForbidden();
        $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=surat_masuk&id={$suratMasuk->id}")->assertForbidden();
        // Komisariat tidak mendapat kolom NIM kader sesuai aturan Flowchart, dan jenjang sertifikat terhidrasi rapi
        $resKomKader = $this->actingAs($uKomA)->getJson("/workspace/sumber-data?tipe=kader&id={$kaderA->id}")->assertOk();
        $this->assertArrayNotHasKey('NIM', (array) $resKomKader->json('data.rincian'));
        $this->assertSame('LK I, LK II', $resKomKader->json('data.rincian.Jenjang Training'));

        // Halaman Buku Agenda (/workspace): Kader 403, PA 200 tanpa fitur/box Tarik Data Otomatis
        $this->actingAs($uKaderA)->get('/workspace')->assertForbidden();
        $this->actingAs($uPa)->get('/workspace')->assertOk()->assertDontSee('Tarik Data Otomatis');
    }

    public function test_alur_dokumen_internal_langsung_dari_workspace_tanpa_unggah_pdf_manual(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $komModel = Komisariat::create(['nomor' => 99, 'nama' => 'Komisariat Pelita Bangsa', 'kampus' => 'Universitas Pelita Bangsa', 'aktif' => true]);
        $kom = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komModel->id]);
        $kader = Kader::create([
            'komisariat_id' => $komModel->id,
            'nama' => 'Kader Uji Mandat',
            'nim' => '99887766',
            'jenis_kelamin' => 'L',
            'kampus' => 'UPB',
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $kaderBiasa = Kader::create([
            'komisariat_id' => $komModel->id,
            'nama' => 'Kader Biasa Uji',
            'nim' => '99887755',
            'jenis_kelamin' => 'L',
            'kampus' => 'UPB',
            'status' => 'aktif',
        ]);
        $kaderUser = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kaderBiasa->id]);
        $insUser = $this->buatUser(User::ROLE_INSTRUKTUR, ['kader_id' => $kader->id]);

        // 1. Kop Surat Ruang Tulis menyimpan logo_left_meta (wrap/crop/cm) & Bismillah
        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'komisariat',
            'baris1' => 'HMI CABANG (P) KABUPATEN BEKASI',
            'baris2' => 'KOMISARIAT PELITA BANGSA',
            'baris3' => 'PENGURUS KOMISARIAT',
            'alamat' => 'Jl. Raya Cikarang',
            'kontak' => 'kom@hmi.test',
            'logo_left_meta_json' => json_encode([
                'wrap' => 'square',
                'w' => 2.1,
                'h' => 2.1,
                'x' => 0.3,
                'y' => 0.1,
                'lock' => true,
                'crop' => ['t' => 5, 'r' => 0, 'b' => 5, 'l' => 0],
            ]),
            'bismillah_show' => '1',
            'bismillah_size_pt' => 24,
            'bismillah_width_cm' => 6.0,
            'garis_gaya' => 'ganda',
            'garis_atas_px' => 3,
        ])->assertRedirect();

        $kopKom = app(WorkspaceService::class)->kopSuratBidang('komisariat');
        $this->assertSame('square', $kopKom['logo_left_meta']['wrap']);
        $this->assertEquals(2.1, $kopKom['logo_left_meta']['w']);
        $this->assertEquals(5.0, $kopKom['logo_left_meta']['crop']['t']);
        $this->assertSame(24, $kopKom['bismillah_size_pt']);

        // 2. Komisariat memulai draf LK I & menulis 3 dokumen Tahap 1 langsung via Workspace (Proposal LK I diblokir 403 di Workspace karena khusus unggah PDF di Tahap 2!)
        $this->actingAs($kom)->post('/pengajuan-lk1/mulai-draf')->assertRedirect('/pengajuan-lk1');
        $pengajuan = PengajuanLk1::where('komisariat_id', $komModel->id)->firstOrFail();
        $this->assertSame(PengajuanLk1::STATUS_DRAF, $pengajuan->status);
        $this->actingAs($kom)->get('/pengajuan-lk1')->assertOk()->assertSee('Tulis di Workspace');

        $encProp = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'proposal_lk1');
        $this->actingAs($kom)->get("/workspace/editor/lk1_proposal?sumber=dokumen_lk1&id={$encProp}")->assertForbidden();

        foreach (['surat_pengajuan', 'ba_pengenalan_hmi', 'ba_rapat_harian_lk1'] as $slot) {
            $meta = WorkspaceDokumen::SLOT_DOKUMEN_LK1[$slot];
            $encId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, $slot);
            $this->actingAs($kom)->get("/workspace/editor/{$meta['jenis']}?sumber=dokumen_lk1&id={$encId}")
                ->assertOk()
                ->assertSee('Simpan &amp; Lampirkan', false);

            $payloadKonten = [
                'nomor' => '001/LK1/A/VII/1448',
                'body_text' => "Dokumen resmi {$meta['label']} disusun langsung di Workspace.",
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ];
            if ($meta['jenis'] === WorkspaceDokumen::JENIS_BERITA_ACARA) {
                $payloadKonten['lampiran_on'] = true;
                $payloadKonten['lampiran_html'] = '<div class="f-figure"><img class="f-img" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==" alt="Dokumentasi"></div>';
            }

            $res = $this->actingAs($kom)->postJson("/workspace/editor/{$meta['jenis']}/simpan", [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
                'sumber_id' => $encId,
                'judul_workspace' => $meta['label'],
                'lampirkan' => 1,
                'konten_json' => json_encode($payloadKonten),
            ])->assertOk()->assertJson(['ok' => true]);
            $this->assertNotNull($res->json('berkas_id'));
        }

        // Kirim Tahap 1 tanpa file upload apa pun!
        $this->actingAs($kom)->post('/pengajuan-lk1/ajuan', [
            'pengajuan_id' => $pengajuan->id,
        ])->assertRedirect('/pengajuan-lk1');
        $this->assertSame(PengajuanLk1::STATUS_AJUAN, $pengajuan->fresh()->status);
        $this->assertCount(3, $pengajuan->fresh()->dokumenTahap);

        // 3. Admin PA membuat Lampiran Agenda langsung via Workspace
        $agenda = Agenda::create([
            'jenis' => Agenda::JENIS_DISKUSI,
            'sub' => 'Diskusi Workspace',
            'judul' => 'Diskusi Workspace',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'tempat' => 'Sekretariat',
            'status' => Agenda::STATUS_TERBIT,
            'pembuat_id' => $pa->id,
            'pembuat_role' => User::ROLE_ADMIN_PA,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);
        $resLamp = $this->actingAs($pa)->postJson('/workspace/editor/undangan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_AGENDA_LAMPIRAN,
            'sumber_id' => $agenda->id,
            'judul_workspace' => 'Lampiran Diskusi',
            'lampirkan' => 1,
            'konten_json' => json_encode(['nomor' => '002/UND/A/VII/1448', 'body_text' => 'Rundown diskusi lengkap.']),
        ])->assertOk();
        $this->assertNotNull($resLamp->json('berkas_id'));
        $this->assertSame($resLamp->json('berkas_id'), $agenda->fresh()->lampiran_berkas_id);

        // 4. Admin PA menerbitkan Surat Mandat langsung via Workspace (auto-approve & kirim PDF ke Kader)
        $mandat = SuratMandat::create([
            'kader_id' => $kader->id,
            'jenjang' => 'LK II',
            'penyelenggara' => 'HMI Cabang Bandung',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(15)->toDateString(),
            'status' => 'menunggu',
        ]);
        $this->actingAs($pa)->get("/workspace/editor/surat_mandat?sumber=surat_mandat&id={$mandat->id}")
            ->assertOk()
            ->assertSee('Simpan Draft Mandat', false);
        $this->actingAs($pa)->postJson('/workspace/editor/surat_mandat/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SURAT_MANDAT,
            'sumber_id' => $mandat->id,
            'judul_workspace' => 'Mandat LK II',
            'lampirkan' => 1,
            'konten_json' => json_encode([
                'nomor' => '010/A/Sek/I/1448',
                'body_text' => 'Dengan ini memberikan mandat kepada Kader Uji Mandat.',
            ]),
        ])->assertOk()->assertJson(['ok' => true]);
        // Langkah 1: tersimpan sebagai draf — belum terbit, belum terkirim ke Kader
        $mandat->refresh();
        $this->assertSame('menunggu', $mandat->status);
        $this->assertNotNull($mandat->berkas_id);
        // Langkah 2: Admin PA menekan tombol "Kirim Surat Mandat" di halaman Surat Mandat
        $this->actingAs($pa)->post("/surat-mandat/{$mandat->id}/kirim")->assertRedirect();
        $mandat->refresh();
        $this->assertSame('disetujui', $mandat->status);
        $this->assertNotNull($mandat->berkas_id);
        $this->assertSame($pa->id, $mandat->diputus_oleh);

        // 5. Koordinator MoT membuat SK Kelulusan LK I via Workspace (wajib kunci nilai peserta terlebih dahulu!)
        $pengajuan->update(['status' => PengajuanLk1::STATUS_BERJALAN]);
        SkLk1::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => 'mot',
            'nomor' => '001/KPTS/A/I/1448',
            'anggota' => ['koordinator_id' => $kader->id, 'koordinator_nama' => $kader->nama, 'anggota_id' => [], 'anggota_nama' => []],
        ]);
        // Sebelum penilaian peserta dikunci, simpan SK Kelulusan harus ditolak 403
        $this->actingAs($insUser)->postJson('/workspace/editor/sk_kelulusan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_KELULUSAN,
            'sumber_id' => $pengajuan->id,
            'judul_workspace' => 'SK Kelulusan LK I',
            'lampirkan' => 1,
            'konten_json' => json_encode(['body_text' => 'Menetapkan kelulusan peserta LK I.']),
        ])->assertForbidden();

        // Setelah penilaian dikunci, Koordinator MoT boleh menyusun & melampirkan SK Kelulusan
        $pengajuan->update(['penilaian_dikunci_at' => now()]);
        $this->actingAs($insUser)->postJson('/workspace/editor/sk_kelulusan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_KELULUSAN,
            'sumber_id' => $pengajuan->id,
            'judul_workspace' => 'SK Kelulusan LK I',
            'lampirkan' => 1,
            'konten_json' => json_encode([
                'nomor' => '002/KPTS/A/I/1448',
                'body_text' => 'Menetapkan kelulusan peserta LK I.',
            ]),
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($pengajuan->fresh()->sk_kelulusan_berkas_id);
        // Kader biasa tetap ditolak membuka SK Kelulusan di Workspace
        $this->actingAs($kaderUser)->get("/workspace/editor/sk_kelulusan?sumber=sk_kelulusan&id={$pengajuan->id}")
            ->assertForbidden();
    }

    public function test_tombol_simpan_kop_surat_dan_sinkronisasi_lintas_tab_admin_surat(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN, ['username' => 'sa_kopsync']);

        // Siapkan legacy Bismillah ID pada WORKSPACE_HEADER_FOOTER untuk memastikan hapus_bismillah benar-benar membersihkan
        $legacyBism = app(\App\Services\BerkasService::class)->simpanGambar($this->pngMinimal('legacy-bism.png'), $sa, 'bismillah');
        Pengaturan::updateOrCreate(
            ['kunci' => WorkspaceService::KUNCI_HEADER_FOOTER],
            ['nilai' => ['bismillah_berkas_id' => $legacyBism->id, 'tampilkan_bismillah' => true], 'updated_by' => $sa->id]
        );

        // Halaman Kop Surat memakai step="any" (tidak memblokir angka desimal seperti 2.91/1.53/4.23) dan window.tampilPesan
        $this->actingAs($sa)->get('/workspace/admin?tab=kop_surat&unit=bpl')
            ->assertOk()
            ->assertSee('step="any"', false)
            ->assertSee('window.tampilPesan', false)
            ->assertDontSee('step="0.05"', false)
            ->assertDontSee('step="0.1"', false)
            ->assertDontSee('window.tampilInfo', false);

        // Simpan Kop Surat BPL dengan ukuran desimal presisi dan baris instansi kustom
        $baris = [
            ['teks' => 'BADAN PENGELOLA LATIHAN SINKRON', 'font' => 'Bookman Old Style', 'ukuran' => 15, 'warna' => '#00753A', 'bold' => true, 'italic' => false, 'underline' => false],
            ['teks' => 'HMI CABANG KABUPATEN BEKASI', 'font' => 'Tahoma', 'ukuran' => 12, 'warna' => '#12211A', 'bold' => true, 'italic' => false, 'underline' => false],
        ];
        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'bpl',
            'baris_instansi_json' => json_encode($baris),
            'baris1' => $baris[0]['teks'],
            'baris2' => $baris[1]['teks'],
            'baris3' => 'UNIT BPL',
            'alamat' => 'Jl. Chairil Anwar No. 04 Bekasi',
            'kontak' => 'Email: bpl@hmi-bekasi.or.id',
            'kota' => 'Kabupaten Bekasi',
            'kode_unit' => 'BPL',
            'logo_left_meta_json' => json_encode(['wrap' => 'inline', 'w' => 2.91, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
            'logo_right_meta_json' => json_encode(['wrap' => 'inline', 'w' => 1.53, 'h' => 0, 'x' => 0, 'y' => 0, 'lock' => true, 'crop' => ['t' => 0, 'r' => 0, 'b' => 0, 'l' => 0]]),
            'bismillah_show' => '1',
            'bismillah_size_pt' => 22,
            'bismillah_width_cm' => 4.23,
            'hapus_bismillah' => '1',
            'garis_gaya' => 'tebal_tipis',
            'garis_atas_px' => 3,
            'garis_bawah_px' => 1,
            'garis_jarak_px' => 2,
            'garis_warna' => '#000000',
            'garis_kiri_px' => 0,
            'garis_lebar_pct' => 100,
        ])->assertRedirect('/workspace/admin?tab=kop_surat&kop=bpl&unit=bpl');

        $hfBpl = app(WorkspaceService::class)->headerFooter('bpl');
        $this->assertSame(2.91, $hfBpl['logo_left_meta']['w']);
        $this->assertSame(4.23, $hfBpl['bismillah_width_cm']);
        $this->assertNull($hfBpl['bismillah_berkas_id']);
        $this->assertNull($hfBpl['bismillah_base64']);
        $wsRow = Pengaturan::where('kunci', WorkspaceService::KUNCI_HEADER_FOOTER)->first()?->nilai;
        $this->assertNull($wsRow['bismillah_berkas_id']);

        // Tab Pedoman Format & Jenis Surat langsung menampilkan Kop terbaru via pratinjau 1:1 rt-paper-host + step="any"
        $this->actingAs($sa)->get('/workspace/admin?tab=pedoman&unit=bpl')
            ->assertOk()
            ->assertSee('rt-paper-host', false)
            ->assertSee('BADAN PENGELOLA LATIHAN SINKRON')
            ->assertSee('step="any"', false)
            ->assertDontSee('step="0.5"', false)
            ->assertDontSee('step="0.25"', false);

        $this->actingAs($sa)->get('/workspace/admin?tab=jenis&unit=bpl')
            ->assertOk()
            ->assertSee('rt-paper-host', false)
            ->assertSee('BADAN PENGELOLA LATIHAN SINKRON')
            ->assertSee('window.tampilPesan', false)
            ->assertSee('step="any"', false);

        // Tab Keamanan & Data memakai window.salinTeks agar aman di HTTP lokal
        $this->actingAs($sa)->get('/workspace/admin?tab=keamanan&unit=bpl')
            ->assertOk()
            ->assertSee('window.salinTeks', false);

        // Editor Ruang Tulis memakai ukuran font Kop 1:1 (15pt, bukan dikali 0.78 -> 11.7pt)
        $resEd = $this->actingAs($sa)->get('/workspace/editor/sk_mot')->assertOk();
        $resEd->assertSee('BADAN PENGELOLA LATIHAN SINKRON');
        $resEd->assertSee('"size":15', false);
        $resEd->assertDontSee('"size":11.7', false);
    }

    public function test_perbaikan_bug_rbac_draf_kop_autosave_dan_ekspor(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN, ['username' => 'sa_bugfix']);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA, ['username' => 'pa_bugfix']);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL, ['username' => 'bpl_bugfix']);
        $komModel = Komisariat::create(['nomor' => 77, 'nama' => 'KOMISARIAT UJI BUGFIX', 'kampus' => 'Universitas Uji']);
        $kom = $this->buatUser(User::ROLE_KOMISARIAT, ['username' => 'kom_bugfix', 'komisariat_id' => $komModel->id]);
        $kader = Kader::create([
            'komisariat_id' => $komModel->id,
            'nama' => 'Kader Uji Bugfix',
            'nim' => '2026997701',
            'jenis_kelamin' => 'L',
            'kampus' => 'Universitas Uji',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $insUser = $this->buatUser(User::ROLE_INSTRUKTUR, ['username' => 'ins_bugfix', 'kader_id' => $kader->id]);

        // 1. Komisariat tidak boleh mengakses endpoint global POST /workspace/header-footer (403)
        $this->actingAs($kom)->post('/workspace/header-footer', [
            'kop_aktif' => 'bpl',
        ])->assertForbidden();

        // 2. Stempel BPL di WORKSPACE_HEADER_FOOTER tidak bocor ke Kop PA maupun Komisariat
        $stempelBpl = app(\App\Services\BerkasService::class)->simpanGambar($this->pngMinimal('stempel-bpl.png'), $sa, 'stempel');
        Pengaturan::updateOrCreate(
            ['kunci' => WorkspaceService::KUNCI_HEADER_FOOTER],
            ['nilai' => ['stempel_berkas_id' => $stempelBpl->id], 'updated_by' => $sa->id]
        );
        $wsService = app(WorkspaceService::class);
        $this->assertSame($stempelBpl->id, $wsService->kopSuratBidang('bpl')['stempel_berkas_id']);
        $this->assertNull($wsService->kopSuratBidang('pa')['stempel_berkas_id']);
        $this->assertNull($wsService->kopSuratBidang('komisariat')['stempel_berkas_id']);

        // 3. Payload editor memakai URL /workspace/aset/{id} (bukan base64) agar POST simpan tidak melebihi batas 422
        $resBplEd = $this->actingAs($bpl)->get('/workspace/editor/sk_mot')->assertOk();
        $resBplEd->assertSee('/workspace/aset/'.$stempelBpl->id, false);

        // 4. Draf LK I terisolasi dari Admin PA (Beranda, Arsip, ZIP 404, Berkas 403), dan autosave tidak membuat PDF/DokumenTahap
        $this->actingAs($kom)->post('/pengajuan-lk1/mulai-draf')->assertRedirect('/pengajuan-lk1');
        $pengajuan = PengajuanLk1::where('komisariat_id', $komModel->id)->firstOrFail();
        $this->assertSame(PengajuanLk1::STATUS_DRAF, $pengajuan->status);

        $this->actingAs($pa)->get('/beranda')->assertOk()->assertDontSee('KOMISARIAT UJI BUGFIX');
        $this->actingAs($pa)->get('/arsip?tab=lk1')->assertOk()->assertDontSee('KOMISARIAT UJI BUGFIX');
        $this->actingAs($pa)->get("/pengajuan-lk1/{$pengajuan->id}/zip")->assertNotFound();

        $encSlot1 = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'surat_pengajuan');
        $jenisSlot1 = WorkspaceDokumen::SLOT_DOKUMEN_LK1['surat_pengajuan']['jenis'];
        // Jenis yang tidak cocok dengan slot LK I harus ditolak 404
        $this->actingAs($kom)->get("/workspace/editor/undangan?sumber=dokumen_lk1&id={$encSlot1}")
            ->assertNotFound();

        // Buka pertama kali harus memakai unit = 'komisariat'
        $this->actingAs($kom)->get("/workspace/editor/{$jenisSlot1}?sumber=dokumen_lk1&id={$encSlot1}")
            ->assertOk()
            ->assertSee('"unit":"komisariat"', false);

        // Autosave (tanpa lampirkan=1) TIDAK boleh membuat DokumenTahap / berkas_id
        $resAuto = $this->actingAs($kom)->postJson("/workspace/editor/{$jenisSlot1}/simpan", [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $encSlot1,
            'judul_workspace' => 'Surat Pengajuan Draf',
            'konten_json' => json_encode(['nomor' => '003/LK1/A/VII/1448', 'body_text' => 'Draf awal autosave', 'layout' => ['kop_tipe' => 'bpl']]),
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertNull($resAuto->json('berkas_id'));
        $this->assertCount(0, $pengajuan->fresh()->dokumenTahap);

        // Kop tipe tetap terkunci server-side menjadi 'komisariat' (tidak bisa dipalsukan ke 'bpl')
        $wsDoc = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_DOKUMEN_LK1)
            ->where('sumber_id', $encSlot1)
            ->firstOrFail();
        $this->assertSame('komisariat', $wsDoc->konten['layout']['kop_tipe'] ?? null);

        // Simpan eksplisit dengan lampirkan=1 membuat tepat 1 DokumenTahap (dan simpan ulang tidak menggandakan)
        $resAttach1 = $this->actingAs($kom)->postJson("/workspace/editor/{$jenisSlot1}/simpan", [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $encSlot1,
            'judul_workspace' => 'Surat Pengajuan Final',
            'lampirkan' => 1,
            'konten_json' => json_encode(['nomor' => '003/LK1/A/VII/1448', 'body_text' => 'Versi lampiran 1']),
        ])->assertOk();
        $berkasDrafId = $resAttach1->json('berkas_id');
        $this->assertNotNull($berkasDrafId);

        // Admin PA tidak boleh mengunduh berkas tahap milik pengajuan yang masih STATUS_DRAF (403)
        $this->actingAs($pa)->get("/berkas/dokumen/{$berkasDrafId}")->assertForbidden();
        // Pemilik Komisariat tetap boleh membuka berkas draf miliknya
        $this->actingAs($kom)->get("/berkas/dokumen/{$berkasDrafId}")->assertOk();

        // Lampirkan ulang slot yang sama tetap menghasilkan tepat 1 baris DokumenTahap
        $this->actingAs($kom)->postJson("/workspace/editor/{$jenisSlot1}/simpan", [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $encSlot1,
            'judul_workspace' => 'Surat Pengajuan Final Rev 2',
            'lampirkan' => 1,
            'konten_json' => json_encode(['nomor' => '003/LK1/A/VII/1448', 'body_text' => 'Versi lampiran 2']),
        ])->assertOk();
        $this->assertCount(1, $pengajuan->fresh()->dokumenTahap);

        // Setelah pengajuan berpindah ke STATUS_AJUAN, Komisariat tidak boleh mengubah dokumen Tahap 1 (403)
        $pengajuan->update(['status' => PengajuanLk1::STATUS_AJUAN]);
        $this->actingAs($kom)->postJson("/workspace/editor/{$jenisSlot1}/simpan", [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $encSlot1,
            'judul_workspace' => 'Coba Ubah Pasca Kirim',
            'lampirkan' => 1,
            'konten_json' => json_encode(['nomor' => '003/LK1/A/VII/1448', 'body_text' => 'Seharusnya ditolak']),
        ])->assertForbidden();

        // Pembatalan draf oleh Komisariat (untuk draf baru) membersihkan pengajuan & dokumen
        $pengajuan->update(['status' => PengajuanLk1::STATUS_DRAF]);
        $this->actingAs($kom)->delete("/pengajuan-lk1/{$pengajuan->id}/draf")->assertRedirect('/pengajuan-lk1');
        $this->assertDatabaseMissing('pengajuan_lk1', ['id' => $pengajuan->id]);

        // 5. Non-admin tidak boleh memalsukan kop_tipe pada SUMBER_MANDIRI (terkunci ke unit sendiri)
        $this->actingAs($kom)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'judul' => 'Uji Kop Kunci',
            'unit' => 'bpl',
        ])->assertRedirect();
        $docMandiri = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $kom->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('komisariat', $docMandiri->unit);
        $this->actingAs($kom)->postJson('/workspace/editor/undangan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $docMandiri->sumber_id,
            'judul_workspace' => 'Uji Kop Kunci',
            'konten_json' => json_encode(['nomor' => '004/UND/A/VII/1448', 'body_text' => 'Isi', 'layout' => ['kop_tipe' => 'bpl']]),
        ])->assertOk();
        $docMandiri->refresh();
        $this->assertSame('komisariat', $docMandiri->konten['layout']['kop_tipe'] ?? null);

        // 6. Ekspor CSV mengambil tabel data (.f-table), melewati tabel kepala lampiran 1 baris (.l-lamp-head)
        $csvHtml = '<table class="l-lamp-head"><tr><td>Lampiran</td><td>:</td><td>SK Kelulusan</td></tr></table>'
            .'<table class="f-table"><thead><tr><th>No</th><th>Nama</th><th>Status</th></tr></thead>'
            .'<tbody><tr><td>1</td><td>Andi Pratama</td><td>Lulus</td></tr><tr><td>2</td><td>Budi Santoso</td><td>Lulus</td></tr></tbody></table>';
        $resCsv = $this->actingAs($bpl)->post('/workspace/editor/sk_kelulusan/csv', [
            'judul_workspace' => 'Data Kelulusan',
            'konten_json' => json_encode(['body_text' => 'Test', 'lampiran_html' => $csvHtml]),
        ])->assertOk();
        $csvBody = $resCsv->getContent();
        $this->assertStringContainsString('Andi Pratama', $csvBody);
        $this->assertStringContainsString('Budi Santoso', $csvBody);
        $this->assertStringNotContainsString('Lampiran', $csvBody);

        // 7. Ekspor pengaturan tidak menyertakan bismillah_base64; hapus pola_khusus tersimpan permanen; bismillah_show tidak ter-reset
        $rtService = app(\App\Services\WorkspaceRuangTulisService::class);
        $ekspor = $rtService->eksporSemuaPengaturan($wsService);
        foreach (['pa', 'bpl', 'komisariat'] as $u) {
            $this->assertArrayNotHasKey('bismillah_base64', $ekspor['kop'][$u] ?? []);
        }

        $rtService->simpanPolaPenomoran('bpl', ['pola' => '{urut}/{instansi}/{kode}/{bulan}/{tahun}', 'pola_khusus' => []], $sa);
        $this->assertSame([], $rtService->konfigurasiPenomoran('bpl')['pola_khusus']);

        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'pa',
            'baris1' => 'BIDANG PA',
            'alamat' => 'Jl. Chairil Anwar Bekasi',
            'kontak' => 'Email: pa@hmi-bekasi.or.id',
            'bismillah_show' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($wsService->kopSuratBidang('pa')['bismillah_show']);
        // Simpan ulang tanpa mengirim field bismillah_show -> tetap false
        $this->actingAs($sa)->post('/workspace/kop-surat', [
            'bidang' => 'pa',
            'baris1' => 'BIDANG PA REVISI',
            'alamat' => 'Jl. Chairil Anwar Bekasi',
            'kontak' => 'Email: pa@hmi-bekasi.or.id',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($wsService->kopSuratBidang('pa')['bismillah_show']);

        // 8. Agenda kirimUlang tidak menghapus deskripsi lama bila kolom deskripsi tidak dikirim
        $agendaRev = Agenda::create([
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'NDP',
            'judul' => 'Follow Up NDP',
            'tanggal' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'tempat' => 'Sekretariat',
            'deskripsi' => 'Deskripsi awal penting',
            'status' => Agenda::STATUS_REVISI,
            'pembuat_id' => $insUser->id,
            'pembuat_role' => User::ROLE_INSTRUKTUR,
            'sasaran' => ['tipe' => 'semua_kader', 'komisariat_ids' => []],
        ]);
        $this->actingAs($insUser)->post("/agenda/{$agendaRev->id}/kirim-ulang", [
            'tanggal' => now()->addDays(4)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'tempat' => 'Ruang Diskusi',
        ])->assertRedirect();
        $this->assertSame('Deskripsi awal penting', $agendaRev->fresh()->deskripsi);

        // 9. Halaman publik fallback aman saat kontak_publik bernilai string kosong
        Pengaturan::updateOrCreate(
            ['kunci' => 'kontak_publik'],
            ['nilai' => ['email' => '', 'instagram' => '', 'alamat' => '', 'nama_ketum' => ''], 'updated_by' => $sa->id]
        );
        $this->get('/')->assertOk()
            ->assertSee('bplkab.bekasisatu@gmail.com')
            ->assertSee('@hmikabupatenbekasi')
            ->assertSee('@bplkabekasi')
            ->assertSee('Ihsan Nur Hidayatullah')
            ->assertSee('Kabupaten Bekasi, Jawa Barat');
    }

    public function test_unit_admin_terisolasi_kop_per_komisariat_dan_modal_pdf_global(): void
    {
        Storage::fake('private_docs');

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $komA = Komisariat::create(['nomor' => 31, 'nama' => 'KOMISARIAT ALFA', 'kampus' => 'Kampus Alfa', 'aktif' => true]);
        $komB = Komisariat::create(['nomor' => 32, 'nama' => 'KOMISARIAT BETA', 'kampus' => 'Kampus Beta', 'aktif' => true]);
        $uA = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $komA->id]);

        // 1. Admin PA hanya boleh mengelola unit PA; Admin BPL hanya BPL; Super Admin bebas
        $this->actingAs($pa)->post('/workspace/kop-surat', ['bidang' => 'bpl', 'baris1' => 'X', 'alamat' => 'Y', 'kontak' => 'Z'])->assertForbidden();
        $this->actingAs($pa)->post('/workspace/kop-surat', ['bidang' => 'komisariat', 'baris1' => 'X', 'alamat' => 'Y', 'kontak' => 'Z'])->assertForbidden();
        $this->actingAs($bpl)->post('/workspace/kop-surat', ['bidang' => 'pa', 'baris1' => 'X', 'alamat' => 'Y', 'kontak' => 'Z'])->assertForbidden();
        $this->actingAs($sa)->post('/workspace/kop-surat', ['bidang' => 'pa', 'baris1' => 'BIDANG PA UJI', 'alamat' => 'Alamat PA', 'kontak' => 'Kontak PA'])->assertRedirect();

        // 2. Kop Komisariat tersimpan per komisariat_id dan tidak bocor ke komisariat lain
        $ws = app(WorkspaceService::class);
        $this->actingAs($uA)->post('/workspace/kop-surat', [
            'bidang' => 'komisariat',
            'baris1' => 'PENGURUS KOMISARIAT ALFA KUSTOM',
            'alamat' => 'Jl. Alfa',
            'kontak' => 'alfa@example.test',
        ])->assertRedirect();
        $kopA = $ws->kopSuratBidang('komisariat', $komA->id);
        $kopB = $ws->kopSuratBidang('komisariat', $komB->id);
        $this->assertStringContainsString('ALFA', json_encode($kopA));
        $this->assertStringNotContainsString('ALFA KUSTOM', json_encode($kopB));

        // 3. Layout memuat modal pratinjau PDF global di dalam sistem
        $this->actingAs($pa)->get('/beranda')->assertOk()
            ->assertSee('bukaPratinjauPdf', false)
            ->assertSee('pabpl:pdf-preview', false);
    }}
