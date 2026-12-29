<?php

namespace App\Support;

/**
 * Penyeragaman kapitalisasi teks berbasis PUEBI (Title Case formal Indonesia)
 * sambil menjaga singkatan/akronim resmi organisasi dan akademik tetap kapital penuh.
 */
class FormatTeks
{
    /** @var array<string, string> */
    private const AKRONIM = [
        'hmi' => 'HMI',
        'pa' => 'PA',
        'bpl' => 'BPL',
        'lk' => 'LK',
        'lkk' => 'LKK',
        'lpp' => 'LPP',
        'sc' => 'SC',
        'ndp' => 'NDP',
        'kmo' => 'KMO',
        'spi' => 'SPI',
        'sph' => 'SPH',
        'spi/sph' => 'SPI/SPH',
        'tps' => 'TPS',
        'sgi' => 'SGI',
        'upb' => 'UPB',
        'stebi' => 'STEBI',
        'stie' => 'STIE',
        'stmik' => 'STMIK',
        'stai' => 'STAI',
        'stkip' => 'STKIP',
        'itb' => 'ITB',
        'ui' => 'UI',
        'ugm' => 'UGM',
        'unisma' => 'UNISMA',
        'unsika' => 'UNSIKA',
        'unj' => 'UNJ',
        'uin' => 'UIN',
        'badko' => 'BADKO',
        'pb' => 'PB',
        'nik' => 'NIK',
        'nim' => 'NIM',
        'ktp' => 'KTP',
        'pdf' => 'PDF',
        'csv' => 'CSV',
        'wib' => 'WIB',
        'swt' => 'SWT',
        'saw' => 'SAW',
        'wr.' => 'Wr.',
        'wb.' => 'Wb.',
        'ti' => 'TI',
        'si' => 'SI',
        'ft' => 'FT',
        'feb' => 'FEB',
        'fh' => 'FH',
        'fkip' => 'FKIP',
        'fisip' => 'FISIP',
        'fkm' => 'FKM',
        'fai' => 'FAI',
        'fatek' => 'FATEK',
        's1' => 'S1',
        's2' => 'S2',
        's3' => 'S3',
        'd3' => 'D3',
        'd4' => 'D4',
        'rt' => 'RT',
        'rw' => 'RW',
        'dki' => 'DKI',
        'wa' => 'WA',
        'hp' => 'HP',
        'mot' => 'MoT',
        'oc' => 'OC',
        'kohati' => 'Kohati',
        'i' => 'I',
        'ii' => 'II',
        'iii' => 'III',
        'iv' => 'IV',
        'v' => 'V',
        'vi' => 'VI',
        'vii' => 'VII',
        'viii' => 'VIII',
        'ix' => 'IX',
        'x' => 'X',
        'p' => 'P',
        'sd' => 'SD',
        'smp' => 'SMP',
        'sma' => 'SMA',
        'smk' => 'SMK',
        'it' => 'IT',
        'ai' => 'AI',
        'umkm' => 'UMKM',
    ];

    /** @var array<int, string> */
    private const PARTIKEL_KECIL = [
        'dan', 'atau', 'di', 'ke', 'dari', 'yang', 'untuk', 'oleh',
        'pada', 'dengan', 'dalam', 'atas', 'serta', 'tentang',
        'antara', 'sebagai', 'bagi', 'terhadap', 'per', 'via',
    ];

    /**
     * Ubah teks menjadi Title Case sesuai PUEBI.
     * Contoh:
     * - "Teknik informatika" -> "Teknik Informatika"
     * - "fakultas ekonomi dan bisnis" -> "Fakultas Ekonomi dan Bisnis"
     * - "komisariat (p) at-taqwa" -> "Komisariat (P) At-Taqwa"
     * - "universitas pelita bangsa (upb)" -> "Universitas Pelita Bangsa (UPB)"
     */
    public static function titleCasePuebi(?string $teks): ?string
    {
        if ($teks === null) {
            return null;
        }

        $bersih = trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
        if ($bersih === '') {
            return '';
        }

        $kataList = explode(' ', $bersih);
        $hasil = [];
        $total = count($kataList);

        foreach ($kataList as $idx => $kata) {
            $hasil[] = self::formatKata($kata, $idx === 0, $idx === $total - 1);
        }

        return implode(' ', $hasil);
    }

    private static function formatKata(string $kata, bool $awalKalimat, bool $akhirKalimat): string
    {
        // Tangani tanda hubung / garis miring: "At-Taqwa", "SPI/SPH", "Nilai-nilai"
        if (str_contains($kata, '/')) {
            $pecah = explode('/', $kata);

            return implode('/', array_map(fn (string $p) => self::formatKata($p, true, false), $pecah));
        }

        if (str_contains($kata, '-') && ! str_starts_with($kata, '-') && ! str_ends_with($kata, '-')) {
            $pecah = explode('-', $kata);
            $out = [];
            foreach ($pecah as $i => $bagian) {
                $low = mb_strtolower($bagian, 'UTF-8');
                // Pertahankan "Nilai-nilai" bila kata ulang persis dengan huruf kecil di bagian kedua yang sudah ditulis demikian
                if ($i > 0 && mb_strtolower($pecah[0], 'UTF-8') === $low && $bagian === $low) {
                    $out[] = $low;
                } else {
                    $out[] = self::formatToken($bagian, $i === 0 ? $awalKalimat : true);
                }
            }

            return implode('-', $out);
        }

        return self::formatToken($kata, $awalKalimat);
    }

