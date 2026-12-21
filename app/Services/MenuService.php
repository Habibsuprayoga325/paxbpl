<?php

namespace App\Services;

use App\Models\User;

/**
 * Definisi menu sidebar lengkap (Tahap 1–5) sesuai Flowchart Dashboard PA × BPL.
 * Seluruh menu aktif tanpa placeholder. Menu "Peserta LK I" muncul otomatis bagi Instruktur
 * yang tercantum dalam SK MoT aktif (mulai SK terbit hingga Laporan LK I disetujui).
 */
class MenuService
{
    /**
     * @return array<int, array{label: string, route: string, pattern: string, badge?: string}>
     */
    public static function untukPeran(
        string $peran,
        bool $punyaAksesMot = false,
        bool $punyaAksesIcKader = false,
        bool $punyaAksesIcInstruktur = false
    ): array {
        return match ($peran) {
            User::ROLE_SUPER_ADMIN => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Akun & hak akses', 'route' => 'akun.index', 'pattern' => 'akun.*'],
                ['label' => 'Master data', 'route' => 'master.index', 'pattern' => 'master.*'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Admin Surat', 'route' => 'workspace.admin', 'pattern' => 'workspace.admin*'],
                ['label' => 'Arsip dokumen', 'route' => 'arsip.index', 'pattern' => 'arsip.*'],
                ['label' => 'Log aktivitas', 'route' => 'log.index', 'pattern' => 'log.*'],
                ['label' => 'Backup & pemulihan', 'route' => 'backup.index', 'pattern' => 'backup.*'],
            ],
            User::ROLE_ADMIN_PA => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Tugas', 'route' => 'tugas.index', 'pattern' => 'tugas.*', 'badge' => 'tugas'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Admin Surat', 'route' => 'workspace.admin', 'pattern' => 'workspace.admin*'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*'],
                ['label' => 'Agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
                ['label' => 'Surat mandat training', 'route' => 'mandat.index', 'pattern' => 'mandat.*'],
                ['label' => 'Surat masuk', 'route' => 'surat-masuk.index', 'pattern' => 'surat-masuk.*'],
                ['label' => 'Arsip dokumen', 'route' => 'arsip.index', 'pattern' => 'arsip.*'],
                ['label' => 'Profil & struktur', 'route' => 'profil-bidang.index', 'pattern' => 'profil-bidang.*'],
            ],
            User::ROLE_ADMIN_BPL => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Tugas', 'route' => 'tugas.index', 'pattern' => 'tugas.*', 'badge' => 'tugas'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Admin Surat', 'route' => 'workspace.admin', 'pattern' => 'workspace.admin*'],
                ['label' => 'Internship Course', 'route' => 'ic.bpl.index', 'pattern' => 'ic.bpl.*'],
                ['label' => 'Data instruktur', 'route' => 'instruktur.index', 'pattern' => 'instruktur.*'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*'],
                ['label' => 'Surat mandat training', 'route' => 'mandat.index', 'pattern' => 'mandat.*'],
                ['label' => 'Agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
                ['label' => 'Arsip dokumen', 'route' => 'arsip.index', 'pattern' => 'arsip.*'],
                ['label' => 'Profil & struktur', 'route' => 'profil-bidang.index', 'pattern' => 'profil-bidang.*'],
            ],
            User::ROLE_KOMISARIAT => [
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Admin Surat', 'route' => 'workspace.admin', 'pattern' => 'workspace.admin*'],
                ['label' => 'Pengajuan LK I', 'route' => 'lk1.index', 'pattern' => 'lk1.*'],
                ['label' => 'Pendaftar LK I', 'route' => 'pendaftar-lk1.index', 'pattern' => 'pendaftar-lk1.*'],
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*'],
                ['label' => 'Agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
            ],
            User::ROLE_INSTRUKTUR => array_values(array_filter([
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
                ['label' => 'Absensi & nilai', 'route' => 'absensi.index', 'pattern' => 'absensi.*'],
                ['label' => 'Jadwal memandu', 'route' => 'jadwal-memandu.index', 'pattern' => 'jadwal-memandu.*'],
                $punyaAksesMot ? ['label' => 'Peserta LK I', 'route' => 'peserta-lk1.index', 'pattern' => 'peserta-lk1.*'] : null,
                $punyaAksesIcInstruktur ? ['label' => 'Internship Course', 'route' => 'ic.instruktur.index', 'pattern' => 'ic.instruktur.*'] : null,
                ['label' => 'Data kader', 'route' => 'kader.index', 'pattern' => 'kader.*'],
                ['label' => 'Riwayat pengelolaan', 'route' => 'riwayat-pengelolaan.index', 'pattern' => 'riwayat-pengelolaan.*'],
            ])),
            default => array_values(array_filter([ // kader
                ['label' => 'Beranda', 'route' => 'beranda', 'pattern' => 'beranda'],
                ['label' => 'Workspace', 'route' => 'workspace.index', 'pattern' => 'workspace.index|workspace.editor*'],
                ['label' => 'Agenda', 'route' => 'agenda.index', 'pattern' => 'agenda.*'],
                ['label' => 'Profil & biodata', 'route' => 'profil.show', 'pattern' => 'profil.*'],
                ['label' => 'Sertifikat', 'route' => 'sertifikat.saya', 'pattern' => 'sertifikat.saya'],
                ['label' => 'Follow up & upgrading', 'route' => 'follow-up.index', 'pattern' => 'follow-up.*'],
                ['label' => 'Surat mandat training', 'route' => 'mandat.index', 'pattern' => 'mandat.*'],
                $punyaAksesIcKader ? ['label' => 'Internship Course', 'route' => 'ic.kader.index', 'pattern' => 'ic.kader.*'] : null,
            ])),
        };
    }
}
