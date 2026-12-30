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
            $terkirim = $this->antrekanWhatsapp($user, $pesan, $tautan);
            if ($terkirim === null && in_array($user->role, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                $this->antrekanWhatsappPenerimaPeran($user->role, $pesan, $tautan, [], $user->id);
            }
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

        if ($users->isNotEmpty()) {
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
        }

        $cfg = $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return;
        }

        $sudahDikirim = [];
        foreach ($users as $u) {
            $no = $this->antrekanWhatsapp($u, $pesan, $tautan, $cfg);
            if ($no !== null) {
                $sudahDikirim[$no] = true;
            }
        }

        if (in_array($role, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
            $fallbackUserId = $users->first()?->id;
            $this->antrekanWhatsappPenerimaPeran($role, $pesan, $tautan, $sudahDikirim, $fallbackUserId, $cfg);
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
    private function antrekanWhatsapp(User $user, string $pesan, ?string $tautan = null, ?array $cfg = null): ?string
    {
        $cfg ??= $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return null;
        }

        $nomor = $user->nomorWhatsapp();
        if ($nomor === null) {
            return null;
        }

        // Di lingkungan produksi (QUEUE_CONNECTION=database), job dikirim di latar belakang oleh pabpl-queue.
        // Di pengujian otomatis (QUEUE_CONNECTION=sync), job langsung dieksekusi sinkron sehingga test tetap konsisten.
        KirimWhatsappJob::dispatch($nomor, $pesan, $user->id, $tautan)->afterCommit();

        return $nomor;
    }

    /**
     * Kirim notifikasi WhatsApp tambahan ke penerima resmi Admin PA / Admin BPL yang ditetapkan Super Admin
     * (dengan deduplikasi nomor agar tidak terkirim ganda).
     *
     * @param  array<string, bool>  $sudahDikirim
     * @param  array<string, mixed>|null  $cfg
     */
    private function antrekanWhatsappPenerimaPeran(
        string $role,
        string $pesan,
        ?string $tautan = null,
        array $sudahDikirim = [],
        ?int $fallbackUserId = null,
        ?array $cfg = null
    ): void {
        $cfg ??= $this->wa()->konfigurasi();
        if (! $cfg['aktif']) {
            return;
        }

        foreach ($this->wa()->nomorPenerimaPeran($role) as $penerima) {
            $nomor = (string) ($penerima['nomor'] ?? '');
            if ($nomor === '' || isset($sudahDikirim[$nomor])) {
                continue;
            }
            $sudahDikirim[$nomor] = true;
            $targetUserId = ! empty($penerima['user_id']) ? (int) $penerima['user_id'] : $fallbackUserId;
            KirimWhatsappJob::dispatch($nomor, $pesan, $targetUserId, $tautan)->afterCommit();
        }
    }
}
