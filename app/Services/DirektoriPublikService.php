<?php

namespace App\Services;

use App\Models\Kader;
use App\Models\Pengurus;
use App\Support\FormatTeks;
use Illuminate\Support\Collection;

/**
 * Menyusun data Direktori Instruktur & Bagan Struktural Bidang Pembinaan Anggota × BPL
 * secara dinamis dari database, diperkaya dengan katalog foto & referensi STRUKTURAL BPL
 * agar data terbaru dari dashboard selalu menjadi prioritas tanpa duplikasi.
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
        $katalog = collect(config('struktural_bpl.instruktur_bpl', []));
        $normNama = static fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', $s) ?? ''));

        $katalogByNama = [];
        foreach ($katalog as $item) {
            $katalogByNama[$normNama((string) ($item['nama'] ?? ''))] = $item;
        }

        // Pengurus BPL & Bidang Pembinaan Anggota dari database (dinamis)
        $jabatanDbByKaderId = [];
        $jabatanDbByNama = [];
        foreach ($pengurusBpl->concat($pengurusPa) as $p) {
            $bidangLabel = $p->bidang === 'bpl' ? 'Badan Pengelola Latihan (BPL)' : 'Bidang Pembinaan Anggota';
            $entry = [
                'jabatan' => trim((string) $p->jabatan),
                'bidang' => $p->bidang,
                'bidang_label' => $bidangLabel,
                'pengurus_id' => $p->id,
                'urutan' => (int) $p->urutan,
                'foto_url' => ($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                    ? route('publik.pengurus.foto', $p)
                    : null,
            ];
            if ($p->kader_id) {
                $jabatanDbByKaderId[(int) $p->kader_id][] = $entry;
            }
            $namaPeng = $p->nama_manual ?: ($p->kader?->nama ?? '');
            if ($namaPeng !== '') {
                $jabatanDbByNama[$normNama($namaPeng)][] = $entry;
            }
        }

        // Instruktur aktif dari database
        $instrukturDb = Kader::with([
            'foto',
            'sertifikat',
            'spesialisasi',
            'riwayatPengelolaan' => fn ($q) => $q->where('status', 'diverifikasi')->orderByDesc('tanggal_mulai')->limit(6),
        ])
            ->where('is_instruktur', true)
            ->where('instruktur_aktif', true)
            ->orderBy('nama')
            ->get();

        $profilList = [];
        $sudahMasukNama = [];
        $nextId = 1;

        foreach ($instrukturDb as $kader) {
            $nama = FormatTeks::titleCasePuebi($kader->nama) ?: $kader->nama;
            $key = $normNama($kader->nama);
            $sudahMasukNama[$key] = true;
            $ref = $katalogByNama[$key] ?? null;

            $jabatanEntries = $jabatanDbByKaderId[(int) $kader->id]
                ?? $jabatanDbByNama[$key]
                ?? [];

            $jabatanUtama = $jabatanEntries[0]['jabatan']
                ?? ($ref['jabatan'] ?? 'Instruktur BPL');
            $daftarPeran = collect($jabatanEntries)
                ->map(fn ($e) => $e['jabatan'].' — '.$e['bidang_label'])
                ->unique()
                ->values()
                ->all();
            if ($daftarPeran === []) {
                $daftarPeran[] = $jabatanUtama.' — Badan Pengelola Latihan (BPL)';
            }

            // Gabungkan sertifikat DB + referensi (prioritas DB agar perubahan di dashboard langsung tampil)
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
            if ($ref && ! empty($ref['jenjang'])) {
                foreach ($ref['jenjang'] as $rj) {
                    if (! isset($jenjangMap[$rj['jenjang']])) {
                        $jenjangMap[$rj['jenjang']] = [
                            'jenjang' => $rj['jenjang'],
                            'pelaksana' => $this->rapikanPelaksana((string) $rj['pelaksana']),
                            'tahun' => $rj['tahun'] ?? null,
                        ];
                    }
                }
            }
            $jenjangTerurut = $this->urutkanJenjang(array_values($jenjangMap));

            // Gabungkan spesialisasi DB + referensi sindikat (dinormalisasi)
            $sindikatRaw = $kader->spesialisasi->pluck('nama')->all();
            if ($sindikatRaw === [] && $ref && ! empty($ref['sindikat'])) {
                $sindikatRaw = $ref['sindikat'];
            }
            $sindikat = collect($sindikatRaw)
                ->map(fn ($m) => FormatTeks::normalisasiSindikat((string) $m))
                ->filter()
                ->unique()
                ->values()
                ->all();

            // Foto: prioritas foto DB kader -> foto pengurus DB -> foto resmi folder STRUKTURAL BPL
            $fotoUrl = null;
            if ($kader->foto_berkas_id) {
                $fotoUrl = route('publik.instruktur.foto', $kader).'?v='.$kader->foto_berkas_id;
            } elseif (! empty($jabatanEntries[0]['foto_url'])) {
                $fotoUrl = $jabatanEntries[0]['foto_url'];
            } elseif ($ref && ! empty($ref['foto']) && is_file(public_path($ref['foto']))) {
                $fotoUrl = asset($ref['foto']);
            }

            $riwayat = $kader->riwayatPengelolaan->map(fn ($rw) => trim(
                $rw->jenjang.($rw->sebagai ? ' ('.$rw->sebagai.')' : '')
                .' — '.($rw->penyelenggara ?: 'HMI Cabang (P) Kabupaten Bekasi')
                .($rw->tanggal_mulai ? ' · '.$rw->tanggal_mulai->format('Y') : '')
            ))->values()->all();

            $profilList[] = [
                'id' => $nextId++,
                'kader_id' => $kader->id,
                'nama' => $nama,
                'inisial' => $kader->inisial(),
                'foto' => $fotoUrl,
                'jabatan' => $jabatanUtama,
                'bidang' => $jabatanEntries[0]['bidang'] ?? 'bpl',
                'peran_lengkap' => $daftarPeran,
                'level' => $this->tentukanLevelJabatan($jabatanUtama, $ref['level'] ?? 5),
                'urutan' => $jabatanEntries[0]['urutan'] ?? ($ref['urutan'] ?? 50),
                'jenjang' => $jenjangTerurut,
                'sindikat' => $sindikat,
                'riwayat' => $riwayat,
                'status' => 'Aktif',
            ];
        }

        // Lengkapi dari katalog STRUKTURAL BPL untuk instruktur yang belum sempat diinput ke tabel kader
        foreach ($katalog as $ref) {
            $key = $normNama((string) ($ref['nama'] ?? ''));
            if ($key === '' || isset($sudahMasukNama[$key])) {
                continue;
            }
            $sudahMasukNama[$key] = true;

            $jabatanEntries = $jabatanDbByNama[$key] ?? [];
            $jabatanUtama = $jabatanEntries[0]['jabatan'] ?? (string) ($ref['jabatan'] ?? 'Anggota Instruktur');
            $fotoUrl = ! empty($jabatanEntries[0]['foto_url'])
                ? $jabatanEntries[0]['foto_url']
                : (! empty($ref['foto']) && is_file(public_path($ref['foto'])) ? asset($ref['foto']) : null);

            $jenjangTerurut = $this->urutkanJenjang(array_map(fn ($j) => [
                'jenjang' => $j['jenjang'],
                'pelaksana' => $this->rapikanPelaksana((string) $j['pelaksana']),
                'tahun' => $j['tahun'] ?? null,
            ], (array) ($ref['jenjang'] ?? [])));

            $sindikat = collect((array) ($ref['sindikat'] ?? []))
                ->map(fn ($m) => FormatTeks::normalisasiSindikat((string) $m))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $profilList[] = [
                'id' => $nextId++,
                'kader_id' => null,
                'nama' => (string) $ref['nama'],
                'inisial' => $this->buatInisial((string) $ref['nama']),
                'foto' => $fotoUrl,
                'jabatan' => $jabatanUtama,
                'bidang' => $jabatanEntries[0]['bidang'] ?? 'bpl',
                'peran_lengkap' => [$jabatanUtama.' — Badan Pengelola Latihan (BPL)'],
                'level' => (int) ($ref['level'] ?? 5),
                'urutan' => (int) ($ref['urutan'] ?? 50),
                'jenjang' => $jenjangTerurut,
                'sindikat' => $sindikat,
                'riwayat' => [],
                'status' => 'Aktif',
            ];
        }

        // Susun urutan direktori: struktural puncak dulu, lalu nama A-Z
        usort($profilList, fn ($a, $b) => [$a['urutan'], $a['nama']] <=> [$b['urutan'], $b['nama']]);

        // Indeks profil berdasarkan nama untuk menghubungkan kotak Bagan Struktural -> Modal Detail
        $profilByNama = [];
        foreach ($profilList as $pr) {
            $profilByNama[$normNama($pr['nama'])] = $pr;
        }

        // Bangun daftar node Struktural Bidang Pembinaan Anggota (dinamis dari tabel pengurus PA)
        $strukturalPa = [];
        foreach ($pengurusPa as $p) {
            $namaTampil = $p->namaTampil();
            $namaAsli = $p->nama_manual ?: ($p->kader?->nama ?? '');
            $profilCocok = $namaAsli !== '' ? ($profilByNama[$normNama($namaAsli)] ?? null) : null;
            $fotoUrl = ($p->foto_berkas_id || $p->kader?->foto_berkas_id)
                ? route('publik.pengurus.foto', $p)
                : ($profilCocok['foto'] ?? null);

            $profilId = $profilCocok['id'] ?? null;
            // Jika pengurus Bidang Pembinaan Anggota bukan instruktur BPL, tetap siapkan data modal profilnya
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
                    'kader_id' => $p->kader_id,
                    'nama' => FormatTeks::titleCasePuebi($namaAsli) ?: $namaAsli,
                    'inisial' => $p->inisial(),
                    'foto' => $fotoUrl,
                    'jabatan' => $p->jabatan,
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

            $strukturalPa[] = [
                'profil_id' => $profilId,
                'nama' => $namaTampil,
                'jabatan' => $p->jabatan,
                'inisial' => $p->inisial(),
                'foto' => $fotoUrl,
                'level' => $this->tentukanLevelJabatan($p->jabatan, (int) $p->urutan <= 1 ? 1 : 2),
            ];
        }

        // Bangun daftar node Struktural BPL (pengurus inti level 1–4; jika DB punya pengurus BPL bertaut kader, tampilkan juga)
        $strukturalBpl = [];
        $bplSudahNama = [];
        foreach ($pengurusBpl as $p) {
            $namaAsli = $p->nama_manual ?: ($p->kader?->nama ?? '');
            if ($namaAsli === '') {
                continue;
            }
            $key = $normNama($namaAsli);
            $bplSudahNama[$key] = true;
            $pr = $profilByNama[$key] ?? null;
            $fotoUrl = $pr['foto'] ?? (($p->foto_berkas_id || $p->kader?->foto_berkas_id) ? route('publik.pengurus.foto', $p) : null);
            $profilId = $pr['id'] ?? null;

            if ($profilId === null) {
                $profilId = $nextId++;
                $jenjangBpl = [];
                if ($p->kader) {
                    $p->kader->loadMissing('sertifikat');
                    foreach ($p->kader->sertifikat as $s) {
                        $jenjangBpl[] = [
                            'jenjang' => $s->jenjang,
                            'pelaksana' => $this->rapikanPelaksana($s->pelaksana),
                            'tahun' => $s->tahun ? (int) $s->tahun : null,
                        ];
                    }
                }
                $profilList[] = [
                    'id' => $profilId,
                    'kader_id' => $p->kader_id,
                    'nama' => FormatTeks::titleCasePuebi($namaAsli) ?: $namaAsli,
                    'inisial' => $p->inisial(),
                    'foto' => $fotoUrl,
                    'jabatan' => $p->jabatan,
                    'bidang' => 'bpl',
                    'peran_lengkap' => [$p->jabatan.' — Badan Pengelola Latihan (BPL)'],
                    'level' => $this->tentukanLevelJabatan($p->jabatan, (int) $p->urutan),
                    'urutan' => (int) $p->urutan,
                    'jenjang' => $this->urutkanJenjang($jenjangBpl),
                    'sindikat' => [],
                    'riwayat' => [],
                    'status' => 'Aktif',
                    'hanya_struktural' => true,
                ];
            }

            $strukturalBpl[] = [
                'profil_id' => $profilId,
                'nama' => $pr['nama'] ?? $p->namaTampil(),
                'jabatan' => $p->jabatan,
                'inisial' => $pr['inisial'] ?? $p->inisial(),
                'foto' => $fotoUrl,
                'level' => $this->tentukanLevelJabatan($p->jabatan, (int) $p->urutan),
            ];
        }
        foreach ($profilList as $pr) {
            if (($pr['bidang'] ?? '') !== 'bpl' || ! empty($pr['hanya_struktural'])) {
                continue;
            }
            if (($pr['level'] ?? 5) > 4) {
                continue; // Anggota Instruktur tampil di direktori kartu, bukan menumpuk bagan struktural inti
            }
            $key = $normNama($pr['nama']);
            if (isset($bplSudahNama[$key])) {
                continue;
            }
            $bplSudahNama[$key] = true;
            $strukturalBpl[] = [
                'profil_id' => $pr['id'],
                'nama' => $pr['nama'],
                'jabatan' => $pr['jabatan'],
                'inisial' => $pr['inisial'],
                'foto' => $pr['foto'],
                'level' => $pr['level'],
            ];
        }

        // Khusus direktori instruktur (tidak termasuk pengurus non-instruktur)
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

        // Urutan baku sindikat
        $urutanSindikat = [
            'Nilai-nilai Dasar Perjuangan (NDP)',
            'Mission HMI',
            'Konstitusi HMI',
            'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
            'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
            'Pedoman Perkaderan',
            'Wawasan Nusantara',
            'Teori Perubahan Sosial (TPS)',
            'Ideopolitorstratak',
            'Studi Gerakan Islam',
        ];
        $daftarSindikat = [];
        foreach ($urutanSindikat as $namaSk) {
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
                'total_instruktur' => count($direktoriInstruktur),
                'total_sindikat' => count($daftarSindikat),
                'total_jenjang' => count(self::JENJANG_DIREKTORI),
                'total_struktural' => count($strukturalPa) + count($strukturalBpl),
                'hitung_jenjang' => $hitungJenjang,
            ],
            'struktural_pa' => $strukturalPa,
            'struktural_bpl' => $strukturalBpl,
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
        if (str_contains($low, 'sekretaris umum') || str_contains($low, 'sekretaris bidang pa') || str_contains($low, 'sekretaris bidang pembinaan')) {
            return 2;
        }
        if (str_contains($low, 'ketua bidang') || str_contains($low, 'bendahara')) {
            return 3;
        }
        if (str_contains($low, 'wakil sekretaris') || str_contains($low, 'divisi')) {
            return 4;
        }

        return $default;
    }

    private function buatInisial(string $nama): string
    {
        $bagian = preg_split('/\s+/', trim($nama)) ?: [];
        $inisial = '';
        foreach (array_slice($bagian, 0, 2) as $kata) {
            $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
        }

        return $inisial ?: 'IN';
    }
}
