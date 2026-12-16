<?php

namespace App\Services;

use App\Models\User;

/**
 * Definisi menu sidebar per peran, 100% sinkron dengan Flowchart Dashboard PA × BPL.
 * Menu Tahap 2–5 ditampilkan dengan tanda tahap agar peta fitur terlihat jelas sejak awal.
 */
class MenuService
{
    /**
     * @return array<int, array{label: string, route?: string, pattern?: string, tahap?: int, ikon: string}>
     */
    public static function untukPeran(string $peran): array
    {
        return match ($peran) {
            User::ROLE_SUPER_ADMIN => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Akun & hak akses', 'route' => 'akun.index', 'pattern' => 'akun.*', 'ikon' => 'users'],
                ['label' => 'Master data', 'route' => 'master.index', 'pattern' => 'master.*', 'ikon' => 'database'],
                ['label' => 'Log aktivitas', 'route' => 'log.index', 'pattern' => 'log.*', 'ikon' => 'shield'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Arsip dokumen', 'tahap' => 5, 'ikon' => 'archive'],
                ['label' => 'Kop surat', 'tahap' => 5, 'ikon' => 'file'],
                ['label' => 'Backup & pemulihan', 'tahap' => 5, 'ikon' => 'hard-drive'],
            ],
            User::ROLE_ADMIN_PA => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*', 'ikon' => 'users'],
                ['label' => 'Input sertifikat', 'route' => 'sertifikat.create', 'pattern' => 'sertifikat.*', 'ikon' => 'award'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Tugas', 'tahap' => 2, 'ikon' => 'check-square'],
                ['label' => 'Agenda', 'tahap' => 3, 'ikon' => 'calendar'],
                ['label' => 'Surat mandat training', 'tahap' => 4, 'ikon' => 'mail'],
                ['label' => 'Surat masuk', 'tahap' => 4, 'ikon' => 'inbox'],
                ['label' => 'Arsip dokumen', 'tahap' => 5, 'ikon' => 'archive'],
                ['label' => 'Profil & struktur', 'tahap' => 5, 'ikon' => 'building'],
            ],
            User::ROLE_ADMIN_BPL => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Data instruktur', 'route' => 'instruktur.index', 'pattern' => 'instruktur.*', 'ikon' => 'star'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*', 'ikon' => 'users'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Tugas', 'tahap' => 2, 'ikon' => 'check-square'],
                ['label' => 'Template SK', 'tahap' => 2, 'ikon' => 'file'],
                ['label' => 'Jadwal pelatihan', 'tahap' => 2, 'ikon' => 'calendar'],
                ['label' => 'Agenda', 'tahap' => 3, 'ikon' => 'calendar'],
                ['label' => 'Surat mandat training', 'tahap' => 4, 'ikon' => 'mail'],
                ['label' => 'Arsip dokumen', 'tahap' => 5, 'ikon' => 'archive'],
                ['label' => 'Profil & struktur', 'tahap' => 5, 'ikon' => 'building'],
            ],
            User::ROLE_KOMISARIAT => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*', 'ikon' => 'users'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Pengajuan LK I', 'tahap' => 2, 'ikon' => 'file'],
                ['label' => 'Pendaftar LK I', 'tahap' => 2, 'ikon' => 'user-plus'],
                ['label' => 'Agenda', 'tahap' => 3, 'ikon' => 'calendar'],
            ],
            User::ROLE_INSTRUKTUR => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*', 'ikon' => 'users'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Jadwal memandu', 'tahap' => 3, 'ikon' => 'calendar'],
                ['label' => 'Absensi & nilai', 'tahap' => 3, 'ikon' => 'check-square'],
                ['label' => 'Agenda', 'tahap' => 3, 'ikon' => 'calendar'],
                ['label' => 'Riwayat pengelolaan', 'tahap' => 4, 'ikon' => 'award'],
            ],
            default => [ // kader
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda', 'ikon' => 'home'],
                ['label' => 'Profil & biodata', 'route' => 'profil.show', 'pattern' => 'profil.*', 'ikon' => 'user'],
                ['label' => 'Sertifikat', 'route' => 'sertifikat.saya', 'pattern' => 'sertifikat.saya', 'ikon' => 'award'],
                ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'pattern' => 'notifikasi.*', 'ikon' => 'bell'],
                ['label' => 'Follow up & upgrading', 'tahap' => 3, 'ikon' => 'chart'],
                ['label' => 'Agenda', 'tahap' => 3, 'ikon' => 'calendar'],
                ['label' => 'Surat mandat training', 'tahap' => 4, 'ikon' => 'mail'],
            ],
        };
    }
}
