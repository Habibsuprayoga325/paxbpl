<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Models\User;
use App\Services\InternshipCourseService;
use App\Services\MenuService;
use App\Services\TugasService;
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
        View::composer('layouts.app', function ($view) {
            $request = request();
            /** @var User|null $user */
            $user = $request->user();

            if (! $user) {
                return;
            }

            $user->loadMissing(['kader.sertifikat', 'komisariat']);
            $peranAktif = (string) ($request->attributes->get('peran_aktif')
                ?? $request->session()->get('peran_aktif', $user->role));

            /** @var TugasService $tugasService */
            $tugasService = app(TugasService::class);
            /** @var InternshipCourseService $icService */
            $icService = app(InternshipCourseService::class);

            $punyaAksesMot = $peranAktif === User::ROLE_INSTRUKTUR && $tugasService->punyaAksesMot($user);
            $punyaAksesIcKader = $peranAktif === User::ROLE_KADER && $icService->menuAktifUntukKader($user);
            $punyaAksesIcInstruktur = $peranAktif === User::ROLE_INSTRUKTUR && $icService->menuAktifUntukInstruktur($user);

            $tugasMenunggu = in_array($peranAktif, [User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)
                ? $tugasService->ringkasan($peranAktif)['total']
                : 0;

            $menuSidebar = MenuService::untukPeran($peranAktif, $punyaAksesMot, $punyaAksesIcKader, $punyaAksesIcInstruktur);
            $notifBelumDibaca = Notifikasi::where('user_id', $user->id)
                ->whereNull('dibaca_at')
                ->count();
            $notifDropdown = Notifikasi::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            $view->with([
                'pengguna' => $user,
                'peranAktif' => $peranAktif,
                'labelPeranAktif' => User::labelPeran($peranAktif),
                'bisaBeralihInstruktur' => $user->bisaInstruktur(),
                'menuSidebar' => $menuSidebar,
                'notifBelumDibaca' => $notifBelumDibaca,
                'notifDropdown' => $notifDropdown,
                'tugasMenunggu' => $tugasMenunggu,
            ]);
        });
    }
}
