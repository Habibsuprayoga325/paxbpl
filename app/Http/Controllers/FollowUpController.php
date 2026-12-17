<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\AgendaPenerima;
use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Grafik & rekap Follow Up & Upgrading milik Kader (hanya dari absensi Hadir yang disahkan).
 */
class FollowUpController extends Controller
{
    public function index(Request $request): View
    {
        $kaderId = (int) $request->user()->kader_id;

        $riwayat = AgendaPenerima::with('agenda.pemateriKader')
            ->where('kader_id', $kaderId)
            ->whereHas('agenda', function ($q) {
                $q->whereIn('jenis', [Agenda::JENIS_FOLLOW_UP, Agenda::JENIS_UPGRADING])
                    ->whereNotNull('absensi_disahkan_at');
            })
            ->get()
            ->sortByDesc(fn ($p) => $p->agenda?->tanggal)
            ->values();

        $hadirList = $riwayat->where('status_verifikasi', 'hadir');

        $materiFu = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_FOLLOW_UP)->orderBy('urutan')->get()
            ->map(function (Materi $m) use ($hadirList) {
                $jml = $hadirList->filter(fn ($p) => $p->agenda?->jenis === Agenda::JENIS_FOLLOW_UP && mb_strtolower($p->agenda?->sub ?? '') === mb_strtolower($m->nama))->count();

                return ['nama' => $m->nama, 'jumlah' => $jml];
            });

        $materiUg = Materi::where('aktif', true)->where('kategori', Materi::KATEGORI_UPGRADING)->orderBy('urutan')->get()
            ->map(function (Materi $m) use ($hadirList) {
                $jml = $hadirList->filter(fn ($p) => $p->agenda?->jenis === Agenda::JENIS_UPGRADING && mb_strtolower($p->agenda?->sub ?? '') === mb_strtolower($m->nama))->count();

                return ['nama' => $m->nama, 'jumlah' => $jml];
            });

        $enamBulan = $hadirList->filter(fn ($p) => $p->agenda?->tanggal && $p->agenda->tanggal->gte(now()->subMonths(6)))->count();

        return view('follow_up.index', compact('riwayat', 'materiFu', 'materiUg', 'enamBulan', 'hadirList'));
    }
}
