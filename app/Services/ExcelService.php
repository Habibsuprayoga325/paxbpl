<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\LogAktivitas;
use App\Models\PengajuanLk1;
use App\Models\User;
use App\Support\FormatTeks;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelService
{
    /**
     * Mencegah Excel/CSV Formula Injection (DDE / macro) pada nilai sel ekspor.
     */
    public function amanSel(mixed $nilai): string
    {
        $s = (string) ($nilai ?? '');
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$s;
        }

        return $s;
    }

    public function unduhTemplateImporKader(?Komisariat $komisariatDefault = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Data Kader');

        $headers = [
            'Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan',
            'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan',
        ];
        // Format kolom NIK (B), NIM (C), dan No HP (J) sebagai Teks (@) di level kolom & sel
        // agar Excel/Calc/WPS tidak mengubah 16 digit NIK menjadi angka ilmiah atau nol di belakang.
        $this->formatKolomTeks($ws, ['B', 'C', 'J'], 200);
        $this->tulisHeader($ws, $headers);

        $komPertama = $komisariatDefault ?? Komisariat::where('aktif', true)->orderBy('nomor')->first();
        $contoh = [
            'Dewi Lestari', '3216014502030001', '23011001', 'P', 'Cikarang Utara, Kab. Bekasi',
            'Teknik Informatika', 'Fakultas Teknik', $komPertama?->kampus ?? 'Universitas Pelita Bangsa',
            $komPertama?->nama ?? 'KOMISARIAT HUMTEK UPB', '081234567890', 'dewi.lestari@contoh.id', '2023',
        ];
        foreach ($contoh as $i => $val) {
            $ws->setCellValueExplicit([$i + 1, 2], $val, DataType::TYPE_STRING);
        }
        $this->lebarOtomatis($ws, count($headers));
        $ws->getColumnDimension('B')->setAutoSize(false)->setWidth(22);
        $ws->getColumnDimension('C')->setAutoSize(false)->setWidth(18);
        $ws->getColumnDimension('J')->setAutoSize(false)->setWidth(18);

        // Sheet 2: Daftar Komisariat aktif
        $wsKom = $spreadsheet->createSheet();
        $wsKom->setTitle('Daftar Komisariat');
        $this->tulisHeader($wsKom, ['Nomor', 'Nama Komisariat', 'Kampus']);
        $baris = 2;
        foreach (Komisariat::where('aktif', true)->orderBy('nomor')->get() as $kom) {
            $wsKom->setCellValue([1, $baris], $kom->nomor);
            $wsKom->setCellValue([2, $baris], $kom->nama);
            $wsKom->setCellValue([3, $baris], $kom->kampus ?? '-');
            $baris++;
        }
        $this->lebarOtomatis($wsKom, 3);

        // Sheet 3: Petunjuk
        $wsInfo = $spreadsheet->createSheet();
        $wsInfo->setTitle('Petunjuk');
        $petunjuk = [
            'Petunjuk Impor Data Kader — Sistem Integrasi Kaderisasi dan Administrasi Elektronik HMI Cabang (P) Kabupaten Bekasi',
            '1. Isi data pada sheet "Data Kader" mulai baris ke-2 (hapus baris contoh terlebih dahulu).',
            '2. Kolom wajib: Nama, NIM, Jenis Kelamin (isi L atau P), Alamat, Jurusan, Fakultas, Kampus, Komisariat, No HP, Email, Angkatan.',
            '3. Kolom NIK (kolom B), NIM (kolom C), dan No HP (kolom J) sudah disetel ke format Teks (@) sehingga 16 digit NIK tidak akan berubah menjadi nol atau notasi ilmiah di Excel.',
            '4. Jika menyalin NIK dari file lain, tempel sebagai nilai (Paste Values) agar format Teks tetap terjaga. NIK wajib 16 digit angka dan tidak boleh bentrok dengan kader lain.',
            '5. Kolom Komisariat boleh diisi nama komisariat persis seperti sheet "Daftar Komisariat" atau nomor komisariatnya.',
            '6. Jika opsi "Timpa / perbarui data kader yang sudah ada" dicentang (aktif bawaan), data kader yang sudah terdaftar (cocok berdasarkan NIM, NIK, atau Nama di komisariat yang sama) otomatis diperbarui dengan data baru tanpa membuat akun ganda.',
            '7. Akun kader dibuat otomatis untuk kader baru (username nama.depan.belakang); kader yang diperbarui tetap memakai akun dan kata sandi lamanya.',
        ];
        foreach ($petunjuk as $idx => $teks) {
            $wsInfo->setCellValue([1, $idx + 1], $teks);
        }
        $wsInfo->getStyle('A1')->getFont()->setBold(true);
        $wsInfo->getColumnDimension('A')->setWidth(110);

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamXlsx($spreadsheet, 'Format_Import_Kader.xlsx');
    }

    /**
     * Parse & validasi file Excel impor kader.
     * Jika $timpaDataAda = true, baris yang cocok dengan kader eksisting (berdasarkan NIM, NIK,
     * Nama + Komisariat, atau Email dalam lingkup komisariat yang diizinkan) masuk ke 'perbarui'
     * agar data lama ditimpa dengan data baru tanpa membuat akun/data ganda.
     *
     * @return array{siap: array<int, array<string, mixed>>, perbarui: array<int, array<string, mixed>>, gagal: array<int, array<string, mixed>>, total: int}
     */
    public function parseImporKader(UploadedFile $file, ?int $paksaKomisariatId = null, bool $timpaDataAda = true): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $ws = $spreadsheet->getSheetByName('Data Kader') ?? $spreadsheet->getActiveSheet();
        $raw = $ws->toArray('', true, false, false);

        if (count($raw) < 2) {
            return ['siap' => [], 'perbarui' => [], 'gagal' => [], 'total' => 0];
        }

        $headerMap = [];
        foreach ($raw[0] as $colIdx => $label) {
            $key = mb_strtolower(trim((string) $label));
            $headerMap[$key] = $colIdx;
        }

        $ambil = function (array $row, array $alias) use ($headerMap): string {
            foreach ($alias as $a) {
                if (array_key_exists($a, $headerMap)) {
                    return trim((string) ($row[$headerMap[$a]] ?? ''));
                }
            }

            return '';
        };

        $komisariatList = Komisariat::where('aktif', true)->get();
        $komisariatPaksa = $paksaKomisariatId ? $komisariatList->firstWhere('id', $paksaKomisariatId) : null;
        $normKom = fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', preg_replace('/^\s*(komisariat|kom\.?)\s*/i', '', $s) ?? '') ?? ''));
        $normTeks = fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', $s) ?? ''));

        /** @var array<string, Kader> $existingNim */
        $existingNim = [];
        /** @var array<string, Kader> $existingNik */
        $existingNik = [];
        /** @var array<string, Kader> $existingEmailKader */
        $existingEmailKader = [];
        /** @var array<string, Kader> $existingNamaKom */
        $existingNamaKom = [];
        foreach (Kader::select([
            'id', 'nama', 'nik', 'nim', 'jenis_kelamin', 'alamat',
            'jurusan', 'fakultas', 'kampus', 'hp', 'email', 'angkatan', 'komisariat_id',
        ])->get() as $kd) {
            if (! empty($kd->nim)) {
                $existingNim[mb_strtolower(trim((string) $kd->nim))] = $kd;
            }
            if (! empty($kd->nik)) {
                $existingNik[trim((string) $kd->nik)] = $kd;
            }
            if (! empty($kd->email)) {
                $existingEmailKader[mb_strtolower(trim((string) $kd->email))] = $kd;
            }
            if (! empty($kd->nama) && ! empty($kd->komisariat_id)) {
                $existingNamaKom[$normTeks((string) $kd->nama).'|'.((int) $kd->komisariat_id)] = $kd;
            }
        }
        /** @var array<string, array{nama: string, kader_id: int|null}> $existingUserEmail */
        $existingUserEmail = [];
        foreach (User::whereNotNull('email')->select(['nama', 'email', 'kader_id'])->get() as $u) {
            $emKey = mb_strtolower(trim((string) $u->email));
            if ($emKey !== '') {
                $existingUserEmail[$emKey] = [
                    'nama' => (string) $u->nama,
                    'kader_id' => $u->kader_id ? (int) $u->kader_id : null,
                ];
            }
        }

        $seenNim = [];
        $seenNik = [];
        $seenEmail = [];
        $seenNamaKom = [];
        $seenTargetId = [];

        $siap = [];
        $perbarui = [];
        $gagal = [];

        for ($r = 1; $r < count($raw); $r++) {
            $row = $raw[$r];
            $barisExcel = $r + 1;

            $data = [
                'nama' => $ambil($row, ['nama', 'nama lengkap']),
                'nik' => ltrim(preg_replace('/\s+/', '', $ambil($row, ['nik', 'no ktp', 'nomor induk kependudukan'])) ?? '', "'"),
                'nim' => ltrim($ambil($row, ['nim', 'no induk mahasiswa', 'nomor induk mahasiswa']), "'"),
                'jk' => $ambil($row, ['jenis kelamin', 'jk']),
                'alamat' => $ambil($row, ['alamat']),
                'jurusan' => $ambil($row, ['jurusan', 'program studi', 'prodi']),
                'fakultas' => $ambil($row, ['fakultas']),
                'kampus' => $ambil($row, ['kampus', 'universitas']),
                'komisariat' => $ambil($row, ['komisariat', 'nomor komisariat']),
                'hp' => ltrim($ambil($row, ['no hp', 'hp', 'no. hp', 'whatsapp', 'no wa']), "'"),
                'email' => $ambil($row, ['email']),
                'angkatan' => ltrim($ambil($row, ['angkatan', 'tahun angkatan', 'tahun masuk']), "'"),
            ];

            // Lewati baris kosong sepenuhnya
            if (implode('', $data) === '') {
                continue;
            }

            $errors = [];

            // Validasi komisariat terlebih dahulu (jika diimpor oleh Komisariat, dikunci ke komisariatnya sendiri)
            $komObj = null;
            if ($komisariatPaksa) {
                $komObj = $komisariatPaksa;
            } elseif ($data['komisariat'] !== '') {
                if (ctype_digit($data['komisariat'])) {
                    $komObj = $komisariatList->firstWhere('nomor', (int) $data['komisariat']);
                }
                if (! $komObj) {
                    $target = $normKom($data['komisariat']);
                    $komObj = $komisariatList->first(fn (Komisariat $k) => $normKom($k->nama) === $target);
                }
                if (! $komObj) {
                    $errors[] = "Komisariat \"{$data['komisariat']}\" tidak ditemukan di daftar komisariat aktif";
                }
            }

            $nimKeyAwal = $data['nim'] !== '' ? mb_strtolower($data['nim']) : '';
            $nikKeyAwal = $data['nik'];
            $emKeyAwal = $data['email'] !== '' ? mb_strtolower($data['email']) : '';
            $nkKeyAwal = ($data['nama'] !== '' && $komObj !== null) ? ($normTeks($data['nama']).'|'.((int) $komObj->id)) : '';

            // Identifikasi target kader eksisting SEBELUM cek kolom wajib jika mode timpa/perbarui aktif
            // (prioritas: NIM -> NIK -> Nama+Komisariat -> Email)
            /** @var Kader|null $targetKader */
            $targetKader = null;
            if ($timpaDataAda) {
                if ($nimKeyAwal !== '' && isset($existingNim[$nimKeyAwal])) {
                    $targetKader = $existingNim[$nimKeyAwal];
                } elseif ($nikKeyAwal !== '' && preg_match('/^\d{16}$/', $nikKeyAwal) && isset($existingNik[$nikKeyAwal])) {
                    $targetKader = $existingNik[$nikKeyAwal];
                } elseif ($nkKeyAwal !== '' && isset($existingNamaKom[$nkKeyAwal])) {
                    $targetKader = $existingNamaKom[$nkKeyAwal];
                } elseif ($emKeyAwal !== '' && isset($existingEmailKader[$emKeyAwal])) {
                    $targetKader = $existingEmailKader[$emKeyAwal];
                }

                // Keamanan isolasi Komisariat: tidak boleh menimpa kader milik komisariat lain
                if ($targetKader && $paksaKomisariatId !== null && (int) $targetKader->komisariat_id !== $paksaKomisariatId) {
                    $errors[] = "Data ini (NIM/NIK/Email) sudah terdaftar atas nama {$targetKader->nama} di komisariat lain dan tidak dapat ditimpa dari akun komisariat Anda";
                    $targetKader = null;
                } elseif ($targetKader && isset($seenTargetId[$targetKader->id])) {
                    $errors[] = "Data ganda dalam file: baris ini menimpa kader yang sama ({$targetKader->nama}) dengan baris {$seenTargetId[$targetKader->id]}";
                }
            }

            // Saat menimpa kader eksisting, kolom yang kosong di Excel (misalnya Angkatan saat mengunggah
            // ulang file hasil Ekspor Excel) mewarisi nilai lama dari database agar pembaruan NIK/NIM tetap berjalan.
            if ($targetKader !== null) {
                if ($komObj === null && ! $komisariatPaksa && $data['komisariat'] === '') {
                    $komObj = $komisariatList->firstWhere('id', (int) $targetKader->komisariat_id);
                }
                if ($data['nama'] === '' && ! empty($targetKader->nama)) {
                    $data['nama'] = trim((string) $targetKader->nama);
                }
                if ($data['nim'] === '' && ! empty($targetKader->nim)) {
                    $data['nim'] = trim((string) $targetKader->nim);
                }
                if ($data['jk'] === '' && ! empty($targetKader->jenis_kelamin)) {
                    $data['jk'] = trim((string) $targetKader->jenis_kelamin);
                }
                if ($data['alamat'] === '' && ! empty($targetKader->alamat)) {
                    $data['alamat'] = trim((string) $targetKader->alamat);
                }
                if ($data['jurusan'] === '' && ! empty($targetKader->jurusan)) {
                    $data['jurusan'] = trim((string) $targetKader->jurusan);
                }
                if ($data['fakultas'] === '' && ! empty($targetKader->fakultas)) {
                    $data['fakultas'] = trim((string) $targetKader->fakultas);
                }
                if ($data['kampus'] === '' && ! empty($targetKader->kampus)) {
                    $data['kampus'] = trim((string) $targetKader->kampus);
                }
                if ($data['hp'] === '' && ! empty($targetKader->hp)) {
                    $data['hp'] = trim((string) $targetKader->hp);
                }
                if ($data['email'] === '' && ! empty($targetKader->email) && filter_var(trim((string) $targetKader->email), FILTER_VALIDATE_EMAIL)) {
                    $data['email'] = trim((string) $targetKader->email);
                }
                if ($data['angkatan'] === '' && $targetKader->angkatan !== null) {
                    $data['angkatan'] = (string) $targetKader->angkatan;
                }
            }

            if ($targetKader === null) {
                $wajibKol = [
                    'nama' => 'Nama',
                    'nim' => 'NIM',
                    'jk' => 'Jenis Kelamin',
                    'alamat' => 'Alamat',
                    'jurusan' => 'Jurusan',
                    'fakultas' => 'Fakultas',
                    'kampus' => 'Kampus',
                    'hp' => 'No HP',
                    'email' => 'Email',
                    'angkatan' => 'Angkatan',
                ];
                if (! $komisariatPaksa) {
                    $wajibKol['komisariat'] = 'Komisariat';
                }
            } else {
                $wajibKol = [
                    'nama' => 'Nama',
                    'jk' => 'Jenis Kelamin',
                ];
                if (! $komisariatPaksa && $komObj === null && $data['komisariat'] === '') {
                    $wajibKol['komisariat'] = 'Komisariat';
                }
            }
            foreach ($wajibKol as $k => $lbl) {
                if ($data[$k] === '') {
                    $errors[] = "Kolom {$lbl} kosong";
                }
            }

            // Validasi jenis kelamin
            $jkVal = null;
            if ($data['jk'] !== '') {
                if (preg_match('/^(l|laki)/i', $data['jk'])) {
                    $jkVal = 'L';
                } elseif (preg_match('/^(p|perempuan|wanita)/i', $data['jk'])) {
                    $jkVal = 'P';
                } else {
                    $errors[] = "Format Jenis Kelamin \"{$data['jk']}\" tidak dikenali (isi L atau P)";
                }
            }

            $nimKey = $data['nim'] !== '' ? mb_strtolower($data['nim']) : '';
            $nikKey = $data['nik'];
            $emKey = $data['email'] !== '' ? mb_strtolower($data['email']) : '';
            $nkKey = ($data['nama'] !== '' && $komObj !== null) ? ($normTeks($data['nama']).'|'.((int) $komObj->id)) : '';

            $targetId = $targetKader ? (int) $targetKader->id : null;

            // Validasi NIK (16 digit angka, tidak boleh bentrok dengan kader lain / baris lain dalam file)
            $nikVal = null;
            if ($nikKey !== '') {
                if (preg_match('/[eE]\+/', $nikKey)) {
                    $errors[] = "Format NIK \"{$nikKey}\" terbaca sebagai angka ilmiah Excel (digit belakang berubah menjadi nol). Unduh ulang format Excel terbaru yang kolom NIK-nya sudah berformat Teks, lalu ketik ulang 16 digit NIK.";
                } elseif (! preg_match('/^\d{16}$/', $nikKey)) {
                    $errors[] = "Format NIK \"{$nikKey}\" tidak valid (harus tepat 16 digit angka)";
                } elseif (isset($existingNik[$nikKey]) && (int) $existingNik[$nikKey]->id !== $targetId) {
                    $errors[] = "Data ganda: NIK {$nikKey} sudah terdaftar atas nama {$existingNik[$nikKey]->nama}";
                } elseif (isset($seenNik[$nikKey])) {
                    $errors[] = "Data ganda: NIK {$nikKey} sama dengan baris {$seenNik[$nikKey]} di file ini";
                } else {
                    $nikVal = $nikKey;
                }
            }

            // Validasi NIM & bentrok (case-insensitive terhadap kader lain & baris lain dalam file)
            if ($nimKey !== '') {
                if (! preg_match('/^[0-9A-Za-z.\-\/]+$/', $data['nim'])) {
                    $errors[] = "Format NIM \"{$data['nim']}\" tidak valid (hanya huruf/angka tanpa spasi)";
                } elseif (isset($existingNim[$nimKey]) && (int) $existingNim[$nimKey]->id !== $targetId) {
                    $errors[] = "Data ganda: NIM {$data['nim']} sudah terdaftar atas nama {$existingNim[$nimKey]->nama}";
                } elseif (isset($seenNim[$nimKey])) {
                    $errors[] = "Data ganda: NIM {$data['nim']} sama dengan baris {$seenNim[$nimKey]} di file ini";
                }
            }

            // Validasi Nama + Komisariat terhadap kader lain & baris lain dalam file
            if ($nkKey !== '') {
                if (isset($existingNamaKom[$nkKey]) && (int) $existingNamaKom[$nkKey]->id !== $targetId) {
                    $pemilik = $existingNamaKom[$nkKey];
                    $errors[] = "Data ganda: kader \"{$data['nama']}\" di {$komObj->namaSingkat()} sudah terdaftar (NIM: ".($pemilik->nim ?: $pemilik->nama).')';
                } elseif (isset($seenNamaKom[$nkKey])) {
                    $errors[] = "Data ganda: kader \"{$data['nama']}\" di {$komObj->namaSingkat()} sama dengan baris {$seenNamaKom[$nkKey]} di file ini";
                }
            }

            // Validasi Email terhadap kader lain, akun user lain, & baris lain dalam file
            if ($emKey !== '') {
                if (! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Format email \"{$data['email']}\" tidak valid";
                } elseif (isset($existingEmailKader[$emKey]) && (int) $existingEmailKader[$emKey]->id !== $targetId) {
                    $errors[] = "Data ganda: email {$data['email']} sudah terdaftar atas nama {$existingEmailKader[$emKey]->nama}";
                } elseif (isset($existingUserEmail[$emKey]) && ($targetId === null || $existingUserEmail[$emKey]['kader_id'] !== $targetId)) {
                    $errors[] = "Data ganda: email {$data['email']} sudah terdaftar pada akun {$existingUserEmail[$emKey]['nama']}";
                } elseif (isset($seenEmail[$emKey])) {
                    $errors[] = "Data ganda: email {$data['email']} sama dengan baris {$seenEmail[$emKey]} di file ini";
                }
            }

            $angkatan = null;
            if ($data['angkatan'] !== '') {
                if (! ctype_digit($data['angkatan']) || (int) $data['angkatan'] < 1990 || (int) $data['angkatan'] > (int) date('Y') + 1) {
                    $errors[] = "Angkatan \"{$data['angkatan']}\" tidak valid";
                } else {
                    $angkatan = (int) $data['angkatan'];
                }
            }

            if ($errors !== []) {
                $gagal[] = [
                    'baris' => $barisExcel,
                    'nama' => $data['nama'],
                    'nim' => $data['nim'],
                    'errors' => $errors,
                ];
            } else {
                // Tandai kunci unik yang telah dipakai dalam file ini hanya untuk baris valid
                if ($nikVal !== null) {
                    $seenNik[$nikVal] = $barisExcel;
                }
                if ($nimKey !== '') {
                    $seenNim[$nimKey] = $barisExcel;
                }
                if ($nkKey !== '') {
                    $seenNamaKom[$nkKey] = $barisExcel;
                }
                if ($emKey !== '') {
                    $seenEmail[$emKey] = $barisExcel;
                }

                $payload = [
                    'baris' => $barisExcel,
                    'kader_id' => $targetId,
                    'nama' => FormatTeks::titleCasePuebi($data['nama']) ?: $data['nama'],
                    'nik' => $nikVal,
                    'nim' => $data['nim'],
                    'jenis_kelamin' => $jkVal,
                    'alamat' => $data['alamat'],
                    'jurusan' => FormatTeks::titleCasePuebi($data['jurusan']) ?: $data['jurusan'],
                    'fakultas' => FormatTeks::titleCasePuebi($data['fakultas']) ?: $data['fakultas'],
                    'kampus' => FormatTeks::titleCasePuebi($data['kampus']) ?: $data['kampus'],
                    'komisariat_id' => $komObj->id,
                    'hp' => $data['hp'] ?: null,
                    'email' => $emKey !== '' ? $emKey : null,
                    'angkatan' => $angkatan,
                ];

                if ($targetId !== null) {
                    $seenTargetId[$targetId] = $barisExcel;
                    $perbarui[] = $payload;
                } else {
                    $siap[] = $payload;
                }
            }
        }

        return [
            'siap' => $siap,
            'perbarui' => $perbarui,
            'gagal' => $gagal,
            'total' => count($siap) + count($perbarui) + count($gagal),
        ];
    }

    /**
     * Ekspor data kader per komisariat (.xlsx) dengan perlindungan formula injection.
     *
     * @param  array<int>  $komisariatIds
     */
    public function eksporDataKader(array $komisariatIds): StreamedResponse
    {
        $komisariatList = Komisariat::whereIn('id', $komisariatIds)->orderBy('nomor')->get();
        $kaderList = Kader::with(['komisariat', 'sertifikat'])
            ->whereIn('komisariat_id', $komisariatList->pluck('id'))
            ->orderBy('nama')
            ->get();

        $jenjangList = config('pabpl.urutan_jenjang');
        $headers = array_merge(
            ['No', 'Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan', 'Status'],
            $jenjangList
        );

        $spreadsheet = new Spreadsheet;
        $sheetPertama = true;

        $isiSheet = function ($ws, Collection $items) use ($headers, $jenjangList) {
            $this->formatKolomTeks($ws, ['C', 'D', 'K'], max(200, $items->count() + 50));
            $this->tulisHeader($ws, $headers);
            $r = 2;
            foreach ($items->values() as $idx => $k) {
                /** @var Kader $k */
                $kol = [
                    $idx + 1,
                    $this->amanSel($k->nama),
                    $this->amanSel($k->nik ?? ''),
                    $this->amanSel($k->nim ?? ''),
                    $k->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
                    $this->amanSel($k->alamat ?? ''),
                    $this->amanSel($k->jurusan ?? ''),
                    $this->amanSel($k->fakultas ?? ''),
                    $this->amanSel($k->kampus ?? ''),
                    $this->amanSel($k->komisariat?->nama ?? ''),
                    $this->amanSel($k->hp ?? ''),
                    $this->amanSel($k->email ?? ''),
                    $k->angkatan !== null ? (string) $k->angkatan : '',
                    ucfirst($k->status),
                ];

                foreach ($jenjangList as $j) {
                    $teks = $k->sertifikat
                        ->where('jenjang', $j)
                        ->map(fn ($s) => ($s->jenis_lpp ? $s->jenis_lpp.': ' : '').$s->pelaksana.' - '.$s->tahun)
                        ->implode('; ');
                    $kol[] = $this->amanSel($teks);
                }

                foreach ($kol as $cIdx => $val) {
                    $ws->setCellValueExplicit([$cIdx + 1, $r], (string) $val, $cIdx === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
                $r++;
            }
            $this->lebarOtomatis($ws, count($headers));
            $ws->getColumnDimension('C')->setAutoSize(false)->setWidth(22);
        };

        if ($komisariatList->count() > 1) {
            $wsAll = $spreadsheet->getActiveSheet();
            $wsAll->setTitle($komisariatList->count() === Komisariat::where('aktif', true)->count() ? 'Semua Komisariat' : 'Gabungan');
            $isiSheet($wsAll, $kaderList);
            $sheetPertama = false;
        }

        foreach ($komisariatList as $kom) {
            $ws = $sheetPertama ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheetPertama = false;
            $judulSheet = mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '', $kom->namaSingkat()) ?: 'Komisariat', 0, 31);
            $ws->setTitle($judulSheet);
            $isiSheet($ws, $kaderList->where('komisariat_id', $kom->id));
        }

        $spreadsheet->setActiveSheetIndex(0);
        $nama = 'Data_Kader_'.now()->format('Y-m-d').'.xlsx';

        return $this->streamXlsx($spreadsheet, $nama);
    }

    /**
     * Ekspor data kader dalam format CSV (UTF-8 BOM agar Excel membaca karakter & NIK rapi).
     *
     * @param  array<int>  $komisariatIds
     */
    public function eksporDataKaderCsv(array $komisariatIds): StreamedResponse
    {
        $komisariatList = Komisariat::whereIn('id', $komisariatIds)->orderBy('nomor')->get();
        $kaderList = Kader::with(['komisariat', 'sertifikat'])
            ->whereIn('komisariat_id', $komisariatList->pluck('id'))
            ->orderBy('nama')
            ->get();

        $jenjangList = config('pabpl.urutan_jenjang');
        $headers = array_merge(
            ['No', 'Nama', 'NIK', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan', 'Status'],
            $jenjangList
        );

        $nama = 'Data_Kader_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headers, $kaderList, $jenjangList) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($kaderList->values() as $idx => $k) {
                /** @var Kader $k */
                $teksAngkaCsv = static function (?string $v): string {
                    $s = ltrim(trim((string) $v), "=+-@\t\r\n");
                    if ($s === '') {
                        return '';
                    }

                    return (preg_match('/^\d+$/', $s) === 1 && (strlen($s) >= 10 || str_starts_with($s, '0')))
                        ? '="'.str_replace('"', '""', $s).'"'
                        : $s;
                };
                $kol = [
                    $idx + 1,
                    $this->amanSel($k->nama),
                    $teksAngkaCsv($k->nik ?? ''),
                    $teksAngkaCsv($k->nim ?? ''),
                    $k->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
                    $this->amanSel($k->alamat ?? ''),
                    $this->amanSel($k->jurusan ?? ''),
                    $this->amanSel($k->fakultas ?? ''),
                    $this->amanSel($k->kampus ?? ''),
                    $this->amanSel($k->komisariat?->nama ?? ''),
                    $this->amanSel($k->hp ?? ''),
                    $this->amanSel($k->email ?? ''),
                    $k->angkatan !== null ? (string) $k->angkatan : '',
                    ucfirst($k->status),
                ];

                foreach ($jenjangList as $j) {
                    $teks = $k->sertifikat
                        ->where('jenjang', $j)
                        ->map(fn ($s) => ($s->jenis_lpp ? $s->jenis_lpp.': ' : '').$s->pelaksana.' - '.$s->tahun)
                        ->implode('; ');
                    $kol[] = $this->amanSel($teks);
                }
                fputcsv($out, $kol);
            }
            fclose($out);
        }, $nama, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * @param  Collection<int, LogAktivitas>  $logs
     */
    public function eksporLogAktivitas(Collection $logs): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Log Aktivitas');

        $headers = ['Waktu', 'Username', 'Nama', 'Peran', 'Komisariat', 'Aktivitas', 'Detail', 'Alamat IP'];
        $this->tulisHeader($ws, $headers);

        $r = 2;
        foreach ($logs as $log) {
            $vals = [
                $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                $this->amanSel($log->username),
                $this->amanSel($log->nama),
                $this->amanSel(User::labelPeran($log->role)),
                $this->amanSel($log->komisariat?->nama ?? '-'),
                $this->amanSel($log->aksi),
                $this->amanSel($log->detail ?? ''),
                $this->amanSel($log->ip_address ?? '-'),
            ];
            foreach ($vals as $cIdx => $v) {
                $ws->setCellValueExplicit([$cIdx + 1, $r], $v, DataType::TYPE_STRING);
            }
            $r++;
        }
        $this->lebarOtomatis($ws, count($headers));

        return $this->streamXlsx($spreadsheet, 'Log_Aktivitas_'.now()->format('Y-m-d').'.xlsx');
    }

    public function eksporPesertaLk1(PengajuanLk1 $pengajuan): StreamedResponse
    {
        $pengajuan->load(['komisariat', 'penilaian.pendaftar', 'penilaian.kader']);
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Penilaian LK I');

        $headers = [
            'No', 'Nama', 'NIK', 'NIM', 'JK', 'Kampus', 'Jurusan',
            'Afektif (Skor)', 'Afektif (50%)', 'Rata Tugas', 'Tes 1', 'Tes 2', 'Kognitif (Skor)', 'Kognitif (20%)',
            'Psikomotorik (Skor)', 'Psikomotorik (30%)', 'Nilai Total', 'Predikat', 'Kelulusan',
        ];
        $this->formatKolomTeks($ws, ['C', 'D'], max(2, $pengajuan->penilaian->count() + 1));
        $this->tulisHeader($ws, $headers);

        $r = 2;
        foreach ($pengajuan->penilaian->sortByDesc('total_nilai')->values() as $idx => $p) {
            $n = $p->nilai ?? [];
            $af = (float) ($n['afektif'] ?? 0);
            $kg = (float) ($n['kognitif'] ?? round((((float) ($n['tugas'] ?? 0)) + ((float) ($n['tes'] ?? 0)) + ((float) ($n['hafalan'] ?? 0))) / 3, 2));
            $ps = (float) ($n['psikomotorik'] ?? 0);
            $row = [
                $idx + 1,
                $this->amanSel($p->kader?->nama ?? $p->pendaftar?->nama ?? '-'),
                $this->amanSel($p->kader?->nik ?? $p->pendaftar?->nik ?? ''),
                $this->amanSel($p->kader?->nim ?? $p->pendaftar?->nim ?? '-'),
                $this->amanSel($p->kader?->jenis_kelamin ?? $p->pendaftar?->jenis_kelamin ?? '-'),
                $this->amanSel($p->kader?->kampus ?? $p->pendaftar?->kampus ?? '-'),
                $this->amanSel($p->kader?->jurusan ?? $p->pendaftar?->jurusan ?? '-'),
                number_format($af, 2),
                number_format((float) ($n['afektif_konversi'] ?? ($af * 0.5)), 2),
                number_format((float) ($n['kognitif_rata_tugas'] ?? ($n['tugas'] ?? 0)), 2),
                number_format((float) ($n['kognitif_tes1'] ?? ($n['tes'] ?? 0)), 2),
                number_format((float) ($n['kognitif_tes2'] ?? ($n['hafalan'] ?? 0)), 2),
                number_format($kg, 2),
                number_format((float) ($n['kognitif_konversi'] ?? ($kg * 0.2)), 2),
                number_format($ps, 2),
                number_format((float) ($n['psikomotorik_konversi'] ?? ($ps * 0.3)), 2),
                number_format((float) $p->total_nilai, 2),
                \App\Models\PenilaianLk1::predikat((float) $p->total_nilai),
                $p->lulus ? 'LULUS' : 'TIDAK LULUS',
            ];
            foreach ($row as $cIdx => $v) {
                $ws->setCellValueExplicit([$cIdx + 1, $r], (string) $v, $cIdx === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $r++;
        }
        $this->lebarOtomatis($ws, count($headers));
        $ws->getColumnDimension('C')->setAutoSize(false)->setWidth(22);

        $slug = preg_replace('/[^A-Za-z0-9]+/', '_', $pengajuan->komisariat?->namaSingkat() ?? 'Komisariat');

        return $this->streamXlsx($spreadsheet, "Peserta_Penilaian_LK1_{$slug}_".now()->format('Y-m-d').'.xlsx');
    }

    public function eksporRekapKehadiranAgenda(Agenda $agenda): StreamedResponse
    {
        $agenda->load('penerima.kader.komisariat');
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Kehadiran Agenda');

        $headers = ['No', 'Nama', 'Komisariat', 'Konfirmasi', 'Alasan', 'Verifikasi Lapangan', 'Catatan Kualitatif'];
        $this->tulisHeader($ws, $headers);

        $r = 2;
        $pesertaValid = $agenda->penerima
            ->reject(fn ($p) => $agenda->pemateri_kader_id && (int) $p->kader_id === (int) $agenda->pemateri_kader_id)
            ->values();
        $final = $agenda->absensi_disahkan_at !== null || $agenda->status === Agenda::STATUS_SELESAI;

        foreach ($pesertaValid as $idx => $p) {
            $verifTampil = $p->status_verifikasi
                ? ucfirst(str_replace('_', ' ', $p->status_verifikasi))
                : ($final ? ($p->konfirmasi === 'hadir' ? 'Hadir' : 'Tidak hadir') : '-');
            $row = [
                $idx + 1,
                $this->amanSel($p->kader?->nama ?? $p->penerima_key),
                $this->amanSel($p->kader?->komisariat?->namaSingkat() ?? '-'),
                $this->amanSel($p->konfirmasi ? ucfirst(str_replace('_', ' ', $p->konfirmasi)) : 'Belum konfirmasi'),
                $this->amanSel($p->alasan ?? ''),
                $this->amanSel($verifTampil),
                $this->amanSel($p->penilaian_kualitatif ?? ''),
            ];
            foreach ($row as $cIdx => $v) {
                $ws->setCellValueExplicit([$cIdx + 1, $r], (string) $v, $cIdx === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $r++;
        }
        $this->lebarOtomatis($ws, count($headers));

        return $this->streamXlsx($spreadsheet, 'Rekap_Kehadiran_Agenda_'.$agenda->id.'_'.now()->format('Y-m-d').'.xlsx');
    }

    /**
     * Rekap Riwayat Pengelolaan Instruktur per jenis training (Alur G7).
     *
     * @param  Collection<int, Kader>  $instrukturList
     */
    public function eksporRekapInstruktur(Collection $instrukturList, ?int $tahun = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Rekap Instruktur');

        $jenjangList = config('pabpl.urutan_jenjang');
        $headers = array_merge(['No', 'Nama Instruktur', 'Komisariat', 'Status', 'Spesialisasi Materi', 'Total Terverifikasi'], $jenjangList);
        $this->tulisHeader($ws, $headers);

        $r = 2;
        foreach ($instrukturList->values() as $idx => $ins) {
            $riwayat = $ins->riwayatPengelolaan->where('status', 'diverifikasi');
            if ($tahun) {
                $riwayat = $riwayat->filter(fn ($rw) => (int) $rw->tanggal_mulai?->year === $tahun);
            }

            $row = [
                $idx + 1,
                $this->amanSel($ins->nama),
                $this->amanSel($ins->komisariat?->namaSingkat() ?? '-'),
                $ins->instruktur_aktif ? 'Aktif' : 'Nonaktif',
                $this->amanSel($ins->spesialisasi->pluck('nama')->implode(', ')),
                (string) $riwayat->count(),
            ];
            foreach ($jenjangList as $j) {
                $row[] = (string) $riwayat->where('jenjang', $j)->count();
            }

            foreach ($row as $cIdx => $v) {
                $ws->setCellValueExplicit([$cIdx + 1, $r], (string) $v, $cIdx === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $r++;
        }
        $this->lebarOtomatis($ws, count($headers));

        $suffix = $tahun ? "_{$tahun}" : '';

        return $this->streamXlsx($spreadsheet, "Rekap_Instruktur_BPL{$suffix}_".now()->format('Y-m-d').'.xlsx');
    }

    /**
     * Terapkan format Teks (@) di level kolom penuh sekaligus rentang sel baris awal
     * agar Excel, LibreOffice Calc, Google Sheets, dan WPS tidak membulatkan 16 digit NIK menjadi nol.
     *
     * @param  array<int, string>  $kolomList
     */
    private function formatKolomTeks($ws, array $kolomList, int $sampaiBaris = 200): void
    {
        $akhir = max(2, $sampaiBaris);
        foreach ($kolomList as $col) {
            $ws->getStyle("{$col}:{$col}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $ws->getStyle("{$col}2:{$col}{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
    }

    private function tulisHeader($ws, array $headers): void
    {
        foreach ($headers as $i => $judul) {
            $ws->setCellValue([$i + 1, 1], $judul);
        }
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $ws->getStyle("A1:{$lastCol}1")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $ws->getStyle("A1:{$lastCol}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF0F6A36');
    }

    private function lebarOtomatis($ws, int $jumlahKolom): void
    {
        for ($i = 1; $i <= $jumlahKolom; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $ws->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function streamXlsx(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
