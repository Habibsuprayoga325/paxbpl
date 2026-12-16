<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;

class NotifikasiService
{
    public function kirimKeUser(int $userId, string $pesan, ?string $tautan = null): void
    {
        Notifikasi::create([
            'user_id' => $userId,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => now(),
        ]);
    }

    public function kirimKePeran(string $role, string $pesan, ?string $tautan = null): void
    {
        $ids = User::query()
            ->where('role', $role)
            ->where('aktif', true)
            ->pluck('id');

        $rows = $ids->map(fn (int $id) => [
            'user_id' => $id,
            'pesan' => $pesan,
            'tautan' => $tautan,
            'created_at' => now(),
        ])->all();

        if ($rows !== []) {
            Notifikasi::insert($rows);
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
