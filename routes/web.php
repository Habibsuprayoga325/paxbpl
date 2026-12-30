<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\ArsipController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DirektoriInstrukturController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\GaleriPublikController;
use App\Http\Controllers\InstrukturController;
use App\Http\Controllers\InternshipCourseController;
use App\Http\Controllers\KaderController;
use App\Http\Controllers\KopSuratController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PendaftarLk1Controller;
use App\Http\Controllers\PengajuanLk1Controller;
use App\Http\Controllers\PenilaianLk1Controller;
use App\Http\Controllers\ProfilBidangController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\RiwayatPengelolaanController;
use App\Http\Controllers\SertifikatController;
use App\Http\Controllers\SuratMandatController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\TugasController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

// ================= HALAMAN PUBLIK (TANPA LOGIN) =================
Route::get('/', [PublikController::class, 'index'])->name('publik');
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->name('csrf.token');
Route::get('/publik/pengurus/{pengurus}/foto', [BerkasController::class, 'fotoPengurusPublik'])
    ->whereNumber('pengurus')
    ->name('publik.pengurus.foto');
Route::get('/publik/instruktur/{kader}/foto', [BerkasController::class, 'fotoInstrukturPublik'])
    ->whereNumber('kader')
    ->name('publik.instruktur.foto');
Route::get('/publik/direktori/{direktori}/foto', [BerkasController::class, 'fotoDirektoriPublik'])
    ->whereNumber('direktori')
    ->name('publik.direktori.foto');
Route::get('/publik/galeri/{berkas}', [BerkasController::class, 'fotoGaleriPublik'])
    ->whereNumber('berkas')
    ->name('publik.galeri.foto');
Route::post('/daftar-lk1', [PendaftarLk1Controller::class, 'daftarPublik'])
    ->middleware('throttle:15,1')
    ->name('publik.daftar-lk1');
Route::get('/daftar-lk1', fn () => redirect()->to(route('publik').'#agenda-lk1'));
Route::post('/surat-permohonan', [SuratMasukController::class, 'kirimPublik'])
    ->middleware('throttle:10,1')
    ->name('publik.surat-permohonan');
Route::get('/surat-permohonan', fn () => redirect()->to(route('publik').'#surat-permohonan'));

// ================= AUTENTIKASI TAMU =================
Route::middleware(['guest', 'nocache'])->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('login.proses');
});

// ================= GANTI SANDI & KELUAR =================
Route::middleware(['auth', 'nocache'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('logout');

    Route::middleware('aktif:boleh_sandi_awal')->group(function () {
        Route::get('/ganti-sandi', [AuthController::class, 'formGantiSandi'])->name('sandi.edit');
        Route::post('/ganti-sandi', [AuthController::class, 'simpanSandi'])->name('sandi.update');
    });
});

