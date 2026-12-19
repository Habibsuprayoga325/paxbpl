<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\NotifikasiService;
use App\Services\WhatsappService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappNotifikasiTest extends TestCase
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

    public function test_normalisasi_nomor_dan_pengiriman_notifikasi_whatsapp_otomatis(): void
    {
        $this->assertSame('6281234567890', User::normalisasiNomor('0812-3456-7890'));
        $this->assertSame('6281234567890', User::normalisasiNomor('+62 812 3456 7890'));
        $this->assertSame('6285711223344', User::normalisasiNomor('85711223344'));
        $this->assertNull(User::normalisasiNomor('12345'));

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN, ['no_hp' => '081200001111']);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA, ['no_hp' => '081399998888']);
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $kader = Kader::create([
            'nama' => 'Rizky Kader',
            'nim' => '24100009',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '085612345678',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // 1. RBAC: hanya Super Admin dapat mengakses /whatsapp-gateway
        $this->actingAs($sa)->get('/whatsapp-gateway')->assertOk()->assertSee('Notifikasi WhatsApp Otomatis');
        $this->actingAs($pa)->get('/whatsapp-gateway')->assertForbidden();
        $this->actingAs($uKader)->get('/whatsapp-gateway')->assertForbidden();

        // 2. Super Admin dapat menyimpan nomor WA pada akun via menu Akun
        $this->actingAs($sa)->put("/akun/{$pa->id}", [
            'nama' => 'Admin PA Utama',
            'email' => 'adminpa@hmi.or.id',
            'no_hp' => '081294930927',
            'role' => User::ROLE_ADMIN_PA,
        ])->assertRedirect('/akun');
        $this->assertSame('6281294930927', $pa->fresh()->nomorWhatsapp());

        // 3. Aktifkan gateway Fonnte + token terenkripsi AES-256 -> kirim otomatis lewat NotifikasiService
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['12345']], 200),
        ]);

        $this->actingAs($sa)->post('/whatsapp-gateway', [
            'aktif' => 1,
            'provider' => 'fonnte',
            'endpoint' => 'https://api.fonnte.com/send',
            'token' => 'TOKEN-RAHASIA-FONNTE-123',
            'footer' => 'Dashboard PA × BPL Bekasi',
        ])->assertRedirect('/whatsapp-gateway');

        $rawSetting = Pengaturan::where('kunci', WhatsappService::KUNCI_PENGATURAN)->first()?->nilai;
        $this->assertNotEmpty($rawSetting['token_terenkripsi']);
        $this->assertNotSame('TOKEN-RAHASIA-FONNTE-123', $rawSetting['token_terenkripsi']);

        // Notifikasi sistem ke Kader (mengambil hp dari tabel kader) -> otomatis kirim ke WA 6285612345678
        app(NotifikasiService::class)->kirimKeUser($uKader->id, 'Agenda Follow Up baru telah dijadwalkan.', '/agenda');
        // Notifikasi ke peran Admin PA -> otomatis kirim ke WA 6281294930927
        app(NotifikasiService::class)->kirimKePeran(User::ROLE_ADMIN_PA, 'Permohonan surat mandat baru masuk.', '/tugas');

        Http::assertSentCount(2);
        $this->assertDatabaseHas('whatsapp_logs', [
            'user_id' => $uKader->id,
            'nomor' => '6285612345678',
            'provider' => 'fonnte',
            'status' => 'terkirim',
        ]);
        $this->assertDatabaseHas('whatsapp_logs', [
            'user_id' => $pa->id,
            'nomor' => '6281294930927',
            'provider' => 'fonnte',
            'status' => 'terkirim',
        ]);

        // 4. Uji Kirim Manual Mode Simulasi Lokal
        $this->actingAs($sa)->post('/whatsapp-gateway', [
            'aktif' => 1,
            'provider' => 'log',
            'footer' => 'Uji Lokal',
        ])->assertRedirect('/whatsapp-gateway');

        $this->actingAs($sa)->post('/whatsapp-gateway/uji', [
            'nomor_uji' => '081211223344',
            'pesan_uji' => 'Tes notifikasi WhatsApp lokal.',
        ])->assertRedirect('/whatsapp-gateway');

        $this->assertDatabaseHas('whatsapp_logs', [
            'nomor' => '6281211223344',
            'provider' => 'log',
            'status' => 'simulasi',
        ]);
        $this->assertGreaterThanOrEqual(3, WhatsappLog::count());
    }
}
