<?php

namespace App\Services;

use App\Models\DirektoriInstruktur;
use App\Models\Kader;
use App\Models\Pengurus;
use App\Support\FormatTeks;
use Illuminate\Support\Collection;

/**
 * Menyusun data Direktori Instruktur & Bagan Struktural Bidang Pembinaan Anggota × BPL
 * secara dinamis dari tabel database `direktori_instruktur`, `kader`, dan `pengurus`.
 * Pengaturan penuh Direktori & Bagan BPL dikelola langsung oleh Admin BPL.
 */
class DirektoriPublikService
{
    /** @var array<int, string> */
    private const JENJANG_DIREKTORI = ['LK II', 'LKK', 'LK III', 'SC'];

    /**
     * @param  Collection<int, Pengurus>  $pengurusPa
     * @param  Collection<int, Pengurus>  $pengurusBpl
     * @return array<string, mixed>
     */
    public function susun(Collection $pengurusPa, Collection $pengurusBpl): array
    {
        // Pastikan tabel direktori_instruktur terisi 14 data bawaan BPL saat pertama kali dipakai
        DirektoriInstruktur::seedBawaanJikaKosong();

        $normNama = static fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', $s) ?? ''));

        $entriDb = DirektoriInstruktur::with([
            'foto',
            'kader.foto',
            'kader.sertifikat',
            'kader.spesialisasi',
            'kader.riwayatPengelolaan' => fn ($q) => $q->where('status', 'diverifikasi')->orderByDesc('tanggal_mulai')->limit(6),
        ])
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $profilList = [];
        $sudahKaderId = [];
        $sudahNama = [];
        $nextId = 1;

        foreach ($entriDb as $entri) {
            $kader = $entri->kader;
            $nama = FormatTeks::titleCasePuebi($entri->nama) ?: $entri->nama;
            $key = $normNama($nama);
            $sudahNama[$key] = true;
            if ($entri->kader_id) {
                $sudahKaderId[(int) $entri->kader_id] = true;
            }

            // Gabungkan jenjang dari tabel direktori_instruktur + sertifikat kader (jika tertaut)
            $jenjangMap = [];
            foreach ((array) ($entri->jenjang_training ?? []) as $jj) {
                $kode = trim((string) ($jj['jenjang'] ?? ''));
                $pel = trim((string) ($jj['pelaksana'] ?? ''));
                if ($kode === '' || $pel === '') {
                    continue;
                }
                $jenjangMap[$kode] = [
                    'jenjang' => $kode,
                    'pelaksana' => $this->rapikanPelaksana($pel),
                    'tahun' => ! empty($jj['tahun']) ? (int) $jj['tahun'] : null,
                ];
            }
            if ($kader) {
                foreach ($kader->sertifikat as $s) {
                    if (! in_array($s->jenjang, self::JENJANG_DIREKTORI, true)) {
                        continue;
                    }
                    if (! isset($jenjangMap[$s->jenjang])) {
                        $jenjangMap[$s->jenjang] = [
                            'jenjang' => $s->jenjang,
                            'pelaksana' => $this->rapikanPelaksana($s->pelaksana),
                            'tahun' => $s->tahun ? (int) $s->tahun : null,
                        ];
                    }
                }
            }
            $jenjangTerurut = $this->urutkanJenjang(array_values($jenjangMap));

            // Gabungkan sindikat dari direktori_instruktur + spesialisasi kader jika direktori kosong
            $sindikatRaw = (array) ($entri->sindikat ?? []);
            if ($sindikatRaw === [] && $kader) {
                $sindikatRaw = $kader->spesialisasi->pluck('nama')->all();
            }
            $sindikat = collect($sindikatRaw)
                ->map(fn ($m) => FormatTeks::normalisasiSindikat((string) $m))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $riwayat = $kader
                ? $kader->riwayatPengelolaan->map(fn ($rw) => trim(
                    $rw->jenjang.($rw->sebagai ? ' ('.$rw->sebagai.')' : '')
                    .' — '.($rw->penyelenggara ?: 'HMI Cabang (P) Kabupaten Bekasi')
                    .($rw->tanggal_mulai ? ' · '.$rw->tanggal_mulai->format('Y') : '')
                ))->values()->all()
                : [];

            $profilList[] = [
                'id' => $nextId++,
                'direktori_id' => $entri->id,
                'kader_id' => $entri->kader_id,
                'nama' => $nama,
                'inisial' => $entri->inisial(),
                'foto' => $entri->fotoUrl(),
                'jabatan' => $entri->jabatan,
                'kelompok_bagan' => $entri->kelompok_bagan,
                'tampil_bagan' => (bool) $entri->tampil_bagan,
                'bidang' => 'bpl',
                'peran_lengkap' => [$entri->jabatan.' — Badan Pengelola Latihan (BPL)'],
                'level' => (int) $entri->level,
                'urutan' => (int) $entri->urutan,
                'jenjang' => $jenjangTerurut,
                'sindikat' => $sindikat,
                'riwayat' => $riwayat,
                'status' => 'Aktif',
            ];
        }

        // Lengkapi otomatis bila ada instruktur aktif baru di tabel kader yang belum masuk direktori_instruktur
        $instrukturTambahan = Kader::with([
            'foto',
            'sertifikat',
            'spesialisasi',
            'riwayatPengelolaan' => fn ($q) => $q->where('status', 'diverifikasi')->orderByDesc('tanggal_mulai')->limit(6),
        ])
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->orderBy('nama')
            ->get();

        foreach ($instrukturTambahan as $kader) {
            $nama = FormatTeks::titleCasePuebi($kader->nama) ?: $kader->nama;
            $key = $normNama($nama);
            if (isset($sudahKaderId[(int) $kader->id]) || isset($sudahNama[$key])) {
                continue;
            }
            $sudahNama[$key] = true;

            $jenjangMap = [];
            foreach ($kader->sertifikat as $s) {
                if (! in_array($s->jenjang, self::JENJANG_DIREKTORI, true)) {
                    continue;
                }
                $jenjangMap[$s->jenjang] = [
                    'jenjang' => $s->jenjang,
                    'pelaksana' => $this->rapikanPelaksana($s->pelaksana),
                    'tahun' => $s->tahun ? (int) $s->tahun : null,
                ];
            }

            $sindikat = $kader->spesialisasi->pluck('nama')
                ->map(fn ($m) => FormatTeks::normalisasiSindikat((string) $m))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $riwayat = $kader->riwayatPengelolaan->map(fn ($rw) => trim(
                $rw->jenjang.($rw->sebagai ? ' ('.$rw->sebagai.')' : '')
                .' — '.($rw->penyelenggara ?: 'HMI Cabang (P) Kabupaten Bekasi')
                .($rw->tanggal_mulai ? ' · '.$rw->tanggal_mulai->format('Y') : '')
            ))->values()->all();

            $profilList[] = [
                'id' => $nextId++,
                'direktori_id' => null,
                'kader_id' => $kader->id,
                'nama' => $nama,
                'inisial' => $kader->inisial(),
                'foto' => $kader->foto_berkas_id ? route('publik.instruktur.foto', $kader).'?v='.$kader->foto_berkas_id : null,
                'jabatan' => 'Anggota Instruktur',
                'kelompok_bagan' => 'anggota',
                'tampil_bagan' => false,
                'bidang' => 'bpl',
                'peran_lengkap' => ['Anggota Instruktur — Badan Pengelola Latihan (BPL)'],
                'level' => 5,
                'urutan' => 100,
                'jenjang' => $this->urutkanJenjang(array_values($jenjangMap)),
                'sindikat' => $sindikat,
                'riwayat' => $riwayat,
                'status' => 'Aktif',
            ];
        }

        usort($profilList, fn ($a, $b) => [$a['urutan'], $a['nama']] <=> [$b['urutan'], $b['nama']]);

        $profilByNama = [];
        foreach ($profilList as $pr) {
            $profilByNama[$normNama($pr['nama'])] = $pr;
        }

        // ================= BAGAN STRUKTURAL BIDANG PEMBINAAN ANGGOTA =================
        $paKet = [];
        $paInti = [];
        $paAnggota = [];

        foreach ($pengurusPa as $p) {
            $namaTampil = $p->namaTampil();
            $namaAsli = $p->nama_manual ?: ($p->kader?->nama ?? '');
            $profilCocok = $namaAsli !== '' ? ($profilByNama[$normNama($namaAsli)] ?? null) : null;
            $fotoUrl = ($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                ? route('publik.pengurus.foto', $p)
                : ($profilCocok['foto'] ?? null);

            $profilId = $profilCocok['id'] ?? null;
            if ($profilId === null && $namaAsli !== '') {
                $profilId = $nextId++;
                $jenjangPa = [];
                if ($p->kader) {
                    $p->kader->loadMissing('sertifikat');
                    foreach ($p->kader->sertifikat as $s) {
                        $jenjangPa[] = [
                            'jenjang' => $s->jenjang,
                            'pelaksana' => $this->rapikanPelaksana($s->pelaksana),
                            'tahun' => $s->tahun ? (int) $s->tahun : null,
                        ];
                    }
                }
                $profilList[] = [
                    'id' => $profilId,
                    'direktori_id' => null,
                    'kader_id' => $p->kader_id,
                    'nama' => FormatTeks::titleCasePuebi($namaAsli) ?: $namaAsli,
                    'inisial' => $p->inisial(),
                    'foto' => $fotoUrl,
                    'jabatan' => $p->jabatan,
                    'kelompok_bagan' => 'pa',
                    'tampil_bagan' => true,
                    'bidang' => 'pa',
                    'peran_lengkap' => [$p->jabatan.' — Bidang Pembinaan Anggota'],
                    'level' => $this->tentukanLevelJabatan($p->jabatan, 2),
                    'urutan' => (int) $p->urutan,
                    'jenjang' => $this->urutkanJenjang($jenjangPa),
                    'sindikat' => [],
                    'riwayat' => [],
                    'status' => 'Aktif',
                    'hanya_struktural' => true,
                ];
            }

            $levelPa = $this->tentukanLevelJabatan($p->jabatan, (int) $p->urutan <= 1 ? 1 : 2);
            $nodePa = [
                'profil_id' => $profilId,
                'nama' => $namaTampil,
                'jabatan' => $p->jabatan,
                'inisial' => $p->inisial(),
                'foto' => $fotoUrl,
                'level' => $levelPa,
            ];

            if ($levelPa <= 1 && count($paKet) === 0) {
                $paKet[] = $nodePa;
            } elseif ($levelPa === 2) {
                $paInti[] = $nodePa;
            } else {
                $paAnggota[] = $nodePa;
            }
        }

        // ================= BAGAN STRUKTURAL BPL (POHON HIERARKI) =================
        $bplKetua = null;
        $bplInti = [];
        $cabangMap = [
            'bidang_pik' => ['label' => 'Pembinaan Instruktur & Kurikulum', 'ketua' => null, 'wakil' => []],
            'bidang_hal' => ['label' => 'Hubungan Antar Lembaga', 'ketua' => null, 'wakil' => []],
            'bidang_id' => ['label' => 'Informasi & Digitalisasi', 'ketua' => null, 'wakil' => []],
            'bidang_lain' => ['label' => 'Bidang / Divisi Lainnya', 'ketua' => null, 'wakil' => []],
        ];

        foreach ($profilList as $pr) {
            if (! empty($pr['hanya_struktural']) || empty($pr['tampil_bagan'])) {
                continue;
            }
            $node = [
                'profil_id' => $pr['id'],
                'nama' => $pr['nama'],
                'jabatan' => $pr['jabatan'],
                'inisial' => $pr['inisial'],
                'foto' => $pr['foto'],
                'level' => $pr['level'],
            ];
            $kel = $pr['kelompok_bagan'] ?? 'anggota';

            if ($kel === 'ketua_umum' && $bplKetua === null) {
                $bplKetua = $node;
            } elseif (in_array($kel, ['sekretaris_umum', 'bendahara_umum'], true)) {
                $bplInti[] = $node;
            } elseif (isset($cabangMap[$kel])) {
                if ((int) $pr['level'] <= 3 && $cabangMap[$kel]['ketua'] === null) {
                    $cabangMap[$kel]['ketua'] = $node;
                } else {
                    $cabangMap[$kel]['wakil'][] = $node;
                }
            }
        }

        $bplCabang = array_values(array_filter(
            $cabangMap,
            fn ($c) => $c['ketua'] !== null || $c['wakil'] !== []
        ));

        // Khusus direktori kartu instruktur (tanpa pengurus PA non-instruktur)
        $direktoriInstruktur = array_values(array_filter($profilList, fn ($p) => empty($p['hanya_struktural'])));

        // Hitung statistik jenjang & daftar sindikat unik
        $hitungJenjang = ['LK II' => 0, 'LKK' => 0, 'LK III' => 0, 'SC' => 0];
        $semuaSindikat = [];
        foreach ($direktoriInstruktur as $ins) {
            $jenjangIns = array_column($ins['jenjang'], 'jenjang');
            foreach (array_keys($hitungJenjang) as $jj) {
                if (in_array($jj, $jenjangIns, true)) {
                    $hitungJenjang[$jj]++;
                }
            }
            foreach ($ins['sindikat'] as $sk) {
                $semuaSindikat[$sk] = ($semuaSindikat[$sk] ?? 0) + 1;
            }
        }

        $daftarSindikat = [];
        foreach (DirektoriInstruktur::SINDIKAT_BAKU as $namaSk) {
            if (isset($semuaSindikat[$namaSk])) {
                $daftarSindikat[] = $namaSk;
            }
        }
        foreach (array_keys($semuaSindikat) as $namaSk) {
            if (! in_array($namaSk, $daftarSindikat, true)) {
                $daftarSindikat[] = $namaSk;
            }
        }

        return [
            'statistik' => [
                'hitung_jenjang' => $hitungJenjang,
            ],
            'bagan_pa' => [
                'ketua' => $paKet[0] ?? null,
                'inti' => $paInti,
                'anggota' => $paAnggota,
            ],
            'bagan_bpl' => [
                'ketua' => $bplKetua,
                'inti' => $bplInti,
                'cabang' => $bplCabang,
            ],
            'instruktur' => $direktoriInstruktur,
            'semua_profil' => $profilList,
            'daftar_sindikat' => $daftarSindikat,
        ];
    }

    private function rapikanPelaksana(string $pelaksana): string
    {
        $teks = trim($pelaksana);
        $teks = preg_replace('/^Cab\.\s*/i', 'Cabang ', $teks) ?? $teks;
        $teks = preg_replace('/^Kom\.\s*/i', 'Komisariat ', $teks) ?? $teks;

        return FormatTeks::titleCasePuebi($teks) ?: $teks;
    }

    /**
     * @param  array<int, array{jenjang: string, pelaksana: string, tahun: int|null}>  $items
     * @return array<int, array{jenjang: string, pelaksana: string, tahun: int|null}>
     */
    private function urutkanJenjang(array $items): array
    {
        $bobot = ['LK I' => 1, 'LK II' => 2, 'LKK' => 3, 'LK III' => 4, 'SC' => 5, 'LPP' => 6];
        usort($items, fn ($a, $b) => ($bobot[$a['jenjang']] ?? 99) <=> ($bobot[$b['jenjang']] ?? 99));

        return $items;
    }

    private function tentukanLevelJabatan(string $jabatan, int $default = 5): int
    {
        $low = mb_strtolower($jabatan);
        if (str_contains($low, 'ketua umum') || str_contains($low, 'ketua bidang pembinaan anggota') || str_contains($low, 'ketua bidang pa')) {
            return 1;
        }
        if (str_contains($low, 'sekretaris umum') || str_contains($low, 'bendahara') || str_contains($low, 'sekretaris bidang pa') || str_contains($low, 'sekretaris bidang pembinaan')) {
            return 2;
        }
        if (str_contains($low, 'ketua bidang') || str_contains($low, 'kepala departemen')) {
            return 3;
        }
        if (str_contains($low, 'wakil') || str_contains($low, 'divisi') || str_contains($low, 'departemen')) {
            return 4;
        }

        return $default;
    }
}
