<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PendaftarLk1;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\ProfilBidang;
use App\Models\User;
use App\Services\DirektoriPublikService;
use App\Services\GaleriPublikService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublikController extends Controller
{
    public function __construct(
        private DirektoriPublikService $direktoriPublik,
        private GaleriPublikService $galeriPublik,
    ) {}

    public function index(Request $request): View
    {
        $totalKader = Kader::where('status', 'aktif')->count();
        $totalInstruktur = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $totalKomisariat = Komisariat::where('aktif', true)->count();

        $profilPa = ProfilBidang::find('pa');
        $profilBpl = ProfilBidang::find('bpl');
        $pengurusPa = Pengurus::with(['kader.foto', 'foto'])->where('bidang', 'pa')->orderBy('urutan')->get();
        $pengurusBpl = Pengurus::with(['kader.foto', 'foto'])->where('bidang', 'bpl')->orderBy('urutan')->get();
        $kontakPublik = Pengaturan::where('kunci', 'KONTAK_PUBLIK')->first()?->nilai ?? [];

        // C2b: Agenda Kegiatan LK I yang sedang membuka pendaftaran publik
        $agendaLk1Terbuka = PengajuanLk1::with('komisariat')
            ->whereNotNull('tanggal_mulai')
            ->orderBy('tanggal_mulai')
            ->get()
            ->filter(fn (PengajuanLk1 $p) => $p->pendaftaranTerbuka())
            ->values();

        // Cek status pendaftaran LK I berdasarkan NIM
        $cekNim = trim((string) $request->query('cek_nim', ''));
        $hasilCekNim = $cekNim !== ''
            ? PendaftarLk1::with(['pengajuan.komisariat'])
                ->whereRaw('LOWER(nim) = ?', [mb_strtolower($cekNim)])
                ->orderByDesc('created_at')
                ->get()
            : collect();

        // Jadwal Kegiatan Publik: terhubung ke seluruh agenda kegiatan aktif/mendatang (Admin PA, Admin BPL, Komisariat, & Instruktur disetujui BPL; mengecualikan rapat internal)
        $hariIni = now()->toDateString();
        $awalBulanIni = now()->startOfMonth()->toDateString();
        $jadwalKegiatan = Agenda::with(['pemateriKader', 'pembuat.komisariat', 'pengajuanLk1.komisariat'])
            ->whereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI])
            ->whereNotIn('jenis', [Agenda::JENIS_RAPAT_HARIAN, Agenda::JENIS_RAPAT_KOORDINASI])
            ->where(function ($sub) use ($hariIni, $awalBulanIni) {
                $sub->whereDate('tanggal', '>=', $hariIni)
                    ->orWhere(function ($q) use ($awalBulanIni) {
                        $q->where('status', Agenda::STATUS_TERBIT)
                            ->whereDate('tanggal', '>=', $awalBulanIni);
                    });
            })
            ->orderByRaw('CASE WHEN tanggal >= ? THEN 0 ELSE 1 END ASC', [$hariIni])
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $bulanCarbon = now()->startOfMonth();
        $jadwalKalender = $jadwalKegiatan->groupBy(fn (Agenda $a) => $a->tanggal?->format('Y-m-d') ?? '');
        $direktori = $this->direktoriPublik->susun($pengurusPa, $pengurusBpl);
        $galeriPublik = $this->galeriPublik->untukPublik();

        return view('publik', compact(
            'totalKader',
            'totalInstruktur',
            'totalKomisariat',
            'profilPa',
            'profilBpl',
            'pengurusPa',
            'pengurusBpl',
            'kontakPublik',
            'agendaLk1Terbuka',
            'cekNim',
            'hasilCekNim',
            'jadwalKegiatan',
            'bulanCarbon',
            'jadwalKalender',
            'direktori',
            'galeriPublik'
        ));
    }
}
