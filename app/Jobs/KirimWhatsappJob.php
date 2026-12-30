<?php

namespace App\Jobs;

use App\Services\WhatsappService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Mengirim notifikasi WhatsApp secara asinkron lewat Laravel Queue worker (pabpl-queue)
 * agar pembuatan agenda massal, impor kader, dan aksi lainnya tidak pernah membuat
 * browser pengguna menunggu lama.
 */
class KirimWhatsappJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 20;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public string $nomor,
        public string $pesan,
        public ?int $userId = null,
        public ?string $tautan = null,
    ) {}

    public function handle(WhatsappService $whatsapp): void
    {
        $whatsapp->kirimKeNomor($this->nomor, $this->pesan, $this->userId, $this->tautan);
    }
}