// ================= AREA TERAUTENTIKASI PENUH (TAHAP 1–5) =================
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
    Route::get('/berkas/dokumen/{berkas}', [BerkasController::class, 'dokumen'])
        ->whereNumber('berkas')
        ->name('berkas.dokumen');

    // ---------------- SUPER ADMIN (strict: tanpa /kader, /instruktur, /agenda) ----------------
    Route::middleware('peran:super_admin')->group(function () {
        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::match(['get', 'post'], '/akun/ekspor-pdf', [AkunController::class, 'eksporPdf'])->name('akun.ekspor-pdf');
        Route::put('/akun/{user}', [AkunController::class, 'update'])->whereNumber('user')->name('akun.update');
        Route::post('/akun/{user}/toggle-aktif', [AkunController::class, 'toggleAktif'])->whereNumber('user')->name('akun.toggle');
        Route::post('/akun/{user}/reset-sandi', [AkunController::class, 'resetSandi'])->whereNumber('user')->name('akun.reset-sandi');

        Route::get('/master', [MasterController::class, 'index'])->name('master.index');
        Route::get('/notifikasi-wa', [MasterController::class, 'notifikasiWa'])->name('wa-notifikasi.index');
        Route::post('/notifikasi-wa/tetapkan', [MasterController::class, 'tetapkanNotifikasiWa'])->name('wa-notifikasi.tetapkan');
        Route::post('/notifikasi-wa/hapus', [MasterController::class, 'hapusNotifikasiWa'])->name('wa-notifikasi.hapus');
        Route::post('/notifikasi-wa/uji', [MasterController::class, 'ujiNotifikasiWa'])->name('wa-notifikasi.uji');
        Route::post('/master/komisariat', [MasterController::class, 'storeKomisariat'])->name('master.komisariat.store');
        Route::put('/master/komisariat/{komisariat}', [MasterController::class, 'updateKomisariat'])->whereNumber('komisariat')->name('master.komisariat.update');
        Route::post('/master/komisariat/{komisariat}/toggle', [MasterController::class, 'toggleKomisariat'])->whereNumber('komisariat')->name('master.komisariat.toggle');
        Route::post('/master/komisariat-kelola-kader', [MasterController::class, 'toggleKomisariatKelolaKader'])->name('master.komisariat-kelola-kader.toggle');
        Route::put('/master/pelatihan/{jenisPelatihan}', [MasterController::class, 'updateJenisPelatihan'])->whereNumber('jenisPelatihan')->name('master.pelatihan.update');
        Route::post('/master/materi', [MasterController::class, 'storeMateri'])->name('master.materi.store');
        Route::put('/master/materi/{materi}', [MasterController::class, 'updateMateri'])->whereNumber('materi')->name('master.materi.update');
        Route::delete('/master/materi/{materi}', [MasterController::class, 'destroyMateri'])->whereNumber('materi')->name('master.materi.destroy');

        Route::get('/kop-surat', [KopSuratController::class, 'index'])->name('kop.index');
        Route::post('/kop-surat', [KopSuratController::class, 'simpan'])->name('kop.simpan');

        Route::get('/log', [LogController::class, 'index'])->name('log.index');
        Route::get('/log/ekspor', [LogController::class, 'ekspor'])->name('log.ekspor');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::get('/backup/unduh', [BackupController::class, 'unduh'])->name('backup.unduh');
        Route::post('/backup/pulihkan', [BackupController::class, 'pulihkan'])->name('backup.pulihkan');

        // Keamanan & Data Admin Surat khusus Super Admin
        Route::get('/workspace/pengaturan/ekspor', [WorkspaceController::class, 'eksporPengaturan'])->name('workspace.pengaturan.ekspor');
        Route::post('/workspace/pengaturan/impor', [WorkspaceController::class, 'imporPengaturan'])->name('workspace.pengaturan.impor');
        Route::post('/workspace/pengaturan/reset', [WorkspaceController::class, 'resetPengaturan'])->name('workspace.pengaturan.reset');
    });

    // ---------------- CMS GALERI KEGIATAN HALAMAN PUBLIK (SUPER ADMIN, ADMIN PEMBINAAN ANGGOTA, ADMIN BPL) ----------------
    Route::middleware('peran:super_admin,admin_pa,admin_bpl')->group(function () {
        Route::post('/galeri-publik', [GaleriPublikController::class, 'simpan'])->name('galeri-publik.simpan');
        Route::post('/galeri-publik/unggah-gambar', [GaleriPublikController::class, 'unggahGambar'])->name('galeri-publik.unggah-gambar');
    });

    // ---------------- WORKSPACE DOKUMEN (SUPER ADMIN, ADMIN PA, ADMIN BPL, KOMISARIAT, & INSTRUKTUR — TANPA KADER) ----------------
    Route::middleware('peran:super_admin,admin_pa,admin_bpl,komisariat,instruktur')->group(function () {
        Route::get('/workspace', [WorkspaceController::class, 'index'])->name('workspace.index');
        Route::get('/workspace/sumber-data', [WorkspaceController::class, 'sumberData'])->name('workspace.sumber-data');
        Route::post('/workspace/surat-baru', [WorkspaceController::class, 'buatSuratBaru'])->name('workspace.surat-baru');
        Route::post('/workspace/salin/{dokumen}', [WorkspaceController::class, 'salinDokumen'])
            ->whereNumber('dokumen')
            ->name('workspace.salin');
        Route::delete('/workspace/hapus/{dokumen}', [WorkspaceController::class, 'hapusDokumen'])
            ->whereNumber('dokumen')
            ->name('workspace.hapus');
        Route::get('/workspace/agenda-csv', [WorkspaceController::class, 'unduhAgendaCsv'])->name('workspace.agenda-csv');
        Route::post('/workspace/ambil-nomor', [WorkspaceController::class, 'ambilNomor'])->name('workspace.ambil-nomor');
        Route::post('/workspace/unggah-gambar', [WorkspaceController::class, 'unggahGambar'])->name('workspace.unggah-gambar');
        Route::get('/workspace/aset/{berkas}', [WorkspaceController::class, 'aset'])
            ->whereNumber('berkas')
            ->name('workspace.aset');
        Route::get('/workspace/editor/{jenis}', [WorkspaceController::class, 'editor'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor');
        Route::post('/workspace/editor/{jenis}/simpan', [WorkspaceController::class, 'simpanKonten'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor.simpan');
        Route::post('/workspace/editor/{jenis}/pdf', [WorkspaceController::class, 'eksporPdf'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor.pdf');
        Route::post('/workspace/editor/{jenis}/docx', [WorkspaceController::class, 'eksporDocx'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor.docx');
        Route::post('/workspace/editor/{jenis}/csv', [WorkspaceController::class, 'eksporCsv'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor.csv');
        Route::post('/workspace/editor/{jenis}/txt', [WorkspaceController::class, 'eksporTxt'])
            ->where('jenis', '[a-z0-9_-]{2,40}')
            ->name('workspace.editor.txt');
    });

    // ---------------- ADMIN SURAT / PENGATURAN PER UNIT (SUPER ADMIN, ADMIN PA, ADMIN BPL, & KOMISARIAT KHUSUS UNIT SENDIRI) ----------------
    Route::middleware('peran:super_admin,admin_pa,admin_bpl,komisariat')->group(function () {
        Route::get('/workspace/admin', [WorkspaceController::class, 'admin'])->name('workspace.admin');
        Route::post('/workspace/kop-surat', [WorkspaceController::class, 'simpanKopSurat'])->name('workspace.kop-surat');

        Route::post('/workspace/penanda-tangan', [WorkspaceController::class, 'simpanPenandaTangan'])->name('workspace.pejabat.simpan');
        Route::post('/workspace/penanda-tangan/{id}/naik', [WorkspaceController::class, 'naikkanPenandaTangan'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pejabat.naik');
        Route::delete('/workspace/penanda-tangan/{id}', [WorkspaceController::class, 'hapusPenandaTangan'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pejabat.hapus');

        Route::post('/workspace/pihak-berwenang', [WorkspaceController::class, 'simpanPihakBerwenangUnit'])->name('workspace.pihak-berwenang.simpan');
        Route::post('/workspace/pihak-berwenang/reset', [WorkspaceController::class, 'resetPihakBerwenangUnit'])->name('workspace.pihak-berwenang.reset');
        Route::post('/workspace/posisi-ttd', [WorkspaceController::class, 'simpanPosisiTtdUnit'])->name('workspace.posisi-ttd.simpan');
        Route::post('/workspace/posisi-ttd/reset', [WorkspaceController::class, 'resetPosisiTtdUnit'])->name('workspace.posisi-ttd.reset');

        Route::post('/workspace/penomoran/pola', [WorkspaceController::class, 'simpanPolaPenomoran'])->name('workspace.penomoran.pola');
        Route::post('/workspace/penomoran/terakhir', [WorkspaceController::class, 'simpanNomorTerakhir'])->name('workspace.penomoran.terakhir');
    });

    // ---------------- TUGAS & PROFIL BIDANG (ADMIN PA + ADMIN BPL) ----------------
    Route::middleware('peran:admin_pa,admin_bpl')->group(function () {
        Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
        Route::post('/surat-mandat/{mandat}/putuskan', [SuratMandatController::class, 'putuskan'])
            ->whereNumber('mandat')
            ->name('mandat.putuskan');
        Route::post('/surat-mandat/{mandat}/kirim', [SuratMandatController::class, 'kirimDariWorkspace'])
            ->whereNumber('mandat')
            ->name('mandat.kirim');

        Route::get('/profil-struktur', [ProfilBidangController::class, 'index'])->name('profil-bidang.index');
        Route::post('/profil-struktur/profil', [ProfilBidangController::class, 'updateProfil'])->name('profil-bidang.update');
        Route::post('/profil-struktur/pengurus', [ProfilBidangController::class, 'storePengurus'])->name('profil-bidang.pengurus.store');
        Route::delete('/profil-struktur/pengurus/{pengurus}', [ProfilBidangController::class, 'destroyPengurus'])
            ->whereNumber('pengurus')
            ->name('profil-bidang.pengurus.destroy');
    });

    // ---------------- ARSIP DOKUMEN & PENGATURAN GLOBAL ADMIN SURAT (SUPER ADMIN, ADMIN PA, ADMIN BPL) ----------------
    Route::middleware('peran:super_admin,admin_pa,admin_bpl')->group(function () {
        Route::get('/arsip', [ArsipController::class, 'index'])->name('arsip.index');
        Route::post('/workspace/header-footer', [WorkspaceController::class, 'simpanHeaderFooter'])->name('workspace.header-footer');

        Route::post('/workspace/pedoman', [WorkspaceController::class, 'simpanPedoman'])->name('workspace.pedoman.simpan');
        Route::post('/workspace/pedoman/kunci', [WorkspaceController::class, 'toggleKunciFormat'])->name('workspace.pedoman.kunci');
        Route::post('/workspace/pedoman/{id}/standar', [WorkspaceController::class, 'jadikanPedomanStandar'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pedoman.standar');
        Route::post('/workspace/pedoman/{id}/duplikat', [WorkspaceController::class, 'duplikatPedoman'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pedoman.duplikat');
        Route::post('/workspace/pedoman/{id}/terapkan', [WorkspaceController::class, 'terapkanPedoman'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pedoman.terapkan');
        Route::delete('/workspace/pedoman/{id}', [WorkspaceController::class, 'hapusPedoman'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.pedoman.hapus');

        Route::post('/workspace/jenis-surat', [WorkspaceController::class, 'simpanJenisSurat'])->name('workspace.jenis.simpan');
        Route::post('/workspace/jenis-surat/reset', [WorkspaceController::class, 'kembalikanJenisBawaan'])->name('workspace.jenis.reset');
        Route::delete('/workspace/jenis-surat/{id}', [WorkspaceController::class, 'hapusJenisSurat'])
            ->where('id', '[a-z0-9_-]{2,40}')
            ->name('workspace.jenis.hapus');
    });

    Route::middleware('peran:super_admin,admin_pa')->group(function () {
        Route::get('/pengajuan-lk1/{pengajuan}/zip', [PengajuanLk1Controller::class, 'unduhZip'])
            ->whereNumber('pengajuan')
            ->name('lk1.zip');
    });

    // ---------------- DATA KADER KELOLA & EKSPOR (ADMIN PA + KOMISARIAT DENGAN SAKELAR SUPER ADMIN) ----------------
    Route::middleware('peran:admin_pa,komisariat')->group(function () {
        Route::get('/kader/template', [KaderController::class, 'unduhTemplate'])->name('kader.template');
        Route::post('/kader/impor', [KaderController::class, 'impor'])->name('kader.impor');
        Route::post('/kader/ekspor', [KaderController::class, 'ekspor'])->name('kader.ekspor');
        Route::match(['get', 'post'], '/kader/ekspor-pdf', [KaderController::class, 'eksporPdf'])->name('kader.ekspor-pdf');
        Route::match(['get', 'post'], '/kader/ekspor-csv', [KaderController::class, 'eksporCsv'])->name('kader.ekspor-csv');
        Route::post('/kader', [KaderController::class, 'store'])->name('kader.store');
    });

    // ---------------- ADMIN PA ----------------
    Route::middleware('peran:admin_pa')->group(function () {
        Route::put('/kader/{kader}', [KaderController::class, 'update'])->whereNumber('kader')->name('kader.update');
        Route::delete('/kader/{kader}', [KaderController::class, 'destroy'])->whereNumber('kader')->name('kader.destroy');

        Route::get('/sertifikat/tambah', [SertifikatController::class, 'create'])->name('sertifikat.create');
        Route::post('/sertifikat', [SertifikatController::class, 'store'])->name('sertifikat.store');
        Route::delete('/sertifikat/{sertifikat}', [SertifikatController::class, 'destroy'])->whereNumber('sertifikat')->name('sertifikat.destroy');

        Route::post('/pengajuan-lk1/{pengajuan}/tinjau', [PengajuanLk1Controller::class, 'tinjauAdminPa'])
            ->whereNumber('pengajuan')
            ->name('lk1.tinjau');
    });

    // ---------------- DATA KADER (LIHAT): PA, BPL, KOMISARIAT (tanpa NIM), INSTRUKTUR ----------------
    Route::middleware('peran:admin_pa,admin_bpl,komisariat,instruktur')->group(function () {
        Route::get('/kader', [KaderController::class, 'index'])->name('kader.index');
        Route::get('/kader/{kader}', [KaderController::class, 'show'])->whereNumber('kader')->name('kader.show');
    });

    // ---------------- ADMIN BPL ----------------
    Route::middleware('peran:admin_bpl')->group(function () {
        Route::get('/instruktur', [InstrukturController::class, 'index'])->name('instruktur.index');
        Route::put('/instruktur/{kader}/spesialisasi', [InstrukturController::class, 'updateSpesialisasi'])->whereNumber('kader')->name('instruktur.spesialisasi');
        Route::post('/instruktur/{kader}/toggle-status', [InstrukturController::class, 'toggleStatus'])->whereNumber('kader')->name('instruktur.toggle');
        Route::post('/instruktur/{kader}/riwayat', [RiwayatPengelolaanController::class, 'storeAdminBpl'])->whereNumber('kader')->name('instruktur.riwayat.store');
        Route::get('/instruktur/ekspor', [RiwayatPengelolaanController::class, 'eksporRekap'])->name('instruktur.ekspor');

        // Pengelolaan Direktori Instruktur, Spesialisasi Sindikat & Bagan BPL Publik (khusus Admin BPL)
        Route::post('/direktori-instruktur', [DirektoriInstrukturController::class, 'store'])->name('direktori-instruktur.store');
        Route::put('/direktori-instruktur/{direktori}', [DirektoriInstrukturController::class, 'update'])->whereNumber('direktori')->name('direktori-instruktur.update');
        Route::delete('/direktori-instruktur/{direktori}', [DirektoriInstrukturController::class, 'destroy'])->whereNumber('direktori')->name('direktori-instruktur.destroy');

        Route::get('/surat-masuk', [SuratMasukController::class, 'index'])->name('surat-masuk.index');
        Route::post('/surat-masuk/{suratMasuk}/tindaklanjuti', [SuratMasukController::class, 'tindaklanjuti'])
            ->whereNumber('suratMasuk')
            ->name('surat-masuk.tindak');
        Route::post('/surat-masuk/{suratMasuk}/kirim-balasan', [SuratMasukController::class, 'kirimBalasan'])
            ->whereNumber('suratMasuk')
            ->name('surat-masuk.kirim-balasan');

        Route::post('/pengajuan-lk1/{pengajuan}/siapkan-sk', [PengajuanLk1Controller::class, 'siapkanSkWorkspace'])
            ->whereNumber('pengajuan')
            ->name('lk1.siapkan-sk');
        Route::post('/pengajuan-lk1/{pengajuan}/terbitkan-sk', [PengajuanLk1Controller::class, 'terbitkanSk'])
            ->whereNumber('pengajuan')
            ->name('lk1.terbitkan-sk');
        Route::post('/agenda/{agenda}/tinjau-bpl', [AgendaController::class, 'tinjauBpl'])
            ->whereNumber('agenda')
            ->name('agenda.tinjau-bpl');
        Route::post('/riwayat-pengelolaan/{riwayat}/verifikasi', [RiwayatPengelolaanController::class, 'verifikasi'])
            ->whereNumber('riwayat')
            ->name('riwayat-pengelolaan.verifikasi');

        Route::get('/bpl/internship-course', [InternshipCourseController::class, 'indexBpl'])->name('ic.bpl.index');
        Route::post('/bpl/internship-course/pengaturan', [InternshipCourseController::class, 'simpanPengaturan'])->name('ic.bpl.pengaturan');
        Route::post('/bpl/internship-course/toggle', [InternshipCourseController::class, 'toggleAktif'])->name('ic.bpl.toggle');

        // Struktur bertingkat Indikator Internship Course (Bab -> Pokok Bahasan -> Rincian -> Metode Uji)
        Route::post('/bpl/internship-course/bab', [InternshipCourseController::class, 'storeBab'])->name('ic.bpl.bab.store');
        Route::put('/bpl/internship-course/bab/{bab}', [InternshipCourseController::class, 'updateBab'])->whereNumber('bab')->name('ic.bpl.bab.update');
        Route::delete('/bpl/internship-course/bab/{bab}', [InternshipCourseController::class, 'destroyBab'])->whereNumber('bab')->name('ic.bpl.bab.destroy');

        Route::post('/bpl/internship-course/bab/{bab}/pokok', [InternshipCourseController::class, 'storePokok'])->whereNumber('bab')->name('ic.bpl.pokok.store');
        Route::put('/bpl/internship-course/indikator/{indikator}/pokok', [InternshipCourseController::class, 'updatePokok'])->whereNumber('indikator')->name('ic.bpl.pokok.update');
        Route::put('/bpl/internship-course/indikator/{indikator}/rincian', [InternshipCourseController::class, 'simpanRincian'])->whereNumber('indikator')->name('ic.bpl.indikator.rincian');
        Route::put('/bpl/internship-course/indikator/{indikator}/metode', [InternshipCourseController::class, 'simpanMetode'])->whereNumber('indikator')->name('ic.bpl.indikator.metode');
        Route::delete('/bpl/internship-course/indikator/{indikator}', [InternshipCourseController::class, 'destroyIndikator'])->whereNumber('indikator')->name('ic.bpl.indikator.destroy');
    });

    // ---------------- KOMISARIAT ----------------
    Route::middleware('peran:komisariat')->group(function () {
        Route::get('/pengajuan-lk1', [PengajuanLk1Controller::class, 'index'])->name('lk1.index');
        Route::post('/pengajuan-lk1/mulai-draf', [PengajuanLk1Controller::class, 'mulaiDraf'])->name('lk1.mulai-draf');
        Route::delete('/pengajuan-lk1/{pengajuan}/draf', [PengajuanLk1Controller::class, 'batalDraf'])
            ->whereNumber('pengajuan')
            ->name('lk1.batal-draf');
        Route::post('/pengajuan-lk1/ajuan', [PengajuanLk1Controller::class, 'storeAjuan'])->name('lk1.ajuan');
        Route::post('/pengajuan-lk1/{pengajuan}/pendukung-rakor1', [PengajuanLk1Controller::class, 'simpanPendukungRakor1'])
            ->whereNumber('pengajuan')
            ->name('lk1.pendukung-rakor1');
        Route::post('/pengajuan-lk1/{pengajuan}/rakor/{rakorKe}/rencana', [PengajuanLk1Controller::class, 'simpanRencanaRakor'])
            ->whereNumber('pengajuan')
            ->whereIn('rakorKe', ['1', '2'])
            ->name('lk1.rakor.rencana');
        Route::post('/pengajuan-lk1/{pengajuan}/rakor/{rakorKe}/lapor', [PengajuanLk1Controller::class, 'laporRakor'])
            ->whereNumber('pengajuan')
            ->whereIn('rakorKe', ['1', '2'])
            ->name('lk1.rakor.lapor');
        Route::post('/pengajuan-lk1/{pengajuan}/pendukung-rakor2/draf', [PengajuanLk1Controller::class, 'simpanDrafPendukungRakor2'])
            ->whereNumber('pengajuan')
            ->name('lk1.pendukung-rakor2.draf');
        Route::post('/pengajuan-lk1/{pengajuan}/pendukung-rakor2', [PengajuanLk1Controller::class, 'simpanPendukungRakor2'])
            ->whereNumber('pengajuan')
            ->name('lk1.pendukung-rakor2');
        Route::post('/pengajuan-lk1/{pengajuan}/laporan', [PengajuanLk1Controller::class, 'simpanLaporan'])
            ->whereNumber('pengajuan')
            ->name('lk1.laporan');
        Route::post('/pengajuan-lk1/sertifikat/{sertifikat}', [PengajuanLk1Controller::class, 'uploadSertifikatPeserta'])
            ->whereNumber('sertifikat')
            ->name('lk1.sertifikat-peserta');
        Route::post('/pengajuan-lk1/delegasi/{pengajuan}/balas', [PengajuanLk1Controller::class, 'siapkanBalasanDelegasi'])
            ->whereNumber('pengajuan')
            ->name('lk1.delegasi.balas');
        Route::post('/pengajuan-lk1/{pengajuan}/checklist-kesiapan', [PengajuanLk1Controller::class, 'simpanChecklistKesiapan'])
            ->whereNumber('pengajuan')
            ->name('lk1.checklist.simpan');
        Route::post('/pengajuan-lk1/{pengajuan}/materi-konsep', [PengajuanLk1Controller::class, 'simpanMateriKonsep'])
            ->whereNumber('pengajuan')
            ->name('lk1.materi-konsep.simpan');
        Route::post('/pengajuan-lk1/{pengajuan}/undangan-pemateri', [PengajuanLk1Controller::class, 'buatUndanganPemateri'])
            ->whereNumber('pengajuan')
            ->name('lk1.undangan-pemateri.buat');

        Route::get('/pendaftar-lk1', [PendaftarLk1Controller::class, 'index'])->name('pendaftar-lk1.index');
        Route::post('/pendaftar-lk1', [PendaftarLk1Controller::class, 'storeManual'])->name('pendaftar-lk1.store');
        Route::post('/pendaftar-lk1/{pendaftar}/verifikasi', [PendaftarLk1Controller::class, 'verifikasi'])
            ->whereNumber('pendaftar')
            ->name('pendaftar-lk1.verifikasi');
    });

    // ---------------- AGENDA (SEMUA PERAN KECUALI SUPER ADMIN) ----------------
    Route::middleware('peran:admin_pa,admin_bpl,komisariat,instruktur,kader')->group(function () {
        Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
        Route::post('/agenda', [AgendaController::class, 'store'])->name('agenda.store');
        Route::put('/agenda/{agenda}', [AgendaController::class, 'update'])->whereNumber('agenda')->name('agenda.update');
        Route::post('/agenda/{agenda}/kirim-ulang', [AgendaController::class, 'kirimUlang'])->whereNumber('agenda')->name('agenda.kirim-ulang');
        Route::post('/agenda/{agenda}/konfirmasi', [AgendaController::class, 'konfirmasi'])->whereNumber('agenda')->name('agenda.konfirmasi');
        Route::post('/agenda/{agenda}/notulensi', [AgendaController::class, 'simpanNotulensi'])->whereNumber('agenda')->name('agenda.notulensi');
        Route::post('/agenda/{agenda}/batalkan', [AgendaController::class, 'batalkan'])->whereNumber('agenda')->name('agenda.batalkan');
        Route::get('/agenda/{agenda}/ekspor', [AgendaController::class, 'eksporKehadiran'])->whereNumber('agenda')->name('agenda.ekspor');
    });

    // ---------------- ABSENSI & NILAI (INSTRUKTUR, ADMIN PA, ADMIN BPL, KOMISARIAT) ----------------
    Route::middleware('peran:instruktur,admin_pa,admin_bpl,komisariat')->group(function () {
        Route::get('/absensi-nilai', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi-nilai/{agenda}/simpan', [AbsensiController::class, 'simpanVerifikasi'])->whereNumber('agenda')->name('absensi.simpan');
        Route::post('/absensi-nilai/{agenda}/ingatkan/{penerima}', [AbsensiController::class, 'ingatkanKader'])->whereNumber(['agenda', 'penerima'])->name('absensi.ingatkan');
        Route::post('/absensi-nilai/{agenda}/sahkan', [AbsensiController::class, 'sahkan'])->whereNumber('agenda')->name('absensi.sahkan');
    });

    Route::middleware('peran:instruktur,admin_pa,admin_bpl')->group(function () {
        Route::get('/peserta-lk1/{pengajuan}/ekspor', [PenilaianLk1Controller::class, 'eksporExcel'])->whereNumber('pengajuan')->name('peserta-lk1.ekspor');
        Route::get('/peserta-lk1/{pengajuan}/ekspor-csv', [PenilaianLk1Controller::class, 'eksporCsv'])->whereNumber('pengajuan')->name('peserta-lk1.ekspor-csv');
    });

    // ---------------- INSTRUKTUR ----------------
    Route::middleware('peran:instruktur')->group(function () {
        Route::get('/jadwal-memandu', [AbsensiController::class, 'jadwalMemandu'])->name('jadwal-memandu.index');
        Route::get('/peserta-lk1', [PenilaianLk1Controller::class, 'index'])->name('peserta-lk1.index');
        Route::post('/peserta-lk1/nilai/{penilaian}', [PenilaianLk1Controller::class, 'simpanNilai'])->whereNumber('penilaian')->name('peserta-lk1.nilai');
        Route::post('/peserta-lk1/{pengajuan}/simpan-massal', [PenilaianLk1Controller::class, 'simpanMassal'])->whereNumber('pengajuan')->name('peserta-lk1.simpan-massal');
        Route::get('/peserta-lk1/{pengajuan}/template-csv', [PenilaianLk1Controller::class, 'unduhTemplateCsv'])->whereNumber('pengajuan')->name('peserta-lk1.template-csv');
        Route::post('/peserta-lk1/{pengajuan}/impor-csv', [PenilaianLk1Controller::class, 'imporCsv'])->whereNumber('pengajuan')->name('peserta-lk1.impor-csv');
        Route::post('/peserta-lk1/{pengajuan}/kunci', [PenilaianLk1Controller::class, 'kunciPenilaian'])->whereNumber('pengajuan')->name('peserta-lk1.kunci');
        Route::post('/peserta-lk1/{pengajuan}/sk-kelulusan', [PenilaianLk1Controller::class, 'uploadSkKelulusan'])->whereNumber('pengajuan')->name('peserta-lk1.sk-kelulusan');
        Route::get('/peserta-lk1/{pengajuan}/akun-baru/pdf', [PenilaianLk1Controller::class, 'unduhAkunBaruPdf'])->whereNumber('pengajuan')->name('peserta-lk1.akun-baru.pdf');
        Route::get('/peserta-lk1/{pengajuan}/akun-baru/csv', [PenilaianLk1Controller::class, 'unduhAkunBaruCsv'])->whereNumber('pengajuan')->name('peserta-lk1.akun-baru.csv');

        Route::get('/riwayat-pengelolaan', [RiwayatPengelolaanController::class, 'index'])->name('riwayat-pengelolaan.index');
        Route::post('/riwayat-pengelolaan', [RiwayatPengelolaanController::class, 'storeInstruktur'])->name('riwayat-pengelolaan.store');

        Route::get('/instruktur/internship-course', [InternshipCourseController::class, 'indexInstruktur'])->name('ic.instruktur.index');
        Route::post('/instruktur/internship-course/{pendaftaran}/{bidang}', [InternshipCourseController::class, 'simpanPenilaian'])
            ->whereNumber('pendaftaran')
            ->whereIn('bidang', ['btq', 'pedoman', 'sindikat'])
            ->name('ic.instruktur.simpan');
    });

    // ---------------- INTERNSHIP COURSE (KHUSUS DASHBOARD KADER LULUS LK II / LK III) ----------------
    Route::middleware('peran:kader')->group(function () {
        Route::get('/internship-course', [InternshipCourseController::class, 'indexKader'])->name('ic.kader.index');
        Route::post('/internship-course/daftar', [InternshipCourseController::class, 'daftarKader'])->name('ic.kader.daftar');
    });

    // ---------------- SURAT MANDAT (KADER, INSTRUKTUR, ADMIN PA, ADMIN BPL) ----------------
    Route::middleware('peran:kader,instruktur,admin_pa,admin_bpl')->group(function () {
        Route::get('/surat-mandat', [SuratMandatController::class, 'index'])->name('mandat.index');
    });

    // ---------------- KADER (& INSTRUKTUR SEBAGAI AKUN KADER) ----------------
    Route::middleware('peran:kader,instruktur')->group(function () {
        Route::get('/profil', [ProfilController::class, 'show'])->name('profil.show');
        Route::put('/profil/kontak', [ProfilController::class, 'updateKontak'])->name('profil.kontak');
        Route::post('/profil/foto', [ProfilController::class, 'updateFoto'])->name('profil.foto');
        Route::get('/sertifikat', [SertifikatController::class, 'saya'])->name('sertifikat.saya');
        Route::get('/follow-up', [FollowUpController::class, 'index'])->name('follow-up.index');
        Route::post('/surat-mandat', [SuratMandatController::class, 'store'])->name('mandat.store');
    });
});
