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
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublikController extends Controller
{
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

        // Jadwal Kegiatan Publik: pelatihan LK II + agenda instruktur yang disetujui BPL (LK I tidak diulang, selesai otomatis hilang)
        $jadwalKegiatan = Agenda::with(['pemateriKader', 'pembuat'])
            ->where('status', Agenda::STATUS_TERBIT)
            ->where('jenis', '!=', Agenda::JENIS_LK1)
            ->where('jenis', '!=', Agenda::JENIS_RAPAT_HARIAN)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->where(function ($sub) {
                $sub->where('jenis', Agenda::JENIS_LK2)
                    ->orWhere('pembuat_role', User::ROLE_INSTRUKTUR);
            })
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $bulanCarbon = now()->startOfMonth();
        $jadwalKalender = $jadwalKegiatan->groupBy(fn (Agenda $a) => $a->tanggal?->format('Y-m-d') ?? '');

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
            'jadwalKalender'
        ));
    }
}
