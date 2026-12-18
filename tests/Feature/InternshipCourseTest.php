<?php

namespace Tests\Feature;

use App\Models\IcBab;
use App\Models\IcIndikator;
use App\Models\IcPendaftaran;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\InternshipCourseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternshipCourseTest extends TestCase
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

    private function buatKader(Komisariat $kom, array $extra = []): Kader
    {
        return Kader::create(array_merge([
            'nama' => 'Kader '.uniqid(),
            'nim' => '24'.random_int(100000, 999999),
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ], $extra));
    }

    public function test_alur_lengkap_internship_course_bpl_kader_dan_tiga_instruktur(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA);

        // 3 Instruktur aktif
        $insFajar = $this->buatKader($kom, ['nama' => 'Fajar Ramadhan', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uFajar = $this->buatUser(User::ROLE_KADER, ['kader_id' => $insFajar->id, 'nama' => 'Fajar Ramadhan']);

        $insYoga = $this->buatKader($kom, ['nama' => 'Yoga Prasetyo', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uYoga = $this->buatUser(User::ROLE_KADER, ['kader_id' => $insYoga->id, 'nama' => 'Yoga Prasetyo']);

        $insIntan = $this->buatKader($kom, ['nama' => 'Intan Permata', 'is_instruktur' => true, 'instruktur_aktif' => true]);
        $uIntan = $this->buatUser(User::ROLE_KADER, ['kader_id' => $insIntan->id, 'nama' => 'Intan Permata']);

        // Materi wajib + TPS (dipegang Intan Permata)
        $mNdp = Materi::create(['kategori' => Materi::KATEGORI_FOLLOW_UP, 'nama' => 'Nilai-nilai Dasar Perjuangan', 'urutan' => 1, 'aktif' => true]);
        $mTps = Materi::create(['kategori' => Materi::KATEGORI_UPGRADING, 'nama' => 'TPS', 'urutan' => 6, 'aktif' => true]);
        $insFajar->spesialisasi()->sync([$mNdp->id]);
        $insIntan->spesialisasi()->sync([$mTps->id]);

        // Kader baru LK I (tidak memenuhi syarat) vs Kader lulus LK II (memenuhi syarat)
        $kLk1 = $this->buatKader($kom, ['nama' => 'Kader Baru LK1']);
        Sertifikat::create(['kader_id' => $kLk1->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2025, 'status' => 'sertifikat']);
        $uLk1 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kLk1->id]);

        $kLk2 = $this->buatKader($kom, ['nama' => 'Rizky Pratama']);
        Sertifikat::create(['kader_id' => $kLk2->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2023, 'status' => 'sertifikat']);
        Sertifikat::create(['kader_id' => $kLk2->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2025, 'status' => 'sertifikat']);
        $uLk2 = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kLk2->id, 'nama' => 'Rizky Pratama']);

        // 1. Admin BPL buka halaman konfigurasi -> otomatis seed 11 Bab & 51 indikator bawaan (40 BTQ + 6 Pedoman + 5 Sindikat)
        $this->actingAs($bpl)->get('/bpl/internship-course')->assertOk();
        $this->assertEquals(7, IcBab::where('bidang', 'btq')->count());
        $this->assertEquals(2, IcBab::where('bidang', 'pedoman')->count());
        $this->assertEquals(2, IcBab::where('bidang', 'sindikat')->count());
        $this->assertEquals(40, IcIndikator::where('bidang', 'btq')->count());
        $this->assertEquals(6, IcIndikator::where('bidang', 'pedoman')->count());
        $this->assertEquals(5, IcIndikator::where('bidang', 'sindikat')->count());
        $this->assertEquals(0, IcIndikator::whereNull('bab_id')->count());

        // Non-BPL dilarang membuka halaman konfigurasi BPL
        $this->actingAs($pa)->get('/bpl/internship-course')->assertForbidden();
        $this->actingAs($uLk2)->get('/bpl/internship-course')->assertForbidden();

        // 2. Admin BPL nonaktifkan fitur -> menu hilang & akses kader LK II diblokir 403
        $this->actingAs($bpl)->post('/bpl/internship-course/pengaturan', [
            'aktif' => 0,
            'instruktur_btq_ids' => [$insFajar->id],
            'instruktur_pedoman_ids' => [$insYoga->id],
            'materi_sindikat_ids' => [$mNdp->id, $mTps->id],
        ])->assertRedirect();

        $this->flushSession();
        $this->actingAs($uLk2)->get('/beranda')->assertOk()->assertDontSee('Internship Course');
        $this->actingAs($uLk2)->get('/internship-course')->assertForbidden();

        // 3. Admin BPL aktifkan kembali fitur & atur daftar instruktur BTQ, Pedoman, dan Materi Sindikat (termasuk TPS)
        $this->flushSession();
        $this->actingAs($bpl)->post('/bpl/internship-course/pengaturan', [
            'aktif' => 1,
            'instruktur_btq_ids' => [$insFajar->id],
            'instruktur_pedoman_ids' => [$insYoga->id],
            'materi_sindikat_ids' => [$mNdp->id, $mTps->id],
            'catatan' => 'Persiapan Senior Course Angkatan 2026',
        ])->assertRedirect();

        // Uji Auto-Shift Urutan Bab (pindah Bab #5 ke #1 -> Bab #1 lama geser ke #2, tanpa duplikat)
        $babBtqList = IcBab::where('bidang', 'btq')->whereNull('materi_id')->orderBy('urutan')->get();
        $bab1Lama = $babBtqList[0]; // Bagian I: Makharijul Huruf (#1)
        $bab5Sejarah = $babBtqList[4]; // Bab IV: Sejarah Turunnya Al-Qur'an (#5)

        $this->actingAs($bpl)->put("/bpl/internship-course/bab/{$bab5Sejarah->id}", [
            'nama' => $bab5Sejarah->nama,
            'urutan' => 1,
        ])->assertRedirect();

        $urutanSetelahPindah = IcBab::where('bidang', 'btq')->whereNull('materi_id')->orderBy('urutan')->orderBy('id')->get();
        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $urutanSetelahPindah->pluck('urutan')->all());
        $this->assertEquals($bab5Sejarah->id, $urutanSetelahPindah[0]->id);
        $this->assertEquals($bab1Lama->id, $urutanSetelahPindah[1]->id);

        // Pindahkan kembali Bab Makharijul Huruf ke posisi #3 -> urutan tetap unik 1..7 & Makharijul tepat di #3
        $this->actingAs($bpl)->put("/bpl/internship-course/bab/{$bab1Lama->id}", [
            'nama' => $bab1Lama->nama,
            'urutan' => 3,
        ])->assertRedirect();
        $urutanKedua = IcBab::where('bidang', 'btq')->whereNull('materi_id')->orderBy('urutan')->orderBy('id')->get();
        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $urutanKedua->pluck('urutan')->all());
        $this->assertEquals($bab1Lama->id, $urutanKedua[2]->id);

        // Admin BPL kelola indikator Sindikat Pilihan bertingkat 5 tahap:
        // Tahap 1 (Sindikat): Menampilkan daftar materi aktif terlebih dahulu (NDP & TPS) + warna hijau kuat pada tahap aktif
        $this->actingAs($bpl)->get(route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat']))
            ->assertOk()
            ->assertSee('Tahap 1 dari 5')
            ->assertSee('Nilai-nilai Dasar Perjuangan')
            ->assertSee('TPS')
            ->assertSee('bg-hmi-700 text-white');

        // Tahap 2 (Sindikat): Klik Detail materi TPS -> Buat Bab baru di dalam materi TPS
        $this->actingAs($bpl)->get(route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat', 'materi_id' => $mTps->id]))
            ->assertOk()
            ->assertSee('Tahap 2: Buat Bab Baru');

        $this->actingAs($bpl)->post('/bpl/internship-course/bab', [
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'nama' => 'Bagian Khusus TPS',
            'urutan' => 1,
            'aksi' => 'simpan',
        ])->assertRedirect(route('ic.bpl.index', ['tab' => 'indikator', 'bidang' => 'sindikat', 'materi_id' => $mTps->id]));
        $babBaru = IcBab::where('nama', 'Bagian Khusus TPS')->firstOrFail();
        $this->assertEquals($mTps->id, $babBaru->materi_id);

        // Tahap 3 (Sindikat): Klik detail Bab -> tambah Judul / Pokok Bahasan -> otomatis lanjut ke Tahap 4 (Rincian)
        $this->actingAs($bpl)->get(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
        ]))->assertOk()->assertSee('Tahap 3: Judul / Pokok Bahasan');

        $resPokok = $this->actingAs($bpl)->post("/bpl/internship-course/bab/{$babBaru->id}/pokok", [
            'judul' => 'Teknik Penyampaian Sindikat',
            'urutan' => 1,
            'aksi' => 'lanjut',
        ]);
        $indBaru = IcIndikator::where('judul', 'Teknik Penyampaian Sindikat')->firstOrFail();
        $this->assertEquals($mTps->id, $indBaru->materi_id);
        $resPokok->assertRedirect(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
            'indikator_id' => $indBaru->id,
            'tahap' => 'rincian',
        ]));

        // Ubah Judul / Pokok Bahasan + ubah nama Bab (sinkron kolom kategori indikator)
        $this->actingAs($bpl)->put("/bpl/internship-course/indikator/{$indBaru->id}/pokok", [
            'judul' => 'Teknik Penyampaian Sindikat (Revisi)',
            'urutan' => 1,
        ])->assertRedirect();
        $this->assertEquals('Teknik Penyampaian Sindikat (Revisi)', $indBaru->fresh()->judul);

        $this->actingAs($bpl)->put("/bpl/internship-course/bab/{$babBaru->id}", [
            'nama' => 'Bagian I: Khusus TPS',
            'urutan' => 1,
        ])->assertRedirect();
        $this->assertEquals('Bagian I: Khusus TPS', $indBaru->fresh()->kategori);

        // Guard tahap bertingkat: tidak boleh loncat ke tahap Metode Uji sebelum Rincian diisi
        $this->actingAs($bpl)->get(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
            'indikator_id' => $indBaru->id,
            'tahap' => 'metode',
        ]))->assertRedirect(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
            'indikator_id' => $indBaru->id,
            'tahap' => 'rincian',
        ]));

        // Tahap 4 (Sindikat): Isi Rincian & Indikator Capaian -> otomatis lanjut ke Tahap 5 (Metode Uji)
        $this->actingAs($bpl)->put("/bpl/internship-course/indikator/{$indBaru->id}/rincian", [
            'rincian' => 'Mampu merancang dan mempresentasikan modul TPS.',
        ])->assertRedirect(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
            'indikator_id' => $indBaru->id,
            'tahap' => 'metode',
        ]));
        $this->assertEquals(3, $indBaru->fresh()->tahapTerisi());

        // Tahap 5 (Sindikat): Buka & isi Metode Uji -> kembali ke daftar Pokok Bahasan Bab dengan status lengkap (4/4)
        $this->actingAs($bpl)->get(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
            'indikator_id' => $indBaru->id,
            'tahap' => 'metode',
        ]))->assertOk()->assertSee('Isi Metode Uji');

        $this->actingAs($bpl)->put("/bpl/internship-course/indikator/{$indBaru->id}/metode", [
            'metode_uji' => 'Micro-teaching',
        ])->assertRedirect(route('ic.bpl.index', [
            'tab' => 'indikator',
            'bidang' => 'sindikat',
            'materi_id' => $mTps->id,
            'bab_id' => $babBaru->id,
        ]));
        $this->assertTrue($indBaru->fresh()->sudahLengkap());

        // 4. Kader baru LK I tetap TIDAK bisa melihat menu / mengakses Internship Course (khusus LK II & LK III)
        $this->flushSession();
        $this->actingAs($uLk1)->get('/beranda')->assertOk()->assertDontSee('Internship Course');
        $this->actingAs($uLk1)->get('/internship-course')->assertForbidden();

        // Kader lulus LK II melihat menu & halaman pendaftaran (teks dropdown bersih: "-- Pilih Materi --" tanpa "(5 Materi Wajib)")
        $this->flushSession();
        $this->actingAs($uLk2)->get('/beranda')->assertOk()->assertSee('Internship Course');
        $this->actingAs($uLk2)->get('/internship-course')
            ->assertOk()
            ->assertSee('Fajar Ramadhan')
            ->assertSee('Yoga Prasetyo')
            ->assertSee('Intan Permata')
            ->assertSee('-- Pilih Materi --')
            ->assertDontSee('NDP, SPI &amp; SPHMI, Konstitusi HMI')
            ->assertDontSee("m.nama + ' (' + m.kategori + ')'");

        // Validasi penolakan jika memilih instruktur BTQ yang tidak diizinkan BPL atau instruktur sindikat bukan pemegang spesialisasi
        $this->actingAs($uLk2)->post('/internship-course/daftar', [
            'btq_instruktur_id' => $insYoga->id, // bukan di daftar BTQ BPL!
            'pedoman_instruktur_id' => $insYoga->id,
            'sindikat_materi_id' => $mTps->id,
            'sindikat_instruktur_id' => $insIntan->id,
        ])->assertSessionHasErrors('btq_instruktur_id');

        $this->actingAs($uLk2)->post('/internship-course/daftar', [
            'btq_instruktur_id' => $insFajar->id,
            'pedoman_instruktur_id' => $insYoga->id,
            'sindikat_materi_id' => $mTps->id,
            'sindikat_instruktur_id' => $insFajar->id, // bukan pemegang spesialisasi TPS!
        ])->assertSessionHasErrors('sindikat_instruktur_id');

        // 5. Kader LK II mendaftar (BTQ: Fajar, Pedoman: Yoga, Sindikat: TPS -> otomatis Intan Permata)
        Notifikasi::query()->delete();
        $this->actingAs($uLk2)->post('/internship-course/daftar', [
            'btq_instruktur_id' => $insFajar->id,
            'pedoman_instruktur_id' => $insYoga->id,
            'sindikat_materi_id' => $mTps->id,
            // biarkan kosong untuk membuktikan auto-pick pemegang spesialisasi tunggal (Intan Permata)
        ])->assertRedirect('/internship-course');

        $pd = IcPendaftaran::where('kader_id', $kLk2->id)->firstOrFail();
        $this->assertEquals($insFajar->id, $pd->btq_instruktur_id);
        $this->assertEquals($insYoga->id, $pd->pedoman_instruktur_id);
        $this->assertEquals($insIntan->id, $pd->sindikat_instruktur_id);

        // Ketiga instruktur menerima notifikasi masing-masing (dan klik notifikasi auto-switch ke Mode Instruktur!)
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uFajar->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uYoga->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $uIntan->id]);

        $notifIntan = Notifikasi::where('user_id', $uIntan->id)->firstOrFail();
        $this->actingAs($uIntan)->post("/notifikasi/{$notifIntan->id}/baca")
            ->assertSessionHas('peran_aktif', User::ROLE_INSTRUKTUR);

        // 6. Isolasi penilaian: Fajar TIDAK bisa menilai bidang sindikat milik Intan (403)
        $this->flushSession();
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
            ->post("/instruktur/internship-course/{$pd->id}/sindikat", [
                'status_bidang' => 'lulus',
            ])->assertForbidden();

        // 7. Masing-masing dari 3 instruktur menilai semua indikator bidangnya -> Lulus + Catatan
        $icService = app(InternshipCourseService::class);
        foreach ([
            [$uFajar, 'btq', 'Bacaan makhraj, sifat, tajwid, nahwu, dan shorof sangat baik.'],
            [$uYoga, 'pedoman', 'Menguasai Pedoman Perkaderan dan manajemen training HMI.'],
            [$uIntan, 'sindikat', 'Penguasaan materi TPS dan micro-teaching sangat mantap.'],
        ] as [$uIns, $bid, $catatan]) {
            $materiId = $bid === 'sindikat' ? $mTps->id : null;
            $statusMap = [];
            foreach ($icService->indikatorUntukBidang($bid, $materiId) as $ind) {
                $statusMap[$ind->id] = 'lulus';
            }

            $this->flushSession();
            $this->actingAs($uIns)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])
                ->post("/instruktur/internship-course/{$pd->id}/{$bid}", [
                    'status_indikator' => $statusMap,
                    'status_bidang' => 'lulus',
                    'catatan_bidang' => $catatan,
                ])->assertRedirect();
        }

        // Status keseluruhan otomatis LULUS (100%) dan tercatat waktu lulus
        $pdFresh = $pd->fresh(['penilaian']);
        $this->assertEquals(IcPendaftaran::STATUS_LULUS, $pdFresh->status_keseluruhan);
        $this->assertNotNull($pdFresh->lulus_at);
        $this->assertEquals(100, $icService->hitungProgresKeseluruhan($pdFresh)['persen']);

        // Dashboard Kader & Monitoring BPL menampilkan 100% Lulus + catatan instruktur
        $this->flushSession();
        $this->actingAs($uLk2)->get('/internship-course')
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('Status Akhir: Lulus')
            ->assertSee('Bacaan makhraj, sifat, tajwid, nahwu, dan shorof sangat baik.');

        // 8. Uji Nonaktifkan fitur 1-klik: kader LK II yang BELUM daftar kehilangan menu & diblokir 403,
        //    sedangkan kader yang SUDAH pernah mendaftar ($uLk2) TETAP melihat menu & bisa mengakses progresnya!
        $kLk2Belum = $this->buatKader($kom, ['nama' => 'Dimas Belum Daftar']);
        Sertifikat::create(['kader_id' => $kLk2Belum->id, 'jenjang' => 'LK I', 'pelaksana' => 'Kom. Satu', 'tahun' => 2023, 'status' => 'sertifikat']);
        Sertifikat::create(['kader_id' => $kLk2Belum->id, 'jenjang' => 'LK II', 'pelaksana' => 'Cab. Bekasi', 'tahun' => 2025, 'status' => 'sertifikat']);
        $uLk2Belum = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kLk2Belum->id, 'nama' => 'Dimas Belum Daftar']);

        $this->flushSession();
        $this->actingAs($bpl)->post('/bpl/internship-course/toggle')->assertRedirect();

        // Kader LK II yang BELUM mendaftar: tersembunyi di sidebar & 403
        $this->flushSession();
        $this->actingAs($uLk2Belum)->get('/beranda')->assertOk()->assertDontSee('Internship Course');
        $this->actingAs($uLk2Belum)->get('/internship-course')->assertForbidden();
        $this->actingAs($uLk2Belum)->post('/internship-course/daftar', [
            'btq_instruktur_id' => $insFajar->id,
            'pedoman_instruktur_id' => $insYoga->id,
            'sindikat_materi_id' => $mTps->id,
        ])->assertForbidden();

        // Kader yang SUDAH pernah mendaftar: TETAP lihat menu di sidebar & tetap bisa buka /internship-course!
        $this->flushSession();
        $this->actingAs($uLk2)->get('/beranda')->assertOk()->assertSee('Internship Course');
        $this->actingAs($uLk2)->get('/internship-course')
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('Status Akhir: Lulus');

        // Aktifkan kembali via toggle 1-klik
        $this->flushSession();
        $this->actingAs($bpl)->post('/bpl/internship-course/toggle')->assertRedirect();
        $this->flushSession();
        $this->actingAs($uLk2Belum)->get('/beranda')->assertOk()->assertSee('Internship Course');

        $this->actingAs($bpl)->get('/bpl/internship-course?tab=peserta')
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('100%');

        // Admin BPL hapus pokok bahasan & hapus Bab tambahan
        $this->actingAs($bpl)->delete("/bpl/internship-course/indikator/{$indBaru->id}")->assertRedirect();
        $this->assertDatabaseMissing('ic_indikator', ['id' => $indBaru->id]);

        $this->actingAs($bpl)->delete("/bpl/internship-course/bab/{$babBaru->id}")->assertRedirect();
        $this->assertDatabaseMissing('ic_bab', ['id' => $babBaru->id]);
    }
}
