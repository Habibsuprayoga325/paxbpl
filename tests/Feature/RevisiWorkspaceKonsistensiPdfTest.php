<?php

namespace Tests\Feature;

use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use App\Services\WorkspaceRuangTulisService;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RevisiWorkspaceKonsistensiPdfTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, ?int $komisariatId = null): User
    {
        $uid = uniqid();

        return User::create([
            'username' => $role.'_'.$uid,
            'nama' => 'Uji '.strtoupper($role).' '.$uid,
            'email' => $role.'_'.$uid.'@hmi-bekasi.test',
            'password' => Hash::make('SandiKuat#2026'),
            'role' => $role,
            'komisariat_id' => $komisariatId,
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);
    }

    public function test_poin_1_berita_acara_memiliki_tanggal_mepet_kanan_dan_garis_bawah_hijriah(): void
    {
        $rt = app(WorkspaceRuangTulisService::class);
        $defBa = $rt->detailJenis(WorkspaceDokumen::JENIS_BERITA_ACARA);

        $this->assertNotNull($defBa);
        $this->assertGreaterThanOrEqual(10.5, (float) $defBa['blok_kanan_cm']);

        $ws = app(WorkspaceService::class);
        $hasil = $ws->bangunHtmlDariStruktur(WorkspaceDokumen::JENIS_BERITA_ACARA, [
            'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I',
            'nama_kegiatan' => 'Rapat Harian Persiapan LK I',
            'tempat_tetap' => 'Kab. Bekasi',
            'tanggal_iso' => '2026-12-25',
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
        ]);

        $body = $hasil['body_html'];
        $this->assertStringContainsString('class="l-penetapan l-sdate-t" style="width:100%"', $body);
        $this->assertStringContainsString('border-bottom:1px solid #000', $body);
        $this->assertStringContainsString('text-align:right;white-space:nowrap', $body);
        $this->assertStringContainsString('width:10.6cm', $body);
        $this->assertStringContainsString('2026 M', $body);
    }

    public function test_poin_2_dan_3_admin_surat_menampilkan_tahun_masehi_dan_pratinjau_drag_untuk_sa_bpl_pa(): void
    {
        $tahunMasehi = now()->format('Y').' M';

        foreach ([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL, User::ROLE_ADMIN_PA] as $role) {
            $user = $this->buatUser($role);

            // Tab Pedoman Format: pratinjau 1:1 + drag 60fps 4 garis margin, jorok, & jarak paragraf
            $resPed = $this->actingAs($user)->get('/workspace/admin?tab=pedoman');
            $resPed->assertOk();
            $resPed->assertSee('workspace-rt.css?v=', false);
            $resPed->assertSee('data-drag-preview="pedoman"', false);
            $resPed->assertSee('startGuideDrag', false);
            $resPed->assertSee('rt-margin-guide', false);
            $resPed->assertSee('[data-margin-guide=top]', false);
            $resPed->assertDontSee('[data-margin-guide="top"]', false);
            $resPed->assertSee('applyCssVars(', false);
            $resPed->assertSee('showKop: true', false);

            // Tab Jenis Surat: tahun Masehi tampil + Pihak berwenang multi-baris + pratinjau drag 60fps & Edit Teks langsung
            $resJenis = $this->actingAs($user)->get('/workspace/admin?tab=jenis');
            $resJenis->assertOk();
            $resJenis->assertSee($tahunMasehi, false);
            $resJenis->assertSee('data-drag-preview="jenis"', false);
            $resJenis->assertSee('data-rt-drag', false);
            $resJenis->assertSee('rt-col-rail', false);
            $resJenis->assertSee('setPreviewMode', false);
            $resJenis->assertSee('bindInlineEdit', false);
            $resJenis->assertSee('Edit Teks', false);
            $resJenis->assertSee('pihak_berwenang_baris_json', false);
            $resJenis->assertSee('Pihak berwenang', false);
            $resJenis->assertSee('F.nomor(', false);
            $resJenis->assertDontSee('F.formatNomor(', false);
            $resJenis->assertSee('applyCssVars(', false);

            // Tab Kop Surat: drag 60fps logo, garis kop, ukuran Bismillah + Edit Teks langsung
            $resKop = $this->actingAs($user)->get('/workspace/admin?tab=kop_surat');
            $resKop->assertOk();
            $resKop->assertSee('startLogoPointer', false);
            $resKop->assertSee('startLinePointer', false);
            $resKop->assertSee('startBismPointer', false);
            $resKop->assertSee('setPreviewMode', false);
            $resKop->assertSee('Edit Teks', false);
        }
    }

    public function test_poin_4_template_pdf_tidak_mengescape_font_family_dan_menjaga_underline_serta_sinkron_saat_diedit(): void
    {
        $ws = app(WorkspaceService::class);
        $hf = $ws->headerFooter(WorkspaceDokumen::UNIT_PA);

        // 1. Cek CSS hasil render Blade PDF tidak mengandung HTML entity &#039; pada font-family
        foreach (['bookman' => "'Bookman Old Style'", 'tahoma' => "'Tahoma'"] as $kode => $expectedFont) {
            $htmlPdf = view('pdf.workspace-dokumen', [
                'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
                'konten' => [
                    'body_html' => '<div class="l-title"><p style="text-decoration:underline">BERITA ACARA</p></div>'
                        .'<table class="l-close" style="width:100%"><tr><td class="l-cl" style="width:10.6cm"></td><td class="l-cr" style="width:6.99cm">'
                        .'<table class="l-penetapan l-sdate-t" style="width:100%"><tr><td class="l-pk">Kab. Bekasi,</td><td class="l-pd l-pu" style="border-bottom:1px solid #000">15 Rajab</td><td class="l-py l-pu" style="border-bottom:1px solid #000;text-align:right">1448 H</td></tr>'
                        .'<tr><td></td><td class="l-pd">25 Desember</td><td class="l-py" style="text-align:right">2026 M</td></tr></table>'
                        .'<b style="font-weight:bold"><u style="text-decoration:underline">NAMA KETUA</u></b></td></tr></table>',
                    'lampiran_html' => '',
                    'layout' => ['font_family' => $kode, 'font_size' => 11, 'paper_size' => 'legal'],
                ],
                'hf' => $hf,
                'pakaiKop' => true,
                'jenisDef' => app(WorkspaceRuangTulisService::class)->detailJenis(WorkspaceDokumen::JENIS_BERITA_ACARA) ?? [],
            ])->render();

            $this->assertStringContainsString('font-family: '.$expectedFont, $htmlPdf);
            $this->assertStringNotContainsString('font-family: &#039;', $htmlPdf);
            $this->assertStringContainsString('.ws-rich .l-penetapan { width: 100% !important;', $htmlPdf);
            $this->assertStringContainsString('.ws-rich u,', $htmlPdf);
            $this->assertStringContainsString('text-decoration: underline !important;', $htmlPdf);
        }

        // 2. Uji sinkronisasi penuh: lampirkan dokumen LK I -> edit & simpan ulang (tanpa klik tombol lampirkan lagi) -> Admin PA lihat & unduh PDF terbaru
        $kom = Komisariat::create(['nomor' => 99, 'nama' => 'Komisariat Uji Sinkron', 'kampus' => 'Kampus Uji']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);
        $adminPa = $this->buatUser(User::ROLE_ADMIN_PA);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_DRAF,
            'tanggal_mulai' => now()->addWeeks(2)->toDateString(),
            'tanggal_selesai' => now()->addWeeks(2)->addDays(3)->toDateString(),
            'tempat' => 'Cikarang',
            'data' => [],
        ]);

        $slotId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'ba_rapat_harian_lk1');
        $imgDummy = '<div class="f-figure"><img class="f-img" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==" alt="Dokumentasi"></div>';
        $kontenV1 = json_encode([
            'nomor' => '001/BA/A/VII/1448',
            'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I',
            'body_html' => '<div class="l-title"><p style="text-decoration:underline">BERITA ACARA VERSI 1</p></div><p class="f-p">Isi versi pertama.</p>',
            'lampiran_on' => true,
            'lampiran_html' => $imgDummy,
            'layout' => ['font_family' => 'bookman', 'font_size' => 11, 'paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ], JSON_THROW_ON_ERROR);

        $res1 = $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotId,
            'judul_workspace' => 'BA Rapat Harian LK I',
            'konten_json' => $kontenV1,
            'lampirkan' => 1,
        ]);
        $res1->assertOk()->assertJson(['ok' => true]);
        $berkasIdV1 = (int) $res1->json('berkas_id');
        $this->assertGreaterThan(0, $berkasIdV1);

        // Edit lanjutan lewat autosave/Ctrl+S (lampirkan = 0): PDF yang tertaut harus ikut diperbarui otomatis!
        $kontenV2 = json_encode([
            'nomor' => '001/BA/A/VII/1448',
            'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I REVISI',
            'body_html' => '<div class="l-title"><p style="text-decoration:underline">BERITA ACARA VERSI 2 TERBARU</p></div><p class="f-p">Perubahan sudah disinkronkan ke PDF.</p>',
            'lampiran_on' => true,
            'lampiran_html' => $imgDummy,
            'layout' => ['font_family' => 'tahoma', 'font_size' => 11, 'paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ], JSON_THROW_ON_ERROR);

        $res2 = $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotId,
            'judul_workspace' => 'BA Rapat Harian LK I',
            'konten_json' => $kontenV2,
            'sinkron_pdf' => 1,
        ]);
        $res2->assertOk()->assertJson(['ok' => true]);
        $berkasIdV2 = (int) $res2->json('berkas_id');
        $this->assertGreaterThan(0, $berkasIdV2);
        $this->assertNotSame($berkasIdV1, $berkasIdV2);

        $dokTahap = $pengajuan->dokumenTahap()->where('jenis', 'ba_rapat_harian_lk1')->first();
        $this->assertNotNull($dokTahap);
        $this->assertSame($berkasIdV2, (int) $dokTahap->berkas_id);

        // Kirim pengajuan ke Admin PA, lalu Admin PA membuka "Lihat PDF" & "Unduh PDF"
        $pengajuan->update(['status' => PengajuanLk1::STATUS_AJUAN]);

        // Admin PA membuka "Lihat PDF" & "Unduh PDF" menerima berkas PDF terbaru yang valid
        $resLihat = $this->actingAs($adminPa)->get(route('berkas.dokumen', ['berkas' => $berkasIdV2]));
        $resLihat->assertOk();
        $resLihat->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $resLihat->streamedContent());

        $resUnduh = $this->actingAs($adminPa)->get(route('berkas.dokumen', ['berkas' => $berkasIdV2, 'unduh' => 1]));
        $resUnduh->assertOk();
        $this->assertStringStartsWith('%PDF-', $resUnduh->streamedContent());
    }

    public function test_poin_5_pihak_berwenang_multi_baris_tersimpan_dan_tampil_di_workspace_pdf_dan_word(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $barisPihak = [
            ['teks' => 'PIMPINAN BADAN PENGELOLA LATIHAN', 'ukuran' => 12, 'warna' => '#0B3B21', 'bold' => true, 'italic' => false, 'underline' => true],
            ['teks' => 'HMI CABANG (P) KABUPATEN BEKASI', 'ukuran' => 10.5, 'warna' => '#000000', 'bold' => true, 'italic' => true, 'underline' => false],
        ];

        $resSimpan = $this->actingAs($sa)->post('/workspace/jenis-surat', [
            'id' => WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN,
            'nama' => 'Surat Keputusan',
            'kode' => 'SK',
            'keterangan' => 'Keputusan resmi',
            'bentuk' => 'naskah',
            'pakai_kop' => '1',
            'sifat' => 'Penting',
            'instansi_bawaan' => 'internal',
            'pedoman_id' => 'umum',
            'pakai_tentang' => '1',
            'judul_teks' => 'SURAT KEPUTUSAN',
            'tentang_teks' => 'PENETAPAN TIM',
            'jumlah_ttd' => '2',
            'letak_jabatan' => 'bawah',
            'penanda_tangan_1_id' => 'ketua',
            'penanda_tangan_2_id' => 'sekretaris',
            'pihak_berwenang_baris_json' => json_encode($barisPihak, JSON_THROW_ON_ERROR),
            'blok_kanan_cm' => '10.2',
            'jorok_kiri_cm' => '0',
            'tinggi_ttd_cm' => '2.2',
            'spasi_sebelum_pt' => '0',
            'spasi_sesudah_pt' => '6',
            'gaya_tanggal' => 'ditetapkan',
        ]);
        $resSimpan->assertRedirect();

        $rt = app(WorkspaceRuangTulisService::class);
        $def = $rt->detailJenis(WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN);
        $this->assertCount(2, $def['pihak_berwenang_baris']);
        $this->assertSame('PIMPINAN BADAN PENGELOLA LATIHAN', $def['pihak_berwenang_baris'][0]['teks']);
        $this->assertTrue($def['pihak_berwenang_baris'][0]['underline']);
        $this->assertSame('#0B3B21', $def['pihak_berwenang_baris'][0]['warna']);
        $this->assertTrue($def['pihak_berwenang_baris'][1]['italic']);

        // Pastikan masuk ke payload Editor Workspace (doc.authority)
        $resEditor = $this->actingAs($sa)->get(route('workspace.editor', ['jenis' => WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN]));
        $resEditor->assertOk();
        $resEditor->assertSee('PIMPINAN BADAN PENGELOLA LATIHAN', false);
        $resEditor->assertSee('#0B3B21', false);

        // Pastikan footer PDF & ekspor Word (.docx) menyertakan baris pihak berwenang bergaya
        $ws = app(WorkspaceService::class);
        $footerHtml = $ws->buatFooterRuangTulisHtml([
            'jenis' => WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN,
            'tanggal_iso' => '2026-12-25',
            'unit' => WorkspaceDokumen::UNIT_BPL,
        ], WorkspaceDokumen::UNIT_BPL);
        $this->assertStringContainsString('PIMPINAN BADAN PENGELOLA LATIHAN', $footerHtml);
        $this->assertStringContainsString('color:#0B3B21', $footerHtml);
        $this->assertStringContainsString('text-decoration:underline', $footerHtml);
        $this->assertStringContainsString('font-style:italic', $footerHtml);

        $hfBpl = $ws->headerFooter(WorkspaceDokumen::UNIT_BPL);
        $docxBytes = $rt->bangunDocxBytes(WorkspaceDokumen::JENIS_SURAT_KEPUTUSAN, [
            'body_html' => '<p class="f-p">Isi SK</p>'.$footerHtml,
            'lampiran_html' => '',
            'layout' => ['font_family' => 'tahoma', 'font_size' => 11, 'paper_size' => 'legal'],
        ], $hfBpl, $ws);
        $this->assertStringStartsWith('PK', $docxBytes);
    }

    public function test_pdf_susunan_panitia_dan_pengajuan_delegasi_tetap_satu_halaman_tanpa_pecah_ttd(): void
    {
        $ws = app(WorkspaceService::class);
        $countPages = static function (string $pdf): int {
            preg_match_all('/\/Type\s*\/Page\b/', $pdf, $m);

            return count($m[0]);
        };

        $bodyPanitia = '<div class="l-title l-title-sk" style="margin-top: 6pt;"><p style="font-size: 13pt; font-weight: bold; text-decoration: none;">SUSUNAN KEPANITIAAN</p><p style="font-size: 13pt; font-weight: bold; text-decoration: none;">LATIHAN KADER I (LK I)</p></div>'
            .'<p class="l-no" style="margin: 6pt 0 0;">Nomor: 001/A/PAN/VII/1448</p>'
            .'<p class="l-tentang-k" style="margin-top: 8pt;">TENTANG</p><div class="l-tentang"><p style="font-size: 11pt; font-weight: bold; text-decoration: none;">SUSUNAN KEPANITIAAN LATIHAN KADER I (LK I)</p></div>'
            .'<div class="l-sep" style="margin: 6pt 0 6pt;"></div>'
            .'<div class="l-body l-body-rata">'
            .'<table class="f-detail"><tr><td class="f-dk">Kegiatan</td><td class="f-dc">:</td><td class="f-dv">Latihan Kader I</td></tr><tr><td class="f-dk">Pelaksana</td><td class="f-dc">:</td><td class="f-dv">KOMISARIAT UJI</td></tr><tr><td class="f-dk">Tanggal Pelaksanaan</td><td class="f-dc">:</td><td class="f-dv">25 Desember 2026</td></tr><tr><td class="f-dk">Tempat</td><td class="f-dc">:</td><td class="f-dv">Bekasi</td></tr></table>'
            .'<p class="f-h2">Panitia Pengarah (Steering Committee)</p>'
            .'<table class="f-detail"><tr><td class="f-dk">Ketua SC</td><td class="f-dc">:</td><td class="f-dv">Ahmad</td></tr><tr><td class="f-dk">Anggota SC</td><td class="f-dc">:</td><td class="f-dv">Budi</td></tr></table>'
            .'<p class="f-h2">Panitia Pelaksana (Organizing Committee)</p>'
            .'<table class="f-detail"><tr><td class="f-dk">Ketua Panitia</td><td class="f-dc">:</td><td class="f-dv">Candra</td></tr><tr><td class="f-dk">Sekretaris Panitia</td><td class="f-dc">:</td><td class="f-dv">Dina</td></tr><tr><td class="f-dk">Bendahara Panitia</td><td class="f-dc">:</td><td class="f-dv">Eka</td></tr><tr><td class="f-dk">Divisi Acara</td><td class="f-dc">:</td><td class="f-dv">Faris</td></tr><tr><td class="f-dk">Divisi Perlengkapan</td><td class="f-dc">:</td><td class="f-dv">Gilang</td></tr><tr><td class="f-dk">Divisi Konsumsi &amp; Humas</td><td class="f-dc">:</td><td class="f-dv">Hana</td></tr></table>'
            .'</div>'
            .'<table class="l-close" style="width: 100%;"><colgroup><col style="width: 9.8cm;"><col style="width: 7.7cm;"></colgroup>'
            .'<tr><td class="l-cl" style="width: 9.8cm;"></td><td class="l-cr" style="width: 7.7cm;"><table class="l-penetapan" style="width: 100%;"><tr><td class="l-pk">Ditetapkan di</td><td class="l-pc">:</td><td colspan="2">Kabupaten Bekasi</td></tr><tr><td class="l-pk">Pada Tanggal</td><td class="l-pc">:</td><td class="l-pd l-pu" style="border-bottom: 1px solid #000;">14 Rajab</td><td class="l-py l-pu" style="border-bottom: 1px solid #000; text-align: right;">1448 H</td></tr><tr><td></td><td></td><td class="l-pd">23 Desember</td><td class="l-py" style="text-align: right;">2026 M</td></tr></table></td></tr>'
            .'<tr><td class="l-cl" style="width: 9.8cm;"></td><td class="l-cr" style="width: 7.7cm;"><div class="l-auth-wrap"><p class="l-auth">PENGURUS KOMISARIAT UJI</p><p class="l-auth">HMI CABANG (P) KABUPATEN BEKASI</p></div></td></tr>'
            .'<tr><td class="l-cl" style="width: 9.8cm;"><div class="l-sign-gap" style="height: 2.2cm;"></div></td><td class="l-cr" style="width: 7.7cm;"><div class="l-sign-gap" style="height: 2.2cm;"></div></td></tr>'
            .'<tr><td class="l-cl" style="width: 9.8cm;"><b><u>KETUA UMUM</u></b></td><td class="l-cr" style="width: 7.7cm;"><b><u>SEKRETARIS UMUM</u></b></td></tr>'
            .'<tr><td class="l-cl" style="width: 9.8cm;">KETUA UMUM</td><td class="l-cr" style="width: 7.7cm;">SEKRETARIS UMUM</td></tr></table>';

        foreach (['folio', 'legal'] as $paper) {
            $pdf = $ws->renderPdfBytes(WorkspaceDokumen::JENIS_LK1_PANITIA, [
                'body_html' => $bodyPanitia,
                'lampiran_html' => '',
                'layout' => ['font_family' => 'bookman', 'font_size' => 11, 'line_height' => 1.25, 'paper_size' => $paper, 'margin_top' => 18, 'margin_right' => 20, 'margin_bottom' => 18, 'margin_left' => 20],
            ], WorkspaceDokumen::UNIT_KOMISARIAT);
            $this->assertSame(1, $countPages($pdf), "Susunan Panitia pada kertas {$paper} harus muat tepat 1 halaman (tidak memecah blok TTD ke halaman 2).");
        }
    }

    public function test_logo_pita_berlipat_dan_halaman_publik_terbaru_tampil_tanpa_menghapus_fitur_nik_dan_semester(): void
    {
        $resPub = $this->get('/');
        $resPub->assertOk()
            ->assertSee('Himpunan Mahasiswa Islam')
            ->assertSee('Cabang (P) Kab. Bekasi')
            ->assertDontSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik')
            ->assertSee('images/ikon/ikon-terang.svg', false)
            ->assertSee('images/ikon/ikon-gelap.svg', false)
            ->assertSee('images/ikon/favicon.svg', false)
            ->assertSee('<h2 id="judul-sambutan">Sambutan</h2>', false)
            ->assertSee('Ihsan Nur Hidayatullah')
            ->assertSee('Kenalan Dulu dengan LK', false)
            ->assertSee('Yang Sering Ditanyakan', false)
            ->assertSee('Mengenal Jenis Kegiatan', false)
            ->assertSee('NIK (16 digit sesuai KTP)', false)
            ->assertSee('onwheel="event.preventDefault(); this.blur();"', false)
            ->assertSee('Badan Pengelola Latihan (BPL)', false);

        // Pastikan urutan halaman publik: Banner Bendera HMI -> Sambutan Ketua Umum Cabang -> Hero LK I
        $htmlPub = (string) $resPub->getContent();
        $posBanner = strpos($htmlPub, 'class="pb-banner-hmi"');
        $posSambutan = strpos($htmlPub, 'id="sambutan"');
        $posHeroLk1 = strpos($htmlPub, 'id="pendaftaran-lk1"');
        $this->assertNotFalse($posBanner);
        $this->assertNotFalse($posSambutan);
        $this->assertNotFalse($posHeroLk1);
        $this->assertLessThan($posSambutan, $posBanner, 'Banner Bendera HMI harus muncul sebelum Sambutan Ketua Umum Cabang.');
        $this->assertLessThan($posHeroLk1, $posSambutan, 'Sambutan Ketua Umum Cabang harus muncul sebelum Hero LK I.');

        $resMasuk = $this->get('/masuk');
        $resMasuk->assertOk()
            ->assertSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik')
            ->assertSee('images/ikon/ikon-gelap.svg', false)
            ->assertSee('images/ikon/favicon.svg', false);

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $resBeranda = $this->actingAs($sa)->get('/beranda');
        $resBeranda->assertOk()
            ->assertSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik')
            ->assertSee('images/ikon/ikon-terang.svg', false)
            ->assertSee('images/ikon/favicon.svg', false);
    }

    public function test_workspace_menolak_simpan_tanpa_nomor_dan_menyediakan_alert_sistem(): void
    {
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        // Buat surat baru di Buku Agenda -> awal belum bernomor
        $this->actingAs($bpl)->post('/workspace/surat-baru', [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'judul' => 'Undangan Uji Wajib Nomor',
            'unit' => WorkspaceDokumen::UNIT_BPL,
        ])->assertRedirect();

        $doc = WorkspaceDokumen::where('sumber_tipe', WorkspaceDokumen::SUMBER_MANDIRI)
            ->where('created_by', $bpl->id)
            ->latest('id')
            ->firstOrFail();
        $judulAwal = $doc->judul;

        // Editor merender tombol Simpan manual, dialog sistem (#sysConfirmModal), dan cache-busting rt-editor.js
        $resEd = $this->actingAs($bpl)->get("/workspace/editor/undangan?sumber=mandiri&id={$doc->sumber_id}");
        $resEd->assertOk()
            ->assertSee('id="btnSaveManual"', false)
            ->assertSee('id="sysConfirmModal"', false)
            ->assertSee('rt-editor.js?v=', false);

        // Simpan tanpa nomor / nomor placeholder harus ditolak HTTP 422 (kode: nomor_kosong) dan TIDAK mengubah DB
        foreach (['', '-', '(nomor belum diambil)'] as $nomorKosong) {
            $this->actingAs($bpl)->postJson('/workspace/editor/undangan/simpan', [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
                'sumber_id' => $doc->sumber_id,
                'judul_workspace' => 'Judul Tidak Boleh Tersimpan',
                'konten_json' => json_encode([
                    'nomor' => $nomorKosong,
                    'body_text' => 'Isi surat tanpa nomor.',
                ], JSON_THROW_ON_ERROR),
            ])->assertStatus(422)
                ->assertJson([
                    'ok' => false,
                    'kode' => 'nomor_kosong',
                ]);
        }

        $doc->refresh();
        $this->assertSame($judulAwal, $doc->judul);
        $this->assertNotSame('Judul Tidak Boleh Tersimpan', $doc->judul);
        $this->assertNull($doc->nomor_surat);

        // Ambil nomor lewat endpoint resmi -> lalu simpan harus sukses HTTP 200
        $resNomor = $this->actingAs($bpl)->postJson('/workspace/ambil-nomor', [
            'unit' => WorkspaceDokumen::UNIT_BPL,
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'instansi' => 'internal',
            'tanggal' => now()->toDateString(),
        ])->assertOk();
        $nomorResmi = (string) $resNomor->json('nomor');
        $this->assertNotEmpty($nomorResmi);

        $this->actingAs($bpl)->postJson('/workspace/editor/undangan/simpan', [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $doc->sumber_id,
            'judul_workspace' => 'Undangan Sudah Bernomor',
            'konten_json' => json_encode([
                'nomor' => $nomorResmi,
                'body_text' => 'Isi surat resmi yang sudah bernomor.',
            ], JSON_THROW_ON_ERROR),
        ])->assertOk()->assertJson(['ok' => true]);

        $doc->refresh();
        $this->assertSame($nomorResmi, $doc->nomor_surat);
        $this->assertSame(WorkspaceDokumen::STATUS_BERNOMOR, $doc->status_surat);
    }

    public function test_rakor2_tombol_ya_kirim_berita_acara_mengikat_form_asli_dan_berhasil_submit(): void
    {
        $kom = Komisariat::create(['nomor' => 77, 'nama' => 'Komisariat Uji Rakor2', 'kampus' => 'Kampus Uji']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_RAKOR2_DISETUJUI,
            'tanggal_mulai' => '2027-01-16',
            'tanggal_selesai' => '2027-01-23',
            'tempat' => 'Cikpos',
            'data' => [],
        ]);

        // Susun & lampirkan Berita Acara Rakor 2 (dengan nomor valid & gambar dokumentasi di lampiran)
        $slotId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'hasil_rakor2');
        $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotId,
            'judul_workspace' => 'Berita Acara Rakor 2',
            'lampirkan' => 1,
            'konten_json' => json_encode([
                'nomor' => '005/BA/A/VII/1448',
                'body_text' => 'Hasil Rakor 2 terlaksana dengan baik.',
                'lampiran_on' => true,
                'lampiran_html' => '<div class="f-figure"><img class="f-img" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==" alt="Dokumentasi Rakor 2"></div>',
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ], JSON_THROW_ON_ERROR),
        ])->assertOk()->assertJson(['ok' => true]);

        // Halaman Pengajuan LK I merender form eksplisit #form-lapor-rakor-2, tanggal asli, dan window.__pabplDialogAksi
        $res = $this->actingAs($userKom)->get('/pengajuan-lk1');
        $res->assertOk()
            ->assertSee('id="form-lapor-rakor-2"', false)
            ->assertSee('konfirmasiKirimRakor2($event)', false)
            ->assertSee('data-dok-siap="1"', false)
            ->assertSee('data-tgl-mulai-asli="2027-01-16"', false)
            ->assertSee('data-tgl-selesai-asli="2027-01-23"', false)
            ->assertSee('window.__pabplDialogAksi', false);

        // Submit lapor Rakor 2 (jadwal tidak diubah) harus sukses pindah ke tinjau_hasil_rakor2
        $this->actingAs($userKom)->post(route('lk1.rakor.lapor', [$pengajuan, 2]), [
            'hasil' => 'terlaksana',
        ])->assertRedirect(route('lk1.index'));

        $pengajuan->refresh();
        $this->assertSame(PengajuanLk1::STATUS_TINJAU_HASIL_RAKOR2, $pengajuan->status);
        $this->assertSame('2027-01-16', $pengajuan->tanggal_mulai->format('Y-m-d'));
        $this->assertSame('2027-01-23', $pengajuan->tanggal_selesai->format('Y-m-d'));
    }

    public function test_sk_mot_pdf_2_halaman_lampiran_rata_kiri_afektif_langsung_dan_publik_sembunyikan_dashboard(): void
    {
        $kom = Komisariat::create(['nomor' => 88, 'nama' => 'KOMISARIAT STEBI GLOBAL MULIA', 'kampus' => 'STEBI']);
        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_MENUNGGU_SK,
            'tanggal_mulai' => '2027-01-29',
            'tanggal_selesai' => '2027-01-30',
            'tempat' => 'Cikpos',
            'data' => [],
        ]);

        // 1. SK MoT hasil susunKontenSkBaru memakai format Ruang Tulis 1:1 (tanpa ws-meta lama) dan pas tepat 2 halaman (1 SK + 1 Lampiran)
        $ws = app(WorkspaceService::class);
        $kontenMot = $ws->susunKontenSkBaru($pengajuan, 'mot', '01/KPTS/BPL-HMI/2026', [
            'koordinator_nama' => 'Fajar Ramadhan',
            'anggota_nama' => ['Yoga Prasetyo'],
        ]);
        $kontenMot = $ws->pastikanHtmlTerisi(WorkspaceDokumen::JENIS_SK_MOT, $kontenMot, true, WorkspaceDokumen::UNIT_BPL);

        $this->assertStringNotContainsString('ws-meta', (string) $kontenMot['body_html']);
        $this->assertStringNotContainsString('ws-diktum', (string) $kontenMot['body_html']);
        $this->assertStringContainsString('class="l-close l-close-salam"', (string) $kontenMot['body_html']);
        $this->assertStringContainsString('class="l-penetapan"', (string) $kontenMot['body_html']);
        $this->assertStringContainsString('text-align:left', (string) $kontenMot['lampiran_html']);

        $pdfBytes = $ws->renderPdfBytes(WorkspaceDokumen::JENIS_SK_MOT, $kontenMot, WorkspaceDokumen::UNIT_BPL);
        $pages = preg_match_all('/\/Type\s*\/Page\b(?!s)/', $pdfBytes);
        $this->assertSame(2, $pages, 'SK MoT + Lampiran harus tepat 2 halaman (halaman 1 SK + TTD, halaman 2 Lampiran).');

        // 2. Lampiran PDF tidak lagi memakai text-align: justify pada .l-lv
        $htmlPdf = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_SK_KELULUSAN,
            'konten' => $kontenMot,
            'hf' => $ws->headerFooter(WorkspaceDokumen::UNIT_BPL),
            'pakaiKop' => true,
            'jenisDef' => app(WorkspaceRuangTulisService::class)->detailJenis(WorkspaceDokumen::JENIS_SK_KELULUSAN) ?? [],
        ])->render();
        $this->assertStringContainsString('.ws-rich .l-lv { width: 100%; text-align: left !important; }', $htmlPdf);
        $this->assertStringNotContainsString('.ws-rich .l-lv { width: 100%; text-align: justify; }', $htmlPdf);

        // 3. Rumus Afektif sesuai Excel Penilaian_LK_I_Kom_PB.xlsx (poin pengurangan dari dasar 100):
        //    0 semua = 100 (Konv 50% = 50), pengurangan [5,5,10,0,0] = 80 (Konv 50% = 40)
        $afNol = \App\Models\PenilaianLk1::susunNilaiSpreadsheet([
            'afektif_materi' => ['spi_sph' => 0, 'ndp' => 0, 'mission' => 0, 'konstitusi' => 0, 'kmo' => 0],
        ]);
        $this->assertSame(100.0, (float) $afNol['afektif']);
        $this->assertSame(50.0, (float) $afNol['afektif_konversi']);

        $afKurang = \App\Models\PenilaianLk1::susunNilaiSpreadsheet([
            'afektif_materi' => ['spi_sph' => 5, 'ndp' => 5, 'mission' => 10, 'konstitusi' => 0, 'kmo' => 0],
        ]);
        $this->assertSame(80.0, (float) $afKurang['afektif']);
        $this->assertSame(40.0, (float) $afKurang['afektif_konversi']);

        // 4. Halaman publik menyembunyikan tombol Buka Dashboard / Masuk (hanya bisa diakses langsung via /masuk)
        $resPubTamu = $this->get('/');
        $resPubTamu->assertOk()
            ->assertDontSee('Buka dashboard')
            ->assertDontSee('pb-masuk')
            ->assertDontSee(route('login'), false);

        // Akses langsung URL /masuk tetap tersedia untuk tamu
        $this->get('/masuk')->assertOk();

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $resPubLogin = $this->actingAs($sa)->get('/');
        $resPubLogin->assertOk()
            ->assertDontSee('Buka dashboard')
            ->assertDontSee('pb-masuk');
    }

    public function test_sk_kelulusan_lk1_instruktur_dapat_disimpan_dan_diterbitkan_tanpa_nomor_surat(): void
    {
        $kom = Komisariat::create(['nomor' => 88, 'nama' => 'KOMISARIAT UJI KELULUSAN', 'kampus' => 'Kampus Uji']);
        $kaderIns = \App\Models\Kader::create([
            'nama' => 'Fajar Koordinator MoT',
            'nim' => '24100881',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '081288881111',
            'kampus' => 'Kampus Uji',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $uIns = User::create([
            'username' => 'fajar_mot_uji',
            'nama' => 'Fajar Koordinator MoT',
            'role' => User::ROLE_KADER,
            'kader_id' => $kaderIns->id,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_BERJALAN,
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-03',
            'tempat' => 'Cikarang',
            'penilaian_dikunci_at' => now(),
            'data' => [],
        ]);
        \App\Models\SkLk1::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis' => 'mot',
            'nomor' => '001/KPTS/A/VII/1448',
            'anggota' => ['koordinator_id' => $kaderIns->id, 'anggota_ids' => []],
            'diterbitkan_at' => now(),
        ]);

        // 1. Buka editor SK Kelulusan sebagai Instruktur (peran aktif: instruktur) -> nomorOpsional = true
        $resEditor = $this->actingAs($uIns)
            ->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->get(route('workspace.editor', [
                'jenis' => WorkspaceDokumen::JENIS_SK_KELULUSAN,
                'sumber' => WorkspaceDokumen::SUMBER_SK_KELULUSAN,
                'id' => $pengajuan->id,
            ]));
        $resEditor->assertOk()->assertSee('"nomorOpsional":true', false);

        // 2. Simpan & terbitkan SK Kelulusan TANPA nomor surat harus sukses HTTP 200 dan menghasilkan PDF berkas
        $resSimpan = $this->actingAs($uIns)
            ->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_SK_KELULUSAN]), [
                'sumber_tipe' => WorkspaceDokumen::SUMBER_SK_KELULUSAN,
                'sumber_id' => $pengajuan->id,
                'judul_workspace' => 'SK Kelulusan LK I Tanpa Nomor',
                'lampirkan' => 1,
                'konten_json' => json_encode([
                    'nomor' => '',
                    'judul_dokumen' => 'SURAT KEPUTUSAN',
                    'tentang' => 'PENETAPAN KELULUSAN PESERTA LK I KOMISARIAT UJI KELULUSAN',
                    'body_text' => "Menimbang : a. bahwa pelaksanaan LK I telah selesai.\n\nMEMUTUSKAN\n\nMenetapkan : 1. Mengesahkan kelulusan peserta LK I.",
                    'lampiran_text' => 'Daftar peserta lulus LK I.',
                    'layout' => ['kop_tipe' => WorkspaceDokumen::UNIT_BPL],
                ], JSON_THROW_ON_ERROR),
            ]);

        $resSimpan->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertNotNull($resSimpan->json('berkas_id'));

        $pengajuan->refresh();
        $this->assertNotNull($pengajuan->sk_kelulusan_berkas_id);

        // 3. Fallback HTML builder untuk SK Kelulusan tanpa nomor tidak menampilkan "(nomor belum diambil)"
        $ws = app(WorkspaceService::class);
        $built = $ws->bangunHtmlDariStruktur(WorkspaceDokumen::JENIS_SK_KELULUSAN, [
            'nomor' => '',
            'judul_dokumen' => 'SURAT KEPUTUSAN',
            'tentang' => 'PENETAPAN KELULUSAN PESERTA LK I',
            'body_text' => 'Menetapkan kelulusan peserta.',
            'lampiran_text' => 'Daftar peserta lulus.',
            'layout' => ['kop_tipe' => WorkspaceDokumen::UNIT_BPL],
        ]);
        $this->assertStringNotContainsString('(nomor belum diambil)', $built['body_html']);
        $this->assertStringNotContainsString('Nomor :', $built['body_html']);
        $this->assertStringNotContainsString('Nomor:', $built['lampiran_html']);
    }

    public function test_kop_surat_character_spacing_dan_line_spacing_pt_sinkron_di_admin_pdf_dan_word(): void
    {
        $kom = Komisariat::create(['nomor' => 78, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'UPB']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);

        // 1. Halaman Admin Surat → Tab Kop Surat menampilkan Character Spacing (Normal/Expanded/Condensed, Scale %, Position) & Line & Paragraph Spacing ala Microsoft Word (1.0–3.0, Tepat/Minimal pt, Add/Remove Space Before/After Paragraph)
        $this->actingAs($userKom)
            ->get(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'komisariat']))
            ->assertOk()
            ->assertSee('Character Spacing')
            ->assertSee('Expanded')
            ->assertSee('Condensed')
            ->assertSee('Line &amp; Paragraph Spacing', false)
            ->assertSee('Tepat (pt)')
            ->assertSee('Minimal (pt)')
            ->assertSee('Add Space Before Paragraph')
            ->assertSee('Add Space After Paragraph')
            ->assertSee('Penanda Tangan &amp; Pihak Berwenang', false);

        // 2. Simpan Kop Surat dengan Character Spacing + Line Spacing (exact / at_least / multiple 1.5) + Paragraph Spacing (Before/After pt)
        $barisInstansi = [
            [
                'teks' => 'PENGURUS KOMISARIAT HUMTEK UPB',
                'font' => 'Bookman Old Style',
                'ukuran' => 15,
                'warna' => '#0B3B21',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'scale' => 110,
                'spacing_mode' => 'expanded',
                'spacing_by' => 2.0,
                'position_mode' => 'raised',
                'position_by' => 1.5,
                'line_spacing_mode' => 'exact',
                'line_spacing_pt' => 18.5,
                'space_before_pt' => 2.0,
                'space_after_pt' => 4.0,
            ],
            [
                'teks' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
                'font' => 'Bookman Old Style',
                'ukuran' => 13,
                'warna' => '#141A17',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'scale' => 95,
                'spacing_mode' => 'condensed',
                'spacing_by' => 0.5,
                'position_mode' => 'lowered',
                'position_by' => 1.0,
                'line_spacing_mode' => 'at_least',
                'line_spacing_pt' => 16.0,
                'space_before_pt' => 1.0,
                'space_after_pt' => 2.5,
            ],
            [
                'teks' => 'CABANG (P) KABUPATEN BEKASI',
                'font' => 'Tahoma',
                'ukuran' => 11,
                'warna' => '#141A17',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'scale' => 100,
                'spacing_mode' => 'normal',
                'spacing_by' => 0,
                'position_mode' => 'normal',
                'position_by' => 0,
                'line_spacing_mode' => 'multiple',
                'line_spacing_mult' => 1.5,
                'line_spacing_pt' => 0,
                'space_before_pt' => 6.0,
                'space_after_pt' => 6.0,
            ],
        ];

        $this->actingAs($userKom)
            ->post(route('workspace.kop-surat'), [
                'bidang' => 'komisariat',
                'baris_instansi_json' => json_encode($barisInstansi, JSON_THROW_ON_ERROR),
                'alamat' => 'Jl. Inspeksi Kalimalang No. 9, Cikarang',
                'kontak' => 'Email: humtek@hmikabupatenbekasi.org',
                'kota' => 'Kabupaten Bekasi',
            ])
            ->assertRedirect();

        $ws = app(WorkspaceService::class);
        $hf = $ws->kopSuratBidang('komisariat', $kom->id);
        $this->assertSame('expanded', $hf['baris_instansi'][0]['spacing_mode']);
        $this->assertSame(2.0, $hf['baris_instansi'][0]['spacing_by']);
        $this->assertSame(110, $hf['baris_instansi'][0]['scale']);
        $this->assertSame('raised', $hf['baris_instansi'][0]['position_mode']);
        $this->assertSame(1.5, $hf['baris_instansi'][0]['position_by']);
        $this->assertSame('exact', $hf['baris_instansi'][0]['line_spacing_mode']);
        $this->assertSame(18.5, $hf['baris_instansi'][0]['line_spacing_pt']);
        $this->assertSame(2.0, $hf['baris_instansi'][0]['space_before_pt']);
        $this->assertSame(4.0, $hf['baris_instansi'][0]['space_after_pt']);
        $this->assertSame('condensed', $hf['baris_instansi'][1]['spacing_mode']);
        $this->assertSame(0.5, $hf['baris_instansi'][1]['spacing_by']);
        $this->assertSame('at_least', $hf['baris_instansi'][1]['line_spacing_mode']);
        $this->assertSame(16.0, $hf['baris_instansi'][1]['line_spacing_pt']);
        $this->assertSame('normal', $hf['baris_instansi'][2]['spacing_mode']);
        $this->assertSame('multiple', $hf['baris_instansi'][2]['line_spacing_mode']);
        $this->assertSame(1.5, $hf['baris_instansi'][2]['line_spacing_mult']);
        $this->assertSame(6.0, $hf['baris_instansi'][2]['space_before_pt']);
        $this->assertSame(6.0, $hf['baris_instansi'][2]['space_after_pt']);

        // 3. Verifikasi hasil render HTML PDF memuat letter-spacing, transform scaleX, top, margin pt, & line-height (pt & multiple)
        $hfPdf = $ws->headerFooter('komisariat', $kom->id);
        $pdfHtml = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'judul' => 'Undangan Uji Spasi',
            'konten' => [
                'body_html' => '<p>Isi surat uji.</p>',
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ],
            'hf' => $hfPdf,
        ])->render();

        $this->assertStringContainsString('letter-spacing: 2pt;', $pdfHtml);
        $this->assertStringContainsString('letter-spacing: -0.5pt;', $pdfHtml);
        $this->assertStringContainsString('line-height: 18.5pt;', $pdfHtml);
        $this->assertStringContainsString('line-height: 16pt;', $pdfHtml);
        $this->assertStringContainsString('line-height: 1.5;', $pdfHtml);
        $this->assertStringContainsString('margin: 2pt 0 4pt 0;', $pdfHtml);
        $this->assertStringContainsString('margin: 1pt 0 2.5pt 0;', $pdfHtml);
        $this->assertStringContainsString('margin: 6pt 0 6pt 0;', $pdfHtml);
        $this->assertStringContainsString('scaleX(1.1)', $pdfHtml);
        $this->assertStringContainsString('top: -1.5pt;', $pdfHtml);
        $this->assertStringContainsString('top: 1pt;', $pdfHtml);

        // 4. Verifikasi ekspor Word (.docx) menyertakan OpenXML character spacing, scale, position, before/after, & exact/atLeast/multiple(auto) line spacing
        $rt = app(WorkspaceRuangTulisService::class);
        $docxBytes = $rt->bangunDocxBytes(WorkspaceDokumen::JENIS_UNDANGAN, [
            'body_html' => '<p>Isi surat uji Word.</p>',
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ], $hfPdf);

        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_kop_');
        file_put_contents($tmpDocx, $docxBytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpDocx) === true);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpDocx);

        $this->assertStringContainsString('<w:spacing w:val="40"/>', $docXml);      // Expanded 2pt = 40 twips
        $this->assertStringContainsString('<w:spacing w:val="-10"/>', $docXml);     // Condensed 0.5pt = -10 twips
        $this->assertStringContainsString('<w:w w:val="110"/>', $docXml);           // Scale 110%
        $this->assertStringContainsString('<w:position w:val="3"/>', $docXml);      // Raised 1.5pt = 3 half-pt
        $this->assertStringContainsString('w:before="40" w:after="80" w:line="370" w:lineRule="exact"', $docXml);
        $this->assertStringContainsString('w:before="20" w:after="50" w:line="320" w:lineRule="atLeast"', $docXml);
        $this->assertStringContainsString('w:before="120" w:after="120" w:line="360" w:lineRule="auto"', $docXml);
    }

    public function test_pihak_berwenang_unit_komisariat_dan_override_workspace_sinkron_penuh(): void
    {
        $kom = Komisariat::create(['nomor' => 79, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'UPB']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);

        // 1. Komisariat dapat melihat & menyimpan Pihak Berwenang (termasuk Line & Paragraph Spacing) pada Admin Surat → Penanda Tangan & Pihak Berwenang
        $this->actingAs($userKom)
            ->get(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']))
            ->assertOk()
            ->assertSee('Pihak berwenang')
            ->assertSee('Line &amp; Paragraph Spacing', false)
            ->assertSee('Add Space Before Paragraph')
            ->assertSee('Add Space After Paragraph')
            ->assertSee('novalidate', false)
            ->assertSee(':disabled="!(pb.line_spacing_mode === \'exact\' || pb.line_spacing_mode === \'at_least\')"', false)
            ->assertSee('PENGURUS KOMISARIAT HUMTEK UPB');

        $barisKustom = [
            [
                'teks' => 'PANITIA PELAKSANA LATIHAN KADER I',
                'ukuran' => 11.5,
                'warna' => '#0B3B21',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'line_spacing_mode' => 'multiple',
                'line_spacing_mult' => 1.5,
                'space_before_pt' => 4.0,
                'space_after_pt' => 6.0,
            ],
            [
                'teks' => 'HMI KOMISARIAT HUMTEK UPB CABANG (P) KAB. BEKASI',
                'ukuran' => 10.5,
                'warna' => '#000000',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'line_spacing_mode' => 'exact',
                'line_spacing_pt' => 18.0,
                'space_before_pt' => 0.0,
                'space_after_pt' => 3.0,
            ],
        ];
        $this->actingAs($userKom)
            ->post(route('workspace.pihak-berwenang.simpan'), [
                'unit' => 'komisariat',
                'pihak_berwenang_baris_json' => json_encode($barisKustom, JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']));

        // 2. Editor Workspace (surat mandiri milik komisariat) otomatis menarik Pihak Berwenang + Line & Paragraph Spacing unit
        $resBuat = $this->actingAs($userKom)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
            'unit' => 'komisariat',
        ]);
        $resBuat->assertRedirect();
        $docMandiri = WorkspaceDokumen::where('created_by', $userKom->id)->latest('id')->firstOrFail();

        $resEditor = $this->actingAs($userKom)
            ->get(route('workspace.editor', [
                'jenis' => WorkspaceDokumen::JENIS_UNDANGAN,
                'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
                'id' => $docMandiri->sumber_id,
            ]));
        $resEditor->assertOk()
            ->assertSee('PANITIA PELAKSANA LATIHAN KADER I')
            ->assertSee('HMI KOMISARIAT HUMTEK UPB CABANG (P) KAB. BEKASI')
            ->assertSee('"lineSpacingMode":"multiple"', false)
            ->assertSee('"lineSpacingMult":1.5', false)
            ->assertSee('"spaceBeforePt":4', false)
            ->assertSee('"spaceAfterPt":6', false)
            ->assertSee('"authorityCustom":false', false)
            ->assertSee('id="mPihakBerwenang"', false);

        // 3. Footer Ruang Tulis (PDF) & Word (.docx) otomatis memuat Line & Paragraph Spacing Pihak Berwenang unit
        $ws = app(WorkspaceService::class);
        $footerHtml = $ws->buatFooterRuangTulisHtml(['jenis' => WorkspaceDokumen::JENIS_UNDANGAN], WorkspaceDokumen::UNIT_KOMISARIAT, $kom->id);
        $this->assertStringContainsString('PANITIA PELAKSANA LATIHAN KADER I', $footerHtml);
        $this->assertStringContainsString('font-size:11.5pt', $footerHtml);
        $this->assertStringContainsString('color:#0B3B21', $footerHtml);
        $this->assertStringContainsString('line-height:1.5', $footerHtml);
        $this->assertStringContainsString('margin-top:4pt', $footerHtml);
        $this->assertStringContainsString('margin-bottom:6pt', $footerHtml);
        $this->assertStringContainsString('line-height:18pt', $footerHtml);

        $rt = app(WorkspaceRuangTulisService::class);
        $docxBytes = $rt->bangunDocxBytes(WorkspaceDokumen::JENIS_UNDANGAN, [
            'body_html' => $footerHtml,
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ], $ws->headerFooter('komisariat', $kom->id));
        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_pb_');
        file_put_contents($tmpDocx, $docxBytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpDocx) === true);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpDocx);
        $this->assertStringContainsString('w:before="80" w:after="120" w:line="360" w:lineRule="auto"', $docXml);
        $this->assertStringContainsString('w:before="0" w:after="60" w:line="360" w:lineRule="exact"', $docXml);

        // 4. Reset Pihak Berwenang mengembalikan ke bawaan otomatis komisariat
        $this->actingAs($userKom)
            ->post(route('workspace.pihak-berwenang.reset'), ['unit' => 'komisariat'])
            ->assertRedirect(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']));

        $footerSetelahReset = $ws->buatFooterRuangTulisHtml(['jenis' => WorkspaceDokumen::JENIS_UNDANGAN], WorkspaceDokumen::UNIT_KOMISARIAT, $kom->id);
        $this->assertStringContainsString('PENGURUS KOMISARIAT HUMTEK UPB', $footerSetelahReset);
        $this->assertStringNotContainsString('PANITIA PELAKSANA LATIHAN KADER I', $footerSetelahReset);
    }

    public function test_pdf_dan_word_konsisten_menjaga_koordinat_blok_kanan_tanggal_dan_pihak_berwenang(): void
    {
        $ws = app(WorkspaceService::class);
        $rt = app(WorkspaceRuangTulisService::class);

        $bodyHtml = <<<'HTML'
<table class="l-meta l-meta-salam" style="margin-bottom:5.75em">
<colgroup><col style="width:1.8cm"><col style="width:0.4cm"><col style="width:8.7cm"><col></colgroup>
<tr><td class="l-mk" style="width:1.8cm">Nomor</td><td class="l-mc" style="width:0.4cm">:</td><td class="l-mv" style="width:8.7cm"><div style="padding-right:8pt">001/A/SEK/VII/1448</div></td><td class="l-mto"></td></tr>
<tr><td class="l-mk" style="width:1.8cm">Perihal</td><td class="l-mc" style="width:0.4cm">:</td><td class="l-mv" style="width:8.7cm"><div style="padding-right:8pt"><b>PEMINJAMAN TEMPAT</b></div></td><td class="l-mto"><p>Kepada Yth.<br><b>Ketua Umum HMI</b></p></td></tr>
</table>
<div class="l-salam l-salam-buka" style="margin-left:1.8cm"><p>Assalamu'alaikum Wr. Wb.</p></div>
<div class="l-body l-body-salam l-body-rata" style="margin-left:1.8cm"><p class="f-p">Teriring salam dan doa.</p></div>
<table class="l-close l-close-salam" style="width:100%">
<colgroup><col style="width:10.9cm"><col style="width:6.69cm"></colgroup>
<tr><td class="l-cl" style="width:10.9cm"></td><td class="l-cr" style="width:6.69cm"><table class="l-penetapan l-sdate-t" style="width:100%"><tr><td class="l-pk" style="width:1%;white-space:nowrap">Bogor,</td><td class="l-pd l-pu" style="border-bottom:1px solid #000;padding-bottom:1.5pt;white-space:nowrap">22 Rajab</td><td class="l-py l-pu" style="border-bottom:1px solid #000;padding-bottom:1.5pt;white-space:nowrap;text-align:right">1448 H</td></tr><tr><td class="l-pk"></td><td class="l-pd" style="white-space:nowrap">31 Desember</td><td class="l-py" style="text-align:right;white-space:nowrap">2026 M</td></tr></table></td></tr>
<tr><td class="l-cl" style="width:10.9cm"></td><td class="l-cr" style="width:6.69cm"><div class="l-auth-wrap"><p class="l-auth">PANITIA PELAKSANA</p><p class="l-auth">KOMISARIAT HUMTEK UPB</p></div></td></tr>
<tr><td class="l-cl" style="width:10.9cm"><div style="padding-left:2.4cm"><div class="l-sign-gap" style="height:2.8cm"></div></div></td><td class="l-cr" style="width:6.69cm"><div class="l-sign-gap" style="height:2.8cm"></div></td></tr>
<tr><td class="l-cl" style="width:10.9cm"><div style="padding-left:2.4cm"><b style="font-weight:bold"><u style="text-decoration:underline">KETUA HUMTEK UPB</u></b></div></td><td class="l-cr" style="width:6.69cm"><b style="font-weight:bold"><u style="text-decoration:underline">SEKRETARIS HUMTEK UPB</u></b></td></tr>
</table>
HTML;

        $san = $ws->sanitasiHtml($bodyHtml);
        $viewHtml = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'hf' => ['tampilkan_kop' => false, 'bismillah_show' => false],
            'konten' => [
                'body_html' => $san,
                'lampiran_html' => '',
                'layout' => [
                    'paper_size' => 'legal',
                    'font_family' => 'tahoma',
                    'font_size' => 11,
                    'line_height' => 1.15,
                    'margin_top' => 18,
                    'margin_right' => 20,
                    'margin_bottom' => 18,
                    'margin_left' => 20,
                ],
            ],
            'pakaiKop' => false,
            'jenisDef' => [],
        ])->render();

        // 1. Verifikasi geometri aktual hasil render DomPDF (relatif terhadap margin kiri 2,00 cm)
        $ptToCm = static fn (float $pt): float => round($pt / 28.3465, 2);
        $posMto = null;
        $posCrList = [];
        $widthCrList = [];
        $dompdf = new \Dompdf\Dompdf(['fontHeightRatio' => 0.95]);
        $dompdf->setCallbacks([
            'cek_posisi' => [
                'event' => 'end_frame',
                'f' => static function ($frame) use ($ptToCm, &$posMto, &$posCrList, &$widthCrList): void {
                    $node = $frame->get_node();
                    if (! $node instanceof \DOMElement) {
                        return;
                    }
                    $cls = ' '.$node->getAttribute('class').' ';
                    $box = $frame->get_border_box();
                    $relX = round($ptToCm((float) $box['x']) - 2.0, 2);
                    $w = $ptToCm((float) $box['w']);
                    if ($node->tagName === 'td' && str_contains($cls, ' l-mto ')) {
                        $posMto = $relX;
                    }
                    if ($node->tagName === 'td' && str_contains($cls, ' l-cr ')) {
                        $posCrList[] = $relX;
                        $widthCrList[] = $w;
                    }
                },
            ],
        ]);
        $dompdf->setPaper([0, 0, 612.0, 1008.0], 'portrait');
        $dompdf->loadHtml($viewHtml);
        $dompdf->render();

        $this->assertNotNull($posMto, 'Sel Kepada Yth. (l-mto) harus ter-render.');
        $this->assertEqualsWithDelta(10.90, $posMto, 0.05, 'Kepada Yth. harus tepat di 10.90 cm sesuai Blok kanan.');
        $this->assertNotEmpty($posCrList);
        foreach ($posCrList as $idx => $relX) {
            $this->assertEqualsWithDelta(10.90, $relX, 0.05, "Baris penutup #{$idx} (tanggal/wewenang/TTD kanan) harus sejajar di 10.90 cm.");
            $this->assertEqualsWithDelta(6.69, $widthCrList[$idx], 0.05, "Lebar kolom kanan penutup #{$idx} harus 6.69 cm.");
        }

        // 2. Verifikasi Word (.docx) menjaga lebar kolom 10.9 cm (~6180 twips), indentasi TTD kiri, dan tebal+garis bawah penanda tangan kiri
        $docxBytes = $rt->bangunDocxBytes(WorkspaceDokumen::JENIS_PERMOHONAN, [
            'body_html' => $san,
            'layout' => ['paper_size' => 'legal', 'font_family' => 'tahoma', 'font_size' => 11, 'margin_left' => 20, 'margin_right' => 20],
        ], $ws->headerFooter(WorkspaceDokumen::UNIT_KOMISARIAT));

        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_align_');
        file_put_contents($tmpDocx, $docxBytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpDocx) === true);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpDocx);

        $this->assertStringContainsString('<w:gridCol w:w="6180"/>', $docXml);
        $this->assertStringContainsString('w:left="1361"', $docXml);
        $this->assertStringContainsString('KETUA HUMTEK UPB', $docXml);
        $this->assertStringContainsString('<w:u w:val="single"/>', $docXml);
    }

    public function test_nama_file_ekspor_workspace_otomatis_dari_nomor_surat_dan_perihal_atau_perihal_saja_bila_tanpa_nomor(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        $payloadDenganNomor = [
            'nomor' => '001/A/SEK/VII/1448',
            'perihal' => 'PEMINJAMAN TEMPAT',
            'body_html' => '<p class="f-p">Isi surat permohonan.</p>',
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ];

        $resPdf = $this->actingAs($sa)->post(route('workspace.editor.pdf', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadDenganNomor, JSON_THROW_ON_ERROR),
        ]);
        $resPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
        $dispPdf = (string) $resPdf->headers->get('Content-Disposition');
        $this->assertStringContainsString('filename="001-A-SEK-VII-1448 - PEMINJAMAN TEMPAT.pdf"', $dispPdf);
        $this->assertStringNotContainsString('Workspace_PERMOHONAN_', $dispPdf);

        $resDocx = $this->actingAs($sa)->post(route('workspace.editor.docx', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadDenganNomor, JSON_THROW_ON_ERROR),
        ]);
        $resDocx->assertOk();
        $this->assertStringContainsString('filename="001-A-SEK-VII-1448 - PEMINJAMAN TEMPAT.docx"', (string) $resDocx->headers->get('Content-Disposition'));

        $resCsv = $this->actingAs($sa)->post(route('workspace.editor.csv', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadDenganNomor, JSON_THROW_ON_ERROR),
        ]);
        $resCsv->assertOk();
        $this->assertStringContainsString('filename="001-A-SEK-VII-1448 - PEMINJAMAN TEMPAT.csv"', (string) $resCsv->headers->get('Content-Disposition'));

        $resTxt = $this->actingAs($sa)->post(route('workspace.editor.txt', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadDenganNomor, JSON_THROW_ON_ERROR),
        ]);
        $resTxt->assertOk();
        $this->assertStringContainsString('filename="001-A-SEK-VII-1448 - PEMINJAMAN TEMPAT.txt"', (string) $resTxt->headers->get('Content-Disposition'));

        // Tanpa nomor surat -> hanya perihal saja (termasuk untuk SK Kelulusan tanpa nomor)
        $payloadTanpaNomor = [
            'nomor' => '',
            'perihal' => 'PEMINJAMAN TEMPAT',
            'body_html' => '<p class="f-p">Isi surat tanpa nomor.</p>',
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
        ];
        $resPdfTanpaNomor = $this->actingAs($sa)->post(route('workspace.editor.pdf', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadTanpaNomor, JSON_THROW_ON_ERROR),
        ]);
        $resPdfTanpaNomor->assertOk();
        $this->assertSame('attachment; filename="PEMINJAMAN TEMPAT.pdf"', (string) $resPdfTanpaNomor->headers->get('Content-Disposition'));

        $payloadSkKelulusanTanpaNomor = [
            'nomor' => '(nomor belum diambil)',
            'perihal' => '',
            'tentang' => 'PENETAPAN KELULUSAN PESERTA LK I HUMTEK UPB',
            'body_html' => '<p class="f-p">Isi SK Kelulusan.</p>',
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'bpl'],
        ];
        $resSkTanpaNomor = $this->actingAs($sa)->post(route('workspace.editor.pdf', ['jenis' => WorkspaceDokumen::JENIS_SK_KELULUSAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_TEMPLATE,
            'sumber_id' => 0,
            'konten_json' => json_encode($payloadSkKelulusanTanpaNomor, JSON_THROW_ON_ERROR),
        ]);
        $resSkTanpaNomor->assertOk();
        $this->assertSame('attachment; filename="PENETAPAN KELULUSAN PESERTA LK I HUMTEK UPB.pdf"', (string) $resSkTanpaNomor->headers->get('Content-Disposition'));
    }

    public function test_perihal_default_bergaris_bawah_dan_handle_hijau_mendukung_kelipatan_setengah(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $ws = app(WorkspaceService::class);

        // 1. Editor baru otomatis menyalakan perihalUnderline = true & checkbox #mPerihalUnderline
        $resBuat = $this->actingAs($sa)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'unit' => 'bpl',
        ]);
        $resBuat->assertRedirect();
        $doc = WorkspaceDokumen::where('created_by', $sa->id)->latest('id')->firstOrFail();

        $resEditor = $this->actingAs($sa)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
        ]));
        $resEditor->assertOk()
            ->assertSee('"perihalUnderline":true', false)
            ->assertSee('id="mPerihalUnderline"', false);

        // 2. Fallback server HTML membungkus Perihal dengan <u> secara default, dan dapat dimatikan
        $htmlDefault = (string) ($ws->bangunHtmlDariStruktur(WorkspaceDokumen::JENIS_PERMOHONAN, [
            'nomor' => '001/A/SEK/VII/1448',
            'perihal' => 'PEMINJAMAN TEMPAT',
            'body_text' => 'Isi surat permohonan.',
        ])['body_html'] ?? '');
        $this->assertStringContainsString('<u style="text-decoration: underline;">PEMINJAMAN TEMPAT</u>', $htmlDefault);

        $htmlTanpaGaris = (string) ($ws->bangunHtmlDariStruktur(WorkspaceDokumen::JENIS_PERMOHONAN, [
            'nomor' => '001/A/SEK/VII/1448',
            'perihal' => 'PEMINJAMAN TEMPAT',
            'perihal_underline' => false,
            'body_text' => 'Isi surat permohonan.',
        ])['body_html'] ?? '');
        $this->assertStringNotContainsString('<u style="text-decoration: underline;">PEMINJAMAN TEMPAT</u>', $htmlTanpaGaris);
        $this->assertStringContainsString('PEMINJAMAN TEMPAT', $htmlTanpaGaris);

        // 3. Simpan nilai handle hijau kelipatan 0,5 (2.5 baris, 0.5 pt, 6.5 pt, 3.5 pt) tidak terpotong jadi integer
        $payloadSimpan = [
            'nomor' => '001/A/SEK/VII/1448',
            'perihal' => 'PEMINJAMAN TEMPAT',
            'perihal_underline' => true,
            'salam_gap' => 2.5,
            'rt_style' => [
                'isi' => ['before' => 0.5, 'after' => 6.5],
            ],
            'rt_spacing' => [
                'judulBism' => 3.5,
            ],
            'body_text' => 'Isi surat permohonan.',
            'body_html' => '<p class="f-p">Isi surat permohonan.</p>',
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'bpl'],
        ];
        $this->actingAs($sa)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $doc->sumber_id,
            'konten_json' => json_encode($payloadSimpan, JSON_THROW_ON_ERROR),
        ])->assertOk();

        $doc->refresh();
        $kontenTersimpan = is_array($doc->konten) ? $doc->konten : [];
        $this->assertSame(2.5, (float) ($kontenTersimpan['salam_gap'] ?? 0));
        $this->assertSame(0.5, (float) ($kontenTersimpan['rt_style']['isi']['before'] ?? -1));
        $this->assertSame(6.5, (float) ($kontenTersimpan['rt_style']['isi']['after'] ?? -1));
        $this->assertSame(3.5, (float) ($kontenTersimpan['rt_spacing']['judulBism'] ?? -1));

        // 4. Reload editor memuat kembali angka 0,5 persis dan PDF merender 0.5pt / 6.5pt
        $this->actingAs($sa)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
        ]))->assertOk()
            ->assertSee('"salamGap":2.5', false)
            ->assertSee('"before":0.5', false)
            ->assertSee('"after":6.5', false);

        $pdfView = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'hf' => ['tampilkan_kop' => false, 'bismillah_show' => false],
            'konten' => $kontenTersimpan,
            'pakaiKop' => false,
            'jenisDef' => [],
        ])->render();
        $this->assertStringContainsString('margin: 0.5pt 0 6.5pt;', $pdfView);

        // 5. Simpan Jenis Surat di Admin Surat juga mempertahankan kelipatan 0,5
        $jenisAwal = app(WorkspaceRuangTulisService::class)->daftarJenisSurat()[0];
        $this->actingAs($sa)->post(route('workspace.jenis.simpan'), [
            'id' => $jenisAwal['id'],
            'nama' => $jenisAwal['nama'],
            'kode' => $jenisAwal['kode'] ?: 'SEK',
            'bentuk' => 'surat_bersalam',
            'instansi_bawaan' => 'internal',
            'pedoman_id' => $jenisAwal['pedoman_id'] ?? 'umum',
            'jumlah_ttd' => 2,
            'letak_jabatan' => 'bawah',
            'baris_kosong_kepada' => 2.5,
            'spasi_sebelum_pt' => 0.5,
            'spasi_sesudah_pt' => 6.5,
            'jarak_judul' => 3.5,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $jenisTersimpan = collect(app(WorkspaceRuangTulisService::class)->daftarJenisSurat())
            ->firstWhere('id', $jenisAwal['id']);
        $this->assertNotNull($jenisTersimpan);
        $this->assertSame(2.5, (float) $jenisTersimpan['baris_kosong_kepada']);
        $this->assertSame(0.5, (float) $jenisTersimpan['spasi_sebelum_pt']);
        $this->assertSame(6.5, (float) $jenisTersimpan['spasi_sesudah_pt']);
        $this->assertSame(3.5, (float) ($jenisTersimpan['jarak_naskah']['judul'] ?? 0));
    }

    public function test_kop_surat_tetap_presisi_tengah_meski_hanya_logo_kiri_di_pdf_dan_word(): void
    {
        $png1x1 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $hf = [
            'tampilkan_kop' => true,
            'bismillah_show' => false,
            'baris_terpadu' => true,
            'baris_instansi' => [
                [
                    'teks' => 'HIMPUNAN MAHASISWA ISLAM',
                    'font' => 'Bookman Old Style',
                    'ukuran' => 16.0,
                    'warna' => '#0B3B21',
                    'bold' => true,
                    'spacing_mode' => 'expanded',
                    'spacing_by' => 2.0,
                ],
                [
                    'teks' => 'KOMISARIAT HUMTEK UPB',
                    'font' => 'Bookman Old Style',
                    'ukuran' => 12.0,
                    'warna' => '#141A17',
                    'bold' => true,
                ],
                [
                    'teks' => 'Jl. Raya Rawa Sentul, Cikarang Timur',
                    'font' => 'Tahoma',
                    'ukuran' => 8.5,
                    'warna' => '#333333',
                    'bold' => false,
                ],
            ],
            'logo_base64' => $png1x1,
            'logo_left_meta' => ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0],
            'logo_kanan_base64' => null,
            'logo_right_meta' => ['wrap' => 'inline', 'w' => 1.6, 'h' => 0, 'x' => 0, 'y' => 0],
            'garis_gaya' => 'tebal_tipis',
            'garis_atas_px' => 3,
            'garis_bawah_px' => 1,
            'garis_jarak_px' => 2,
            'garis_warna' => '#000000',
            'garis_kiri_px' => 0,
            'garis_lebar_pct' => 100,
        ];

        $viewHtml = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'hf' => $hf,
            'konten' => [
                'body_html' => '<p class="f-p">Isi surat uji kop tengah.</p>',
                'lampiran_html' => '',
                'layout' => [
                    'paper_size' => 'legal',
                    'font_family' => 'tahoma',
                    'font_size' => 11,
                    'line_height' => 1.15,
                    'margin_top' => 18,
                    'margin_right' => 20,
                    'margin_bottom' => 18,
                    'margin_left' => 20,
                ],
            ],
            'pakaiKop' => true,
            'jenisDef' => [],
        ])->render();

        // Kompensasi optik letter-spacing Expanded agar tetap center
        $this->assertStringContainsString('letter-spacing: 2pt; padding-left: 2pt;', $viewHtml);

        // Verifikasi geometri DomPDF: titik tengah blok .kop-rich harus tepat di tengah kertas Legal (21.59 / 2 = 10.795 cm)
        // DAN lebarnya tetap penuh (~14 cm, TIDAK menyempit menjadi 1/3 / ~5.8 cm!)
        $ptToCm = static fn (float $pt): float => round($pt / 28.3465, 3);
        $kopRichCenterCm = null;
        $kopRichWidthCm = null;
        $kopRichHeightCm = null;
        $dompdf = new \Dompdf\Dompdf(['fontHeightRatio' => 0.95]);
        $dompdf->setCallbacks([
            'cek_kop_center' => [
                'event' => 'end_frame',
                'f' => static function ($frame) use ($ptToCm, &$kopRichCenterCm, &$kopRichWidthCm, &$kopRichHeightCm): void {
                    $node = $frame->get_node();
                    if (! $node instanceof \DOMElement) {
                        return;
                    }
                    if ($node->tagName === 'div' && str_contains(' '.$node->getAttribute('class').' ', ' kop-rich ')) {
                        $box = $frame->get_border_box();
                        $kopRichCenterCm = round($ptToCm((float) $box['x'] + ((float) $box['w'] / 2)), 2);
                        $kopRichWidthCm = round($ptToCm((float) $box['w']), 2);
                        $kopRichHeightCm = round($ptToCm((float) $box['h']), 2);
                    }
                },
            ],
        ]);
        $dompdf->setPaper([0, 0, 612.0, 1008.0], 'portrait');
        $dompdf->loadHtml($viewHtml);
        $dompdf->render();

        $this->assertNotNull($kopRichCenterCm, 'Blok teks kop (.kop-rich) harus ter-render.');
        $this->assertEqualsWithDelta(10.80, $kopRichCenterCm, 0.05, 'Blok nama instansi di Kop Surat harus tepat di sumbu tengah kertas meski hanya memakai logo kiri.');
        $this->assertGreaterThanOrEqual(13.5, (float) $kopRichWidthCm, 'Kolom tengah Kop Surat di DomPDF harus tetap lebar penuh (~14 cm), tidak menyempit menjadi 1/3.');
        $this->assertLessThanOrEqual(3.8, (float) $kopRichHeightCm, 'Kop Surat 3 baris tidak boleh melipat berlebihan di DomPDF.');
        $this->assertSame(1, $dompdf->getCanvas()->get_page_count(), 'Surat dengan kop penuh harus tetap 1 halaman.');

        // Verifikasi Word (.docx): memiliki 3 gridCol simetris (kiri == kanan)
        $docxBytes = app(WorkspaceRuangTulisService::class)->bangunDocxBytes(WorkspaceDokumen::JENIS_PERMOHONAN, [
            'body_html' => '<p class="f-p">Isi surat uji kop tengah.</p>',
            'layout' => ['paper_size' => 'legal', 'font_family' => 'tahoma', 'font_size' => 11, 'margin_left' => 20, 'margin_right' => 20],
        ], $hf);
        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_kop_center_');
        file_put_contents($tmpDocx, $docxBytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpDocx) === true);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpDocx);

        $this->assertMatchesRegularExpression('/<w:tblGrid><w:gridCol w:w="(\d+)"\/><w:gridCol w:w="\d+"\/><w:gridCol w:w="\1"\/><\/w:tblGrid>/', $docXml);
    }

    public function test_alamat_dan_kontak_disatukan_ke_baris_kop_surat_dengan_fitur_lengkap_tanpa_duplikasi(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $ws = app(WorkspaceService::class);
        $rt = app(WorkspaceRuangTulisService::class);

        // 1. Halaman Admin Surat tab Kop Surat sudah menyatukan alamat & kontak ke baris terpadu
        $this->actingAs($sa)->get(route('workspace.admin', ['tab' => 'kop_surat', 'unit' => 'pa']))
            ->assertOk()
            ->assertSee('Nama instansi, alamat, &amp; kontak (satu baris satu tingkat)', false)
            ->assertSee('+ Tambah alamat / kontak')
            ->assertSee('name="baris_terpadu" value="1"', false)
            ->assertDontSee('id="kop-alamat"', false)
            ->assertDontSee('id="kop-kontak"', false);

        // 2. Migrasi otomatis data lama (tanpa baris_terpadu) memindahkan alamat & kontak ke baris_instansi
        \App\Models\Pengaturan::updateOrCreate(
            ['kunci' => WorkspaceService::KUNCI_KOP_PA],
            [
                'nilai' => [
                    'baris1' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
                    'baris2' => 'CABANG (P) KABUPATEN BEKASI',
                    'baris3' => 'BIDANG PEMBINAAN ANGGOTA',
                    'baris_instansi' => [
                        ['teks' => 'HIMPUNAN MAHASISWA ISLAM (HMI)', 'font' => 'Bookman Old Style', 'ukuran' => 14, 'warna' => '#0B3B21', 'bold' => true],
                    ],
                    'alamat' => 'Jl. Sekretariat Lama No. 10',
                    'kontak' => 'Email: pa.lama@hmi-bekasi.or.id',
                ],
                'updated_by' => $sa->id,
            ]
        );
        $kopMigrasi = $ws->kopSuratBidang('pa');
        $this->assertTrue((bool) ($kopMigrasi['baris_terpadu'] ?? false));
        $teksMigrasi = array_column($kopMigrasi['baris_instansi'], 'teks');
        $this->assertContains('Jl. Sekretariat Lama No. 10', $teksMigrasi);
        $this->assertContains('Email: pa.lama@hmi-bekasi.or.id', $teksMigrasi);

        // 3. Simpan Kop Surat terpadu (baris_terpadu = 1, tanpa field alamat/kontak terpisah) dengan fitur Character Spacing & Line/Paragraph Spacing
        $barisTerpadu = [
            [
                'teks' => 'HIMPUNAN MAHASISWA ISLAM (HMI)',
                'font' => 'Bookman Old Style',
                'ukuran' => 16.0,
                'warna' => '#0B3B21',
                'bold' => true,
                'italic' => false,
                'underline' => false,
                'spacing_mode' => 'expanded',
                'spacing_by' => 1.5,
            ],
            [
                'teks' => 'Jl. Raya Rawa Sentul, Cikarang Timur',
                'font' => 'Tahoma',
                'ukuran' => 8.5,
                'warna' => '#333333',
                'bold' => false,
                'italic' => true,
                'underline' => false,
                'spacing_mode' => 'expanded',
                'spacing_by' => 0.5,
                'line_spacing_mode' => 'exact',
                'line_spacing_pt' => 11.5,
                'space_before_pt' => 2.0,
                'space_after_pt' => 1.0,
            ],
            [
                'teks' => 'Email: hmifatekupb1947@gmail.com',
                'font' => 'Tahoma',
                'ukuran' => 8.5,
                'warna' => '#0B3B21',
                'bold' => false,
                'italic' => false,
                'underline' => true,
                'space_before_pt' => 0.5,
                'space_after_pt' => 0.0,
            ],
        ];
        $this->actingAs($sa)->post(route('workspace.kop-surat'), [
            'bidang' => 'pa',
            'baris_terpadu' => '1',
            'baris_instansi_json' => json_encode($barisTerpadu, JSON_THROW_ON_ERROR),
            'kota' => 'Kabupaten Bekasi',
        ])->assertRedirect('/workspace/admin?tab=kop_surat&kop=pa&unit=pa');

        $hfPa = $ws->headerFooter('pa');
        $this->assertCount(3, $hfPa['baris_instansi']);
        $this->assertSame(8.5, (float) $hfPa['baris_instansi'][1]['ukuran']);
        $this->assertSame('expanded', $hfPa['baris_instansi'][1]['spacing_mode']);
        $this->assertSame(0.5, (float) $hfPa['baris_instansi'][1]['spacing_by']);
        $this->assertSame(11.5, (float) $hfPa['baris_instansi'][1]['line_spacing_pt']);
        $this->assertSame(2.0, (float) $hfPa['baris_instansi'][1]['space_before_pt']);
        $this->assertTrue((bool) $hfPa['baris_instansi'][2]['underline']);

        // 4. Tidak ada duplikasi baris alamat/kontak pada PDF, Word, dan TXT
        $pdfHtml = view('pdf.workspace-dokumen', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'hf' => $hfPa,
            'konten' => ['body_html' => '<p class="f-p">Uji kop terpadu.</p>', 'layout' => ['paper_size' => 'legal']],
            'pakaiKop' => true,
            'jenisDef' => [],
        ])->render();
        $this->assertSame(1, substr_count($pdfHtml, 'Jl. Raya Rawa Sentul, Cikarang Timur'));
        $this->assertSame(1, substr_count($pdfHtml, 'Email: hmifatekupb1947@gmail.com'));
        $this->assertStringContainsString('font-size: 8.5pt;', $pdfHtml);
        $this->assertStringContainsString('letter-spacing: 0.5pt; padding-left: 0.5pt;', $pdfHtml);
        $this->assertStringContainsString('line-height: 11.5pt;', $pdfHtml);

        $txtOut = $rt->buatTeksPolos(['body_html' => '<p>Uji kop terpadu.</p>'], $hfPa);
        $this->assertSame(1, substr_count($txtOut, 'Jl. Raya Rawa Sentul, Cikarang Timur'));
        $this->assertSame(1, substr_count($txtOut, 'Email: hmifatekupb1947@gmail.com'));
    }

    public function test_overlay_loading_pemblokir_layar_hadir_di_semua_layout_utama_dan_workspace(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        // 1. Halaman publik, login (/masuk), dashboard internal, dan editor workspace semua memuat #pabplLoadingOverlay
        $this->get('/')->assertOk()
            ->assertSee('id="pabplLoadingOverlay"', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('aria-modal="true"', false);

        $this->get('/masuk')->assertOk()
            ->assertSee('id="pabplLoadingOverlay"', false)
            ->assertSee('role="alertdialog"', false);

        $this->actingAs($sa)->get('/workspace/admin')->assertOk()
            ->assertSee('id="pabplLoadingOverlay"', false)
            ->assertSee('aria-modal="true"', false);

        $this->actingAs($sa)->get(route('workspace.editor', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]))->assertOk()
            ->assertSee('id="pabplLoadingOverlay"', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('tarik sudut TTD/Stempel', false);
    }

    public function test_ttd_dan_stempel_otomatis_rata_tengah_di_kotak_dan_simpan_ubah_ukuran_manual(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $ws = app(WorkspaceService::class);

        // 1. Uji kalkulasi posisi tengah otomatis: stempel bulat & TTD tak terpotong yang tintanya di bawah
        $stampUri = null;
        $sigBawahUri = null;
        if (function_exists('imagecreatetruecolor')) {
            // Stempel bulat penuh 100x100 px
            $imSt = imagecreatetruecolor(100, 100);
            imagesavealpha($imSt, true);
            $trans = imagecolorallocatealpha($imSt, 0, 0, 0, 127);
            imagefill($imSt, 0, 0, $trans);
            $hijau = imagecolorallocate($imSt, 11, 59, 33);
            imagefilledellipse($imSt, 50, 50, 92, 92, $hijau);
            ob_start();
            imagepng($imSt);
            $stampUri = 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
            imagedestroy($imSt);

            // TTD 120x120 px yang goresan tintanya hanya di bagian bawah (y=80..112)
            $imSg = imagecreatetruecolor(120, 120);
            imagesavealpha($imSg, true);
            $trans2 = imagecolorallocatealpha($imSg, 0, 0, 0, 127);
            imagefill($imSg, 0, 0, $trans2);
            $hitam = imagecolorallocate($imSg, 15, 15, 15);
            imagefilledrectangle($imSg, 15, 80, 105, 110, $hitam);
            ob_start();
            imagepng($imSg);
            $sigBawahUri = 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
            imagedestroy($imSg);
        }

        $boxW = 7.79;
        $boxH = 2.20;
        $posStamp = $ws->hitungPosisiTengahMark(null, $stampUri, $boxW, $boxH, 'stamp', false);
        $this->assertGreaterThanOrEqual(0.0, $posStamp['y']);
        $this->assertLessThanOrEqual($boxH + 0.05, $posStamp['y'] + $posStamp['h']);
        $this->assertEqualsWithDelta($boxW / 2, $posStamp['x'] + ($posStamp['w'] * $posStamp['inkCenterX']), 0.10);
        $this->assertEqualsWithDelta($boxH / 2, $posStamp['y'] + ($posStamp['h'] * $posStamp['inkCenterY']), 0.10);

        $posSig = $ws->hitungPosisiTengahMark(null, $sigBawahUri, 8.0, $boxH, 'sig', false);
        // Titik tengah tinta (bukan kanvas kosong) wajib jatuh tepat di tengah kotak (4.0 cm, 1.1 cm)
        $this->assertEqualsWithDelta(4.0, $posSig['x'] + ($posSig['w'] * $posSig['inkCenterX']), 0.10);
        $this->assertEqualsWithDelta(1.1, $posSig['y'] + ($posSig['h'] * $posSig['inkCenterY']), 0.10);

        // 2. Surat baru saat pertama kali dibuka langsung mengisi markAutoDefaults & custom=false (bukan koordinat lama 0.3/0/-1.5)
        $resBuat = $this->actingAs($sa)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'unit' => 'bpl',
        ]);
        $resBuat->assertRedirect();
        $doc = WorkspaceDokumen::where('created_by', $sa->id)->latest('id')->firstOrFail();

        $resEditor = $this->actingAs($sa)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
        ]));
        $resEditor->assertOk()
            ->assertSee('"markAutoDefaults":', false)
            ->assertSee('"custom":false', false);

        // 3. Setelah user menggeser & memperbesar manual (custom=true), posisi & ukuran baru tersimpan persis dan tidak ditimpa ulang
        $payloadCustom = [
            'nomor' => '002/A/SEK/VII/1448',
            'perihal' => 'UJI GESER RESIZE TTD STEMPEL',
            'body_text' => 'Isi surat uji tanda tangan & stempel.',
            'body_html' => '<p class="f-p">Isi surat uji tanda tangan &amp; stempel.</p>',
            'rt_marks' => [
                'sig1' => ['on' => true, 'x' => 1.75, 'y' => -0.15, 'w' => 4.35, 'custom' => true],
                'sig2' => ['on' => true, 'x' => 2.15, 'y' => 0.10, 'w' => 3.90, 'custom' => true],
                'stamp' => ['on' => true, 'x' => 1.40, 'y' => -0.05, 'w' => 3.25, 'custom' => true],
            ],
            'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'bpl'],
        ];
        $this->actingAs($sa)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $doc->sumber_id,
            'konten_json' => json_encode($payloadCustom, JSON_THROW_ON_ERROR),
        ])->assertOk();

        $doc->refresh();
        $savedMarks = $doc->konten['rt_marks'] ?? [];
        $this->assertTrue((bool) ($savedMarks['sig1']['custom'] ?? false));
        $this->assertSame(4.35, (float) ($savedMarks['sig1']['w'] ?? 0));
        $this->assertSame(3.25, (float) ($savedMarks['stamp']['w'] ?? 0));
        $this->assertSame(1.4, (float) ($savedMarks['stamp']['x'] ?? 0));

        // Reload editor tetap menjaga posisi & ukuran manual hasil tarik sudut
        $this->actingAs($sa)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
        ]))->assertOk()
            ->assertSee('"w":4.35', false)
            ->assertSee('"w":3.25', false)
            ->assertSee('"custom":true', false);
    }

    public function test_pdf_viewer_mobile_memakai_legacy_build_dengan_polyfill_dan_fallback_iframe(): void
    {
        $viewerJs = (string) file_get_contents(public_path('js/pdf-modal-viewer.js'));
        $this->assertStringContainsString('Map.prototype.getOrInsertComputed', $viewerJs);
        $this->assertStringContainsString('Promise.withResolvers', $viewerJs);
        $this->assertStringContainsString('tampilkanFallbackNative', $viewerJs);
        $this->assertStringContainsString('legacy65', $viewerJs);

        // Pastikan aset PDF.js lokal adalah legacy build yang berisi polyfill internal getOrInsertComputed
        $pdfLib = (string) file_get_contents(public_path('js/pdfjs/pdf.min.js'));
        $pdfWorker = (string) file_get_contents(public_path('js/pdfjs/pdf.worker.min.js'));
        $this->assertStringContainsString('getOrInsertComputed:function', $pdfLib);
        $this->assertStringContainsString('getOrInsertComputed:function', $pdfWorker);
    }

    public function test_auto_trim_4_sisi_ttd_stempel_dan_pratinjau_posisi_admin_surat_sinkron_ke_workspace(): void
    {
        $kom = Komisariat::create(['nomor' => 86, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'UPB']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);
        $ws = app(WorkspaceService::class);

        // 1. Buat PNG 240x320 dengan 75% ruang transparan kosong (meniru aset live BERKAS#30)
        $im = imagecreatetruecolor(240, 320);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefilledrectangle($im, 0, 0, 240, 320, imagecolorallocatealpha($im, 0, 0, 0, 127));
        imagefilledrectangle($im, 70, 220, 170, 280, imagecolorallocatealpha($im, 15, 25, 20, 0));
        ob_start();
        imagepng($im);
        $rawBytes = (string) ob_get_clean();
        imagedestroy($im);

        $trimmedBytes = $ws->pangkasTransparanSemuaSisi($rawBytes);
        $infoTrim = @getimagesizefromstring($trimmedBytes);
        $this->assertIsArray($infoTrim);
        $this->assertLessThan(130, $infoTrim[0], 'Lebar hasil pangkas harus rapat mengikuti tinta.');
        $this->assertLessThan(90, $infoTrim[1], 'Tinggi hasil pangkas harus rapat mengikuti tinta.');

        // Simpan berkas lalu pastikan endpoint /workspace/aset/{id}?trim=1 mengembalikan PNG hasil pangkas
        $berkasTtd = app(\App\Services\BerkasService::class)->simpanDariKonten($rawBytes, 'ttd-margin-besar.png', 'image/png', 'ttd_pejabat', $userKom);
        $resAset = $this->actingAs($userKom)->get('/workspace/aset/'.$berkasTtd->id.'?trim=1');
        $resAset->assertOk();
        $resInfo = @getimagesizefromstring((string) $resAset->getContent());
        $this->assertIsArray($resInfo);
        $this->assertLessThan(130, $resInfo[0]);
        $this->assertLessThan(90, $resInfo[1]);

        // Hitung posisi tengah mark: harus x >= 0, y >= 0, y + h <= 2.2cm (tidak lagi negatif / menimpa nama!)
        $pos = $ws->hitungPosisiTengahMark($berkasTtd->id, null, 7.79, 2.2, 'sig', false);
        $this->assertGreaterThanOrEqual(0.0, $pos['x']);
        $this->assertGreaterThanOrEqual(0.0, $pos['y']);
        $this->assertLessThanOrEqual(2.25, $pos['y'] + $pos['h']);

        // 2. Tab Penanda Tangan & Pihak Berwenang memuat box pratinjau interaktif posisi TTD & Stempel
        $this->actingAs($userKom)
            ->get(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']))
            ->assertOk()
            ->assertSee('Pratinjau &amp; Atur Posisi TTD / Stempel', false)
            ->assertSee('Simpan Posisi TTD &amp; Stempel', false)
            ->assertSee('Pusatkan di Tengah Kotak')
            ->assertSee(route('workspace.posisi-ttd.simpan'), false);

        // 3. Simpan posisi kustom di Admin Surat dan pastikan Workspace Editor langsung mewarisi koordinat tersebut
        $posisiKustom = [
            'sig1' => ['x' => 2.45, 'y' => 0.18, 'w' => 3.55],
            'sig2' => ['x' => 2.10, 'y' => 0.12, 'w' => 3.40],
            'stamp' => ['x' => 0.85, 'y' => -0.05, 'w' => 2.65],
        ];
        $this->actingAs($userKom)
            ->post(route('workspace.posisi-ttd.simpan'), [
                'unit' => 'komisariat',
                'posisi_ttd_json' => json_encode($posisiKustom, JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']));

        $resBuat = $this->actingAs($userKom)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
            'unit' => 'komisariat',
        ]);
        $resBuat->assertRedirect();
        $doc = WorkspaceDokumen::where('created_by', $userKom->id)->latest('id')->firstOrFail();

        $this->actingAs($userKom)
            ->get(route('workspace.editor', [
                'jenis' => WorkspaceDokumen::JENIS_PERMOHONAN,
                'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
                'id' => $doc->sumber_id,
            ]))
            ->assertOk()
            ->assertSee('"w":3.55', false)
            ->assertSee('"w":2.65', false)
            ->assertSee('"x":2.45', false);

        // 4. Reset posisi TTD & Stempel mengembalikan flag kustom menjadi false
        $this->actingAs($userKom)
            ->post(route('workspace.posisi-ttd.reset'), ['unit' => 'komisariat'])
            ->assertRedirect(route('workspace.admin', ['tab' => 'pejabat', 'unit' => 'komisariat']));
        $rt = app(WorkspaceRuangTulisService::class);
        $this->assertNull($rt->posisiTtdUnitKustom('komisariat', $kom->id));
    }

    public function test_berita_acara_lampiran_edit_bebas_insert_picture_resize_dan_header_halaman_2_terpadu(): void
    {
        $kom = Komisariat::create(['nomor' => 87, 'nama' => 'KOMISARIAT HUMTEK UPB', 'kampus' => 'UPB']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);
        $ws = app(WorkspaceService::class);
        $rt = app(WorkspaceRuangTulisService::class);

        // 1. Berita Acara di Editor Workspace membuka mode lampiranBebas=true & header lampiran gabungan {judul} Nomor: {nomor} {pihak_berwenang} (tanpa Tentang Perihal)
        $resBuat = $this->actingAs($userKom)->post(route('workspace.surat-baru'), [
            'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
            'unit' => 'komisariat',
        ]);
        $resBuat->assertRedirect();
        $doc = WorkspaceDokumen::where('created_by', $userKom->id)->latest('id')->firstOrFail();

        $resEd = $this->actingAs($userKom)->get(route('workspace.editor', [
            'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
            'sumber' => WorkspaceDokumen::SUMBER_MANDIRI,
            'id' => $doc->sumber_id,
        ]));
        $resEd->assertOk()
            ->assertSee('"lampiranBebas":true', false)
            ->assertSee('Lampiran (Edit Bebas)')
            ->assertSee('{judul} Nomor: {nomor} {pihak_berwenang}', false)
            ->assertDontSee('"lampiranJudul":"{judul} Nomor: {nomor} Tentang {tentang}"', false);

        // 2. Fallback server bangunHtmlDariStruktur menghasilkan 1 paragraf gabungan Judul + Nomor + Pihak Berwenang tanpa "Tentang Perihal"
        $built = $ws->bangunHtmlDariStruktur(WorkspaceDokumen::JENIS_BERITA_ACARA, [
            'nomor' => '002/A/SEK/III/1448',
            'judul_dokumen' => 'BERITA ACARA PENGENALAN HMI',
            'body_text' => 'Kegiatan pengenalan HMI telah terlaksana.',
            'lampiran_text' => 'Dokumentasi kegiatan pengenalan HMI.',
            'lampiran_on' => true,
            'layout' => ['kop_tipe' => WorkspaceDokumen::UNIT_KOMISARIAT],
        ], $kom->id);
        $this->assertStringContainsString('BERITA ACARA PENGENALAN HMI Nomor: 002/A/SEK/III/1448', $built['lampiran_html']);
        $this->assertStringContainsString('PENGURUS KOMISARIAT HUMTEK UPB', $built['lampiran_html']);
        $this->assertStringNotContainsString('Tentang', $built['lampiran_html']);

        // 3. Simpan gambar sisipan pada lampiran bebas dengan lebar khusus 11.5 cm dan pastikan PDF + Word (.docx) menjaga lebar presisi 11.5 cm
        $im = imagecreatetruecolor(400, 250);
        imagefilledrectangle($im, 0, 0, 400, 250, imagecolorallocate($im, 0, 117, 58));
        ob_start();
        imagepng($im);
        $pngBytes = (string) ob_get_clean();
        imagedestroy($im);
        $berkasFoto = app(\App\Services\BerkasService::class)->simpanDariKonten($pngBytes, 'dokumentasi-ba.png', 'image/png', 'workspace_gambar', $userKom);

        $lampHtml = '<table class="l-lamp-head" style="font-weight:bold;width:100%"><tr><td class="l-lk">Lampiran</td><td class="l-lc">:</td><td class="l-lv">BERITA ACARA PENGENALAN HMI Nomor: 002/A/SEK/III/1448 PENGURUS KOMISARIAT HUMTEK UPB HMI CABANG (P) KABUPATEN BEKASI</td></tr></table>'
            .'<div class="l-body" data-src="lampiran"><div class="f-figure" data-line="0" data-src="lampiran" data-img-w="11.5" data-img-x="1.5" data-img-y="0.5" style="position:relative;left:1.5cm;top:0.5cm">'
            .'<img class="f-img" src="/workspace/aset/'.$berkasFoto->id.'" alt="Dokumentasi Pengenalan" style="width:11.5cm;max-width:100%;height:auto">'
            .'<p class="f-caption">Dokumentasi Pengenalan</p></div></div>';

        $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => $doc->sumber_id,
            'konten_json' => json_encode([
                'nomor' => '002/A/SEK/III/1448',
                'judul_dokumen' => 'BERITA ACARA PENGENALAN HMI',
                'body_text' => 'Kegiatan terlaksana dengan baik.',
                'body_html' => '<p class="f-p">Kegiatan terlaksana dengan baik.</p>',
                'lampiran_on' => true,
                'lampiran_text' => '[gambar: Dokumentasi Pengenalan | imgDoc1 | lebar: 11.5 | x: 1.5 | y: 0.5]',
                'lampiran_html' => $lampHtml,
                'rt_images' => ['imgDoc1' => ['data' => '/workspace/aset/'.$berkasFoto->id, 'w' => 400, 'h' => 250]],
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ], JSON_THROW_ON_ERROR),
        ])->assertOk();

        $doc->refresh();
        $this->assertTrue((bool) ($doc->konten['lampiran_on'] ?? false));
        $this->assertStringContainsString('lebar: 11.5', (string) ($doc->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('x: 1.5', (string) ($doc->konten['lampiran_text'] ?? ''));
        $this->assertStringContainsString('width: 11.5cm', (string) ($doc->konten['lampiran_html'] ?? ''));
        $this->assertStringContainsString('left: 1.5cm', (string) ($doc->konten['lampiran_html'] ?? ''));

        // Verifikasi Word (.docx) menghasilkan lebar gambar 11.5 cm = 4140000 EMU + indentasi geser horizontal & vertikal
        $docxBytes = $rt->bangunDocxBytes(WorkspaceDokumen::JENIS_BERITA_ACARA, $doc->konten, $ws->headerFooter('komisariat', $kom->id));
        $tmpDocx = tempnam(sys_get_temp_dir(), 'test_ba_img_');
        file_put_contents($tmpDocx, $docxBytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpDocx) === true);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpDocx);

        $this->assertStringContainsString('cx="4140000"', $docXml, 'Gambar sisipan 11.5 cm di Word harus tepat 4140000 EMU.');
        $this->assertStringContainsString('<w:ind w:left="', $docXml, 'Geser horizontal gambar (x: 1.5 cm) harus tersinkron ke Word.');
        $this->assertStringContainsString('Dokumentasi Pengenalan', $docXml);

        // 4. Verifikasi UI/UX tombol Sisipkan Gambar, geser bebas + 4 sudut gambar, & alert sistem perubahan belum disimpan
        $editorCss = (string) file_get_contents(public_path('css/workspace-rt-editor.css'));
        $toolbarJs = (string) file_get_contents(public_path('js/rt-toolbar.js'));
        $editorJs = (string) file_get_contents(public_path('js/rt-editor.js'));
        $this->assertStringContainsString('.tb-pop .btn.btn-primary', $editorCss);
        $this->assertStringContainsString('Sisipkan Gambar', $toolbarJs);
        $this->assertStringContainsString('tb-file-wrap', $toolbarJs);
        $this->assertStringContainsString('hasUnsavedChanges', $editorJs);
        $this->assertStringContainsString('Perubahan Belum Disimpan', $editorJs);
        $this->assertStringContainsString('Keluar Tanpa Simpan', $editorJs);
        $resEd->assertSee('id="sysConfirmAlt"', false);
    }

    public function test_revisi_5_poin_tab_label_berita_acara_wajib_gambar_wa_admin_tahap2_dan_permohonan_sk_sc_oc(): void
    {
        config(['pabpl.whatsapp.enabled' => true]);
        \Illuminate\Support\Facades\Queue::fake();

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);
        $adminPa = $this->buatUser(User::ROLE_ADMIN_PA);
        $adminBpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $kom = Komisariat::create(['nomor' => 93, 'nama' => 'Komisariat HUMTEK UPB', 'kampus' => 'Universitas Pelita Bangsa']);
        $userKom = $this->buatUser(User::ROLE_KOMISARIAT, $kom->id);

        // 1. Poin 1: Label "Jorok (cm)" sudah diganti menjadi "Tab" di Workspace Editor & Admin Surat
        $resPed = $this->actingAs($sa)->get('/workspace/admin?tab=pedoman');
        $resPed->assertOk()
            ->assertDontSee('Jorok (cm)')
            ->assertSee('Tab');

        $resJenisAdmin = $this->actingAs($sa)->get('/workspace/admin?tab=jenis');
        $resJenisAdmin->assertOk()
            ->assertDontSee('Penanda tangan kiri menjorok')
            ->assertSee('Tab penanda tangan kiri')
            ->assertSee('Permohonan SK SC/OC');

        $docMandiri = WorkspaceDokumen::create([
            'jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA,
            'unit' => WorkspaceDokumen::UNIT_KOMISARIAT,
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => 991,
            'judul' => 'Berita Acara Uji Wajib Gambar',
            'konten' => ['nomor' => '010/BA/A/VII/1448'],
            'created_by' => $userKom->id,
            'updated_by' => $userKom->id,
        ]);

        $resEdBa = $this->actingAs($userKom)->get('/workspace/editor/berita_acara?sumber=mandiri&id=991');
        $resEdBa->assertOk()
            ->assertDontSee('Jorok (cm)')
            ->assertSee('<label for="fIndent">Tab</label>', false);

        // 2. Poin 2: Berita Acara wajib memuat gambar di halaman Lampiran sebelum boleh disimpan
        $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => 991,
            'konten_json' => json_encode([
                'nomor' => '010/BA/A/VII/1448',
                'body_text' => 'Isi berita acara tanpa gambar.',
                'lampiran_on' => true,
                'lampiran_text' => 'Hanya teks tanpa gambar dokumentasi.',
                'lampiran_html' => '<p class="f-p">Hanya teks tanpa gambar dokumentasi.</p>',
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ], JSON_THROW_ON_ERROR),
        ])->assertStatus(422)
            ->assertJson(['ok' => false, 'kode' => 'lampiran_gambar_kosong']);

        // Setelah menyisipkan gambar di Lampiran -> penyimpanan berhasil 200 OK
        $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_BERITA_ACARA]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_MANDIRI,
            'sumber_id' => 991,
            'konten_json' => json_encode([
                'nomor' => '010/BA/A/VII/1448',
                'body_text' => 'Isi berita acara dengan gambar.',
                'lampiran_on' => true,
                'lampiran_text' => '[gambar: Dokumentasi | imgUji1 | lebar: 10]',
                'lampiran_html' => '<div class="f-figure"><img class="f-img" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==" alt="Dokumentasi"></div>',
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ], JSON_THROW_ON_ERROR),
        ])->assertOk()->assertJson(['ok' => true]);

        // 3. Poin 3: Fitur Notifikasi WA Super Admin (2 kolom: Admin PA & Admin BPL) + dispatch ke WA saat tahapan LK I & agenda
        $this->actingAs($sa)->get(route('wa-notifikasi.index'))
            ->assertOk()
            ->assertSee('Admin Pembinaan Anggota')
            ->assertSee('Admin BPL')
            ->assertSee('Kepada siapa?')
            ->assertSee('Nomor WhatsApp')
            ->assertSee('Tetapkan');

        $this->actingAs($adminPa)->get(route('wa-notifikasi.index'))->assertForbidden();

        // Tetapkan Faris Muammar untuk Admin Pembinaan Anggota & Admin BPL untuk peran Admin BPL
        $this->actingAs($sa)->post(route('wa-notifikasi.tetapkan'), [
            'peran' => User::ROLE_ADMIN_PA,
            'nama' => 'Faris Muammar',
            'nomor' => '0812-3456-7890',
            'mode' => 'tetapkan',
        ])->assertRedirect(route('wa-notifikasi.index'));

        $this->actingAs($sa)->post(route('wa-notifikasi.tetapkan'), [
            'peran' => User::ROLE_ADMIN_BPL,
            'nama' => 'Koordinator Admin BPL',
            'nomor' => '0813-9876-5432',
            'mode' => 'tetapkan',
        ])->assertRedirect(route('wa-notifikasi.index'));

        $this->actingAs($sa)->get(route('wa-notifikasi.index'))
            ->assertSee('Faris Muammar')
            ->assertSee('6281234567890')
            ->assertSee('Koordinator Admin BPL')
            ->assertSee('6281398765432');

        // Kirim notifikasi ke Admin PA & Admin BPL -> harus mengantrekan KirimWhatsappJob ke kedua nomor
        $notifSvc = app(\App\Services\NotifikasiService::class);
        $notifSvc->kirimKePeran(User::ROLE_ADMIN_PA, 'Verifikasi Pendukung Rakor 1 LK I dari Komisariat HUMTEK UPB.', '/tugas');
        $notifSvc->kirimKePeran(User::ROLE_ADMIN_BPL, 'Persetujuan SK MoT & Screener LK I menunggu BPL.', '/tugas');

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\KirimWhatsappJob::class, function (\App\Jobs\KirimWhatsappJob $job): bool {
            return $job->nomor === '6281234567890' && str_contains($job->pesan, 'Verifikasi Pendukung Rakor 1');
        });
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\KirimWhatsappJob::class, function (\App\Jobs\KirimWhatsappJob $job): bool {
            return $job->nomor === '6281398765432' && str_contains($job->pesan, 'Persetujuan SK MoT');
        });

        // 4. Poin 4: Tahap 2 Pengajuan LK I menghapus "2. Susunan Panitia LK I" & menerima 3 berkas saja
        $pengajuan = PengajuanLk1::create([
            'komisariat_id' => $kom->id,
            'status' => PengajuanLk1::STATUS_ISI_PENDUKUNG_RAKOR1,
            'tanggal_mulai' => '2027-02-10',
            'tanggal_selesai' => '2027-02-14',
            'tempat' => 'Villa Cikarang',
            'data' => [],
        ]);

        $resLk1 = $this->actingAs($userKom)->get('/pengajuan-lk1');
        $resLk1->assertOk()
            ->assertSee('1. Proposal Kegiatan LK I')
            ->assertSee('2. Pengajuan Delegasi')
            ->assertSee('3. Permohonan SK SC/OC')
            ->assertDontSee('2. Susunan Panitia LK I');

        // 5. Poin 5: Format surat "Permohonan SK SC/OC" punya Lampiran di Tab Jenis Surat & konek langsung ke Tahap 2 LK I
        $rt = app(WorkspaceRuangTulisService::class);
        $defScOc = $rt->detailJenis(WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC);
        $this->assertNotNull($defScOc);
        $this->assertSame('Permohonan SK SC/OC', $defScOc['nama']);
        $this->assertTrue((bool) $defScOc['pakai_lampiran']);
        $this->assertStringContainsString('Steering Committee (SC)', (string) $defScOc['isi_lampiran']);
        $this->assertStringContainsString('Organizing Committee (OC)', (string) $defScOc['isi_lampiran']);

        $slotScOcId = WorkspaceDokumen::encodeSlotLk1($pengajuan->id, 'permohonan_sk_sc_oc');
        $resLk1->assertSee('/workspace/editor/permohonan_sk_sc_oc?sumber=dokumen_lk1&amp;id='.$slotScOcId, false);

        // Buka Editor Workspace untuk Permohonan SK SC/OC dari Tahap 2 LK I -> harus memuat Lampiran & data Komisariat
        $resEdScOc = $this->actingAs($userKom)->get('/workspace/editor/permohonan_sk_sc_oc?sumber=dokumen_lk1&id='.$slotScOcId);
        $resEdScOc->assertOk()
            ->assertSee('Permohonan SK SC/OC')
            ->assertSee('Komisariat HUMTEK UPB')
            ->assertSee('Steering Committee (SC)')
            ->assertSee('Organizing Committee (OC)');

        // Simpan & Lampirkan Permohonan SK SC/OC (tanpa wajib gambar) + lampirkan 2 dokumen lainnya -> Tahap 2 sukses terkirim!
        $this->actingAs($userKom)->postJson(route('workspace.editor.simpan', ['jenis' => WorkspaceDokumen::JENIS_PERMOHONAN_SK_SC_OC]), [
            'sumber_tipe' => WorkspaceDokumen::SUMBER_DOKUMEN_LK1,
            'sumber_id' => $slotScOcId,
            'lampirkan' => 1,
            'konten_json' => json_encode([
                'nomor' => '012/A/SEK/VII/1448',
                'perihal' => 'Permohonan Penerbitan SK SC & OC LK I HUMTEK UPB',
                'body_text' => 'Mohon diterbitkan SK SC/OC sebagaimana terlampir.',
                'lampiran_on' => true,
                'lampiran_text' => (string) $defScOc['isi_lampiran'],
                'layout' => ['paper_size' => 'legal', 'kop_tipe' => 'komisariat'],
            ], JSON_THROW_ON_ERROR),
        ])->assertOk()->assertJson(['ok' => true]);

        $pdfValid = \Illuminate\Http\UploadedFile::fake()->createWithContent('dok.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->actingAs($userKom)->post(route('lk1.pendukung-rakor1', $pengajuan), [
            'proposal_lk1' => $pdfValid,
            'pengajuan_delegasi' => \Illuminate\Http\UploadedFile::fake()->createWithContent('delegasi.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        ])->assertRedirect(route('lk1.index'));

        $this->assertSame(PengajuanLk1::STATUS_TINJAU_PENDUKUNG_RAKOR1, $pengajuan->fresh()->status);

        // Pastikan pengiriman Pendukung Rakor 1 juga otomatis mengantrekan WA ke Faris Muammar (Admin PA)
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\KirimWhatsappJob::class, function (\App\Jobs\KirimWhatsappJob $job): bool {
            return $job->nomor === '6281234567890' && str_contains($job->pesan, 'Pendukung Rakor 1 LK I');
        });

        // Hapus penerima WA dari daftar Super Admin
        $this->actingAs($sa)->post(route('wa-notifikasi.hapus'), [
            'peran' => User::ROLE_ADMIN_BPL,
            'nomor' => '6281398765432',
        ])->assertRedirect(route('wa-notifikasi.index'));
        $this->assertSame([], app(\App\Services\WhatsappService::class)->nomorPenerimaPeran(User::ROLE_ADMIN_BPL));
    }
}
