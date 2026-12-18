<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Pengingat otomatis terjadwal sesuai Flowchart:
 * 1. Rakor I / II lewat 3 hari dari jadwal tanpa laporan → pengingat ke Komisariat & Admin PA (C2).
 * 2. Agenda aktif H-1 → pengingat konfirmasi kehadiran ke penerima yang belum konfirmasi (E1).
 * 3. Absensi Follow Up / Upgrading belum disahkan:
 *    - H+1 → pengingat ke pemateri / pembuat agenda.
 *    - Lewat H+3 → notifikasi pengawasan ke Admin PA.
 */
class KirimPengingatOtomatisCommand extends Command
{
    protected $signature = 'pabpl:kirim-pengingat';

    protected $description = 'Kirim pengingat otomatis Rakor (+3 hari), konfirmasi agenda (H-1), dan pengesahan absensi (H+1 / H+3)';

    public function handle(NotifikasiService $notifikasi): int
    {
        $hariIni = now()->toDateString();
        $terkirim = 0;

        // 1. Pengaman Rakor I & II (+3 hari tanpa laporan)
        $rakorList = PengajuanLk1::with('komisariat')
            ->whereIn('status', [PengajuanLk1::STATUS_RAKOR1_DISETUJUI, PengajuanLk1::STATUS_RAKOR2_DISETUJUI])
            ->get();

        foreach ($rakorList as $p) {
            $rkKe = $p->status === PengajuanLk1::STATUS_RAKOR1_DISETUJUI ? 1 : 2;
            $tglStr = $p->data["rakor{$rkKe}"]['tanggal'] ?? null;
            if (! $tglStr) {
                continue;
            }
            try {
                $tglRakor = Carbon::parse($tglStr)->startOfDay();
            } catch (\Throwable) {
                continue;
            }
            if (now()->startOfDay()->gte($tglRakor->copy()->addDays(3))) {
                $kunci = "ingat_rakor_{$p->id}_{$rkKe}_{$hariIni}";
                if (Cache::add($kunci, true, now()->addHours(23))) {
                    $namaKom = $p->komisariat?->nama ?? 'Komisariat';
                    $notifikasi->kirimKeKomisariat(
                        (int) $p->komisariat_id,
                        "Pengingat: sudah 3 hari sejak jadwal Rakor {$rkKe} ({$tglRakor->format('d/m/Y')}). Segera laporkan hasil Rakor atau jadwal pengganti.",
                        '/pengajuan-lk1'
                    );
                    $notifikasi->kirimKePeran(
                        User::ROLE_ADMIN_PA,
                        "Pengingat Rakor {$rkKe} {$namaKom} ({$tglRakor->format('d/m/Y')}): belum ada laporan setelah 3 hari. Anda dapat menindaklanjuti di menu Tugas.",
                        '/tugas'
                    );
                    $terkirim++;
                }
            }
        }

        // 2. Pengingat H-1 agenda ke penerima yang belum konfirmasi kehadiran
        $besok = now()->addDay()->toDateString();
        $agendaBesok = Agenda::with(['penerima.kader.akun'])
            ->where('status', Agenda::STATUS_TERBIT)
            ->where('minta_konfirmasi', true)
            ->whereDate('tanggal', $besok)
            ->get();

        foreach ($agendaBesok as $ag) {
            foreach ($ag->penerima->whereNull('konfirmasi') as $pen) {
                if ($ag->pemateri_kader_id && (int) $pen->kader_id === (int) $ag->pemateri_kader_id) {
                    continue;
                }
                if ($pen->kader?->akun) {
                    if ((int) $pen->kader->akun->id === (int) $ag->pembuat_id) {
                        continue;
                    }
                    $kunci = "ingat_h1_{$ag->id}_u{$pen->kader->akun->id}";
                    if (Cache::add($kunci, true, now()->addDays(2))) {
                        $notifikasi->kirimKeUser(
                            $pen->kader->akun->id,
                            "Pengingat H-1: agenda \"{$ag->judul}\" berlangsung besok ({$ag->tanggal?->format('d/m/Y')} {$ag->jam_mulai} WIB). Segera konfirmasi kehadiran Anda.",
                            '/agenda'
                        );
                        $terkirim++;
                    }
                } elseif (str_starts_with($pen->penerima_key, 'kom:')) {
                    $komId = (int) str_replace('kom:', '', $pen->penerima_key);
                    $kunci = "ingat_h1_{$ag->id}_k{$komId}";
                    if ($komId > 0 && Cache::add($kunci, true, now()->addDays(2))) {
                        $notifikasi->kirimKeKomisariat(
                            $komId,
                            "Pengingat H-1: agenda \"{$ag->judul}\" berlangsung besok ({$ag->tanggal?->format('d/m/Y')}). Segera konfirmasi kehadiran komisariat.",
                            '/agenda'
                        );
                        $terkirim++;
                    }
                }
            }
        }

        // 3. Pengingat pengesahan absensi Follow Up / Upgrading (H+1 ke pemateri/pembuat, lewat H+3 ke Admin PA)
        $agendaAbsensi = Agenda::with(['pemateriKader.akun'])
            ->whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
            ->where('status', Agenda::STATUS_TERBIT)
            ->whereNull('absensi_disahkan_at')
            ->whereDate('tanggal', '<=', now()->subDay()->toDateString())
            ->get();

        foreach ($agendaAbsensi as $ag) {
            // H+1: pengingat ke pemateri (atau pembuat agenda bila pemateri bukan instruktur)
            $kunciH1 = "ingat_absensi_h1_{$ag->id}_{$hariIni}";
            if (Cache::add($kunciH1, true, now()->addHours(23))) {
                $pesanH1 = "Pengingat pengesahan absensi: agenda \"{$ag->judul}\" ({$ag->tanggal?->format('d/m/Y')}) belum disahkan (batas H+3).";
                if ($ag->pemateriKader?->akun) {
                    $notifikasi->kirimKeUser($ag->pemateriKader->akun->id, $pesanH1, '/absensi-nilai?agenda_id='.$ag->id);
                } else {
                    $notifikasi->kirimKeUser((int) $ag->pembuat_id, $pesanH1, '/absensi-nilai?agenda_id='.$ag->id);
                }
                $terkirim++;
            }

            // Lewat H+3: beritahu Admin PA
            if ($ag->tanggal && now()->gt($ag->tanggal->copy()->addDays(3)->endOfDay())) {
                $kunciH3 = "ingat_absensi_h3_{$ag->id}_{$hariIni}";
                if (Cache::add($kunciH3, true, now()->addHours(23))) {
                    $notifikasi->kirimKePeran(
                        User::ROLE_ADMIN_PA,
                        "Peringatan H+3: absensi agenda \"{$ag->judul}\" ({$ag->tanggal->format('d/m/Y')}) telah melewati batas pengesahan H+3 dan belum disahkan.",
                        '/agenda'
                    );
                    $terkirim++;
                }
            }
        }

        $this->info("Pengingat otomatis selesai diproses ({$terkirim} kelompok notifikasi dikirim).");

        return self::SUCCESS;
    }
}
