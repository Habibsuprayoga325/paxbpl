<?php

namespace App\Console\Commands;

use App\Models\Kader;
use App\Models\PendaftarLk1;
use App\Models\Pengurus;
use App\Models\ProfilBidang;
use App\Models\User;
use App\Services\BerkasService;
use App\Support\FormatTeks;
use Illuminate\Console\Command;

/**
 * Menyeragamkan kapitalisasi data kader & pendaftar LK I sesuai PUEBI,
 * merapikan label jabatan Bidang Pembinaan Anggota, dan menautkan foto
 * katalog STRUKTURAL BPL untuk instruktur yang belum memiliki foto di DB.
 */
class RapikanDataProduksiCommand extends Command
{
    protected $signature = 'pabpl:rapikan-data';

    protected $description = 'Seragamkan kapitalisasi PUEBI data kader, label Bidang Pembinaan Anggota, dan foto instruktur kosong';

    public function handle(BerkasService $berkasService): int
    {
        $kaderDiubah = 0;
        $fotoDitautkan = 0;

        $katalogByNama = [];
        foreach ((array) config('struktural_bpl.instruktur_bpl', []) as $item) {
            $kunci = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) ($item['nama'] ?? '')) ?? ''));
            if ($kunci !== '') {
                $katalogByNama[$kunci] = $item;
            }
        }

        Kader::with('akun')->chunkById(100, function ($daftar) use (&$kaderDiubah, &$fotoDitautkan, $katalogByNama, $berkasService): void {
            foreach ($daftar as $kader) {
                $baru = [
                    'nama' => FormatTeks::titleCasePuebi($kader->nama) ?: $kader->nama,
                    'tempat_lahir' => $kader->tempat_lahir ? (FormatTeks::titleCasePuebi($kader->tempat_lahir) ?: $kader->tempat_lahir) : null,
                    'kampus' => $kader->kampus ? (FormatTeks::titleCasePuebi($kader->kampus) ?: $kader->kampus) : $kader->kampus,
                    'fakultas' => $kader->fakultas ? (FormatTeks::titleCasePuebi($kader->fakultas) ?: $kader->fakultas) : $kader->fakultas,
                    'jurusan' => $kader->jurusan ? (FormatTeks::titleCasePuebi($kader->jurusan) ?: $kader->jurusan) : $kader->jurusan,
                ];

                $berubah = false;
                foreach ($baru as $kol => $nilai) {
                    if ($kader->{$kol} !== $nilai) {
                        $kader->{$kol} = $nilai;
                        $berubah = true;
                    }
                }

                // Tautkan foto katalog STRUKTURAL BPL bila instruktur belum punya foto di database
                if (! $kader->foto_berkas_id) {
                    $kunci = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $kader->nama) ?? ''));
                    $ref = $katalogByNama[$kunci] ?? null;
                    if ($ref && ! empty($ref['foto'])) {
                        $path = public_path($ref['foto']);
                        if (is_file($path)) {
                            $konten = file_get_contents($path);
                            if ($konten !== false) {
                                $berkas = $berkasService->simpanDariKonten(
                                    $konten,
                                    basename($path),
                                    'image/jpeg',
                                    'jpg',
                                    null
                                );
                                $kader->foto_berkas_id = $berkas->id;
                                $berubah = true;
                                $fotoDitautkan++;
                            }
                        }
                    }
                }

                if ($berubah) {
                    $kader->save();
                    $kaderDiubah++;
                    if ($kader->akun && $kader->akun->nama !== $kader->nama) {
                        $kader->akun->update(['nama' => $kader->nama]);
                    }
                }
            }
        });

        $pendaftarDiubah = 0;
        PendaftarLk1::chunkById(100, function ($daftar) use (&$pendaftarDiubah): void {
            foreach ($daftar as $pd) {
                $baru = [
                    'nama' => FormatTeks::titleCasePuebi($pd->nama) ?: $pd->nama,
                    'kampus' => $pd->kampus ? (FormatTeks::titleCasePuebi($pd->kampus) ?: $pd->kampus) : $pd->kampus,
                    'fakultas' => $pd->fakultas ? (FormatTeks::titleCasePuebi($pd->fakultas) ?: $pd->fakultas) : $pd->fakultas,
                    'jurusan' => $pd->jurusan ? (FormatTeks::titleCasePuebi($pd->jurusan) ?: $pd->jurusan) : $pd->jurusan,
                ];
                $berubah = false;
                foreach ($baru as $kol => $nilai) {
                    if ($pd->{$kol} !== $nilai) {
                        $pd->{$kol} = $nilai;
                        $berubah = true;
                    }
                }
                if ($berubah) {
                    $pd->save();
                    $pendaftarDiubah++;
                }
            }
        });

        // Rapikan jabatan pengurus & profil bidang yang masih menuliskan "Bidang PA" / "(PA)"
        $pengurusDiubah = 0;
        foreach (Pengurus::all() as $pg) {
            $jabBaru = preg_replace('/\bBidang PA\b/u', 'Bidang Pembinaan Anggota', (string) $pg->jabatan) ?? $pg->jabatan;
            $namaBaru = $pg->nama_manual
                ? (preg_replace('/\bBidang PA\b/u', 'Bidang Pembinaan Anggota', (string) $pg->nama_manual) ?? $pg->nama_manual)
                : $pg->nama_manual;
            if ($jabBaru !== $pg->jabatan || $namaBaru !== $pg->nama_manual) {
                $pg->update(['jabatan' => $jabBaru, 'nama_manual' => $namaBaru]);
                $pengurusDiubah++;
            }
        }

        foreach (ProfilBidang::all() as $pb) {
            $teksBaru = str_replace(
                ['Bidang Pembinaan Anggota (PA)', 'Bidang PA', 'Admin Bidang PA', 'Admin PA'],
                ['Bidang Pembinaan Anggota', 'Bidang Pembinaan Anggota', 'Admin Pembinaan Anggota', 'Admin Pembinaan Anggota'],
                (string) $pb->profil
            );
            if ($teksBaru !== (string) $pb->profil) {
                $pb->update(['profil' => $teksBaru]);
            }
        }

        User::where('role', User::ROLE_ADMIN_PA)
            ->whereIn('nama', ['Admin PA', 'Admin Bidang PA'])
            ->update(['nama' => 'Admin Pembinaan Anggota']);

        $this->info("Selesai merapikan data: {$kaderDiubah} kader, {$fotoDitautkan} foto instruktur, {$pendaftarDiubah} pendaftar LK I, {$pengurusDiubah} jabatan pengurus.");

        return self::SUCCESS;
    }
}
