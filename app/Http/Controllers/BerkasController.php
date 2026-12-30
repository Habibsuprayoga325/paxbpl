<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\BalasanDelegasiLk1;
use App\Models\Berkas;
use App\Models\DirektoriInstruktur;
use App\Models\DokumenTahap;
use App\Models\Kader;
use App\Models\PengajuanLk1;
use App\Models\Pengaturan;
use App\Models\Pengurus;
use App\Models\RiwayatPengelolaan;
use App\Models\Sertifikat;
use App\Models\SkLk1;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BerkasService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengiriman berkas privat (PDF, Word .docx, foto) dengan pemeriksaan hak akses ketat.
 * File fisik tidak pernah disimpan di public/ sehingga URL tidak bisa ditebak atau diakses tanpa otorisasi.
 */
class BerkasController extends Controller
{
    public function __construct(
        private BerkasService $berkasService,
        private AuditService $audit,
    ) {}

    public function fotoKader(Request $request, Kader $kader): StreamedResponse
    {
        $this->pastikanBolehLihatKader($request, $kader, izinkanSuperAdmin: true);

        if (! $kader->foto) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return $this->berkasService->responStream($kader->foto, download: false);
    }

    /**
     * Foto pengurus bidang yang ditampilkan pada halaman publik (terbatas khusus berkas yang tercatat di tabel pengurus).
     */
    public function fotoPengurusPublik(Pengurus $pengurus): StreamedResponse
    {
        $berkas = $pengurus->foto ?? $pengurus->kader?->foto;
        if (! $berkas) {
            abort(404);
        }

        return $this->berkasService->responStream($berkas, download: false);
    }

    /**
     * Foto profil instruktur BPL aktif untuk Direktori Instruktur pada halaman publik.
     * Dibatasi ketat khusus kader berstatus instruktur aktif agar foto kader umum tetap privat.
     */
    public function fotoInstrukturPublik(Kader $kader): StreamedResponse
    {
        if (! $kader->is_instruktur || ! $kader->instruktur_aktif || ! $kader->foto) {
            abort(404);
        }

        return $this->berkasService->responStream($kader->foto, download: false);
    }

    /**
     * Foto profil entri Direktori Instruktur BPL yang diunggah Admin BPL untuk halaman publik.
     */
    public function fotoDirektoriPublik(DirektoriInstruktur $direktori): StreamedResponse
    {
        if (! $direktori->aktif || ! $direktori->foto) {
            abort(404);
        }

        return $this->berkasService->responStream($direktori->foto, download: false);
    }

    /**
     * Foto kegiatan Galeri Publik yang diunggah dari perangkat oleh Super Admin / Admin PA / Admin BPL.
     * Hanya melayani berkas gambar yang terdaftar pada GALERI_PUBLIK atau sedang dipratinjau oleh pengunggah berwenang.
     */
    public function fotoGaleriPublik(Request $request, Berkas $berkas): StreamedResponse
    {
        if (! str_starts_with((string) $berkas->mime, 'image/')) {
            abort(404);
        }

        $targetPath = '/publik/galeri/'.$berkas->id;
        $terdaftar = false;
        $cfg = Pengaturan::where('kunci', \App\Services\GaleriPublikService::KUNCI)->first();
        $list = is_array($cfg?->nilai) ? ($cfg->nilai['media_list'] ?? $cfg->nilai) : [];
        if (is_array($list)) {
            foreach ($list as $item) {
                $url = trim((string) ($item['url'] ?? ''));
                if ($url === $targetPath || str_ends_with($url, $targetPath)) {
                    $terdaftar = true;
                    break;
                }
            }
        }

        if (! $terdaftar) {
            /** @var User|null $user */
            $user = $request->user();
            $peran = $user ? (string) $request->attributes->get('peran_aktif', $user->role) : '';
            $pengunggahAdmin = $user
                && in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)
                && (int) $berkas->diunggah_oleh === (int) $user->id;
            if (! $pengunggahAdmin) {
                abort(404);
            }
        }

