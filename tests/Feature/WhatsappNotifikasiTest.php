<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\User;
use App\Models\WhatsappLog;
use App\Services\NotifikasiService;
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

    public function test_notifikasi_whatsapp_otomatis_tanpa_menu_dashboard(): void
    {
        $this->assertSame('6281234567890', User::normalisasiNomor('0812-3456-7890'));
        $this->assertSame('6281234567890', User::normalisasiNomor('+62 812 3456 7890'));
        $this->assertSame('62878460782', User::normalisasiNomor('0878460782'));
        $this->assertSame('6287846073782', User::normalisasiNomor('087846073782'));
        $this->assertNull(User::normalisasiNomor('12345'));

        $sa = $this->buatUser(User::ROLE_SUPER_ADMIN, ['no_hp' => '081200001111']);
        $pa = $this->buatUser(User::ROLE_ADMIN_PA, ['no_hp' => '081294930927']);
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $kader = Kader::create([
            'nama' => 'Fajar Ramadhan',
            'nim' => '24100009',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '087846073782',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        $uKader = $this->buatUser(User::ROLE_KADER, ['kader_id' => $kader->id]);

        // 1. Tidak ada menu baru Notifikasi WhatsApp di sidebar Super Admin & rute /whatsapp-gateway dihapus
        $this->actingAs($sa)->get('/beranda')
            ->assertOk()
            ->assertDontSee('Notifikasi WhatsApp');
        $this->actingAs($sa)->get('/whatsapp-gateway')->assertNotFound();

        // 2. Pengiriman otomatis langsung aktif ke bridge lokal (tanpa konfigurasi menu apapun)
        config([
            'pabpl.whatsapp.enabled' => true,
            'pabpl.whatsapp.provider' => '',
            'pabpl.whatsapp.endpoint' => 'http://127.0.0.1:3001/send',
            'pabpl.whatsapp.token' => '',
        ]);

        Http::fake([
            'http://127.0.0.1:3001/send' => Http::response(['ok' => true, 'jid' => '6287846073782@s.whatsapp.net'], 200),
        ]);

        app(NotifikasiService::class)->kirimKeUser($uKader->id, 'Agenda Follow Up baru telah dijadwalkan.', '/agenda');
        app(NotifikasiService::class)->kirimKePeran(User::ROLE_ADMIN_PA, 'Permohonan surat mandat baru masuk.', '/tugas');

        Http::assertSentCount(2);
        $this->assertDatabaseHas('whatsapp_logs', [
            'user_id' => $uKader->id,
            'nomor' => '6287846073782',
            'provider' => 'webhook',
            'status' => 'terkirim',
        ]);
        $this->assertDatabaseHas('whatsapp_logs', [
            'user_id' => $pa->id,
            'nomor' => '6281294930927',
            'provider' => 'webhook',
            'status' => 'terkirim',
        ]);

        // 3. Perintah CLI wa:uji langsung mengirim ke nomor uji
        $this->artisan('wa:uji', ['nomor' => '0878460782', 'pesan' => 'Tes WA otomatis'])
            ->assertSuccessful();
        $this->assertDatabaseHas('whatsapp_logs', [
            'nomor' => '62878460782',
            'status' => 'terkirim',
        ]);
        $this->assertSame(3, WhatsappLog::count());
    }

    public function test_agenda_instruktur_disetujui_bpl_tampil_di_menu_agenda_dan_beranda_mode_kader(): void
    {
        $kom = Komisariat::create(['nomor' => 1, 'nama' => 'KOMISARIAT PELITA BANGSA', 'kampus' => 'UPB', 'aktif' => true]);
        $bpl = $this->buatUser(User::ROLE_ADMIN_BPL);

        $kaderFajar = Kader::create([
            'nama' => 'Fajar Ramadhan',
            'nim' => '24100010',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '087846073782',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
            'is_instruktur' => true,
            'instruktur_aktif' => true,
        ]);
        $uFajar = $this->buatUser(User::ROLE_KADER, ['nama' => 'Fajar Ramadhan', 'kader_id' => $kaderFajar->id]);

        $kaderLain = Kader::create([
            'nama' => 'Rizky Pratama',
            'nim' => '24100011',
            'jenis_kelamin' => 'L',
            'alamat' => 'Bekasi',
            'hp' => '081234567891',
            'kampus' => 'UPB',
            'fakultas' => 'Teknik',
            'jurusan' => 'TI',
            'komisariat_id' => $kom->id,
            'status' => 'aktif',
        ]);
        $this->buatUser(User::ROLE_KADER, ['nama' => 'Rizky Pratama', 'kader_id' => $kaderLain->id]);

        // Fajar beralih ke mode Instruktur lalu membuat agenda Follow Up
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_INSTRUKTUR])->post('/agenda', [
            'jenis' => Agenda::JENIS_FOLLOW_UP,
            'sub' => 'SPI dan SPH',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:30',
            'tempat' => 'Sekretariat HMI',
            'pemateri_tipe' => 'instruktur',
            'pemateri_kader_id' => $kaderFajar->id,
            'sasaran_tipe' => 'semua_kader',
            'minta_konfirmasi' => 1,
        ])->assertRedirect();

        $agenda = Agenda::firstOrFail();
        $this->assertSame(Agenda::STATUS_MENUNGGU_BPL, $agenda->status);

        // Admin BPL menyetujui agenda
        $this->actingAs($bpl)->post("/agenda/{$agenda->id}/tinjau-bpl", [
            'keputusan' => 'setuju',
        ])->assertRedirect();
        $this->assertSame(Agenda::STATUS_TERBIT, $agenda->fresh()->status);

        // Fajar membuka /agenda & /beranda pada mode default (Kader): agenda HARUS tampil & TANPA kotak konfirmasi peserta
        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_KADER])
            ->get('/agenda')
            ->assertOk()
            ->assertSee('Follow Up: SPI dan SPH')
            ->assertDontSee('Status konfirmasi Anda')
            ->assertDontSee('Apakah kamu yakin akan hadir?');

        $this->actingAs($uFajar)->withSession(['peran_aktif' => User::ROLE_KADER])
            ->get('/beranda')
            ->assertOk()
            ->assertSee('Follow Up: SPI dan SPH');
    }
}
