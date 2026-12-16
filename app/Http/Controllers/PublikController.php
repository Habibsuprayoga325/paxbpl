<?php

namespace App\Http\Controllers;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Pengurus;
use App\Models\ProfilBidang;
use Illuminate\View\View;

class PublikController extends Controller
{
    public function index(): View
    {
        $totalKader = Kader::where('status', 'aktif')->count();
        $totalInstruktur = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->count();
        $totalKomisariat = Komisariat::where('aktif', true)->count();

        $profilPa = ProfilBidang::find('pa');
        $profilBpl = ProfilBidang::find('bpl');
        $pengurusPa = Pengurus::with(['kader.foto', 'foto'])->where('bidang', 'pa')->orderBy('urutan')->get();
        $pengurusBpl = Pengurus::with(['kader.foto', 'foto'])->where('bidang', 'bpl')->orderBy('urutan')->get();

        return view('publik', compact(
            'totalKader',
            'totalInstruktur',
            'totalKomisariat',
            'profilPa',
            'profilBpl',
            'pengurusPa',
            'pengurusBpl'
        ));
    }
}
