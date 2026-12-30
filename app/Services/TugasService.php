<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\PengajuanLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\SuratMandat;
use App\Models\User;
use Illuminate\Support\Collection;

class TugasService
{
    /** @var array<string, array{total: int, kelompok: array<string, int>}> */
    private array $memoRingkasan = [];

    /**
     * Ringkasan tugas menunggu per kelompok untuk Admin PA atau Admin BPL (di-memoize per request).
     *
     * @return array{total: int, kelompok: array<string, int>}
     */
    public function ringkasan(string $peran): array
    {
        if (isset($this->memoRingkasan[$peran])) {
            return $this->memoRingkasan[$peran];
        }

        if ($peran === User::ROLE_ADMIN_PA) {
            $lk1 = PengajuanLk1::whereIn('status', PengajuanLk1::statusMenungguAdminPa())->count();
            $mandat = SuratMandat::whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA)->where('status', 'menunggu')->count();
            $absensi = $this->agendaAbsensiAdminQuery(User::ROLE_ADMIN_PA)->count();

            return $this->memoRingkasan[$peran] = [
                'total' => $lk1 + $mandat + $absensi,
                'kelompok' => [
                    'Tahapan LK I' => $lk1,
                    'Surat mandat (LK II–LPP)' => $mandat,
                    'Absensi Follow Up / Upgrading' => $absensi,
                ],
            ];
        }

        if ($peran === User::ROLE_ADMIN_BPL) {
            $sk = PengajuanLk1::where('status', PengajuanLk1::STATUS_MENUNGGU_SK)->count();
            $mandat = SuratMandat::where('jenjang', 'SC')->where('status', 'menunggu')->count();
            $agenda = Agenda::where('status', Agenda::STATUS_MENUNGGU_BPL)->count();
            $riwayat = RiwayatPengelolaan::where('status', 'menunggu')->count();
            $absensi = $this->agendaAbsensiAdminQuery(User::ROLE_ADMIN_BPL)->count();

            return $this->memoRingkasan[$peran] = [
                'total' => $sk + $mandat + $agenda + $riwayat + $absensi,
                'kelompok' => [
                    'Penerbitan SK MoT & Screener' => $sk,
                    'Surat mandat SC' => $mandat,
                    'Persetujuan agenda instruktur' => $agenda,
                    'Riwayat pengelolaan instruktur' => $riwayat,
                    'Absensi Follow Up / Upgrading' => $absensi,
                ],
            ];
        }

        return $this->memoRingkasan[$peran] = ['total' => 0, 'kelompok' => []];
    }

    /**
     * Agenda Follow Up / Upgrading yang pematerinya BUKAN instruktur, sehingga verifikasi absensinya
     * menjadi tugas pembuat agenda (Admin PA / Admin BPL) mulai hari H.
     */
    public function agendaAbsensiAdminQuery(string $role)
    {
        return Agenda::with(['pembuat', 'penerima.kader'])
            ->where('pembuat_role', $role)
            ->whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
            ->where('status', Agenda::STATUS_TERBIT)
            ->whereNull('pemateri_kader_id')
            ->whereNull('absensi_disahkan_at')
            ->whereDate('tanggal', '<=', now()->toDateString());
    }

    /**
     * Daftar pengajuan LK I aktif di mana kader instruktur ini tercantum dalam SK MoT.
     *
     * @return Collection<int, PengajuanLk1>
     */
    public function pengajuanMotAktifUntuk(int $kaderId): Collection
    {
        return PengajuanLk1::with(['komisariat', 'sk', 'pendaftar', 'penilaian'])
            ->whereIn('status', [
                PengajuanLk1::STATUS_BERJALAN,
                PengajuanLk1::STATUS_TINJAU_LAPORAN,
                PengajuanLk1::STATUS_REVISI_LAPORAN,
            ])
            ->get()
            ->filter(fn (PengajuanLk1 $p) => $p->peranInstrukturMot($kaderId) !== null)
            ->values();
    }

    public function punyaAksesMot(User $user): bool
    {
        if (! $user->kader_id || ! $user->bisaInstruktur()) {
            return false;
        }

        return $this->pengajuanMotAktifUntuk((int) $user->kader_id)->isNotEmpty();
    }
}
