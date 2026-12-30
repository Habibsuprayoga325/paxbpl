<?php

namespace App\Services;

use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Support\Str;

class AkunService
{
    /**
     * Buat kata sandi sementara acak (10 karakter, tanpa karakter ambigu seperti 0/O/1/l/I)
     * yang wajib diganti saat login pertama.
     */
    public function buatSandiAcak(int $panjang = 10): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $angka = '23456789';
        $semua = $huruf.$angka;

        // Pastikan minimal ada huruf besar, kecil, dan angka
        $hasil = [
            $huruf[random_int(0, 23)],
            $huruf[random_int(24, strlen($huruf) - 1)],
            $angka[random_int(0, strlen($angka) - 1)],
        ];

        for ($i = count($hasil); $i < $panjang; $i++) {
            $hasil[] = $semua[random_int(0, strlen($semua) - 1)];
        }

        shuffle($hasil);

        return implode('', $hasil);
    }

    /**
     * Format username kader sesuai Flowchart: nama.depan.belakang (jika sama -> tambah angka).
     *
     * @param  array<string, true>|null  $dipakaiUsernames  Peta opsional username eksisting untuk impor massal tanpa N+1 query
     */
    public function usernameDariNama(string $nama, ?array &$dipakaiUsernames = null): string
    {
        $ascii = Str::ascii(mb_strtolower($nama));
        $kata = preg_split('/\s+/', preg_replace('/[^a-z\s]/', ' ', $ascii) ?? '') ?: [];
        $kata = array_values(array_filter($kata));

        $dasar = count($kata) > 1
            ? $kata[0].'.'.$kata[count($kata) - 1]
            : ($kata[0] ?? 'kader');

        return $this->pastikanUsernameUnik($dasar, $dipakaiUsernames);
    }

    /**
     * Format username komisariat sesuai Flowchart: kom[nomor].bekasi.
     */
    public function usernameKomisariat(int $nomor): string
    {
        return $this->pastikanUsernameUnik("kom{$nomor}.bekasi");
    }

    /**
     * @param  array<string, true>|null  $dipakaiUsernames
     */
    public function pastikanUsernameUnik(string $dasar, ?array &$dipakaiUsernames = null): string
    {
        $bersih = mb_substr(preg_replace('/[^a-z0-9._]/', '', mb_strtolower($dasar)) ?: 'akun', 0, 28);
        $kandidat = $bersih;
        $i = 2;

        if ($dipakaiUsernames !== null) {
            while (isset($dipakaiUsernames[$kandidat])) {
                $kandidat = mb_substr($bersih, 0, 25).$i;
                $i++;
            }
            $dipakaiUsernames[$kandidat] = true;

            return $kandidat;
        }

        while (User::where('username', $kandidat)->exists()) {
            $kandidat = mb_substr($bersih, 0, 25).$i;
            $i++;
        }

        return $kandidat;
    }

    /**
     * @param  array<string, true>|null  $dipakaiUsernames
     * @param  array<string, true>|null  $dipakaiEmails
     * @return array{user: User, sandi_sementara: string}
     */
    public function buatAkunKader(Kader $kader, ?string $sandiTetap = null, ?array &$dipakaiUsernames = null, ?array &$dipakaiEmails = null): array
    {
        $sandi = $sandiTetap ?? $this->buatSandiAcak();
        $emailKader = $kader->email ? mb_strtolower(trim((string) $kader->email)) : null;

        if ($dipakaiEmails !== null) {
            $emailFinal = ($emailKader && ! isset($dipakaiEmails[$emailKader])) ? $emailKader : null;
            if ($emailFinal !== null) {
                $dipakaiEmails[$emailFinal] = true;
            }
        } else {
            $emailFinal = ($emailKader && ! User::where('email', $emailKader)->exists()) ? $emailKader : null;
        }

        $user = User::create([
            'username' => $this->usernameDariNama($kader->nama, $dipakaiUsernames),
            'email' => $emailFinal,
            'password' => $sandi,
            'role' => User::ROLE_KADER,
            'nama' => $kader->nama,
            'aktif' => true,
            'wajib_ganti_sandi' => true,
            'kader_id' => $kader->id,
        ]);

        return ['user' => $user, 'sandi_sementara' => $sandi];
    }

    /**
     * @return array{user: User, sandi_sementara: string}
     */
    public function buatAkunKomisariat(Komisariat $komisariat, ?string $sandiTetap = null): array
    {
        $sandi = $sandiTetap ?? $this->buatSandiAcak();
        $user = User::create([
            'username' => $this->usernameKomisariat($komisariat->nomor),
            'password' => $sandi,
            'role' => User::ROLE_KOMISARIAT,
            'nama' => $komisariat->nama,
            'aktif' => true,
            'wajib_ganti_sandi' => true,
            'komisariat_id' => $komisariat->id,
        ]);

        return ['user' => $user, 'sandi_sementara' => $sandi];
    }
}
