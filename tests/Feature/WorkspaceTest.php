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

        // 1. Menu Workspace hanya tampil di Super Admin; Template SK dihapus dari Admin BPL
        $this->actingAs($sa)->get('/beranda')->assertOk()->assertSee('Workspace');
        $this->actingAs($bpl)->get('/beranda')->assertOk()->assertDontSee('Template SK');
        $this->actingAs($bpl)->get('/template-sk')->assertNotFound();

        // 2. Hub Workspace & Header/Footer Terkunci: hanya Super Admin (PA, BPL, Kader -> 403)
        $this->actingAs($sa)->get('/workspace')->assertOk()
            ->assertSee('SK MoT')
            ->assertSee('SK Screener')
            ->assertSee('Surat Mandat')
            ->assertSee('Berita Acara');
        $this->actingAs($pa)->get('/workspace')->assertForbidden();
        $this->actingAs($bpl)->get('/workspace')->assertForbidden();
        $this->actingAs($kaderUser)->get('/workspace')->assertForbidden();

        // 3. Super Admin buka Studio Header & Footer Terkunci (tampilan split-pane ala Word + SIMBA, bukan form box!)
        $this->actingAs($sa)->get('/workspace?tampilan=header_footer')
            ->assertOk()
            ->assertSee('workspaceHeaderFooterStudio')
            ->assertSee('Ukuran Aset')
            ->assertSee('Auto Save')
            ->assertSee('Pratinjau pada:')
            ->assertDontSee('1. Header Terkunci (Kop Surat &amp; Bismillah)', false);

        // Super Admin simpan Header & Footer Terkunci + unggah Stempel/TTD/Bismillah -> sinkron dengan KOP_SURAT
        $this->actingAs($sa)->post('/workspace/header-footer', [
            'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
            'baris2' => 'CABANG BEKASI',
            'baris3' => 'BADAN PENGELOLA LATIHAN',
            'alamat' => 'Jl. Sekretariat Bekasi No. 1',
            'kontak' => 'bpl@hmi-bekasi.or.id',
            'tampilkan_kop' => 1,
            'tampilkan_bismillah' => 1,
            'bismillah_width' => 220,
            'salam_penutup' => 'Billahittaufiq wal hidayah',
            'tempat_default' => 'Bekasi',
            'penandatangan_instansi' => 'BADAN PENGELOLA LATIHAN HMI CABANG BEKASI',
            'ketua_nama' => 'DEVA FAHREZA',
            'ketua_jabatan' => 'KETUA UMUM',
            'sekretaris_nama' => 'M. SIDIQ HIDAYAT',
            'sekretaris_jabatan' => 'SEKRETARIS UMUM',
            'stempel_width' => 110,
            'ttd_height' => 70,
            'bismillah' => $this->pngMinimal('bismillah.png'),
            'stempel' => $this->pngMinimal('stempel.png'),
            'ttd_ketua' => $this->pngMinimal('ttd_ketua.png'),
            'ttd_sekretaris' => $this->pngMinimal('ttd_sekretaris.png'),
        ])->assertRedirect('/workspace?tampilan=header_footer');

        $kopSynced = Pengaturan::where('kunci', 'KOP_SURAT')->first()?->nilai;
        $this->assertEquals('CABANG BEKASI', $kopSynced['baris2']);

        $hf = app(WorkspaceService::class)->headerFooter();
        $this->assertEquals('DEVA FAHREZA', $hf['ketua_nama']);
        $this->assertEquals(220, $hf['bismillah_width']);
        $this->assertEquals(110, $hf['stempel_width']);
        $this->assertEquals(70, $hf['ttd_height']);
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

        // 4. Super Admin buka & simpan format baku keempat jenis dokumen, lalu ekspor PDF & CSV
        foreach (WorkspaceDokumen::SEMUA_JENIS as $jenis) {
            $this->actingAs($sa)->get("/workspace/editor/{$jenis}")
                ->assertOk()
                ->assertSee('contenteditable="true"', false)
                ->assertSee('Auto Save')
                ->assertSee('Find &amp; Replace', false)
                ->assertSee('Cari di preview...')
                ->assertSee('undoAksi()')
                ->assertSee('redoAksi()')
                ->assertSee('Ukuran Kertas')
                ->assertSee('Legal (216')
                ->assertSee('Numbering Library')
                ->assertSee('Geser Sel (Drag)')
                ->assertSee('+ Grafik')
                ->assertSee('Rumus')
                ->assertSee('Referensi')
                ->assertSee('Revisi')
                ->assertSee('Smart Cleanup')
                ->assertSee('toggleDarkMode()')
                ->assertDontSee('Susun Blok')
                ->assertDontSee('Footer, Stempel, &amp; TTD Pengurus (Terkunci)', false)
                ->assertDontSee('IDENTITAS &amp; NOMOR DOKUMEN', false);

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

        // Non-Super Admin DILARANG membuka format baku (template)
        $this->actingAs($pa)->get('/workspace/editor/sk_mot')->assertForbidden();
        $this->actingAs($bpl)->get('/workspace/editor/sk_mot')->assertForbidden();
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

        // 3. Berita Acara Agenda & LK I: PA dan BPL boleh buka & ekspor PDF/CSV; Kader 403!
        $this->actingAs($pa)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")
            ->assertOk()
            ->assertSee('Rakor Persiapan LK I')
            ->assertSee('Mode Isi &amp; Tinjau', false)
            ->assertSee('Revisi')
            ->assertSee('toggleDarkMode()')
            ->assertDontSee('Ukuran Kertas')
            ->assertDontSee('Numbering Library')
            ->assertDontSee('Geser Sel (Drag)');
        $this->actingAs($bpl)->get("/workspace/editor/berita_acara?sumber=pengajuan_lk1&id={$pengajuan->id}")
            ->assertOk()
            ->assertSee('KOMISARIAT PELITA BANGSA')
            ->assertSee('Mode Isi &amp; Tinjau', false)
            ->assertSee('Revisi')
            ->assertDontSee('Ukuran Kertas');
        $this->actingAs($uKader)->get("/workspace/editor/berita_acara?sumber=agenda&id={$agenda->id}")->assertForbidden();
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

        // 1. Default kertas Legal + Footer bebas diedit langsung di kanvas (Sekretaris sejajar kiri di kolom kanan)
        $muatanAwal = app(WorkspaceService::class)->muatKonten('sk_mot');
        $this->assertSame('legal', $muatanAwal['konten']['layout']['paper_size']);
        $this->assertSame('portrait', $muatanAwal['konten']['layout']['orientation']);
        $this->assertStringContainsString('Billahittaufiq wal hidayah', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('Ditetapkan di', (string) $muatanAwal['konten']['body_html']);
        $this->assertStringContainsString('width: 52%; text-align: left', (string) $muatanAwal['konten']['body_html']);
        $this->assertTrue((bool) ($muatanAwal['konten']['footer_di_kanvas'] ?? false));

        // Editor Super Admin memuat font Tahoma & handle ubah ukuran gambar bebas
        $this->actingAs($sa)->get('/workspace/editor/sk_mot')
            ->assertOk()
            ->assertSee('Tahoma')
            ->assertSee('ws-resize-box')
            ->assertSee('mulaiResizeGambar');

        // 2. Upload gambar kanvas (Drag & Drop / tombol + Gambar): KHUSUS Super Admin
        $this->actingAs($pa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal()])->assertForbidden();
        $this->actingAs($bpl)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal()])->assertForbidden();
        $this->actingAs($kaderUser)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal()])->assertForbidden();

        // File palsu (teks menyamar sebagai PNG) harus ditolak Magic Bytes / validasi image
        $palsu = UploadedFile::fake()->createWithContent('palsu.png', 'Bukan gambar PNG sungguhan');
        $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $palsu])->assertUnprocessable();

        // Super Admin unggah PNG valid -> 200 OK & dapat dilihat SA/PA/BPL lewat /workspace/aset/{id}
        $up = $this->actingAs($sa)->postJson('/workspace/unggah-gambar', ['gambar' => $this->pngMinimal('bagan.png')])
            ->assertOk()
            ->assertJson(['ok' => true]);
        $asetId = (int) $up->json('id');
        $asetUrl = (string) $up->json('url');
        $this->assertSame('/workspace/aset/'.$asetId, $asetUrl);

        $this->actingAs($sa)->get($asetUrl)->assertOk();
        $this->actingAs($pa)->get($asetUrl)->assertOk();
        $this->actingAs($bpl)->get($asetUrl)->assertOk();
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

        // 4. Anti-tampering layout RBAC: Admin BPL mencoba ubah margin/font -> backend memaksa pakai layout master Super Admin!
        $this->actingAs($bpl)->postJson('/workspace/editor/sk_mot/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_LK1,
            'sumber_id' => $skMot->id,
            'judul_workspace' => 'SK MoT BPL',
            'konten_json' => json_encode([
                'body_html' => '<p>Isi SK MoT BPL</p>',
                'layout' => [
                    'font_family' => 'mono',
                    'font_size' => 16,
                    'line_height' => 2.0,
                    'margin_top' => 8,
                    'margin_right' => 8,
                    'margin_bottom' => 8,
                    'margin_left' => 8,
                ],
            ]),
        ])->assertOk();

        $savedBpl = WorkspaceDokumen::where('jenis', 'sk_mot')
            ->where('sumber_tipe', WorkspaceDokumen::SUMBER_SK_LK1)
            ->where('sumber_id', $skMot->id)
            ->first();
        $this->assertNotNull($savedBpl);
        $this->assertSame('tahoma', $savedBpl->konten['layout']['font_family']);
        $this->assertSame(12, $savedBpl->konten['layout']['font_size']);
        $this->assertSame(25, $savedBpl->konten['layout']['margin_top']);
        $this->assertSame(26, $savedBpl->konten['layout']['margin_left']);
    }
}
