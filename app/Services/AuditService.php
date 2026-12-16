<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\Request;

class AuditService
{
    public function catat(Request $request, string $aksi, ?string $detail = null, ?User $aktor = null): void
    {
        $user = $aktor ?? $request->user();
        $peran = $user
            ? (string) ($request->attributes->get('peran_aktif') ?? $request->session()->get('peran_aktif', $user->role))
            : 'tamu';

        LogAktivitas::create([
            'user_id' => $user?->id,
            'username' => $user?->username ?? 'tamu',
            'nama' => $user?->nama ?? 'Pengunjung',
            'role' => $peran,
            'komisariat_id' => $user?->komisariatEfektifId(),
            'aksi' => $aksi,
            'detail' => $detail,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
            'created_at' => now(),
        ]);
    }
}
