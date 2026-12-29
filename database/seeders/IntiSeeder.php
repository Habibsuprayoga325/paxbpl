<?php

namespace Database\Seeders;

use App\Models\JenisPelatihan;
use App\Models\Komisariat;
use App\Models\Materi;
use App\Models\Pengurus;
use App\Models\ProfilBidang;
use App\Models\User;
use App\Services\AkunService;
use Illuminate\Database\Seeder;

/**
 * Seeder data inti (wajib untuk produksi & lokal), 100% sinkron dengan Flowchart:
 * - Komisariat awal + akun kom[nomor].bekasi
 * - Jenis pelatihan baku (LK I, LK II, LK III, LKK, SC, LPP = Lembaga Pengembangan Profesi)
 * - Materi Follow Up & Upgrading
 * - Akun Super Admin, Admin Pembinaan Anggota, Admin BPL (kata sandi acak dicetak sekali di konsol)
 * - Profil awal Bidang Pembinaan Anggota & BPL
 */
class IntiSeeder extends Seeder
{
    public function run(): void
    {
        $akunService = app(AkunService::class);
        // Di production, PABPL_SEED_DEMO_PASSWORD SELALU diabaikan agar seluruh akun memakai sandi acak kuat & wajib ganti sandi saat login pertama
        $sandiDemo = app()->environment('production') ? null : (env('PABPL_SEED_DEMO_PASSWORD') ?: null);
        $daftarAkunBaru = [];

        // 1. Jenis Pelatihan (sinkron Flowchart)
        $jenis = [
            ['LK I', 'Latihan Kader I', 'Basic Training — pelaksana ditulis Kom. [nama]', 1],
            ['LK II', 'Latihan Kader II', 'Intermediate Training — pelaksana ditulis Cab. [nama]', 2],
            ['LK III', 'Latihan Kader III', 'Advance Training — pelaksana ditulis Badko [nama]', 3],
            ['LKK', 'Latihan Khusus Kohati', 'Khusus kader perempuan', 4],
            ['SC', 'Senior Course', 'Lulusan otomatis menjadi instruktur aktif', 5],
            ['LPP', 'Lembaga Pengembangan Profesi', 'Dengan jenis LPP (mis. LAPMI, LKMI, LEMI)', 6],
        ];
        foreach ($jenis as [$kode, $nama, $ket, $urutan]) {
            JenisPelatihan::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'keterangan' => $ket, 'urutan' => $urutan, 'aktif' => true]
            );
        }

        // 2. Materi Agenda (sinkron Flowchart)
        $materiFu = [
            'Nilai-nilai Dasar Perjuangan',
            'SPI dan SPH',
            'Konstitusi HMI',
            'Mission HMI',
            'KMO',
        ];
        foreach ($materiFu as $i => $nama) {
            Materi::updateOrCreate(
                ['kategori' => Materi::KATEGORI_FOLLOW_UP, 'nama' => $nama],
                ['urutan' => $i + 1, 'aktif' => true]
            );
        }

        $materiUg = ['TPS', 'SGI', 'Wanus', 'Ideopolitorstratak', 'NDP II', 'KMO II'];
        foreach ($materiUg as $i => $nama) {
            Materi::updateOrCreate(
                ['kategori' => Materi::KATEGORI_UPGRADING, 'nama' => $nama],
                ['urutan' => $i + 1, 'aktif' => true]
            );
        }

        // 3. Komisariat awal + akun otomatis
        $komisariatAwal = [
            [1, 'KOMISARIAT STEBI GLOBAL MULIA', 'STEBI Global Mulia'],
            [2, 'KOMISARIAT (P) AT-TAQWA', 'STAI At-Taqwa'],
            [3, 'KOMISARIAT HUMTEK UPB', 'Universitas Pelita Bangsa'],
            [4, 'KOMISARIAT PELITA BANGSA', 'Universitas Pelita Bangsa'],
        ];
        foreach ($komisariatAwal as [$nomor, $nama, $kampus]) {
            $kom = Komisariat::firstOrCreate(
                ['nomor' => $nomor],
                ['nama' => $nama, 'kampus' => $kampus, 'aktif' => true]
            );
            if (! $kom->akun()->exists()) {
                $dibuat = $akunService->buatAkunKomisariat($kom, $sandiDemo ?: null);
                $daftarAkunBaru[] = [$dibuat['user']->username, 'Komisariat', $dibuat['sandi_sementara']];
            }
        }

        // 4. Akun Admin Inti
        $admins = [
            ['superadmin', 'Super Admin Cabang', User::ROLE_SUPER_ADMIN],
            ['adminpa', 'Admin Pembinaan Anggota', User::ROLE_ADMIN_PA],
            ['adminbpl', 'Admin BPL', User::ROLE_ADMIN_BPL],
        ];
        foreach ($admins as [$username, $nama, $role]) {
            if (User::where('username', $username)->exists()) {
                continue;
            }
            $sandi = $sandiDemo ?: $akunService->buatSandiAcak();
            User::create([
                'username' => $username,
                'nama' => $nama,
                'role' => $role,
                'password' => $sandi,
                'aktif' => true,
                'wajib_ganti_sandi' => empty($sandiDemo),
            ]);
            $daftarAkunBaru[] = [$username, User::labelPeran($role), $sandi];
        }

        // 5. Profil Bidang Pembinaan Anggota & BPL (untuk Halaman Publik)
        ProfilBidang::firstOrCreate(
            ['bidang' => 'pa'],
            [
                'periode' => '2026–2027',
                'profil' => 'Bidang Pembinaan Anggota HMI Cabang (P) Kabupaten Bekasi mengelola database kader, pengajuan dan pelaporan Latihan Kader I (LK I), surat mandat training lanjutan, serta pembinaan melalui follow up dan upgrading.',
            ]
        );
        ProfilBidang::firstOrCreate(
            ['bidang' => 'bpl'],
            [
                'periode' => '2026–2027',
                'profil' => 'Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi mengelola korps instruktur, spesialisasi materi, jadwal pelatihan, serta penerbitan SK Master of Training (MoT) dan SK Screener.',
            ]
        );

        if (Pengurus::count() === 0) {
            Pengurus::insert([
                ['bidang' => 'pa', 'jabatan' => 'Ketua Bidang Pembinaan Anggota', 'nama' => 'Ketua Bidang Pembinaan Anggota', 'urutan' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['bidang' => 'pa', 'jabatan' => 'Sekretaris Bidang Pembinaan Anggota', 'nama' => 'Sekretaris Bidang Pembinaan Anggota', 'urutan' => 2, 'created_at' => now(), 'updated_at' => now()],
                ['bidang' => 'bpl', 'jabatan' => 'Ketua Umum BPL', 'nama' => 'Ketua Umum BPL', 'urutan' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['bidang' => 'bpl', 'jabatan' => 'Sekretaris Umum BPL', 'nama' => 'Sekretaris Umum BPL', 'urutan' => 2, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if ($daftarAkunBaru !== [] && $this->command) {
            $this->command->warn('Akun baru dibuat (catat kata sandi sementara — tidak disimpan dalam bentuk teks biasa):');
            $this->command->table(['Username', 'Peran', 'Kata Sandi Sementara'], $daftarAkunBaru);
        }
    }
}
