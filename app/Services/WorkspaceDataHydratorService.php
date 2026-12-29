<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Kader;
use App\Models\Komisariat;
use App\Models\PengajuanLk1;
use App\Models\Pengurus;
use App\Models\SuratMandat;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Models\WorkspaceDokumen;
use Carbon\Carbon;

/**
 * Layanan Koneksi & Hidrasi Data Otomatis Workspace PA × BPL:
 * - Menarik otomatis profil pembuat surat (akun yang sedang login: Kader, Komisariat, atau Pengurus).
 * - Menyediakan daftar sumber data nyata lintas modul (Kader, Pengajuan LK I, Agenda, Surat Masuk,
 *   Surat Mandat, & Pengurus) secara ketat sesuai RBAC dan alur Flowchart (nol IDOR & nol deadlock).
 * - Mengisi otomatis baris rincian (`Nama : ...`, `NIM : ...`, `Hari/Tanggal : ...`, dll.) serta
 *   metadata Data Surat (Perihal, Kepada Yth., Tanggal, Tempat) baik saat membuat surat baru maupun
 *   secara langsung di dalam Editor Ruang Tulis.
 */
class WorkspaceDataHydratorService
{
    /**
     * Profil lengkap akun yang sedang login untuk hidrasi bawaan setiap surat baru.
     *
     * @return array<string, mixed>
     */
    public function profilPembuat(User $user, string $peran): array
    {
        $user->loadMissing(['kader.komisariat', 'kader.sertifikat', 'komisariat']);
        $kader = $user->kader;
        $kom = $user->komisariat ?? $kader?->komisariat;
        $pengurus = $kader ? Pengurus::where('kader_id', $kader->id)->first() : null;

        $jenjang = '-';
        if ($kader) {
            $jenjangList = $kader->jenjangUnik();
            $jenjang = $jenjangList !== [] ? implode(', ', $jenjangList) : 'LK I';
        }

        $ttl = $this->formatTtl($kader?->tempat_lahir, $kader?->tanggal_lahir);
        $jabatan = $pengurus?->jabatan
            ?: ($kom && $peran === User::ROLE_KOMISARIAT ? 'Pengurus '.$kom->nama : User::labelPeran($peran));

        $rincian = [
            'Nama' => $kader?->nama ?: ($user->nama ?: $user->username),
            'Jabatan' => $jabatan,
            'Komisariat' => $kom?->nama ?: '-',
            'Unit Kerja' => $kom?->nama ?: User::labelPeran($peran),
        ];

        if ($kader) {
            if ($kader->nim && $peran !== User::ROLE_KOMISARIAT) {
                $rincian['NIM'] = (string) $kader->nim;
            }
            if ($kader->kampus) {
                $rincian['Kampus'] = (string) $kader->kampus;
            }
            $prodi = trim(implode(' / ', array_filter([$kader->fakultas, $kader->jurusan])));
            if ($prodi !== '') {
                $rincian['Program Studi'] = $prodi;
            }
            if ($ttl !== '') {
                $rincian['Tempat/Tgl. Lahir'] = $ttl;
            }
            if ($kader->alamat) {
                $rincian['Alamat'] = (string) $kader->alamat;
            }
            if ($kader->hp) {
                $rincian['No. HP'] = (string) $kader->hp;
            }
            if ($jenjang !== '-') {
                $rincian['Jenjang Training'] = $jenjang;
            }
        }

        return [
            'tipe' => 'saya',
            'id' => $user->id,
            'label' => ($kader?->nama ?: $user->nama).' ('.User::labelPeran($peran).')',
            'nama' => $rincian['Nama'],
            'jabatan' => $jabatan,
            'komisariat' => $kom?->nama ?? '',
            'kampus' => (string) ($kader?->kampus ?? $kom?->kampus ?? ''),
            'nim' => ($kader && $peran !== User::ROLE_KOMISARIAT) ? (string) ($kader->nim ?? '') : '',
            'jenjang' => $jenjang,
            'rincian' => $rincian,
            'perihal_saran' => '',
            'kepada_saran' => '',
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    /**
     * Daftar ringkas sumber data lintas modul yang berhak diakses peran aktif (RBAC ketat).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function daftarSumberData(User $user, string $peran): array
    {
        $hasil = [
            'saya' => [$this->profilPembuat($user, $peran)],
            'kader' => [],
            'pengurus' => [],
            'pengajuan_lk1' => [],
            'agenda' => [],
            'surat_mandat' => [],
            'surat_masuk' => [],
        ];

        // 1. Kader (sesuai RBAC Flowchart: SA/PA/BPL/Instruktur semua; Komisariat komisariat sendiri tanpa NIM; Kader diri sendiri)
        $qKader = Kader::with(['komisariat', 'sertifikat'])->orderBy('nama');
        if ($peran === User::ROLE_KOMISARIAT) {
            if ($user->komisariat_id) {
                $qKader->where('komisariat_id', $user->komisariat_id);
            } else {
                $qKader->whereRaw('1 = 0');
            }
        } elseif ($peran === User::ROLE_KADER) {
            if ($user->kader_id) {
                $qKader->where('id', $user->kader_id);
            } else {
                $qKader->whereRaw('1 = 0');
            }
        }
        foreach ($qKader->limit(60)->get() as $k) {
            $hasil['kader'][] = $this->formatKader($k, $peran);
        }

        // 2. Pengurus Bidang Pembinaan Anggota & BPL (informasi struktur organisasi publik internal)
        foreach (Pengurus::with('kader.komisariat')->orderBy('bidang')->orderBy('urutan')->limit(40)->get() as $p) {
            $hasil['pengurus'][] = $this->formatPengurus($p);
        }

        // 3. Pengajuan LK I (SA/PA/BPL non-draf; Komisariat milik sendiri)
        if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_KOMISARIAT], true)) {
            $qLk1 = PengajuanLk1::with('komisariat')->orderByDesc('updated_at');
            if ($peran === User::ROLE_KOMISARIAT) {
                $qLk1->where('komisariat_id', (int) $user->komisariat_id);
            } else {
                $qLk1->where('status', '!=', PengajuanLk1::STATUS_DRAF);
            }
            foreach ($qLk1->limit(25)->get() as $lk1) {
                $hasil['pengajuan_lk1'][] = $this->formatPengajuanLk1($lk1);
            }
        }

        // 4. Agenda (aman PostgreSQL — gunakan pembuat_id, pemateri_kader_id, relasi penerima.kader_id, & status)
        $qAgenda = Agenda::with(['pembuat', 'pemateriKader'])->orderByDesc('tanggal');
        if ($peran === User::ROLE_KOMISARIAT) {
            $qAgenda->where(function ($q) use ($user) {
                $q->where('pembuat_id', $user->id)
                    ->orWhereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI]);
            });
        } elseif ($peran === User::ROLE_INSTRUKTUR) {
            $qAgenda->where(function ($q) use ($user) {
                $q->where('pembuat_id', $user->id)
                    ->orWhereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI]);
                if ($user->kader_id) {
                    $q->orWhere('pemateri_kader_id', $user->kader_id)
                        ->orWhereHas('penerima', fn ($p) => $p->where('kader_id', $user->kader_id));
                }
            });
        } elseif ($peran === User::ROLE_KADER) {
            $qAgenda->whereIn('status', [Agenda::STATUS_TERBIT, Agenda::STATUS_SELESAI])
                ->where(function ($q) use ($user) {
                    $q->where('pembuat_id', $user->id);
                    if ($user->kader_id) {
                        $q->orWhereHas('penerima', fn ($p) => $p->where('kader_id', $user->kader_id));
                    }
                });
        }
        foreach ($qAgenda->limit(30)->get() as $ag) {
            $hasil['agenda'][] = $this->formatAgenda($ag);
        }

        // 5. Surat Mandat (SA semua; PA non-SC; BPL SC; Kader/Instruktur milik sendiri)
        if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
            $qMandat = SuratMandat::with('kader.komisariat')->orderByDesc('created_at');
            if ($peran === User::ROLE_ADMIN_PA) {
                $qMandat->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_PA);
            } elseif ($peran === User::ROLE_ADMIN_BPL) {
                $qMandat->whereIn('jenjang', SuratMandat::JENJANG_ADMIN_BPL);
            } elseif (in_array($peran, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true)) {
                $qMandat->where('kader_id', (int) $user->kader_id);
            }
            foreach ($qMandat->limit(25)->get() as $sm) {
                $hasil['surat_mandat'][] = $this->formatSuratMandat($sm, $peran);
            }
        }

        // 6. Surat Masuk (khusus Admin BPL & Super Admin)
        if (in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL], true)) {
            foreach (SuratMasuk::orderByDesc('created_at')->limit(25)->get() as $sr) {
                $hasil['surat_masuk'][] = $this->formatSuratMasuk($sr);
            }
        }

        return $hasil;
    }

    /**
     * Ambil satu paket data sumber nyata berdasarkan tipe & ID dengan validasi RBAC ketat.
     *
     * @return array<string, mixed>|null
     */
    public function detailSumberData(User $user, string $peran, string $tipe, int $id): ?array
    {
        if ($tipe === 'saya') {
            return $this->profilPembuat($user, $peran);
        }

        if ($id <= 0) {
            return null;
        }

        if ($tipe === 'kader') {
            $k = Kader::with(['komisariat', 'sertifikat'])->find($id);
            if (! $k) {
                return null;
            }
            if ($peran === User::ROLE_KOMISARIAT && (int) $k->komisariat_id !== (int) $user->komisariat_id) {
                abort(403, 'Anda hanya dapat menarik data kader dari komisariat Anda sendiri.');
            }
            if ($peran === User::ROLE_KADER && (int) $k->id !== (int) $user->kader_id) {
                abort(403, 'Anda hanya dapat menarik biodata Anda sendiri.');
            }

            return $this->formatKader($k, $peran);
        }

        if ($tipe === 'pengurus') {
            $p = Pengurus::with('kader.komisariat')->find($id);

            return $p ? $this->formatPengurus($p) : null;
        }

        if ($tipe === 'pengajuan_lk1') {
            if (! in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_PA, User::ROLE_ADMIN_BPL, User::ROLE_KOMISARIAT], true)) {
                abort(403, 'Anda tidak berwenang menarik data pengajuan LK I.');
            }
            $lk1 = PengajuanLk1::with('komisariat')->find($id);
            if (! $lk1) {
                return null;
            }
            if ($peran === User::ROLE_KOMISARIAT && (int) $lk1->komisariat_id !== (int) $user->komisariat_id) {
                abort(403, 'Anda hanya dapat menarik data LK I dari komisariat Anda sendiri.');
            }
            if ($peran !== User::ROLE_KOMISARIAT && $lk1->status === PengajuanLk1::STATUS_DRAF) {
                abort(403, 'Draf pengajuan LK I belum dikirim oleh Komisariat.');
            }

            return $this->formatPengajuanLk1($lk1);
        }

        if ($tipe === 'agenda') {
            $ag = Agenda::with(['pembuat', 'pemateriKader'])->find($id);
            if (! $ag) {
                return null;
            }
            if ($peran === User::ROLE_KADER && $ag->status === Agenda::STATUS_MENUNGGU_BPL) {
                abort(403, 'Agenda ini belum disetujui.');
            }

            return $this->formatAgenda($ag);
        }

        if ($tipe === 'surat_mandat') {
            $sm = SuratMandat::with('kader.komisariat')->find($id);
            if (! $sm) {
                return null;
            }
            if ($peran === User::ROLE_ADMIN_PA && $sm->adalahWewenangBpl()) {
                abort(403, 'Surat Mandat SC merupakan wewenang Admin BPL.');
            }
            if ($peran === User::ROLE_ADMIN_BPL && ! $sm->adalahWewenangBpl()) {
                abort(403, 'Surat Mandat ini merupakan wewenang Admin Pembinaan Anggota.');
            }
            if (in_array($peran, [User::ROLE_KADER, User::ROLE_INSTRUKTUR], true) && (int) $sm->kader_id !== (int) $user->kader_id) {
                abort(403, 'Anda hanya dapat menarik data surat mandat milik Anda sendiri.');
            }
            if ($peran === User::ROLE_KOMISARIAT) {
                abort(403, 'Peran Komisariat tidak mengakses data surat mandat.');
            }

            return $this->formatSuratMandat($sm, $peran);
        }

        if ($tipe === 'surat_masuk') {
            if (! in_array($peran, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_BPL], true)) {
                abort(403, 'Hanya Admin BPL dan Super Admin yang berwenang mengakses Surat Masuk.');
            }
            $sr = SuratMasuk::find($id);

            return $sr ? $this->formatSuratMasuk($sr) : null;
        }