        return $this->berkasService->responStream($berkas, download: false);
    }

    public function sertifikat(Request $request, Sertifikat $sertifikat): StreamedResponse
    {
        $sertifikat->load(['kader', 'berkas']);
        $this->pastikanBolehLihatKader($request, $sertifikat->kader, izinkanSuperAdmin: false);

        if (! $sertifikat->berkas) {
            abort(404, 'File PDF sertifikat belum tersedia.');
        }

        $download = $request->boolean('unduh');
        $nama = 'Sertifikat_'.str_replace(' ', '_', $sertifikat->jenjang).'_'.$sertifikat->tahun.'_'.str_replace(' ', '_', $sertifikat->kader->nama).'.pdf';

        if ($download) {
            $this->audit->catat($request, 'Mengunduh PDF sertifikat', "{$sertifikat->labelLengkap()} — {$sertifikat->kader->nama}");
        }

        return $this->berkasService->responStream($sertifikat->berkas, $download, $nama);
    }

    /**
     * Akses terotorisasi untuk seluruh dokumen privat Tahap 2–5 (Dokumen LK I, SK MoT/Screener,
     * Surat Mandat, Riwayat Pengelolaan, Lampiran/Berita Acara Agenda, Surat Masuk, Template SK, Kop Surat).
     */
    public function dokumen(Request $request, Berkas $berkas): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if (! $this->bolehAksesDokumen($berkas, $user, $peran)) {
            abort(403, 'Anda tidak memiliki hak akses untuk dokumen ini.');
        }

        $download = $request->boolean('unduh') || $berkas->mime !== 'application/pdf';
        if ($download) {
            $this->audit->catat($request, 'Mengunduh dokumen privat', $berkas->nama_asli);
        }

        return $this->berkasService->responStream($berkas, $download, $berkas->nama_asli);
    }

    private function bolehAksesDokumen(Berkas $berkas, User $user, string $peran): bool
    {
        // 1. Cek dokumen tahapan LK I / SK / Berita Acara LK I / SK Kelulusan
        $dokTahap = DokumenTahap::with('pengajuan')->where('berkas_id', $berkas->id)->first();
        if ($dokTahap) {
            if ($dokTahap->pengajuan?->status === PengajuanLk1::STATUS_DRAF) {
                return $peran === User::ROLE_KOMISARIAT
                    && (int) $dokTahap->pengajuan?->komisariat_id === (int) $user->komisariat_id;
            }
            if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                return true;
            }
            // Khusus dokumen "Pengajuan Delegasi" (Pendukung Rakor 1): dikirim & dapat dilihat seluruh Komisariat
            if ($peran === User::ROLE_KOMISARIAT && $dokTahap->jenis === 'pengajuan_delegasi') {
                return true;
            }

            return $peran === User::ROLE_KOMISARIAT
                && (int) $dokTahap->pengajuan?->komisariat_id === (int) $user->komisariat_id;
        }

        $sk = SkLk1::with('pengajuan')->where('pdf_berkas_id', $berkas->id)->orWhere('docx_berkas_id', $berkas->id)->first();
        if ($sk) {
            if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                return true;
            }
            if ($peran === User::ROLE_KOMISARIAT && (int) $sk->pengajuan?->komisariat_id === (int) $user->komisariat_id) {
                return true;
            }
            if ($peran === User::ROLE_INSTRUKTUR && $user->kader_id) {
                $anggota = $sk->anggota ?? [];
                $ids = array_merge(
                    [(int) ($anggota['koordinator_id'] ?? 0)],
                    array_map('intval', (array) ($anggota['anggota_ids'] ?? [])),
                    array_map('intval', (array) ($anggota['screener_ids'] ?? []))
                );

                return in_array((int) $user->kader_id, $ids, true);
            }

            return false;
        }

        $pengajuan = PengajuanLk1::where('sk_kelulusan_berkas_id', $berkas->id)
            ->orWhere('berita_acara_berkas_id', $berkas->id)
            ->first();
        if ($pengajuan) {
            if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                return true;
            }
            if ($peran === User::ROLE_KOMISARIAT && (int) $pengajuan->komisariat_id === (int) $user->komisariat_id) {
                return true;
            }
            if ($peran === User::ROLE_INSTRUKTUR && $user->kader_id && $pengajuan->peranInstrukturMot((int) $user->kader_id) !== null) {
                return true;
            }
            if ($peran === User::ROLE_KADER && $user->kader_id && $pengajuan->sk_kelulusan_berkas_id === $berkas->id) {
                return $pengajuan->penilaian()->where('kader_id', $user->kader_id)->where('lulus', true)->exists();
            }

            return false;
        }

        // 1b. Surat Balasan Pengajuan Delegasi antar Komisariat
        $balasanDelegasi = BalasanDelegasiLk1::with('pengajuan')->where('berkas_id', $berkas->id)->first();
        if ($balasanDelegasi) {
            if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL], true)) {
                return true;
            }

            return $peran === User::ROLE_KOMISARIAT
                && (
                    (int) $balasanDelegasi->komisariat_pengirim_id === (int) $user->komisariat_id
                    || (int) ($balasanDelegasi->pengajuan?->komisariat_id ?? 0) === (int) $user->komisariat_id
                );
        }

        // 2. Surat Mandat Training (dipisah sesuai wewenang: SC -> Admin BPL, LK II–LPP -> Admin PA)
        $mandat = SuratMandat::where('berkas_id', $berkas->id)->first();
        if ($mandat) {
            if ($peran === User::ROLE_SUPER_ADMIN) {
                return true;
            }
            if ($peran === User::ROLE_ADMIN_BPL && $mandat->adalahWewenangBpl()) {
                return true;
            }
            if ($peran === User::ROLE_ADMIN_PA && ! $mandat->adalahWewenangBpl()) {
                return true;
            }

            return in_array($peran, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)
                && (int) $mandat->kader_id === (int) $user->kader_id
                && $mandat->status === 'disetujui';
        }

        // 3. Riwayat Pengelolaan Instruktur (SK / Surat Tugas)
        $riwayat = RiwayatPengelolaan::where('sk_berkas_id', $berkas->id)->first();
        if ($riwayat) {
            if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL], true)) {
                return true;
            }

            return $peran === User::ROLE_INSTRUKTUR && (int) $riwayat->kader_id === (int) $user->kader_id;
        }

        // 4. Agenda (lampiran & berita acara kegiatan / rapat harian)
        $agenda = Agenda::where('lampiran_berkas_id', $berkas->id)
            ->orWhere('berita_acara_berkas_id', $berkas->id)
            ->first();
        if ($agenda) {
            if ($peran === User::ROLE_SUPER_ADMIN || (int) $agenda->pembuat_id === (int) $user->id) {
                return true;
            }
            // Rapat Harian bersifat internal per bidang (PA vs BPL), tidak boleh bocor lintas admin
            if ($agenda->jenis === Agenda::JENIS_RAPAT_HARIAN) {
                if ($peran === $agenda->pembuat_role) {
                    return true;
                }
            } else {
                if ($peran === User::ROLE_ADMIN_PA && $agenda->pembuat_role === User::ROLE_ADMIN_PA) {
                    return true;
                }
                if ($peran === User::ROLE_ADMIN_BPL && in_array($agenda->pembuat_role, [User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR], true)) {
                    return true;
                }
            }
            if ($user->kader_id && ((int) $agenda->pemateri_kader_id === (int) $user->kader_id || $agenda->penerima()->where('kader_id', $user->kader_id)->exists())) {
                return true;
            }
            if ($peran === User::ROLE_KOMISARIAT && $agenda->penerima()->where('penerima_key', 'kom:'.$user->komisariat_id)->exists()) {
                return true;
            }

            return false;
        }

        // 5. Surat Masuk (lampiran masuk & surat balasan dari Workspace — wewenang Admin BPL & Super Admin)
        if (SuratMasuk::where('berkas_id', $berkas->id)->orWhere('berkas_balasan_id', $berkas->id)->exists()) {
            return in_array($peran, [User::ROLE_ADMIN_BPL, User::ROLE_SUPER_ADMIN], true);
        }

        // 6. Pengaturan (Template SK BPL & Kop Surat per Unit / per Komisariat)
        $kunciKop = [
            'TEMPLATE_SK_MOT',
            'TEMPLATE_SK_SCREENER',
            'KOP_SURAT',
            'KOP_SURAT_PA',
            'KOP_SURAT_BPL',
            'KOP_SURAT_KOMISARIAT',
        ];
        if ($user->komisariat_id) {
            $kunciKop[] = 'KOP_SURAT_KOMISARIAT_'.((int) $user->komisariat_id);
        }
        $pengaturan = Pengaturan::whereIn('kunci', $kunciKop)->get();
        foreach ($pengaturan as $cfg) {
            if ((int) ($cfg->nilai['berkas_id'] ?? 0) === (int) $berkas->id) {
                if (str_starts_with($cfg->kunci, 'KOP_SURAT_KOMISARIAT') && $peran === User::ROLE_KOMISARIAT) {
                    return true;
                }

                return in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL, User::ROLE_ADMIN_PA], true);
            }
        }

        return false;
    }

    private function pastikanBolehLihatKader(Request $request, Kader $kader, bool $izinkanSuperAdmin): void
    {
        /** @var User $user */
        $user = $request->user();
        $peran = (string) $request->attributes->get('peran_aktif', $user->role);

        if ($user->kader_id && (int) $user->kader_id === (int) $kader->id) {
            return;
        }

        $boleh = match ($peran) {
            User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_INSTRUKTUR => true,
            User::ROLE_KOMISARIAT => (int) $user->komisariat_id === (int) $kader->komisariat_id,
            User::ROLE_KADER => (int) $user->kader_id === (int) $kader->id,
            User::ROLE_SUPER_ADMIN => $izinkanSuperAdmin,
            default => false,
        };

        if (! $boleh) {
            abort(403, 'Anda tidak berhak mengakses berkas ini.');
        }
    }
}
