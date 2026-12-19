<?php

namespace App\Services;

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
            $this->wa()->kirimKeUser($user, $pesan, $tautan);
        }
    }

    public function kirimKePeran(string $role, string $pesan, ?string $tautan = null): void
    {
        $users = User::query()
            ->with('kader')
            ->where('role', $role)
            ->where('aktif', true)
            ->get();

        $now = now();
        $rows = $users->map(fn (User $u) => [
            'user_id' => $u->id,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => $now,
        ])->all();

        if ($rows !== []) {
            Notifikasi::insert($rows);
            foreach ($users as $u) {
                $this->wa()->kirimKeUser($u, $pesan, $tautan);
            }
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
}