        return null;
    }

    /**
     * Terapkan paket data nyata ke teks polos Ruang Tulis (`Label : ...` & placeholder).
     *
     * @param  array<string, mixed>  $data
     */
    public function terapkanDataKeTeks(string $bodyText, array $data, string $jenis = ''): string
    {
        $rincian = is_array($data['rincian'] ?? null) ? $data['rincian'] : [];
        if ($rincian === [] && empty($data['ringkasan'])) {
            return $bodyText;
        }

        // Peta alias label (case-insensitive) -> nilai nyata
        $aliasMap = [];
        foreach ($rincian as $label => $nilai) {
            $v = trim((string) $nilai);
            if ($v === '' || $v === '-') {
                continue;
            }
            $k = mb_strtolower(trim((string) $label));
            $aliasMap[$k] = $v;
        }

        // Tambah alias sinonim umum di template surat dinas HMI
        $sinonim = [
            'nama lengkap' => $aliasMap['nama'] ?? null,
            'nama kader' => $aliasMap['nama'] ?? null,
            'nama pemohon' => $aliasMap['nama'] ?? null,
            'nama pengurus' => $aliasMap['nama'] ?? null,
            'hari / tanggal' => $aliasMap['hari/tanggal'] ?? null,
            'tanggal' => $aliasMap['hari/tanggal'] ?? ($aliasMap['tanggal pelaksanaan'] ?? null),
            'pukul' => $aliasMap['waktu'] ?? null,
            'jam' => $aliasMap['waktu'] ?? null,
            'lokasi' => $aliasMap['tempat'] ?? null,
            'kegiatan' => $aliasMap['acara'] ?? null,
            'agenda' => $aliasMap['acara'] ?? null,
            'asal komisariat' => $aliasMap['komisariat'] ?? null,
            'unit' => $aliasMap['unit kerja'] ?? ($aliasMap['komisariat'] ?? null),
            'instansi' => $aliasMap['komisariat'] ?? ($aliasMap['unit kerja'] ?? null),
            'perguruan tinggi' => $aliasMap['kampus'] ?? null,
            'prodi' => $aliasMap['program studi'] ?? null,
            'jurusan' => $aliasMap['program studi'] ?? null,
            'fakultas / jurusan' => $aliasMap['program studi'] ?? null,
            'ttl' => $aliasMap['tempat/tgl. lahir'] ?? null,
            'telepon' => $aliasMap['no. hp'] ?? null,
            'kontak' => $aliasMap['no. hp'] ?? null,
            'jenjang' => $aliasMap['jenjang training'] ?? null,
            'jenjang pelatihan' => $aliasMap['jenjang training'] ?? null,
        ];
        foreach ($sinonim as $ak => $av) {
            if ($av !== null && ! isset($aliasMap[$ak])) {
                $aliasMap[$ak] = $av;
            }
        }

        $baris = preg_split('/\r\n|\r|\n/', $bodyText) ?: [];
        $adaDiganti = false;
        foreach ($baris as &$line) {
            if (preg_match('/^([^:|\[>#\s][^:]{0,35}?)\s*:\s*(.*)$/u', trim($line), $m)) {
                $lblAsli = trim($m[1]);
                $valAsli = trim($m[2]);
                $lblLower = mb_strtolower($lblAsli);
                if (isset($aliasMap[$lblLower]) && ($valAsli === '' || str_contains($valAsli, '...') || $valAsli === '-')) {
                    $line = $lblAsli.' : '.$aliasMap[$lblLower];
                    $adaDiganti = true;
                }
            }
        }
        unset($line);

        $hasil = implode("\n", $baris);

        // Jika teks masih mengandung placeholder kalimat pembuka dan ada ringkasan/perihal konteks
        $perihalSaran = trim((string) ($data['perihal_saran'] ?? ''));
        if ($perihalSaran !== '' && str_contains($hasil, 'Sehubungan dengan ...')) {
            $hasil = str_replace('Sehubungan dengan ...', 'Sehubungan dengan '.$perihalSaran, $hasil);
        }

        // Jika belum ada satupun baris rincian yang cocok tetapi ini surat permohonan/keterangan/tugas/undangan, sisipkan blok rincian rapi
        if (! $adaDiganti && $rincian !== [] && in_array($jenis, [
            WorkspaceDokumen::JENIS_PERMOHONAN,
            WorkspaceDokumen::JENIS_KETERANGAN,
            WorkspaceDokumen::JENIS_TUGAS,
            WorkspaceDokumen::JENIS_UNDANGAN,
            WorkspaceDokumen::JENIS_PEMBERITAHUAN,
            WorkspaceDokumen::JENIS_SURAT_MANDAT,
        ], true)) {
            $blok = [];
            foreach ($rincian as $k => $v) {
                if (trim((string) $v) !== '' && trim((string) $v) !== '-') {
                    $blok[] = "{$k} : {$v}";
                }
            }
            if ($blok !== []) {
                $blokStr = implode("\n", $blok);
                if (preg_match('/:\s*$/m', $hasil)) {
                    $hasil = preg_replace('/(:[ \t]*\n)/', "$1\n{$blokStr}\n", $hasil, 1) ?: ($hasil."\n\n".$blokStr);
                } else {
                    $hasil = rtrim($hasil)."\n\n".$blokStr;
                }
            }
        }

        return $hasil;
    }

    /**
     * Daftar kandidat pejabat penanda tangan dari database nyata (`pengurus` & `komisariat`/`kader`).
     *
     * @return array<int, array{nama: string, jabatan: string, sumber: string}>
     */
    public function kandidatPenandaTangan(string $unit, User $user, string $peran): array
    {
        $unit = WorkspaceDokumen::normalisasiUnit($unit);
        $list = [];

        if ($unit === WorkspaceDokumen::UNIT_BPL || $unit === WorkspaceDokumen::UNIT_PA) {
            foreach (Pengurus::with('kader')->where('bidang', $unit)->orderBy('urutan')->get() as $p) {
                $list[] = [
                    'nama' => $p->namaTampil(),
                    'jabatan' => $p->jabatan,
                    'sumber' => 'Profil & Struktur '.strtoupper($unit),
                ];
            }
        } else {
            $qKom = Komisariat::with(['akun', 'kader' => fn ($q) => $q->orderBy('nama')->limit(10)])->where('aktif', true);
            if ($peran === User::ROLE_KOMISARIAT && $user->komisariat_id) {
                $qKom->where('id', $user->komisariat_id);
            }
            foreach ($qKom->orderBy('nomor')->limit(20)->get() as $kom) {
                if ($kom->akun) {
                    $list[] = [
                        'nama' => $kom->akun->nama,
                        'jabatan' => 'Ketua Umum '.$kom->nama,
                        'sumber' => $kom->nama,
                    ];
                }
            }
        }

        return $list;
    }

    // -------------------------------------------------------------------------
    // Formatter Per Entitas
    // -------------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function formatKader(Kader $k, string $peran): array
    {
        $jenjangList = $k->jenjangUnik();
        $jenjang = $jenjangList !== [] ? implode(', ', $jenjangList) : 'LK I';
        $prodi = trim(implode(' / ', array_filter([$k->fakultas, $k->jurusan])));
        $ttl = $this->formatTtl($k->tempat_lahir, $k->tanggal_lahir);

        $rincian = [
            'Nama' => $k->nama,
        ];
        if ($k->nim && $peran !== User::ROLE_KOMISARIAT) {
            $rincian['NIM'] = (string) $k->nim;
        }
        $rincian['Komisariat'] = $k->komisariat?->nama ?? '-';
        if ($k->kampus) {
            $rincian['Kampus'] = (string) $k->kampus;
        }
        if ($prodi !== '') {
            $rincian['Program Studi'] = $prodi;
        }
        if ($ttl !== '') {
            $rincian['Tempat/Tgl. Lahir'] = $ttl;
        }
        if ($k->alamat) {
            $rincian['Alamat'] = (string) $k->alamat;
        }
        if ($k->hp) {
            $rincian['No. HP'] = (string) $k->hp;
        }
        $rincian['Jenjang Training'] = $jenjang;

        return [
            'tipe' => 'kader',
            'id' => $k->id,
            'label' => $k->nama.' — '.($k->komisariat?->namaSingkat() ?? $k->kampus ?? 'Kader')." ({$jenjang})",
            'nama' => $k->nama,
            'komisariat' => $k->komisariat?->nama ?? '',
            'rincian' => $rincian,
            'perihal_saran' => 'Keterangan Kader a.n. '.$k->nama,
            'kepada_saran' => '',
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPengurus(Pengurus $p): array
    {
        $unitNama = $p->bidang === 'bpl'
            ? 'Badan Pengelola Latihan (BPL) HMI Cabang (P) Kabupaten Bekasi'
            : 'Bidang Pembinaan Anggota HMI Cabang (P) Kabupaten Bekasi';

        return [
            'tipe' => 'pengurus',
            'id' => $p->id,
            'label' => $p->namaTampil().' — '.$p->jabatan.' ('.strtoupper($p->bidang).')',
            'nama' => $p->namaTampil(),
            'rincian' => [
                'Nama' => $p->namaTampil(),
                'Jabatan' => $p->jabatan,
                'Unit Kerja' => $unitNama,
            ],
            'perihal_saran' => 'Penugasan '.$p->namaTampil(),
            'kepada_saran' => $p->jabatan."\n".$unitNama."\ndi\nTempat",
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPengajuanLk1(PengajuanLk1 $lk1): array
    {
        $kom = $lk1->komisariat?->nama ?? 'Komisariat';
        $tglMulai = $lk1->tanggal_mulai ? Carbon::parse($lk1->tanggal_mulai) : null;
        $tglSelesai = $lk1->tanggal_selesai ? Carbon::parse($lk1->tanggal_selesai) : null;
        $rentang = $tglMulai
            ? ($tglSelesai && ! $tglMulai->isSameDay($tglSelesai)
                ? $tglMulai->translatedFormat('l, d F Y').' s.d. '.$tglSelesai->translatedFormat('l, d F Y')
                : $tglMulai->translatedFormat('l, d F Y'))
            : 'Sesuai jadwal';

        return [
            'tipe' => 'pengajuan_lk1',
            'id' => $lk1->id,
            'label' => 'LK I '.$kom.' ('.$lk1->labelStatus().')',
            'rincian' => [
                'Pelaksana' => 'HMI '.$kom,
                'Acara' => 'Latihan Kader I (Basic Training) HMI '.$kom,
                'Hari/Tanggal' => $rentang,
                'Tempat' => (string) ($lk1->tempat ?: 'Kabupaten Bekasi'),
                'Status Tahap' => $lk1->labelStatus(),
            ],
            'perihal_saran' => 'Permohonan Pengelolaan / MoT & Screener Latihan Kader I (LK I) HMI '.$kom,
            'kepada_saran' => "Ketua Umum Badan Pengelola Latihan (BPL)\nHMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => (string) ($lk1->tempat ?: 'Kabupaten Bekasi'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAgenda(Agenda $ag): array
    {
        $tgl = $ag->tanggal ? Carbon::parse($ag->tanggal) : now();
        $waktu = trim(($ag->jam_mulai ?: '09.00').' WIB s.d. '.($ag->jam_selesai ? $ag->jam_selesai.' WIB' : 'selesai'));
        $pemateriLainNama = is_array($ag->pemateri_lain) ? trim((string) ($ag->pemateri_lain['nama'] ?? '')) : '';
        $pemateri = $ag->pemateriKader?->nama
            ? $ag->pemateriKader->nama.' (Instruktur)'
            : ($pemateriLainNama !== '' ? $pemateriLainNama : '-');

        $rincian = [
            'Hari/Tanggal' => $tgl->translatedFormat('l, d F Y'),
            'Waktu' => $waktu,
            'Tempat' => (string) ($ag->tempat ?: 'Sekretariat HMI Cabang (P) Kabupaten Bekasi'),
            'Acara' => $ag->judul,
        ];
        if ($pemateri !== '-') {
            $rincian['Pemateri'] = $pemateri;
        }

        return [
            'tipe' => 'agenda',
            'id' => $ag->id,
            'label' => $ag->judul.' ('.$tgl->translatedFormat('d M Y').')',
            'rincian' => $rincian,
            'perihal_saran' => 'Undangan '.$ag->judul,
            'kepada_saran' => "Seluruh Pengurus & Kader HMI Cabang (P) Kabupaten Bekasi\ndi\nTempat",
            'tanggal_iso' => $tgl->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSuratMandat(SuratMandat $sm, string $peran): array
    {
        $k = $sm->kader;
        $tglMulai = $sm->tanggal_mulai ? Carbon::parse($sm->tanggal_mulai)->translatedFormat('d F Y') : '-';
        $tglSelesai = $sm->tanggal_selesai ? Carbon::parse($sm->tanggal_selesai)->translatedFormat('d F Y') : '-';

        $rincian = [
            'Nama' => $k?->nama ?? '-',
        ];
        if ($k?->nim && $peran !== User::ROLE_KOMISARIAT) {
            $rincian['NIM'] = (string) $k->nim;
        }
        $rincian['Komisariat'] = $k?->komisariat?->nama ?? '-';
        $rincian['Jenjang Training'] = $sm->labelJenjang();
        $rincian['Penyelenggara'] = (string) ($sm->penyelenggara ?: '-');
        $rincian['Hari/Tanggal'] = "{$tglMulai} s.d. {$tglSelesai}";

        return [
            'tipe' => 'surat_mandat',
            'id' => $sm->id,
            'label' => 'Mandat '.$sm->labelJenjang().' — '.($k?->nama ?? '-').' ('.$sm->penyelenggara.')',
            'rincian' => $rincian,
            'perihal_saran' => 'Surat Mandat '.$sm->labelJenjang().' a.n. '.($k?->nama ?? '-'),
            'kepada_saran' => "Panitia Pelaksana {$sm->labelJenjang()}\n{$sm->penyelenggara}\ndi\nTempat",
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSuratMasuk(SuratMasuk $sr): array
    {
        return [
            'tipe' => 'surat_masuk',
            'id' => $sr->id,
            'label' => $sr->dari.' — '.$sr->perihal,
            'rincian' => [
                'Pemohon / Pengirim' => $sr->dari,
                'Kontak' => (string) ($sr->kontak ?: '-'),
                'Perihal Masuk' => $sr->perihal,
                'Tanggal Diterima' => $sr->created_at?->translatedFormat('l, d F Y') ?? '-',
            ],
            'perihal_saran' => 'Tindak Lanjut: '.$sr->perihal,
            'kepada_saran' => $sr->dari."\ndi\nTempat",
            'tanggal_iso' => now()->format('Y-m-d'),
            'tempat' => 'Kabupaten Bekasi',
        ];
    }

    private function formatTtl(?string $tempat, mixed $tanggal): string
    {
        $bagian = [];
        if ($tempat && trim($tempat) !== '') {
            $bagian[] = trim($tempat);
        }
        if ($tanggal) {
            try {
                $bagian[] = Carbon::parse($tanggal)->translatedFormat('d F Y');
            } catch (\Throwable) {
                // abaikan
            }
        }

        return implode(', ', $bagian);
    }
}
