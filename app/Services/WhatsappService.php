<?php

namespace App\Services;

use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Layanan pengiriman notifikasi otomatis ke WhatsApp pengguna berdasarkan nomor HP terdaftar.
 * Berjalan otomatis di latar belakang tanpa menu konfigurasi tambahan di dashboard:
 * - Default mengarah ke bridge lokal Baileys (wa-gateway di http://127.0.0.1:3001/send).
 * - Di VPS/produksi cukup isi WHATSAPP_ENDPOINT / WHATSAPP_TOKEN / WHATSAPP_PROVIDER pada .env.
 */
class WhatsappService
{
    public const PROVIDERS = [
        'webhook' => 'Gateway Lokal / Webhook VPS (Baileys / WAHA)',
        'fonnte' => 'Fonnte (api.fonnte.com)',
        'wablas' => 'Wablas',
        'log' => 'Simulasi Lokal (Log)',
    ];

    /**
     * @return array{aktif: bool, provider: string, endpoint: string, token: string, footer: string}
     */
    public function konfigurasi(): array
    {
        $aktif = (bool) config('pabpl.whatsapp.enabled', true);
        $token = trim((string) config('pabpl.whatsapp.token', ''));
        $provider = trim((string) config('pabpl.whatsapp.provider', ''));
        $endpoint = trim((string) config('pabpl.whatsapp.endpoint', 'http://127.0.0.1:3001/send'));

        if ($provider === '' || ! array_key_exists($provider, self::PROVIDERS)) {
            if ($token !== '' && $endpoint === '') {
                $provider = 'fonnte';
                $endpoint = 'https://api.fonnte.com/send';
            } else {
                $provider = 'webhook';
            }
        }

        if ($endpoint === '' || (in_array($provider, ['fonnte', 'wablas'], true) && str_contains($endpoint, '127.0.0.1:3001'))) {
            $endpoint = match ($provider) {
                'fonnte' => 'https://api.fonnte.com/send',
                'wablas' => 'https://pati.wablas.com/api/send-message',
                default => 'http://127.0.0.1:3001/send',
            };
        }

        return [
            'aktif' => $aktif,
            'provider' => $provider,
            'endpoint' => $endpoint,
            'token' => $token,
            'footer' => (string) config('pabpl.whatsapp.footer', 'Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi'),
        ];
    }

    public function kirimKeUser(User $user, string $pesan, ?string $tautan = null): ?WhatsappLog
    {
        $cfg = $this->konfigurasi();
        if (! $cfg['aktif']) {
            return null;
        }

        $nomor = $user->nomorWhatsapp();
        if ($nomor === null) {
            return null;
        }

        return $this->kirimKeNomor($nomor, $pesan, $user->id, $tautan, false, $cfg);
    }

    public function kirimKeNomor(
        string $nomorRaw,
        string $pesan,
        ?int $userId = null,
        ?string $tautan = null,
        bool $paksaUji = false,
        ?array $cfg = null
    ): WhatsappLog {
        $cfg ??= $this->konfigurasi();
        $nomor = User::normalisasiNomor($nomorRaw);

        if ($nomor === null) {
            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => mb_substr(trim($nomorRaw), 0, 30),
                'provider' => $cfg['provider'],
                'pesan' => $pesan,
                'status' => 'dilewati',
                'respons' => 'Nomor WhatsApp tidak valid atau terlalu pendek.',
                'created_at' => now(),
            ]);
        }

        if (! $paksaUji && ! $cfg['aktif']) {
            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $cfg['provider'],
                'pesan' => $pesan,
                'status' => 'dilewati',
                'respons' => 'Pengiriman WhatsApp sedang dinonaktifkan melalui konfigurasi lingkungan.',
                'created_at' => now(),
            ]);
        }

        $teksLengkap = $this->susunTeks($pesan, $tautan, $cfg['footer']);
        $provider = $cfg['provider'];

        if ($provider === 'log') {
            Log::info('[WhatsApp Simulasi] Pesan dicatat', ['nomor' => $nomor, 'pesan' => $teksLengkap]);

            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => 'log',
                'pesan' => $teksLengkap,
                'status' => 'simulasi',
                'respons' => 'Mode Simulasi Lokal — pesan dicatat di log aplikasi.',
                'created_at' => now(),
            ]);
        }

        $token = (string) ($cfg['token'] ?? '');
        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));

        if ($endpoint === '' || ! preg_match('#^https?://#i', $endpoint)) {
            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $provider,
                'pesan' => $teksLengkap,
                'status' => 'gagal',
                'respons' => 'URL Endpoint gateway WhatsApp tidak valid.',
                'created_at' => now(),
            ]);
        }

        try {
            $req = Http::timeout(10)->connectTimeout(2)->acceptJson();

            if ($provider === 'fonnte') {
                if ($token !== '') {
                    $req = $req->withHeaders(['Authorization' => $token]);
                }
                $res = $req->asForm()->post($endpoint, [
                    'target' => $nomor,
                    'message' => $teksLengkap,
                    'countryCode' => '62',
                ]);
            } elseif ($provider === 'wablas') {
                if ($token !== '') {
                    $req = $req->withHeaders(['Authorization' => $token]);
                }
                $res = $req->asForm()->post($endpoint, [
                    'phone' => $nomor,
                    'message' => $teksLengkap,
                ]);
            } else {
                if ($token !== '') {
                    $req = $req->withToken($token);
                }
                $urlTautan = $tautan && str_starts_with($tautan, '/')
                    ? rtrim((string) config('app.url'), '/').$tautan
                    : $tautan;
                $res = $req->post($endpoint, [
                    'phone' => $nomor,
                    'chatId' => $nomor.'@s.whatsapp.net',
                    'message' => $teksLengkap,
                    'text' => $teksLengkap,
                    'url' => $urlTautan,
                ]);
            }

            $bodyRingkas = mb_substr(trim((string) $res->body()), 0, 400);
            $sukses = $res->successful();

            if ($sukses) {
                $json = $res->json();
                if (is_array($json)) {
                    if (array_key_exists('status', $json) && $json['status'] === false) {
                        $sukses = false;
                    }
                    if (array_key_exists('ok', $json) && $json['ok'] === false) {
                        $sukses = false;
                    }
                }
            }

            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $provider,
                'pesan' => $teksLengkap,
                'status' => $sukses ? 'terkirim' : 'gagal',
                'respons' => 'HTTP '.$res->status().($bodyRingkas !== '' ? ' — '.$bodyRingkas : ''),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp Gateway] Gagal kirim', ['nomor' => $nomor, 'error' => $e->getMessage()]);

            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $provider,
                'pesan' => $teksLengkap,
                'status' => 'gagal',
                'respons' => mb_substr($e->getMessage(), 0, 380),
                'created_at' => now(),
            ]);
        }
    }

    private function susunTeks(string $pesan, ?string $tautan, string $footer): string
    {
        $baris = ['*Notifikasi Dashboard PA × BPL*', '', trim($pesan)];

        if ($tautan !== null && str_starts_with($tautan, '/')) {
            $base = rtrim((string) config('app.url'), '/');
            if ($base !== '') {
                $baris[] = '';
                $baris[] = 'Tautan: '.$base.$tautan;
            }
        }

        if (trim($footer) !== '') {
            $baris[] = '';
            $baris[] = '_'.trim($footer).'_';
        }

        return implode("\n", $baris);
    }
}