    private static function formatToken(string $token, bool $awalKalimat): string
    {
        // Pisahkan tanda baca pembuka & penutup seperti "(UPB)", "Kab.", "Bekasi,"
        if (! preg_match('/^([^A-Za-z0-9\p{L}]*)([A-Za-z0-9\p{L}.]+?)([^A-Za-z0-9\p{L}.]*)$/u', $token, $m)) {
            return $token;
        }

        [$_, $depan, $inti, $belakang] = $m;
        $punyaTitikAkhir = str_ends_with($inti, '.');
        $intiTanpaTitik = $punyaTitikAkhir ? substr($inti, 0, -1) : $inti;
        $lower = mb_strtolower($intiTanpaTitik, 'UTF-8');
        $lowerDenganTitik = mb_strtolower($inti, 'UTF-8');

        // 1. Cek akronim / singkatan resmi
        if (isset(self::AKRONIM[$lowerDenganTitik])) {
            return $depan.self::AKRONIM[$lowerDenganTitik].$belakang;
        }
        if (isset(self::AKRONIM[$lower])) {
            // Khusus huruf tunggal "p" hanya kapital penuh jika dalam kurung "(P)" atau awal kalimat
            if ($lower === 'p' && ! str_contains($depan, '(') && ! $awalKalimat) {
                return $depan.'P'.($punyaTitikAkhir ? '.' : '').$belakang;
            }

            return $depan.self::AKRONIM[$lower].($punyaTitikAkhir ? '.' : '').$belakang;
        }

        // 2. Partikel/kata hubung PUEBI tetap kecil jika bukan di awal kalimat & tidak diawali kurung
        if (! $awalKalimat && $depan === '' && in_array($lower, self::PARTIKEL_KECIL, true)) {
            return $lower.($punyaTitikAkhir ? '.' : '').$belakang;
        }

        // 3. Jika sudah punya pola gelar/singkatan khusus atau camelCase gelar (mis. S.Kom., M.Pd., Dr.)
        if (str_contains($intiTanpaTitik, '.')) {
            $bagianGelar = explode('.', $intiTanpaTitik);
            $bagianGelar = array_map(fn (string $g) => $g === '' ? '' : (self::AKRONIM[mb_strtolower($g, 'UTF-8')] ?? mb_convert_case(mb_strtolower($g, 'UTF-8'), MB_CASE_TITLE, 'UTF-8')), $bagianGelar);

            return $depan.implode('.', $bagianGelar).($punyaTitikAkhir ? '.' : '').$belakang;
        }

        // 4. Title Case standar: huruf pertama kapital, sisanya huruf kecil
        $awal = mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8');
        $sisa = mb_substr($lower, 1, null, 'UTF-8');

        return $depan.$awal.$sisa.($punyaTitikAkhir ? '.' : '').$belakang;
    }

    /**
     * Normalisasi penamaan sindikat materi agar filter direktori tidak terpecah ganda.
     */
    public static function normalisasiSindikat(string $nama): string
    {
        $kunci = mb_strtolower(trim(preg_replace('/\s+/', ' ', $nama) ?? ''));

        return match (true) {
            in_array($kunci, ['ndp', 'ndp ii', 'nilai-nilai dasar perjuangan', 'nilai-nilai dasar perjuangan (ndp)'], true) => 'Nilai-nilai Dasar Perjuangan (NDP)',
            in_array($kunci, ['mission', 'mission hmi'], true) => 'Mission HMI',
            in_array($kunci, ['konstitusi', 'konstitusi hmi'], true) => 'Konstitusi HMI',
            in_array($kunci, ['spi', 'sph', 'spi dan sph', 'spi/sph', 'spi & sph', 'spi & sphmi', 'sejarah peradaban islam dan sejarah perjuangan hmi', 'sejarah peradaban islam & sejarah perjuangan hmi'], true) => 'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
            in_array($kunci, ['kmo', 'kmo ii', 'kepemimpinan, manajemen, organisasi', 'kepemimpinan, manajemen, dan organisasi', 'kepemimpinan dan manajemen organisasi', 'kepemimpinan, manajemen, dan organisasi (kmo)', 'kepemimpinan, manajemen, organisasi (kmo)'], true) => 'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
            in_array($kunci, ['pedoman perkaderan', 'pedoman perkaderan hmi'], true) => 'Pedoman Perkaderan',
            in_array($kunci, ['wanus', 'wawasan nusantara'], true) => 'Wawasan Nusantara',
            in_array($kunci, ['tps', 'teori perubahan sosial', 'teori perubahan sosial (tps)'], true) => 'Teori Perubahan Sosial (TPS)',
            in_array($kunci, ['ideopolitorstratak', 'ideopolitorsrtatak', 'ideopolstrak'], true) => 'Ideopolitorstratak',
            in_array($kunci, ['sgi', 'studi gerakan islam'], true) => 'Studi Gerakan Islam',
            default => self::titleCasePuebi($nama) ?? $nama,
        };
    }
}
