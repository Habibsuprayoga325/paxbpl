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

            // Tab Pedoman Format: pratinjau 1:1 + drag garis margin & jorok
            $resPed = $this->actingAs($user)->get('/workspace/admin?tab=pedoman');
            $resPed->assertOk();
            $resPed->assertSee('data-drag-preview="pedoman"', false);
            $resPed->assertSee('startGuideDrag', false);
            $resPed->assertSee('rt-margin-guide', false);

            // Tab Jenis Surat: tahun Masehi tampil + Pihak berwenang multi-baris + pratinjau drag 1:1
            $resJenis = $this->actingAs($user)->get('/workspace/admin?tab=jenis');
            $resJenis->assertOk();
            $resJenis->assertSee($tahunMasehi, false);
            $resJenis->assertSee('data-drag-preview="jenis"', false);
            $resJenis->assertSee('data-rt-drag', false);
            $resJenis->assertSee('pihak_berwenang_baris_json', false);
            $resJenis->assertSee('Pihak berwenang', false);

            // Tab Kop Surat: drag logo, garis kop, dan ukuran Bismillah
            $resKop = $this->actingAs($user)->get('/workspace/admin?tab=kop_surat');
            $resKop->assertOk();
            $resKop->assertSee('startLogoPointer', false);
            $resKop->assertSee('startLinePointer', false);
            $resKop->assertSee('startBismPointer', false);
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
        $kontenV1 = json_encode([
            'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I',
            'body_html' => '<div class="l-title"><p style="text-decoration:underline">BERITA ACARA VERSI 1</p></div><p class="f-p">Isi versi pertama.</p>',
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
            'judul_dokumen' => 'BERITA ACARA RAPAT HARIAN LK I REVISI',
            'body_html' => '<div class="l-title"><p style="text-decoration:underline">BERITA ACARA VERSI 2 TERBARU</p></div><p class="f-p">Perubahan sudah disinkronkan ke PDF.</p>',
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
}
