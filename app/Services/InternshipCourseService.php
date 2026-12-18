<?php

namespace App\Services;

use App\Models\IcBab;
use App\Models\IcIndikator;
use App\Models\IcPendaftaran;
use App\Models\Kader;
use App\Models\Materi;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class InternshipCourseService
{
    public const KUNCI_PENGATURAN = 'INTERNSHIP_COURSE';

    /**
     * Ambil konfigurasi Internship Course yang diatur oleh Admin BPL.
     *
     * @return array{aktif: bool, instruktur_btq_ids: array<int, int>, instruktur_pedoman_ids: array<int, int>, materi_sindikat_ids: array<int, int>, catatan: string}
     */
    public function pengaturan(): array
    {
        $row = Schema::hasTable('pengaturan')
            ? Pengaturan::where('kunci', self::KUNCI_PENGATURAN)->first()
            : null;

        if ($row && is_array($row->nilai)) {
            return [
                'aktif' => (bool) ($row->nilai['aktif'] ?? false),
                'instruktur_btq_ids' => array_values(array_unique(array_map('intval', (array) ($row->nilai['instruktur_btq_ids'] ?? [])))),
                'instruktur_pedoman_ids' => array_values(array_unique(array_map('intval', (array) ($row->nilai['instruktur_pedoman_ids'] ?? [])))),
                'materi_sindikat_ids' => array_values(array_unique(array_map('intval', (array) ($row->nilai['materi_sindikat_ids'] ?? [])))),
                'catatan' => (string) ($row->nilai['catatan'] ?? 'Program Persiapan Senior Course HMI Cabang (P) Kabupaten Bekasi.'),
            ];
        }

        // Bawaan awal (sebelum Admin BPL menyimpan konfigurasi pertama kali)
        $insAktifIds = Kader::where('is_instruktur', true)->where('instruktur_aktif', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $materiWajibIds = $this->materiWajibBawaanIds();

        return [
            'aktif' => true,
            'instruktur_btq_ids' => $insAktifIds,
            'instruktur_pedoman_ids' => $insAktifIds,
            'materi_sindikat_ids' => $materiWajibIds,
            'catatan' => 'Program Persiapan Senior Course HMI Cabang (P) Kabupaten Bekasi.',
        ];
    }

    public function aktif(): bool
    {
        return $this->pengaturan()['aktif'];
    }

    /**
     * Syarat kader mengakses Internship Course: sudah mengikuti LK II atau LK III.
     */
    public function kaderMemenuhiSyarat(?Kader $kader): bool
    {
        if (! $kader) {
            return false;
        }
        $dimiliki = $kader->jenjangUnik();

        return in_array('LK II', $dimiliki, true) || in_array('LK III', $dimiliki, true);
    }

    public function kaderSudahMendaftar(?Kader $kader): bool
    {
        if (! $kader || ! Schema::hasTable('ic_pendaftaran')) {
            return false;
        }

        return IcPendaftaran::where('kader_id', $kader->id)->exists();
    }

    public function menuAktifUntukKader(User $user): bool
    {
        if (! Schema::hasTable('ic_pendaftaran') || ! $user->kader) {
            return false;
        }

        // Kader yang sudah pernah mendaftar tetap bisa mengakses progresnya meski fitur dinonaktifkan BPL
        if ($this->kaderSudahMendaftar($user->kader)) {
            return true;
        }

        if (! $this->aktif()) {
            return false;
        }

        return $this->kaderMemenuhiSyarat($user->kader);
    }

    public function menuAktifUntukInstruktur(User $user): bool
    {
        if (! Schema::hasTable('ic_pendaftaran') || ! $user->kader_id || ! $user->bisaInstruktur()) {
            return false;
        }

        if ($this->aktif()) {
            return true;
        }

        $kaderId = (int) $user->kader_id;

        return IcPendaftaran::where('btq_instruktur_id', $kaderId)
            ->orWhere('pedoman_instruktur_id', $kaderId)
            ->orWhere('sindikat_instruktur_id', $kaderId)
            ->exists();
    }

    /**
     * Indikator aktif untuk suatu bidang (untuk Sindikat: gabungkan indikator umum + indikator khusus materi).
     *
     * @return Collection<int, IcIndikator>
     */
    public function indikatorUntukBidang(string $bidang, ?int $materiId = null): Collection
    {
        $query = IcIndikator::query()
            ->leftJoin('ic_bab', 'ic_bab.id', '=', 'ic_indikator.bab_id')
            ->select('ic_indikator.*')
            ->where('ic_indikator.bidang', $bidang)
            ->where('ic_indikator.aktif', true)
            ->orderByRaw('COALESCE(ic_bab.urutan, 999999) ASC')
            ->orderBy('ic_indikator.bab_id')
            ->orderBy('ic_indikator.urutan')
            ->orderBy('ic_indikator.id');

        if ($bidang === IcIndikator::BIDANG_SINDIKAT && $materiId) {
            // Jika materi pilihan sudah memiliki indikator khusus (diatur BPL per materi), gunakan khusus materi tersebut;
            // jika belum ada Bab khusus untuk materi itu, pakai fallback indikator umum (materi_id = null).
            $adaKhusus = IcIndikator::where('bidang', IcIndikator::BIDANG_SINDIKAT)
                ->where('aktif', true)
                ->where('materi_id', $materiId)
                ->exists();

            if ($adaKhusus) {
                $query->where('ic_indikator.materi_id', $materiId);
            } else {
                $query->whereNull('ic_indikator.materi_id');
            }
        }

        return $query->get();
    }

    /**
     * Daftar materi Sindikat Pilihan / 5 Materi Wajib aktif sesuai konfigurasi BPL.
     *
     * @return Collection<int, Materi>
     */
    public function materiSindikatAktif(): Collection
    {
        $pengaturan = $this->pengaturan();
        $ids = $pengaturan['materi_sindikat_ids'] !== []
            ? $pengaturan['materi_sindikat_ids']
            : $this->materiWajibBawaanIds();

        return Materi::with(['instruktur' => fn ($q) => $q->with('komisariat')->where('is_instruktur', true)->where('instruktur_aktif', true)->orderBy('nama')])
            ->where('aktif', true)
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    /**
     * Atur ulang urutan Bab (1..N tanpa duplikat) dalam satu ruang lingkup (bidang, materi_id).
     * Bila $targetBabId dan $posisiBaru diberikan, item tersebut ditempatkan tepat di posisi $posisiBaru
     * dan item lain otomatis bergeser rapi tanpa duplikasi nomor.
     */
    public function aturUlangUrutanBab(string $bidang, ?int $materiId = null, ?int $targetBabId = null, ?int $posisiBaru = null): void
    {
        $ids = IcBab::query()
            ->where('bidang', $bidang)
            ->when($materiId !== null, fn ($q) => $q->where('materi_id', $materiId), fn ($q) => $q->whereNull('materi_id'))
            ->orderBy('urutan')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($targetBabId !== null && $posisiBaru !== null) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $targetBabId));
            $indeks = max(0, min($posisiBaru - 1, count($ids)));
            array_splice($ids, $indeks, 0, [$targetBabId]);
        }

        foreach ($ids as $idx => $id) {
            IcBab::where('id', $id)->update(['urutan' => $idx + 1]);
        }
    }

    /**
     * Atur ulang urutan Pokok Bahasan / Indikator (1..N tanpa duplikat) di dalam satu Bab.
     */
    public function aturUlangUrutanIndikator(int $babId, ?int $targetIndId = null, ?int $posisiBaru = null): void
    {
        $ids = IcIndikator::query()
            ->where('bab_id', $babId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($targetIndId !== null && $posisiBaru !== null) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $targetIndId));
            $indeks = max(0, min($posisiBaru - 1, count($ids)));
            array_splice($ids, $indeks, 0, [$targetIndId]);
        }

        foreach ($ids as $idx => $id) {
            IcIndikator::where('id', $id)->update(['urutan' => $idx + 1]);
        }
    }

    /**
     * Hitung progres indikator ala modul Cisco untuk satu bidang.
     *
     * @return array{total: int, lulus: int, proses: int, belum: int, persen: int}
     */
    public function hitungProgresBidang(IcPendaftaran $pendaftaran, string $bidang): array
    {
        $materiId = $bidang === IcIndikator::BIDANG_SINDIKAT ? (int) $pendaftaran->sindikat_materi_id : null;
        $indikator = $this->indikatorUntukBidang($bidang, $materiId);
        $total = $indikator->count();

        if ($total === 0) {
            $st = $pendaftaran->statusUntukBidang($bidang);

            return [
                'total' => 0,
                'lulus' => $st === IcPendaftaran::STATUS_LULUS ? 1 : 0,
                'proses' => $st === IcPendaftaran::STATUS_PROSES ? 1 : 0,
                'belum' => $st === IcPendaftaran::STATUS_BELUM ? 1 : 0,
                'persen' => $st === IcPendaftaran::STATUS_LULUS ? 100 : ($st === IcPendaftaran::STATUS_PROSES ? 50 : 0),
            ];
        }

        $nilaiMap = $pendaftaran->penilaian
            ->where('bidang', $bidang)
            ->keyBy('indikator_id');

        $lulus = 0;
        $proses = 0;
        $belum = 0;

        foreach ($indikator as $ind) {
            $st = $nilaiMap->get($ind->id)?->status ?? IcPendaftaran::STATUS_BELUM;
            if ($st === IcPendaftaran::STATUS_LULUS) {
                $lulus++;
            } elseif ($st === IcPendaftaran::STATUS_PROSES) {
                $proses++;
            } else {
                $belum++;
            }
        }

        $persen = (int) round(($lulus / $total) * 100);

        return compact('total', 'lulus', 'proses', 'belum', 'persen');
    }

    /**
     * Hitung ringkasan progres keseluruhan lintas 3 bidang (BTQ, Pedoman Perkaderan, Sindikat Pilihan).
     *
     * @return array{total: int, lulus: int, proses: int, belum: int, persen: int, per_bidang: array<string, array{total: int, lulus: int, proses: int, belum: int, persen: int}>}
     */
    public function hitungProgresKeseluruhan(IcPendaftaran $pendaftaran): array
    {
        $perBidang = [];
        $totAll = 0;
        $lulusAll = 0;
        $prosesAll = 0;
        $belumAll = 0;

        foreach (IcIndikator::SEMUA_BIDANG as $b) {
            $p = $this->hitungProgresBidang($pendaftaran, $b);
            $perBidang[$b] = $p;
            $totAll += $p['total'];
            $lulusAll += $p['lulus'];
            $prosesAll += $p['proses'];
            $belumAll += $p['belum'];
        }

        $persen = $totAll > 0
            ? (int) round(($lulusAll / $totAll) * 100)
            : (int) round(collect($perBidang)->avg('persen'));

        return [
            'total' => $totAll,
            'lulus' => $lulusAll,
            'proses' => $prosesAll,
            'belum' => $belumAll,
            'persen' => $persen,
            'per_bidang' => $perBidang,
        ];
    }

    /**
     * Sinkronisasi status keseluruhan (Belum / Proses / Lulus) berdasarkan status ketiga bidang.
     */
    public function sinkronStatusKeseluruhan(IcPendaftaran $pendaftaran): void
    {
        $statuses = [$pendaftaran->status_btq, $pendaftaran->status_pedoman, $pendaftaran->status_sindikat];

        if (count(array_filter($statuses, fn ($s) => $s === IcPendaftaran::STATUS_LULUS)) === 3) {
            $pendaftaran->status_keseluruhan = IcPendaftaran::STATUS_LULUS;
            $pendaftaran->lulus_at = $pendaftaran->lulus_at ?? now();
        } elseif (in_array(IcPendaftaran::STATUS_PROSES, $statuses, true) || in_array(IcPendaftaran::STATUS_LULUS, $statuses, true)) {
            $pendaftaran->status_keseluruhan = IcPendaftaran::STATUS_PROSES;
            $pendaftaran->lulus_at = null;
        } else {
            $pendaftaran->status_keseluruhan = IcPendaftaran::STATUS_BELUM;
            $pendaftaran->lulus_at = null;
        }

        $pendaftaran->save();
    }

    /**
     * 5 Materi Wajib (NDP, SPI & SPHMI, Konstitusi HMI, Mission HMI, KMO) + materi spesialisasi lain yang ada.
     *
     * @return array<int, int>
     */
    public function materiWajibBawaanIds(): array
    {
        $materi = Materi::where('aktif', true)->orderBy('urutan')->get();
        $prioritas = $materi->filter(function (Materi $m) {
            $n = mb_strtolower($m->nama);

            return str_contains($n, 'nilai-nilai dasar')
                || str_contains($n, 'ndp')
                || str_contains($n, 'spi')
                || str_contains($n, 'konstitusi')
                || str_contains($n, 'mission')
                || $n === 'kmo'
                || str_contains($n, 'tps');
        });

        return ($prioritas->isNotEmpty() ? $prioritas : $materi)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Pastikan data indikator bawaan (seluruh BTQ dari dokumen resmi + Pedoman Perkaderan + Sindikat) tersedia.
     */
    public function pastikanIndikatorBawaan(): void
    {
        if (! Schema::hasTable('ic_bab') || ! Schema::hasTable('ic_indikator')) {
            return;
        }
        if (IcBab::exists() || IcIndikator::exists()) {
            return;
        }

        $rows = [];
        $babCache = [];
        $urutanBabPerBidang = [];
        $urutanIndPerBab = [];

        $ambilBabId = function (string $bidang, string $namaBab) use (&$babCache, &$urutanBabPerBidang): int {
            $kunci = $bidang.'||'.$namaBab;
            if (! isset($babCache[$kunci])) {
                $urutanBabPerBidang[$bidang] = ($urutanBabPerBidang[$bidang] ?? 0) + 1;
                $bab = IcBab::create([
                    'bidang' => $bidang,
                    'nama' => $namaBab,
                    'urutan' => $urutanBabPerBidang[$bidang],
                    'aktif' => true,
                ]);
                $babCache[$kunci] = $bab->id;
            }

            return $babCache[$kunci];
        };

        $tambah = function (string $bidang, string $kategori, string $judul, string $rincian, string $metode) use (&$rows, &$urutanIndPerBab, $ambilBabId) {
            $babId = $ambilBabId($bidang, $kategori);
            $urutanIndPerBab[$babId] = ($urutanIndPerBab[$babId] ?? 0) + 1;

            $rows[] = [
                'bidang' => $bidang,
                'bab_id' => $babId,
                'materi_id' => null,
                'kategori' => $kategori,
                'judul' => $judul,
                'rincian' => $rincian,
                'metode_uji' => $metode,
                'urutan' => $urutanIndPerBab[$babId],
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        };

        // ================= BTQ — BAGIAN I: MAKHARIJUL HURUF =================
        $k1 = 'Bagian I: Makharijul Huruf';
        $tambah('btq', $k1, 'Definisi & Asal Kata Makharijul Huruf', 'Mampu menjelaskan asal kata (makharij = tempat keluar, al-huruf = huruf hijaiyah) serta definisi terminologis Makharijul Huruf secara utuh.', 'Tanya jawab lisan / tes pemahaman konsep singkat');
        $tambah('btq', $k1, '1. Al-Jauf (Rongga Mulut & Tenggorokan)', 'Mampu menjelaskan makna al-jauf serta melafalkan huruf mad (ا, و, ي) dengan aliran suara bersih dan sempurna tanpa masuk ke rongga hidung (khaisyum).', 'Tanya jawab definisi & setoran bacaan');
        $tambah('btq', $k1, '2. Al-Halq (Tenggorokan)', 'Mampu menjelaskan makna al-halq serta membedakan pelafalan huruf tenggorokan bawah (ء, هـ), tengah (ع, ح), dan atas (غ, خ).', 'Penjelasan singkat & uji pelafalan per huruf/ayat');
        $tambah('btq', $k1, '3. Al-Lisan (Lidah)', 'Mampu menjelaskan makna al-lisan dan melafalkan seluruh huruf lidah (ق, ك, ج, ش, ي, ض, ل, ن, ر, ط, د, ت, ص, ز, س, ظ, ذ, ث) sesuai titik sentuhnya tanpa tertukar.', 'Latihan kelompok & uji bacaan ayat pilihan');
        $tambah('btq', $k1, '4. Asy-Syafatan (Dua Bibir)', 'Mampu menjelaskan makna asy-syafatan dan melafalkan huruf bibir (ف, ب, م, و) secara akurat termasuk membedakan fa\' dan wa\' serta posisi bibir saat ba\' dan mim.', 'Setoran bacaan rutin & tanya jawab');
        $tambah('btq', $k1, '5. Al-Khaisyum (Pangkal Hidung)', 'Mampu menjelaskan makna al-khaisyum dan mengeluarkan suara dengung (ghunnah) secara tepat pada huruf nun dan mim serta membedakannya dari huruf non-dengung.', 'Uji bacaan ayat bertasydid & konsep');

        // ================= BTQ — BAGIAN II: SIFATUL HURUF =================
        $k2a = 'Bagian II-A: Sifatul Huruf (Memiliki Lawan)';
        $tambah('btq', $k2a, 'Definisi & Asal Kata Sifatul Huruf', 'Mampu menjelaskan asal kata (sifat & al-huruf) serta definisi terminologis Sifatul Huruf sebagai pembeda huruf yang semakhraj.', 'Tanya jawab lisan / tes pemahaman konsep singkat');
        $tambah('btq', $k2a, '1. Hams vs Jahr', 'Mampu menjelaskan makna hams (napas mengalir: ف ح ث هـ ش خ ص س ك ت) vs jahr (napas tertahan) serta mempraktikkannya pada huruf sukun maupun berharakat.', 'Uji pelafalan huruf sukun & ayat pilihan');
        $tambah('btq', $k2a, '2. Syiddah, Tawassuth, vs Rakhawah', 'Mampu membedakan aliran suara kuat/tertahan (أ ج د ق ط ب ك ت), pertengahan (ل ن ع م ر), dan mengalir (rakhawah) secara akurat dalam bacaan.', 'Setoran bacaan & uji kata bersukun');
        $tambah('btq', $k2a, '3. Isti\'la\' vs Istifal', 'Mampu menjelaskan isti\'la (خ ص ض غ ط ق ظ — tebal/tafkhim) vs istifal (tipis/tarqiq) serta menerapkannya secara konsisten.', 'Uji bacaan ayat & talaqqi langsung');
        $tambah('btq', $k2a, '4. Ithbaq vs Infitah', 'Mampu menjelaskan ithbaq (ص ض ط ظ) vs infitah dan membedakan kekuatan ketebalan huruf ithbaq dibanding huruf isti\'la lain (ق, غ, خ).', 'Latihan kelompok & uji bacaan');
        $tambah('btq', $k2a, '5. Idzlaq vs Ishmat', 'Mampu menyebutkan pengertian dasar dan contoh huruf idzlaq (ف ر م ن ل ب) vs ishmat sebagai pelengkap konsep tajwid.', 'Tanya jawab konsep singkat');

        $k2b = 'Bagian II-B: Sifatul Huruf (Tanpa Lawan)';
        $tambah('btq', $k2b, '1. Shafir (ص ز س)', 'Mampu menjelaskan makna shafir dan memunculkan desis yang jelas tanpa berlebihan pada huruf shad, zay, dan sin.', 'Uji bacaan ayat pilihan');
        $tambah('btq', $k2b, '2. Qalqalah (ق ط ب ج د)', 'Mampu menjelaskan makna qalqalah dan memantulkan hurufnya dengan kadar tepat (sughra di tengah kata, kubra saat waqaf) tanpa menambah vokal baru.', 'Setoran bacaan & uji pelafalan');
        $tambah('btq', $k2b, '3. Lin (و / ي sukun setelah fathah)', 'Mampu menjelaskan makna lin dan melafalkan huruf lin secara lembut tanpa dipanjangkan berlebihan saat washal atau terhentak.', 'Uji bacaan ayat berhuruf lin');
        $tambah('btq', $k2b, '4. Inhiraf (ل dan ر)', 'Mampu menjelaskan arah condongnya bunyi lam ke tepi lidah dan ra\' ke punggung lidah serta menerapkannya dengan bersih.', 'Tanya jawab & uji talaqqi');
        $tambah('btq', $k2b, '5. Takrir (ر)', 'Mampu menjelaskan makna takrir dan mengendalikan getaran huruf ra\' (tidak berulang berlebihan dan tidak mati total).', 'Uji pelafalan ra\' sukun & bertasydid');
        $tambah('btq', $k2b, '6. Tafasyi (ش)', 'Mampu menjelaskan makna tafasyi dan menyebarkan aliran udara secara jelas pada huruf syin serta membedakannya dari س dan ص.', 'Uji bacaan & perbandingan س/ش/ص');
        $tambah('btq', $k2b, '7. Istithalah (ض)', 'Mampu menjelaskan makna istithalah dan membedakan bunyi huruf dhad dari dal (د) atau zha\' (ظ) saat sukun maupun berharakat.', 'Uji talaqqi langsung bersama instruktur');

        // ================= BTQ — BAB III: TAJWID =================
        $k3 = 'Bab III: Ilmu Tajwid';
        $tambah('btq', $k3, 'Definisi Tajwid', 'Mampu menjelaskan asal kata tajwid (jawwada–yujawwidu–tajwidan = memperbagus) dan definisinya sebagai ilmu membaca Al-Qur\'an sesuai makhraj dan sifat huruf.', 'Tanya jawab lisan');
        $tambah('btq', $k3, 'Hukum Mempelajari Ilmu Tajwid', 'Mampu membedakan hukum mempelajari teori tajwid (fardhu kifayah) dan mengamalkannya saat membaca Al-Qur\'an (fardhu \'ain).', 'Tanya jawab lisan');
        $tambah('btq', $k3, 'Hukum-Hukum Tajwid', 'Mampu mengidentifikasi dan menerapkan hukum nun sukun/tanwin, mim sukun, mad, ghunnah, qalqalah, serta idgham secara tepat.', 'Uji bacaan langsung (talaqqi) & penjelasan instruktur');

        // ================= BTQ — BAB IV: SEJARAH TURUNNYA AL-QUR'AN =================
        $k4 = 'Bab IV: Sejarah Turunnya Al-Qur\'an';
        $tambah('btq', $k4, '1. Dari Allah SWT ke Lauhul Mahfudz', 'Mampu menjelaskan makna Lauhul Mahfudz sebagai tempat terjaganya wahyu secara utuh beserta dalil singkatnya (QS. Al-Buruj: 21–22).', 'Tanya jawab lisan & penjelasan instruktur');
        $tambah('btq', $k4, '2. Dari Lauhul Mahfudz ke Baitul Izzah', 'Mampu menjelaskan proses turunnya Al-Qur\'an sekaligus ke langit dunia (Baitul Izzah) pada malam Lailatul Qadar beserta dalilnya (QS. Al-Qadr: 1 / Al-Baqarah: 185).', 'Tanya jawab lisan & penjelasan instruktur');
        $tambah('btq', $k4, '3. Turun kepada Nabi Muhammad SAW Secara Berangsur', 'Mampu menjelaskan durasi penurunan (±23 tahun: Makkah & Madinah), wahyu pertama (QS. Al-\'Alaq: 1–5), hingga wahyu terakhir (QS. Al-Maidah: 3).', 'Tanya jawab lisan / tes singkat');

        // ================= BTQ — BAB V: ILMU NAHWU (AL-AJURRUMIYYAH) =================
        $k5 = 'Bab V: Ilmu Nahwu (Al-Ajurrumiyyah)';
        $tambah('btq', $k5, '1. Definisi Ilmu Nahwu', 'Mampu menjelaskan asal kata & istilah Nahwu, objek kajian (akhir kata bahasa Arab), serta fungsi utamanya dalam menjaga ketepatan bacaan dan makna.', 'Tanya jawab lisan');
        $tambah('btq', $k5, '2. Pengertian & Syarat Kalam', 'Mampu menyebutkan dan menjelaskan keempat syarat kalam (al-lafzhu, al-murakkab, al-mufid, bil-wadh\'i) serta membedakan kalam dan bukan kalam.', 'Tanya jawab & uji contoh kalimat');
        $tambah('btq', $k5, '3. Pembagian Kalam (Ism, Fi\'il, Harf)', 'Mampu menyebutkan ketiga pembagian kalam beserta pengertian dasar dan mengelompokkan kosakata sederhana ke ketiganya.', 'Tanya jawab & latihan klasifikasi kata');
        $tambah('btq', $k5, '4. Tanda-Tanda Ism', 'Mampu menyebutkan minimal 4 tanda ism (khafadh/jar, tanwin, alif lam, huruf khafadh & qasam) dan menunjukkannya pada contoh kalimat.', 'Tanya jawab & identifikasi teks');
        $tambah('btq', $k5, '5. Tanda-Tanda Fi\'il', 'Mampu menyebutkan tanda-tanda fi\'il (qad, sin, saufa, ta\' ta\'nits as-sakinah) beserta contoh penerapannya.', 'Tanya jawab & uji contoh');
        $tambah('btq', $k5, '6. Tanda Harf', 'Mampu menjelaskan batasan harf (tidak menerima tanda ism maupun fi\'il) serta membedakan harf ma\'ani dari huruf hijaiyah.', 'Tanya jawab lisan');
        $tambah('btq', $k5, '7. Bab Al-I\'rab', 'Mampu menjelaskan definisi i\'rab (perubahan akhir kata karena \'amil, baik lafzhi maupun taqdiri) serta lawan katanya (bina\'/mabni).', 'Tanya jawab lisan');
        $tambah('btq', $k5, '8. Pembagian I\'rab', 'Mampu menyebutkan 4 jenis i\'rab (Rafa\', Nashab, Khafadh/Jar, Jazm) beserta ketentuannya pada ism dan fi\'il.', 'Tanya jawab & tes pemahaman');
        $tambah('btq', $k5, '9. Tanda-Tanda I\'rab', 'Mampu menyebutkan tanda asli dan cabang dari keempat i\'rab beserta contoh dasarnya (ism mufrad, mutsanna, jamak mudzakkar salim, asmaul khamsah, af\'alul khamsah).', 'Uji identifikasi tanda i\'rab');

        // ================= BTQ — BAB VI: ILMU SHOROF =================
        $k6 = 'Bab VI: Ilmu Shorof (Tsulatsi Mujarrad)';
        $tambah('btq', $k6, '1. Definisi Ilmu Shorof', 'Mampu menjelaskan asal kata sharf/tashrif dan definisi ilmu Shorof serta membedakan objek kajiannya dari ilmu Nahwu.', 'Tanya jawab lisan');
        $tambah('btq', $k6, '2. Konsep Wazan, Mauzun, & Tashrif', 'Mampu menjelaskan wazan (ف-ع-ل), mengidentifikasi fa\', \'ain, lam fi\'il, serta membedakan tashrif isthilahi dan lughawi.', 'Tanya jawab & latihan identifikasi huruf');
        $tambah('btq', $k6, '3. Pengantar Fi\'il Mujarrad & Mazid', 'Mampu membedakan fi\'il mujarrad (tsulatsi & ruba\'i) dan mazid serta menunjukkan contoh kata kerja 3 huruf murni.', 'Tes identifikasi kata');
        $tambah('btq', $k6, '4. Bab 1: Fa\'ala – Yaf\'ulu (فَعَلَ - يَفْعُلُ)', 'Mampu menyebutkan wazan fathu-dhammin, contoh (نَصَرَ - يَنْصُرُ), serta melafalkan tashrif isthilahi dasar dengan tepat.', 'Setoran tashrif & uji lisan');
        $tambah('btq', $k6, '5. Bab 3: Fa\'ala – Yaf\'alu (فَعَلَ - يَفْعَلُ)', 'Mampu menyebutkan wazan fathatani, ciri umum huruf halq, contoh (فَتَحَ - يَفْتَحُ), serta melafalkan tashrif isthilahi dasar.', 'Setoran tashrif & uji lisan');
        $tambah('btq', $k6, '6. Bab 6: Fa\'ila – Yaf\'ilu (فَعِلَ - يَفْعِلُ)', 'Mampu menyebutkan wazan kasratani, contoh (حَسِبَ - يَحْسِبُ), serta menerapkan tashrif isthilahi dasar dengan tepat.', 'Setoran tashrif & uji lisan');

        // ================= PEDOMAN PERKADERAN =================
        $p1 = 'Bagian I: Landasan & Filosofi Perkaderan HMI';
        $tambah('pedoman', $p1, '1. Hakikat & Landasan Perkaderan HMI', 'Mampu menjelaskan hakikat perkaderan, landasan teologis, ideologis, konstitusional, dan historis dalam Pedoman Perkaderan HMI.', 'Tanya jawab lisan & bedah dokumen');
        $tambah('pedoman', $p1, '2. Pola & Jenjang Perkaderan (Formal, Non-Formal, Informal)', 'Mampu menjelaskan keterkaitan LK I, LK II, LK III, LKK, SC, LPP, serta Follow Up & Upgrading dalam sistem perkaderan HMI.', 'Diskusi terarah & pemetaan alur');
        $tambah('pedoman', $p1, '3. Tujuan & Profil Kader Insan Cita', 'Mampu menguraikan lima kualitas insan cita dan indikator keberhasilan pembentukan karakter kader di tiap jenjang.', 'Tanya jawab lisan');

        $p2 = 'Bagian II: Pengelolaan Latihan & Peran Instruktur (BPL)';
        $tambah('pedoman', $p2, '4. Tugas & Etika Pengelola Latihan (MoT & Screener)', 'Mampu menjelaskan peran Koordinator MoT, Anggota MoT, Screener, serta kode etik instruktur BPL dalam pengelolaan training.', 'Simulasi & studi kasus');
        $tambah('pedoman', $p2, '5. Kurikulum, Silabus, & Metode Penyampaian Materi', 'Mampu menyusun rencana penyampaian materi, silabus, serta memilih metode andragogi yang tepat dalam forum latihan.', 'Presentasi rancangan silabus');
        $tambah('pedoman', $p2, '6. Sistem Evaluasi & Penilaian Peserta Training', 'Mampu menerapkan instrumen penilaian afektif, kognitif, dan psikomotorik secara objektif sesuai Pedoman Perkaderan.', 'Simulasi penilaian & wawancara');

        // ================= SINDIKAT PILIHAN / 5 MATERI WAJIB =================
        $s1 = 'Bagian I: Penguasaan Substansi Sindikat Pilihan';
        $tambah('sindikat', $s1, '1. Penguasaan Kerangka Teori & Referensi Utama', 'Mampu menjelaskan latar belakang, kerangka berpikir, dan rujukan pokok dari materi sindikat pilihan secara runtut dan ilmiah.', 'Bedah referensi & tanya jawab');
        $tambah('sindikat', $s1, '2. Sistematika Silabus & Peta Konsep Materi', 'Mampu menyusun peta konsep dan alur penyampaian materi dari pendahuluan hingga kesimpulan sesuai kurikulum HMI.', 'Review draft sindikat');
        $tambah('sindikat', $s1, '3. Analisis Kontekstual & Studi Kasus Aktual', 'Mampu mengaitkan substansi materi dengan realitas sosial, kebangsaan, dan dinamika perkaderan masa kini.', 'Diskusi kritis & tanya jawab');

        $s2 = 'Bagian II: Micro-Teaching & Penyampaian Forum';
        $tambah('sindikat', $s2, '4. Praktik Penyampaian Materi (Micro-Teaching)', 'Mampu mempresentasikan materi sindikat secara sistematis, komunikatif, dan efektif dalam simulasi forum latihan.', 'Simulasi micro-teaching bersama instruktur');
        $tambah('sindikat', $s2, '5. Penguasaan Diskusi & Kemampuan Menjawab Pertanyaan', 'Mampu mengelola tanya jawab forum secara argumentatif, santun, dan solutif sesuai nilai-nilai HMI.', 'Simulasi tanya jawab & evaluasi akhir');

        IcIndikator::insert($rows);
    }
}
