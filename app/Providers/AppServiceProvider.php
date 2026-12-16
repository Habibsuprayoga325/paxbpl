<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Models\User;
use App\Services\MenuService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Suntikkan data navigasi, peran aktif, & jumlah notifikasi belum dibaca ke layout dashboard
        View::composer('layouts.app', function ($view) {
            $request = request();
            /** @var User|null $user */
            $user = $request->user();

            if (! $user) {
                return;
            }

            $user->loadMissing(['kader', 'komisariat']);
            $peranAktif = (string) ($request->attributes->get('peran_aktif')
                ?? $request->session()->get('peran_aktif', $user->role));

            $menuSidebar = MenuService::untukPeran($peranAktif);
            $notifBelumDibaca = Notifikasi::where('user_id', $user->id)
                ->whereNull('dibaca_at')
                ->count();

            $view->with([
                'pengguna' => $user,
                'peranAktif' => $peranAktif,
                'labelPeranAktif' => User::labelPeran($peranAktif),
                'bisaBeralihInstruktur' => $user->bisaInstruktur(),
                'menuSidebar' => $menuSidebar,
                'notifBelumDibaca' => $notifBelumDibaca,
            ]);
        });
    }
}
