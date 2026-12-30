<?php

namespace App\Services;

use App\Jobs\KirimWhatsappJob;
use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    public function __construct(
        private ?WhatsappService $whatsapp = null,
    ) {}

    private function wa(): WhatsappService
    {
        return $this->whatsapp ?? app(WhatsappService::class);
    }

    public function kirimKeUser(int $userId, string $pesan, ?string $tautan = null): void
    {
        Notifikasi::create([
            'user_id' => $userId,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => now(),
        ]);

        $user = User::with('kader')->find($userId);
        if ($user && $user->aktif) {
            $this->antrekanWhatsapp($user, $pesan, $tautan);
        }
    }

    /**
     * Kirim notifikasi secara massal (1 batch INSERT + antrean WhatsApp asinkron)
     * agar pengiriman ke ratusan kader berlangsung instan tanpa menghambat respons HTTP.
     *
     * @param  array<int, int>  $userIds
     */
    public function kirimKeBanyakUser(array $userIds, string $pesan, ?string $tautan = null): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($ids === []) {
            return;
        }

        $users = User::query()
            ->with('kader')
            ->whereIn('id', $ids)
            ->where('aktif', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        $now = now();
        $rows = $users->map(fn (User $u) => [
            'user_id' => $u->id,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 250) as $chunk) {
            Notifikasi::insert($chunk);
        }

        $cfg = $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return;
        }

        foreach ($users as $u) {
            $this->antrekanWhatsapp($u, $pesan, $tautan, $cfg);
        }
    }

    public function kirimKePeran(string $role, string $pesan, ?string $tautan = null): void
    {
        $users = User::query()
            ->with('kader')
            ->where('role', $role)
            ->where('aktif', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        $now = now();
        $rows = $users->map(fn (User $u) => [
            'user_id' => $u->id,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 250) as $chunk) {
            Notifikasi::insert($chunk);
        }

        $cfg = $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return;
        }

        foreach ($users as $u) {
            $this->antrekanWhatsapp($u, $pesan, $tautan, $cfg);
        }
    }

    public function kirimKeKomisariat(int $komisariatId, string $pesan, ?string $tautan = null): void
    {
        $user = User::query()
            ->where('role', User::ROLE_KOMISARIAT)
            ->where('komisariat_id', $komisariatId)
            ->where('aktif', true)
            ->first();

        if ($user) {
            $this->kirimKeUser($user->id, $pesan, $tautan);
        }
    }

    /**
     * @param  array<string, mixed>|null  $cfg
     */
    private function antrekanWhatsapp(User $user, string $pesan, ?string $tautan = null, ?array $cfg = null): void
    {
        $cfg ??= $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return;
        }

        $nomor = $user->nomorWhatsapp();
        if ($nomor === null) {
            return;
        }

        // Di lingkungan produksi (QUEUE_CONNECTION=database), job dikirim di latar belakang oleh pabpl-queue.
        // Di pengujian otomatis (QUEUE_CONNECTION=sync), job langsung dieksekusi sinkron sehingga test tetap konsisten.
        KirimWhatsappJob::dispatch($nomor, $pesan, $user->id, $tautan)->afterCommit();
    }
}
