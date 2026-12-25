<?php

namespace Database\Seeders;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\Pengurus;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\AkunService;
use Illuminate\Database\Seeder;

/**
 * Seeder data contoh untuk pengembangan & uji coba lokal.
 * Jangan jalankan pada database produksi kosong.
 */
class ContohSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('ContohSeeder dilarang keras dijalankan di environment production (berisi data demo & sandi contoh). Gunakan IntiSeeder saja.');
        }

        $this->call(IntiSeeder::class);

        if (Kader::count() > 0) {
            return;
        }

        $akunService = app(AkunService::class);
        $sandiDemo = env('PABPL_SEED_DEMO_PASSWORD') ?: 'Demo1234';
        $kom = Komisariat::orderBy('nomor')->get()->keyBy('nomor');
        $materiMap = Materi::all()->keyBy('nama');

        // Pastikan akun inti juga mudah diuji saat seeder contoh dijalankan di local
        if (app()->environment('local') && env('PABPL_SEED_DEMO_PASSWORD')) {
            User::whereIn('username', ['superadmin', 'adminpa', 'adminbpl', 'kom1.bekasi', 'kom2.bekasi', 'kom3.bekasi', 'kom4.bekasi'])
                ->update(['wajib_ganti_sandi' => false]);
        }

        $dataContoh = [
            // [nama, nim, jk, alamat, jur, fak, kampus, komNomor, angkatan, sertifikat[], spesialisasi[]]
            ['Rizky Pratama', '2201101', 'L', 'Cikarang Utara', 'Teknik Informatika', 'Fakultas Teknik', 'STEBI Global Mulia', 1, 2022, [
                ['LK I', null, 'Kom. STEBI GLOBAL MULIA', 2023],
                ['LK II', null, 'Cab. Bekasi', 2025],
            ], []],
            ['Nabila Putri', '2201188', 'P', 'Tambun Selatan', 'Manajemen', 'Fakultas Ekonomi', 'STEBI Global Mulia', 1, 2022, [
                ['LK I', null, 'Kom. STEBI GLOBAL MULIA', 2024],
            ], []],
            ['Aulia Rahma', '2102044', 'P', 'Cibitung', 'Pendidikan Agama Islam', 'Fakultas Tarbiyah', 'STAI At-Taqwa', 2, 2021, [
                ['LK I', null, 'Kom. (P) AT-TAQWA', 2023],
                ['LKK', null, 'Cab. Bogor', 2025],
            ], []],
            ['Bagas Saputra', '2203017', 'L', 'Setu', 'Ilmu Hukum', 'Fakultas Hukum', 'STAI At-Taqwa', 2, 2022, [
                ['LK I', null, 'Kom. (P) AT-TAQWA', 2024],
            ], []],
            ['Muhammad Iqbal', '2101210', 'L', 'Babelan', 'Teknik Sipil', 'Fakultas Teknik', 'Universitas Pelita Bangsa', 3, 2021, [], []],
            ['Intan Permata', '2204055', 'P', 'Cikarang Selatan', 'Akuntansi', 'Fakultas Ekonomi', 'Universitas Pelita Bangsa', 3, 2022, [
                ['LK I', null, 'Kom. HUMTEK UPB', 2023],
                ['LK II', null, 'Cab. Bekasi', 2024],
                ['SC', null, 'Cab. Jakarta Timur', 2026],
            ], ['SPI dan SPH', 'TPS']],
            ['Salsa Amelia', '2202131', 'P', 'Cikarang Pusat', 'Ilmu Komunikasi', 'Fakultas Ilmu Sosial', 'Universitas Pelita Bangsa', 4, 2022, [
                ['LK I', null, 'Kom. PELITA BANGSA', 2024],
            ], []],
            ['Dimas Arya', '2203090', 'L', 'Tambun Utara', 'Teknik Industri', 'Fakultas Teknik', 'Universitas Pelita Bangsa', 4, 2022, [
                ['LK I', null, 'Kom. PELITA BANGSA', 2024],
                ['LPP', 'LAPMI', 'Cab. Bekasi', 2025],
            ], []],
            ['Fajar Ramadhan', '1801033', 'L', 'Cikarang Barat', 'Teknik Industri', 'Fakultas Teknik', 'Universitas Pelita Bangsa', 3, 2018, [
                ['LK I', null, 'Kom. HUMTEK UPB', 2019],
                ['LK II', null, 'Cab. Bekasi', 2020],
                ['SC', null, 'Cab. Bekasi', 2023],
            ], ['Nilai-nilai Dasar Perjuangan', 'Mission HMI', 'NDP II']],
            ['Yoga Prasetyo', '1702019', 'L', 'Tambun Selatan', 'Ilmu Komunikasi', 'Fakultas Ilmu Sosial', 'STEBI Global Mulia', 1, 2017, [
                ['LK I', null, 'Kom. STEBI GLOBAL MULIA', 2018],
                ['LK II', null, 'Cab. Bogor', 2019],
                ['LK III', null, 'Badko Jabodetabeka-Banten', 2022],
                ['SC', null, 'Cab. Bogor', 2022],
            ], ['Konstitusi HMI', 'KMO', 'KMO II']],
        ];

        $kaderDibuat = [];
        foreach ($dataContoh as [$nama, $nim, $jk, $alamat, $jur, $fak, $kampus, $komNo, $angk, $serts, $spes]) {
            $lulusSc = collect($serts)->contains(fn ($s) => $s[0] === 'SC');

            $kader = Kader::create([
                'nama' => $nama,
                'nim' => $nim,
                'jenis_kelamin' => $jk,
                'alamat' => $alamat,
                'jurusan' => $jur,
                'fakultas' => $fak,
                'kampus' => $kampus,
                'angkatan' => $angk,
                'status' => 'aktif',
                'komisariat_id' => $kom[$komNo]->id,
                'is_instruktur' => $lulusSc,
                'instruktur_aktif' => $lulusSc,
            ]);

            foreach ($serts as [$j, $lpp, $pel, $th]) {
                Sertifikat::create([
                    'kader_id' => $kader->id,
                    'jenjang' => $j,
                    'jenis_lpp' => $lpp,
                    'pelaksana' => $pel,
                    'tahun' => $th,
                    'status' => 'sertifikat',
                    'sumber' => 'input_admin_pa',
                ]);
            }

            if ($spes !== []) {
                $ids = collect($spes)->map(fn ($nm) => $materiMap[$nm]->id ?? null)->filter()->all();
                $kader->spesialisasi()->sync($ids);
            }

            $dibuat = $akunService->buatAkunKader($kader, $sandiDemo);
            if (app()->environment('local') && env('PABPL_SEED_DEMO_PASSWORD')) {
                $dibuat['user']->update(['wajib_ganti_sandi' => false]);
            }
            $kaderDibuat[$nama] = $kader;
        }

        // Hubungkan beberapa pengurus BPL contoh ke kader instruktur
        Pengurus::where('bidang', 'bpl')->delete();
        Pengurus::insert([
            ['bidang' => 'bpl', 'jabatan' => 'Ketua Umum BPL', 'kader_id' => $kaderDibuat['Fajar Ramadhan']->id, 'nama' => null, 'urutan' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['bidang' => 'bpl', 'jabatan' => 'Sekretaris Umum BPL', 'kader_id' => $kaderDibuat['Intan Permata']->id, 'nama' => null, 'urutan' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['bidang' => 'bpl', 'jabatan' => 'Bendahara BPL', 'kader_id' => $kaderDibuat['Yoga Prasetyo']->id, 'nama' => null, 'urutan' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Notifikasi contoh awal
        $adminPa = User::where('username', 'adminpa')->first();
        $adminBpl = User::where('username', 'adminbpl')->first();
        if ($adminPa) {
            Notifikasi::create([
                'user_id' => $adminPa->id,
                'pesan' => 'Selamat datang di Dashboard PA × BPL Tahap 1. Kelola data kader, impor Excel, dan unggah sertifikat PDF di menu samping.',
                'tautan' => '/kader',
                'created_at' => now(),
            ]);
        }
        if ($adminBpl) {
            Notifikasi::create([
                'user_id' => $adminBpl->id,
                'pesan' => '3 instruktur aktif (lulus SC) tercatat otomatis dan siap dikelola spesialisasi materinya di menu Data instruktur.',
                'tautan' => '/instruktur',
                'created_at' => now(),
            ]);
        }
    }
}
