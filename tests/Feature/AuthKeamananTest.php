<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthKeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_halaman_publik_dapat_diakses_dengan_header_keamanan(): void
    {
        $res = $this->get('/');

        $res->assertOk();
        $res->assertSee('Himpunan Mahasiswa Islam');
        $res->assertSee('Cabang (P) Kab. Bekasi');
        $res->assertDontSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($res->headers->get('Content-Security-Policy'));

        // Halaman masuk internal tetap memuat nama sistem namun tanpa tautan "Ingin ikut LK I?"
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Sistem Integrasi Kaderisasi dan Administrasi Elektronik')
            ->assertDontSee('Ingin ikut LK I?');
    }

    public function test_login_berhasil_memakai_username_dan_email_serta_header_no_cache(): void
    {
        $user = User::create([
            'username' => 'adminpa.test',
            'email' => 'adminpa@contoh.id',
            'nama' => 'Admin PA Uji',
            'role' => User::ROLE_ADMIN_PA,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        // Login via email (case-insensitive)
        $res = $this->post('/masuk', [
            'login' => 'ADMINPA@CONTOH.ID',
            'password' => 'Rahasia123',
        ]);

        $res->assertRedirect('/beranda');
        $this->assertAuthenticatedAs($user);

        // Pastikan response terautentikasi memuat Cache-Control anti back-button cache
        $beranda = $this->get('/beranda');
        $beranda->assertOk();
        $this->assertStringContainsString('no-store', (string) $beranda->headers->get('Cache-Control'));
    }

    public function test_brute_force_5_kali_mengunci_akun_sebelum_cek_password(): void
    {
        User::create([
            'username' => 'targetlock',
            'nama' => 'Akun Uji Lock',
            'role' => User::ROLE_ADMIN_PA,
            'password' => 'SandiBenar1',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post('/masuk', [
                'login' => 'targetlock',
                'password' => 'SalahTerus'.$i,
            ]);
            $res->assertSessionHasErrors('login');
        }

        // Percobaan ke-6 memakai password BENAR tetap wajib ditolak karena akun terkunci
        $blocked = $this->post('/masuk', [
            'login' => 'targetlock',
            'password' => 'SandiBenar1',
        ]);

        $blocked->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_wajib_ganti_sandi_awal_memaksa_redirect_dan_menolak_sandi_sama(): void
    {
        $user = User::create([
            'username' => 'baru.user',
            'nama' => 'User Baru',
            'role' => User::ROLE_ADMIN_PA,
            'password' => 'SandiAwal1',
            'aktif' => true,
            'wajib_ganti_sandi' => true,
        ]);

        $this->post('/masuk', [
            'login' => 'baru.user',
            'password' => 'SandiAwal1',
        ])->assertRedirect('/ganti-sandi');

        // Akses /beranda sebelum ganti sandi harus dipaksa kembali ke /ganti-sandi
        $this->get('/beranda')->assertRedirect('/ganti-sandi');

        // Menolak sandi baru yang sama dengan sandi lama
        $this->post('/ganti-sandi', [
            'password_baru' => 'SandiAwal1',
            'password_baru_confirmation' => 'SandiAwal1',
        ])->assertSessionHasErrors('password_baru');

        // Menolak sandi lemah (tanpa angka)
        $this->post('/ganti-sandi', [
            'password_baru' => 'hanyahurufsaja',
            'password_baru_confirmation' => 'hanyahurufsaja',
        ])->assertSessionHasErrors('password_baru');

        // Berhasil ganti dengan sandi valid
        $this->post('/ganti-sandi', [
            'password_baru' => 'SandiBaru2026',
            'password_baru_confirmation' => 'SandiBaru2026',
        ])->assertRedirect('/beranda');

        $user->refresh();
        $this->assertFalse($user->wajib_ganti_sandi);
        $this->assertTrue(Hash::check('SandiBaru2026', $user->password));
        $this->get('/beranda')->assertOk();
    }

    public function test_akun_dinonaktifkan_atau_session_version_berubah_langsung_memutus_sesi(): void
    {
        $user = User::create([
            'username' => 'sesi.uji',
            'nama' => 'Pengguna Sesi',
            'role' => User::ROLE_ADMIN_BPL,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
        ]);

        $this->post('/masuk', [
            'login' => 'sesi.uji',
            'password' => 'Rahasia123',
        ])->assertRedirect('/beranda');

        $this->get('/beranda')->assertOk();

        // Simulasikan Super Admin mereset sandi (session_version naik)
        $user->putuskanSemuaSesi();

        $this->get('/beranda')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_kader_lulus_sc_bisa_beralih_peran_instruktur_dan_otomatis_turun_saat_dinonaktifkan(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT UJI', 'kampus' => 'Kampus Uji', 'aktif' => true]);
        $kader = Kader::create([
            'nama' => 'Instruktur Uji',
            'nim' => '230001',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'kampus' => 'Kampus Uji',
            'fakultas' => 'Teknik',
            'jurusan' => 'Informatika',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $user = User::create([
            'username' => 'instruktur.uji',
            'nama' => $kader->nama,
            'role' => User::ROLE_KADER,
            'password' => 'Rahasia123',
            'aktif' => true,
            'wajib_ganti_sandi' => false,
            'kader_id' => $kader->id,
        ]);

        $this->post('/masuk', ['login' => 'instruktur.uji', 'password' => 'Rahasia123'])->assertRedirect('/beranda');

        // Beralih ke mode Instruktur → boleh melihat /kader
        $this->post('/beralih-peran', ['ke' => 'instruktur'])->assertRedirect('/beranda');
        $this->get('/kader')->assertOk();

        // Admin BPL menonaktifkan status instruktur → otomatis turun ke mode Kader (tidak boleh buka /kader)
        $kader->update(['instruktur_aktif' => false, 'instruktur_keterangan' => 'Cuti']);
        $this->get('/kader')->assertForbidden();
        $this->assertEquals('kader', session('peran_aktif'));
    }
}
