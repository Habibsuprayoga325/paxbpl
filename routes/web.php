<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\InstrukturController;
use App\Http\Controllers\KaderController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\SertifikatController;
use Illuminate\Support\Facades\Route;

// Halaman publik (tanpa login)
Route::get('/', [PublikController::class, 'index'])->name('publik');

// Autentikasi tamu
Route::middleware(['guest', 'nocache'])->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('login.proses');
});

// Ganti sandi (termasuk saat wajib_ganti_sandi = true) & keluar
Route::middleware(['auth', 'nocache'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('logout');

    Route::middleware('aktif:boleh_sandi_awal')->group(function () {
        Route::get('/ganti-sandi', [AuthController::class, 'formGantiSandi'])->name('sandi.edit');
        Route::post('/ganti-sandi', [AuthController::class, 'simpanSandi'])->name('sandi.update');
    });
});

// Area terautentikasi penuh (wajib aktif + sudah ganti sandi awal + no-cache)
Route::middleware(['auth', 'aktif', 'nocache'])->group(function () {
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
    Route::post('/beralih-peran', [AuthController::class, 'beralihPeran'])->name('peran.beralih');

    // Notifikasi (semua peran)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])
        ->whereNumber('notifikasi')
        ->name('notifikasi.baca');

    // Berkas privat (otorisasi ketat per peran di BerkasController)
    Route::get('/berkas/foto/{kader}', [BerkasController::class, 'fotoKader'])
        ->whereNumber('kader')
        ->name('berkas.foto');
    Route::get('/berkas/sertifikat/{sertifikat}', [BerkasController::class, 'sertifikat'])
        ->whereNumber('sertifikat')
        ->name('berkas.sertifikat');

    // SUPER ADMIN (tidak berhak mengakses /kader dan /instruktur)
    Route::middleware('peran:super_admin')->group(function () {
        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::put('/akun/{user}', [AkunController::class, 'update'])->whereNumber('user')->name('akun.update');
        Route::post('/akun/{user}/toggle-aktif', [AkunController::class, 'toggleAktif'])->whereNumber('user')->name('akun.toggle');
        Route::post('/akun/{user}/reset-sandi', [AkunController::class, 'resetSandi'])->whereNumber('user')->name('akun.reset-sandi');

        Route::get('/master', [MasterController::class, 'index'])->name('master.index');
        Route::post('/master/komisariat', [MasterController::class, 'storeKomisariat'])->name('master.komisariat.store');
        Route::put('/master/komisariat/{komisariat}', [MasterController::class, 'updateKomisariat'])->whereNumber('komisariat')->name('master.komisariat.update');
        Route::post('/master/komisariat/{komisariat}/toggle', [MasterController::class, 'toggleKomisariat'])->whereNumber('komisariat')->name('master.komisariat.toggle');
        Route::put('/master/pelatihan/{jenisPelatihan}', [MasterController::class, 'updateJenisPelatihan'])->whereNumber('jenisPelatihan')->name('master.pelatihan.update');
        Route::post('/master/materi', [MasterController::class, 'storeMateri'])->name('master.materi.store');
        Route::put('/master/materi/{materi}', [MasterController::class, 'updateMateri'])->whereNumber('materi')->name('master.materi.update');
        Route::delete('/master/materi/{materi}', [MasterController::class, 'destroyMateri'])->whereNumber('materi')->name('master.materi.destroy');

        Route::get('/log', [LogController::class, 'index'])->name('log.index');
        Route::get('/log/ekspor', [LogController::class, 'ekspor'])->name('log.ekspor');
    });

    // ADMIN PA: Kelola penuh data kader, impor/ekspor Excel, & input sertifikat
    Route::middleware('peran:admin_pa')->group(function () {
        Route::get('/kader/template', [KaderController::class, 'unduhTemplate'])->name('kader.template');
        Route::post('/kader/impor', [KaderController::class, 'impor'])->name('kader.impor');
        Route::post('/kader/ekspor', [KaderController::class, 'ekspor'])->name('kader.ekspor');
        Route::post('/kader', [KaderController::class, 'store'])->name('kader.store');
        Route::put('/kader/{kader}', [KaderController::class, 'update'])->whereNumber('kader')->name('kader.update');
        Route::delete('/kader/{kader}', [KaderController::class, 'destroy'])->whereNumber('kader')->name('kader.destroy');

        Route::get('/sertifikat/tambah', [SertifikatController::class, 'create'])->name('sertifikat.create');
        Route::post('/sertifikat', [SertifikatController::class, 'store'])->name('sertifikat.store');
        Route::delete('/sertifikat/{sertifikat}', [SertifikatController::class, 'destroy'])->whereNumber('sertifikat')->name('sertifikat.destroy');
    });

    // DATA KADER (lihat): Admin PA, Admin BPL, Komisariat (hanya sendiri & tanpa NIM), Instruktur
    // Super Admin & Kader secara ketat ditolak (403)
    Route::middleware('peran:admin_pa,admin_bpl,komisariat,instruktur')->group(function () {
        Route::get('/kader', [KaderController::class, 'index'])->name('kader.index');
        Route::get('/kader/{kader}', [KaderController::class, 'show'])->whereNumber('kader')->name('kader.show');
    });

    // ADMIN BPL: Kelola Data Instruktur (spesialisasi & status aktif/nonaktif)
    Route::middleware('peran:admin_bpl')->group(function () {
        Route::get('/instruktur', [InstrukturController::class, 'index'])->name('instruktur.index');
        Route::put('/instruktur/{kader}/spesialisasi', [InstrukturController::class, 'updateSpesialisasi'])->whereNumber('kader')->name('instruktur.spesialisasi');
        Route::post('/instruktur/{kader}/toggle-status', [InstrukturController::class, 'toggleStatus'])->whereNumber('kader')->name('instruktur.toggle');
    });

    // KADER (dan Instruktur yang merupakan akun Kader): Profil & Sertifikat pribadi
    Route::middleware('peran:kader,instruktur')->group(function () {
        Route::get('/profil', [ProfilController::class, 'show'])->name('profil.show');
        Route::put('/profil/kontak', [ProfilController::class, 'updateKontak'])->name('profil.kontak');
        Route::post('/profil/foto', [ProfilController::class, 'updateFoto'])->name('profil.foto');
        Route::get('/sertifikat', [SertifikatController::class, 'saya'])->name('sertifikat.saya');
    });
});
