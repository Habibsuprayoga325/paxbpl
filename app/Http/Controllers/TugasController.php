<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\PengajuanLk1;
use App\Models\RiwayatPengelolaan;
use App\Models\SuratMandat;
use App\Models\User;
use App\Services\TugasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kotak verifikasi terpusat untuk Admin PA dan Admin BPL.
 * Sesuai Flowchart: seluruh keputusan verifikasi admin berada di menu Tugas dengan keterangan "Untuk apa".
 */
class TugasController extends Controller
{
    public function __construct(private TugasService $tugasService) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($peran === User::ROLE_ADMIN_PA) {
            $pengajuanLk1 = PengajuanLk1::with(['komisariat', 'dokumenTahap.berkas', 'sk', 'skKelulusanBerkas'])
                ->whereIn('status', PengajuanLk1::statusMenungguAdminPa())
                ->orderBy('updated_at')
                ->get();

            // Pengaman Rakor I & II (Flowchart C2): Rakor yang sudah disetujui dapat ditandai tidak terlaksana oleh Admin PA
            $rakorBerjalan = PengajuanLk1::with('komisariat')
                ->whereIn('status', [PengajuanLk1::STATUS_RAKOR1_DISETUJUI, PengajuanLk1::STATUS_RAKOR2_DISETUJUI])
                ->orderBy('updated_at')
                ->get();

            $mandatPa = SuratMandat::with(['kader.komisariat'])
                ->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA)
                ->where('status', 'menunggu')
                ->orderBy('created_at')
                ->get();

            $absensiAgenda = $this->tugasService->agendaAbsensiAdminQuery(User::ROLE_ADMIN_PA)
                ->orderBy('tanggal')
                ->get();

            $ringkasan = $this->tugasService->ringkasan(User::ROLE_ADMIN_PA);

            return view('tugas.index', compact('peran', 'ringkasan', 'pengajuanLk1', 'rakorBerjalan', 'mandatPa', 'absensiAgenda'));
        }

        // Admin BPL
        $menungguSk = PengajuanLk1::with(['komisariat', 'dokumenTahap.berkas', 'sk.pdfBerkas', 'sk.docxBerkas'])
            ->where('status', PengajuanLk1::STATUS_MENUNGGU_SK)
            ->orderBy('updated_at')
            ->get();

        $mandatSc = SuratMandat::with(['kader.komisariat'])
            ->where('jenjang', 'SC')
            ->where('status', 'menunggu')
            ->orderBy('created_at')
            ->get();

        $agendaInstruktur = Agenda::with(['pembuat', 'pemateriKader', 'lampiran'])
            ->where('status', Agenda::STATUS_MENUNGGU_BPL)
            ->orderBy('tanggal')
            ->get();

        $riwayatMenunggu = RiwayatPengelolaan::with(['kader.komisariat', 'skBerkas'])
            ->where('status', 'menunggu')
            ->orderBy('created_at')
            ->get();

        $absensiAgenda = $this->tugasService->agendaAbsensiAdminQuery(User::ROLE_ADMIN_BPL)
            ->orderBy('tanggal')
            ->get();

        $instrukturAktif = Kader::with('komisariat')
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->orderBy('nama')
            ->get();

        $ringkasan = $this->tugasService->ringkasan(User::ROLE_ADMIN_BPL);

        return view('tugas.index', compact(
            'peran',
            'ringkasan',
            'menungguSk',
            'mandatSc',
            'agendaInstruktur',
            'riwayatMenunggu',
            'absensiAgenda',
            'instrukturAktif'
        ));
    }
}
