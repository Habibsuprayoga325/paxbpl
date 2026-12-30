<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacDanMasterTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role, array $extra = []): User
    {
        return User::create(array_merge([
            'username' => $role.'.'.uniqid(),
            'nama' => 'Pengguna '.$role,
            'role' => $role,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ], $extra));
    }

    public function test_super_admin_dilarang_membuka_data_kader_dan_data_instruktur(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        $this->actingAs($sa)->get('/akun')->assertOk();
        $this->actingAs($sa)->get('/master')->assertOk();
        $this->actingAs($sa)->get('/log')->assertOk();

        // Strict RBAC sesuai Flowchart: Super Admin TIDAK boleh bypass ke /kader dan /instruktur
        $this->actingAs($sa)->get('/kader')->assertForbidden();
        $this->actingAs($sa)->get('/instruktur')->assertForbidden();
    }

    public function test_komisariat_hanya_melihat_kader_sendiri_termasuk_nim_di_daftar_dan_biodata(): void
    {
        $kom1 = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'Kampus 1', 'aktif' => true]);
        $kom2 = Komisariat::create(['nomor' => 2, 'nama' => 'KOMISARIAT DUA', 'kampus' => 'Kampus 2', 'aktif' => true]);

        $k1 = Kader::create([
            'nama' => 'Kader Komisariat Satu',
            'nim' => 'NIMKOM111',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'Kampus 1',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom1->id,
        ]);
        $k2 = Kader::create([
            'nama' => 'Kader Komisariat Dua',
            'nim' => 'NIMKOM222',
            'jenis_kelamin' => 'P',
            'alamat' => 'Bekasi',
            'kampus' => 'Kampus 2',
            'fakultas' => 'FE',
            'jurusan' => 'Manajemen',
            'komisariat_id' => $kom2->id,
        ]);

        $akunKom1 = $this->buatUser(User::ROLE_KOMISARIAT, ['komisariat_id' => $kom1->id]);

        // List: melihat kader sendiri termasuk NIM-nya, tidak melihat kader komisariat lain
        $list = $this->actingAs($akunKom1)->get('/kader');
        $list->assertOk();
        $list->assertSee('Kader Komisariat Satu');
        $list->assertSee('NIMKOM111');
        $list->assertDontSee('Kader Komisariat Dua');
        $list->assertDontSee('NIMKOM222');

        // Pencarian dengan NIM mengembalikan kader sendiri, tidak mengembalikan kader komisariat lain
        $cariNim = $this->actingAs($akunKom1)->get('/kader?q=NIMKOM111');
        $cariNim->assertOk();
        $cariNim->assertSee('Kader Komisariat Satu');

        $cariNimLain = $this->actingAs($akunKom1)->get('/kader?q=NIMKOM222');
        $cariNimLain->assertOk();
        $cariNimLain->assertDontSee('Kader Komisariat Dua');

        // Detail kader sendiri menampilkan NIM di Biodata
        $detail1 = $this->actingAs($akunKom1)->get("/kader/{$k1->id}");
        $detail1->assertOk();
        $detail1->assertSee('Kader Komisariat Satu');
        $detail1->assertSee('NIM');
        $detail1->assertSee('NIMKOM111');

        // Detail kader komisariat lain → 403
        $this->actingAs($akunKom1)->get("/kader/{$k2->id}")->assertForbidden();
    }

    public function test_admin_bpl_read_only_pada_kader_tetapi_kelola_penuh_instruktur(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT SATU', 'kampus' => 'Kampus 1', 'aktif' => true]);
        $materi = Materi::create(['kategori' => Materi::KATEGORI_FOLLOW_UP, 'nama' => 'Mission HMI', 'urutan' => 1, 'aktif' => true]);
        $ins = Kader::create([
            'nama' => 'Instruktur BPL',
            'nim' => '210999',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'Kampus 1',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);

        $adminBpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $this->actingAs($adminBpl)->get('/kader')->assertOk();
        $this->actingAs($adminBpl)->post('/kader', ['nama' => 'Coba Tambah'])->assertForbidden();

        // Kelola spesialisasi & status instruktur berhasil
        $this->actingAs($adminBpl)->get('/instruktur')->assertOk();
        $this->actingAs($adminBpl)->put("/instruktur/{$ins->id}/spesialisasi", [
            'materi_ids' => [$materi->id],
        ])->assertRedirect('/instruktur');
        $this->assertTrue($ins->fresh()->spesialisasi->contains($materi));

        // Nonaktifkan wajib isi alasan
        $this->actingAs($adminBpl)->post("/instruktur/{$ins->id}/toggle-status", [
            'keterangan' => '',
        ])->assertSessionHasErrors('keterangan');

        $this->actingAs($adminBpl)->post("/instruktur/{$ins->id}/toggle-status", [
            'keterangan' => 'Sedang penelitian tugas akhir di luar kota',
        ])->assertRedirect('/instruktur');
        $this->assertFalse($ins->fresh()->instruktur_aktif);
    }

    public function test_super_admin_tambah_komisariat_otomatis_buat_akun_dan_ubah_materi_sinkron_instruktur(): void
    {
        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN);

        $this->actingAs($sa)->post('/master/komisariat', [
            'nama' => 'KOMISARIAT TEKNIK BARU',
            'kampus' => 'Universitas Bekasi',
        ])->assertRedirect('/master?tab=komisariat')
            ->assertSessionHas('sandi_sementara');

        $kom = Komisariat::where('nama', 'KOMISARIAT TEKNIK BARU')->firstOrFail();
        $this->assertDatabaseHas('users', [
            'username' => "kom{$kom->nomor}.bekasi",
            'role' => User::ROLE_KOMISARIAT,
            'komisariat_id' => $kom->id,
            'wajib_ganti_sandi' => true,
        ]);

        // Uji rename materi otomatis tercermin di spesialisasi instruktur
        $materi = Materi::create(['kategori' => Materi::KATEGORI_FOLLOW_UP, 'nama' => 'KMO Lama', 'urutan' => 1, 'aktif' => true]);
        $ins = Kader::create([
            'nama' => 'Ins Materi',
            'nim' => '210888',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'UB',
            'fakultas' => 'FT',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $ins->spesialisasi()->sync([$materi->id]);

        $this->actingAs($sa)->put("/master/materi/{$materi->id}", [
            'nama' => 'KMO Baru Terbarui',
        ])->assertRedirect('/master?tab=materi');

        $this->assertEquals('KMO Baru Terbarui', $ins->fresh()->spesialisasi->first()->nama);
    }
}
