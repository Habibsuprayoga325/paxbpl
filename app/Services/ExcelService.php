<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\LogAktivitas;
use App\Models\PengajuanLk1;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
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

    public function unduhTemplateImporKader(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Data Kader');

        $headers = [
            'Nama', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan',
            'Fakultas', 'Kampus', 'Komisariat', 'No HP', 'Email', 'Angkatan',
        ];
        $this->tulisHeader($ws, $headers);

        $komPertama = Komisariat::where('aktif', true)->orderBy('nomor')->first();
        $contoh = [
            'Dewi Lestari', '23011001', 'P', 'Cikarang Utara, Kab. Bekasi',
            'Teknik Informatika', 'Fakultas Teknik', 'Universitas Pelita Bangsa',
            $komPertama?->nama ?? 'KOMISARIAT HUMTEK UPB', '081234567890', '', '2023',
        ];
        foreach ($contoh as $i => $val) {
            $ws->setCellValueExplicit([$i + 1, 2], $val, DataType::TYPE_STRING);
        }
        $this->lebarOtomatis($ws, count($headers));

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
            'Petunjuk Impor Data Kader — Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi',
            '1. Isi data pada sheet "Data Kader" mulai baris ke-2 (hapus baris contoh terlebih dahulu).',
            '2. Kolom wajib: Nama, NIM, Jenis Kelamin (isi L atau P), Alamat, Jurusan, Fakultas, Kampus, Komisariat.',
            '3. Kolom Komisariat boleh diisi nama komisariat persis seperti sheet "Daftar Komisariat" atau nomor komisariatnya.',
            '4. NIM tidak boleh ganda dengan database maupun dengan baris lain pada file ini.',
            '5. Akun kader dibuat otomatis (username nama.depan.belakang) dengan kata sandi sementara yang wajib diganti saat login pertama.',
        ];
        foreach ($petunjuk as $idx => $teks) {
            $wsInfo->setCellValue([1, $idx + 1], $teks);
        }
        $wsInfo->getStyle('A1')->getFont()->setBold(true);
        $wsInfo->getColumnDimension('A')->setWidth(100);

        $spreadsheet->setActiveSheetIndex(0);

        return $this->streamXlsx($spreadsheet, 'Format_Import_Kader.xlsx');
    }

    /**
     * Parse & validasi file Excel impor kader.
     *
     * @return array{siap: array<int, array<string, mixed>>, gagal: array<int, array<string, mixed>>, total: int}
     */
    public function parseImporKader(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $ws = $spreadsheet->getSheetByName('Data Kader') ?? $spreadsheet->getActiveSheet();
        $raw = $ws->toArray('', true, false, false);

        if (count($raw) < 2) {
            return ['siap' => [], 'gagal' => [], 'total' => 0];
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
        $normKom = fn (string $s): string => mb_strtolower(trim(preg_replace('/\s+/', ' ', preg_replace('/^\s*(komisariat|kom\.?)\s*/i', '', $s) ?? '') ?? ''));

        $existingNim = Kader::whereNotNull('nim')->pluck('nama', 'nim')->all();
        $seenNim = [];

        $siap = [];
        $gagal = [];

        for ($r = 1; $r < count($raw); $r++) {
            $row = $raw[$r];
            $barisExcel = $r + 1;

            $data = [
                'nama' => $ambil($row, ['nama', 'nama lengkap']),
                'nim' => $ambil($row, ['nim']),
                'jk' => $ambil($row, ['jenis kelamin', 'jk']),
                'alamat' => $ambil($row, ['alamat']),
                'jurusan' => $ambil($row, ['jurusan', 'program studi', 'prodi']),
                'fakultas' => $ambil($row, ['fakultas']),
                'kampus' => $ambil($row, ['kampus', 'universitas']),
                'komisariat' => $ambil($row, ['komisariat', 'nomor komisariat']),
                'hp' => $ambil($row, ['no hp', 'hp', 'no. hp', 'whatsapp']),
                'email' => $ambil($row, ['email']),
                'angkatan' => $ambil($row, ['angkatan']),
            ];

            // Lewati baris kosong sepenuhnya
            if (implode('', $data) === '') {
                continue;
            }

            $errors = [];
            foreach (['nama' => 'Nama', 'nim' => 'NIM', 'jk' => 'Jenis Kelamin', 'alamat' => 'Alamat', 'jurusan' => 'Jurusan', 'fakultas' => 'Fakultas', 'kampus' => 'Kampus', 'komisariat' => 'Komisariat'] as $k => $lbl) {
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

            // Validasi komisariat (nama atau nomor)
            $komObj = null;
            if ($data['komisariat'] !== '') {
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

            // Validasi NIM & duplikasi
            if ($data['nim'] !== '') {
                if (! preg_match('/^[0-9A-Za-z.\-\/]+$/', $data['nim'])) {
                    $errors[] = "Format NIM \"{$data['nim']}\" tidak valid (hanya huruf/angka tanpa spasi)";
                } elseif (isset($existingNim[$data['nim']])) {
                    $errors[] = "Data ganda: NIM {$data['nim']} sudah terdaftar atas nama {$existingNim[$data['nim']]}";
                } elseif (isset($seenNim[$data['nim']])) {
                    $errors[] = "Data ganda: NIM {$data['nim']} sama dengan baris {$seenNim[$data['nim']]} di file ini";
                } else {
                    $seenNim[$data['nim']] = $barisExcel;
                }
            }

            if ($data['email'] !== '' && ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Format email \"{$data['email']}\" tidak valid";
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
                $siap[] = [
                    'baris' => $barisExcel,
                    'nama' => $data['nama'],
                    'nim' => $data['nim'],
                    'jenis_kelamin' => $jkVal,
                    'alamat' => $data['alamat'],
                    'jurusan' => $data['jurusan'],
                    'fakultas' => $data['fakultas'],
                    'kampus' => $data['kampus'],
                    'komisariat_id' => $komObj->id,
                    'hp' => $data['hp'] ?: null,
                    'email' => $data['email'] ?: null,
                    'angkatan' => $angkatan,
                ];
            }
        }

        return [
            'siap' => $siap,
            'gagal' => $gagal,
            'total' => count($siap) + count($gagal),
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
            ['No', 'Nama', 'NIM', 'Jenis Kelamin', 'Alamat', 'Jurusan', 'Fakultas', 'Kampus', 'Komisariat', 'Status'],
            $jenjangList
        );

        $spreadsheet = new Spreadsheet;
        $sheetPertama = true;

        $isiSheet = function ($ws, Collection $items) use ($headers, $jenjangList) {
            $this->tulisHeader($ws, $headers);
            $r = 2;
            foreach ($items->values() as $idx => $k) {
                /** @var Kader $k */
                $kol = [
                    $idx + 1,
                    $this->amanSel($k->nama),
                    $this->amanSel($k->nim ?? ''),
                    $k->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki',
                    $this->amanSel($k->alamat ?? ''),
                    $this->amanSel($k->jurusan ?? ''),
                    $this->amanSel($k->fakultas ?? ''),
                    $this->amanSel($k->kampus ?? ''),
                    $this->amanSel($k->komisariat?->nama ?? ''),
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
            'No', 'Nama', 'NIM', 'JK', 'Kampus', 'Jurusan',
            'Afektif (50%)', 'Tugas', 'Tes', 'Hafalan', 'Psikomotorik (30%)',
            'Total', 'Kelulusan', 'Catatan Afektif', 'Catatan Kognitif', 'Catatan Psikomotorik', 'Kesimpulan & Rekomendasi',
        ];
        $this->tulisHeader($ws, $headers);

        $r = 2;
        foreach ($pengajuan->penilaian->sortByDesc('total_nilai')->values() as $idx => $p) {
            $n = $p->nilai ?? [];
            $k = $p->kualitatif ?? [];
            $row = [
                $idx + 1,
                $this->amanSel($p->kader?->nama ?? $p->pendaftar?->nama ?? '-'),
                $this->amanSel($p->kader?->nim ?? $p->pendaftar?->nim ?? '-'),
                $this->amanSel($p->kader?->jenis_kelamin ?? $p->pendaftar?->jenis_kelamin ?? '-'),
                $this->amanSel($p->kader?->kampus ?? $p->pendaftar?->kampus ?? '-'),
                $this->amanSel($p->kader?->jurusan ?? $p->pendaftar?->jurusan ?? '-'),
                (string) ($n['afektif'] ?? 0),
                (string) ($n['tugas'] ?? 0),
                (string) ($n['tes'] ?? 0),
                (string) ($n['hafalan'] ?? 0),
                (string) ($n['psikomotorik'] ?? 0),
                number_format((float) $p->total_nilai, 2),
                $p->lulus ? 'LULUS' : 'TIDAK LULUS',
                $this->amanSel($k['afektif'] ?? ''),
                $this->amanSel($k['kognitif'] ?? ''),
                $this->amanSel($k['psikomotorik'] ?? ''),
                $this->amanSel($k['rekomendasi'] ?? ''),
            ];
            foreach ($row as $cIdx => $v) {
                $ws->setCellValueExplicit([$cIdx + 1, $r], (string) $v, $cIdx === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $r++;
        }
        $this->lebarOtomatis($ws, count($headers));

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
