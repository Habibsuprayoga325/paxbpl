<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Layanan pengiriman notifikasi otomatis ke WhatsApp pengguna berdasarkan nomor HP terdaftar.
 * Mendukung multi-gateway: Fonnte, Wablas, Custom Webhook VPS (WAHA / Baileys / Evolution API),
 * serta Mode Simulasi Lokal (log) untuk pengujian tanpa kredensial eksternal.
 */
class WhatsappService
{
    public const KUNCI_PENGATURAN = 'WHATSAPP_GATEWAY';

    public const PROVIDERS = [
        'fonnte' => 'Fonnte (api.fonnte.com)',
        'wablas' => 'Wablas',
        'webhook' => 'Webhook VPS (WAHA / Baileys / Custom)',
        'log' => 'Simulasi Lokal (Catat Log Uji)',
    ];

    /**
     * @return array{aktif: bool, provider: string, endpoint: string, punya_token: bool, footer: string}
     */
    public function konfigurasi(): array
    {
        $saved = Pengaturan::where('kunci', self::KUNCI_PENGATURAN)->first()?->nilai ?? [];

        $provider = (string) ($saved['provider'] ?? env('WHATSAPP_PROVIDER', 'log'));
        if (! array_key_exists($provider, self::PROVIDERS)) {
            $provider = 'log';
        }

        $endpointDefault = match ($provider) {
            'fonnte' => 'https://api.fonnte.com/send',
            'wablas' => 'https://pati.wablas.com/api/send-message',
            default => '',
        };

        $endpoint = trim((string) ($saved['endpoint'] ?? env('WHATSAPP_ENDPOINT', $endpointDefault)));
        if ($endpoint === '' && $endpointDefault !== '') {
            $endpoint = $endpointDefault;
        }

        $punyaToken = ! empty($saved['token_terenkripsi']) || trim((string) env('WHATSAPP_TOKEN', '')) !== '';

        return [
            'aktif' => array_key_exists('aktif', $saved)
                ? (bool) $saved['aktif']
                : filter_var(env('WHATSAPP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
            'provider' => $provider,
            'endpoint' => $endpoint,
            'punya_token' => $punyaToken,
            'footer' => (string) ($saved['footer'] ?? 'Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi'),
        ];
    }

    public function simpanKonfigurasi(array $data, User $aktor): void
    {
        $lama = Pengaturan::where('kunci', self::KUNCI_PENGATURAN)->first()?->nilai ?? [];

        $provider = array_key_exists((string) ($data['provider'] ?? ''), self::PROVIDERS)
            ? (string) $data['provider']
            : 'log';

        $tokenEnc = $lama['token_terenkripsi'] ?? null;
        if (! empty($data['hapus_token'])) {
            $tokenEnc = null;
        } elseif (! empty($data['token']) && trim((string) $data['token']) !== '') {
            $tokenEnc = Crypt::encryptString(trim((string) $data['token']));
        }

        $endpoint = trim((string) ($data['endpoint'] ?? ''));
        if ($endpoint === '' && $provider === 'fonnte') {
            $endpoint = 'https://api.fonnte.com/send';
        }

        Pengaturan::updateOrCreate(
            ['kunci' => self::KUNCI_PENGATURAN],
            [
                'nilai' => [
                    'aktif' => (bool) ($data['aktif'] ?? false),
                    'provider' => $provider,
                    'endpoint' => $endpoint,
                    'token_terenkripsi' => $tokenEnc,
                    'footer' => trim((string) ($data['footer'] ?? 'Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi')),
                    'diperbarui_at' => now()->toIso8601String(),
                ],
                'updated_by' => $aktor->id,
            ]
        );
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
                'respons' => 'Pengiriman WhatsApp otomatis sedang dinonaktifkan.',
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
                'respons' => 'Mode Simulasi Lokal — pesan tidak dikirim ke jaringan luar.',
                'created_at' => now(),
            ]);
        }

        $token = $this->ambilToken();
        $endpoint = trim($cfg['endpoint']);
        if ($endpoint === '') {
            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $provider,
                'pesan' => $teksLengkap,
                'status' => 'gagal',
                'respons' => 'URL Endpoint gateway WhatsApp belum diisi.',
                'created_at' => now(),
            ]);
        }

        // Validasi keamanan URL (tolak skema non-http/https)
        if (! preg_match('#^https?://#i', $endpoint)) {
            return WhatsappLog::create([
                'user_id' => $userId,
                'nomor' => $nomor,
                'provider' => $provider,
                'pesan' => $teksLengkap,
                'status' => 'gagal',
                'respons' => 'URL Endpoint harus diawali http:// atau https://.',
                'created_at' => now(),
            ]);
        }

        try {
            $req = Http::timeout(4)->connectTimeout(2)->acceptJson();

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
                // Custom Webhook VPS (WAHA / Baileys / Evolution API / n8n)
                if ($token !== '') {
                    $req = $req->withToken($token);
                }
                $urlTautan = $tautan && str_starts_with($tautan, '/')
                    ? rtrim((string) config('app.url'), '/').$tautan
                    : $tautan;
                $res = $req->post($endpoint, [
                    'phone' => $nomor,
                    'chatId' => $nomor.'@c.us',
                    'message' => $teksLengkap,
                    'text' => $teksLengkap,
                    'url' => $urlTautan,
                ]);
            }

            $bodyRingkas = mb_substr(trim((string) $res->body()), 0, 400);
            $sukses = $res->successful();

            // Fonnte dapat mengembalikan HTTP 200 dengan {"status":false,"reason":"..."}
            if ($sukses && $provider === 'fonnte') {
                $json = $res->json();
                if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
                    $sukses = false;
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

    private function ambilToken(): string
    {
        $saved = Pengaturan::where('kunci', self::KUNCI_PENGATURAN)->first()?->nilai ?? [];
        if (! empty($saved['token_terenkripsi'])) {
            try {
                return trim(Crypt::decryptString((string) $saved['token_terenkripsi']));
            } catch (\Throwable) {
                return '';
            }
        }

        return trim((string) env('WHATSAPP_TOKEN', ''));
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
