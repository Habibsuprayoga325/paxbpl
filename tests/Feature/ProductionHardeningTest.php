<?php

namespace Tests\Feature;

use App\Services\WhatsappService;
use Database\Seeders\ContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_modern_hadir_di_respons_publik(): void
    {
        $res = $this->get('/');

        $res->assertOk();
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $res->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $this->assertStringContainsString('camera=()', (string) $res->headers->get('Permissions-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $res->headers->get('Content-Security-Policy'));
    }

    public function test_enkripsi_sesi_aktif_secara_bawaan_dan_proxy_tidak_wildcard(): void
    {
        $this->assertTrue((bool) config('session.encrypt'));

        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertIsString($bootstrap);
        $this->assertStringNotContainsString("trustProxies(at: '*')", $bootstrap);
        $this->assertStringContainsString("env('TRUSTED_PROXIES', '127.0.0.1,::1')", $bootstrap);
    }

    public function test_whatsapp_service_mengirim_bearer_token_ke_gateway_lokal_tanpa_dialihkan_ke_fonnte(): void
    {
        config([
            'pabpl.whatsapp.enabled' => true,
            'pabpl.whatsapp.provider' => '',
            'pabpl.whatsapp.endpoint' => 'http://127.0.0.1:3001/send',
            'pabpl.whatsapp.token' => 'rahasia-gateway-lokal-123456',
        ]);

        Http::fake([
            'http://127.0.0.1:3001/send' => Http::response(['ok' => true, 'jid' => '628123456789@s.whatsapp.net'], 200),
        ]);

        $svc = app(WhatsappService::class);
        $cfg = $svc->konfigurasi();
        $this->assertSame('webhook', $cfg['provider']);
        $this->assertSame('http://127.0.0.1:3001/send', $cfg['endpoint']);

        $log = $svc->kirimKeNomor('08123456789', 'Uji token gateway');
        $this->assertSame('terkirim', $log->status);
        $this->assertSame('webhook', $log->provider);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://127.0.0.1:3001/send'
                && $request->hasHeader('Authorization', 'Bearer rahasia-gateway-lokal-123456');
        });
    }

    public function test_contoh_seeder_menolak_eksekusi_pada_lingkungan_produksi(): void
    {
        $envSebelumnya = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('ContohSeeder dilarang keras dijalankan di environment production');
            (new ContohSeeder)->run();
        } finally {
            $this->app['env'] = $envSebelumnya;
        }
    }

    public function test_artefak_deploy_vps_memenuhi_semua_daftar_periksa_pra_online(): void
    {
        $nginx = file_get_contents(base_path('deploy/nginx-pabpl.conf'));
        $phpIni = file_get_contents(base_path('deploy/php-pabpl.ini'));
        $backup = file_get_contents(base_path('deploy/backup-vps.sh'));
        $setup = file_get_contents(base_path('deploy/setup-vps-ubuntu24.sh'));
        $waUnit = file_get_contents(base_path('deploy/pabpl-wa-gateway.service'));

        $this->assertStringContainsString('client_max_body_size 25M;', $nginx);
        $this->assertStringContainsString('upload_max_filesize = 10M', $phpIni);
        $this->assertStringContainsString('post_max_size = 25M', $phpIni);
        $this->assertStringContainsString('memory_limit = 256M', $phpIni);
        $this->assertStringContainsString('LOCAL_RETENTION_DAYS="${LOCAL_RETENTION_DAYS:-7}"', $backup);
        $this->assertStringContainsString('RCLONE_REMOTE', $backup);
        $this->assertStringContainsString('artisan schedule:run', $setup);
        $this->assertStringContainsString('ufw allow 22/tcp', $setup);
        $this->assertStringContainsString('unattended-upgrades', $setup);
        $this->assertStringContainsString('NoNewPrivileges=true', $waUnit);
        $this->assertFileExists(base_path('deploy/restore-test.sh'));
        $this->assertFileExists(base_path('deploy/deploy-vps.sh'));
        $this->assertFileExists(base_path('deploy/pabpl-worker.service'));
        $this->assertFileExists(base_path('deploy/PANDUAN_DEPLOY_VPS.md'));
    }
}
