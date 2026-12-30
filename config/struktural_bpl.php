<?php

/**
 * Katalog bawaan 14 Instruktur & Pengurus Struktural BPL HMI Cabang (P) Kabupaten Bekasi
 * untuk pengisian awal tabel database `direktori_instruktur`.
 * Setelah tabel terisi, seluruh perubahan dikelola langsung dari dashboard Admin BPL
 * (menu Profil & Struktur -> tab Direktori & Bagan BPL).
 */
return [
    'instruktur_bpl' => [
        [
            'nama' => 'Faris Muammar',
            'jabatan' => 'Ketua Umum BPL',
            'kelompok_bagan' => 'ketua_umum',
            'level' => 1,
            'urutan' => 1,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/faris-muammar.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Lebak', 'tahun' => null],
                ['jenjang' => 'LK III', 'pelaksana' => 'Badko Jawa Timur', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Pedoman Perkaderan',
                'Ideopolitorstratak',
            ],
        ],
        [
            'nama' => 'Nabila Syahara Afianti',
            'jabatan' => 'Sekretaris Umum BPL',
            'kelompok_bagan' => 'sekretaris_umum',
            'level' => 2,
            'urutan' => 2,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/nabila-syahara-afianti.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Karawang', 'tahun' => null],
                ['jenjang' => 'LKK', 'pelaksana' => 'Cabang Purwokerto', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Depok', 'tahun' => null],
            ],
            'sindikat' => [
                'Konstitusi HMI',
                'Wawasan Nusantara',
            ],
        ],
        [
            'nama' => 'Sirojudin Rumadedey',
            'jabatan' => 'Bendahara Umum BPL',
            'kelompok_bagan' => 'bendahara_umum',
            'level' => 2,
            'urutan' => 3,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/sirojudin-rumadedey.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Cirebon', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Nilai-nilai Dasar Perjuangan (NDP)',
            ],
        ],
        [
            'nama' => 'Arman Wijaya',
            'jabatan' => 'Ketua Bidang Pembinaan Instruktur dan Kurikulum',
            'kelompok_bagan' => 'bidang_pik',
            'level' => 3,
            'urutan' => 4,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/arman-wijaya.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Karawang', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Ciputat', 'tahun' => null],
            ],
            'sindikat' => [
                'Nilai-nilai Dasar Perjuangan (NDP)',
                'Pedoman Perkaderan',
                'Teori Perubahan Sosial (TPS)',
            ],
        ],
        [
            'nama' => 'Yogi Ananda',
            'jabatan' => 'Wakil Sekretaris Bidang Pembinaan Instruktur dan Kurikulum',
            'kelompok_bagan' => 'bidang_pik',
            'level' => 4,
            'urutan' => 5,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/yogi-ananda.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Serang', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Semarang', 'tahun' => null],
            ],
            'sindikat' => [
                'Mission HMI',
                'Teori Perubahan Sosial (TPS)',
            ],
        ],
        [
            'nama' => 'Fitria Wahyuningsih',
            'jabatan' => 'Ketua Bidang Hubungan Antar Lembaga',
            'kelompok_bagan' => 'bidang_hal',
            'level' => 3,
            'urutan' => 6,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/fitria-wahyuningsih.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Salatiga', 'tahun' => null],
                ['jenjang' => 'LKK', 'pelaksana' => 'Cabang Cianjur', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Kabupaten Bandung', 'tahun' => null],
            ],
            'sindikat' => [
                'Konstitusi HMI',
                'Mission HMI',
            ],
        ],
        [
            'nama' => 'Husni Kurniawan',
            'jabatan' => 'Wakil Sekretaris Bidang Hubungan Antar Lembaga',
            'kelompok_bagan' => 'bidang_hal',
            'level' => 4,
            'urutan' => 7,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/husni-kurniawan.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Tasikmalaya', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Kabupaten Bandung', 'tahun' => null],
            ],
            'sindikat' => [
                'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
            ],
        ],
        [
            'nama' => 'Kanaya Oktaviani',
            'jabatan' => 'Ketua Bidang Informasi dan Digitalisasi',
            'kelompok_bagan' => 'bidang_id',
            'level' => 3,
            'urutan' => 8,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/kanaya-oktaviani.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Karawang', 'tahun' => null],
                ['jenjang' => 'LKK', 'pelaksana' => 'Cabang Semarang', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Jakarta Selatan', 'tahun' => null],
            ],
            'sindikat' => [
                'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
                'Mission HMI',
            ],
        ],
        [
            'nama' => 'Mutiara Pertiwi',
            'jabatan' => 'Wakil Sekretaris Bidang Informasi dan Digitalisasi',
            'kelompok_bagan' => 'bidang_id',
            'level' => 4,
            'urutan' => 9,
            'tampil_bagan' => true,
            'foto' => 'images/struktural-bpl/mutiara-pertiwi.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Garut', 'tahun' => null],
                ['jenjang' => 'LKK', 'pelaksana' => 'Cabang Kabupaten Bandung', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Ciputat', 'tahun' => null],
            ],
            'sindikat' => [
                'Nilai-nilai Dasar Perjuangan (NDP)',
                'Wawasan Nusantara',
            ],
        ],
        [
            'nama' => 'Faisal Rizki',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'level' => 5,
            'urutan' => 10,
            'tampil_bagan' => false,
            'foto' => 'images/struktural-bpl/faisal-rizki.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Karawang', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang (P) Kabupaten Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
            ],
        ],
        [
            'nama' => 'Yazid Ilham Zaky',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'level' => 5,
            'urutan' => 11,
            'tampil_bagan' => false,
            'foto' => 'images/struktural-bpl/yazid-ilham-zaky.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Bekasi', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang (P) Kabupaten Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Sejarah Peradaban Islam dan Sejarah Perjuangan HMI (SPI/SPH)',
                'Studi Gerakan Islam',
                'Nilai-nilai Dasar Perjuangan (NDP)',
            ],
        ],
        [
            'nama' => 'Hafiz Firdaus',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'level' => 5,
            'urutan' => 12,
            'tampil_bagan' => false,
            'foto' => 'images/struktural-bpl/hafiz-firdaus.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Jakarta Selatan', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang (P) Kabupaten Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Konstitusi HMI',
            ],
        ],
        [
            'nama' => 'Ade Nurdin',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'level' => 5,
            'urutan' => 13,
            'tampil_bagan' => false,
            'foto' => 'images/struktural-bpl/ade-nurdin.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Tasikmalaya', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang (P) Kabupaten Bekasi', 'tahun' => null],
            ],
            'sindikat' => [
                'Kepemimpinan, Manajemen, dan Organisasi (KMO)',
            ],
        ],
        [
            'nama' => 'Syafiq Fawwas Dzaki',
            'jabatan' => 'Anggota Instruktur',
            'kelompok_bagan' => 'anggota',
            'level' => 5,
            'urutan' => 14,
            'tampil_bagan' => false,
            'foto' => 'images/struktural-bpl/syafiq-fawwas-dzaki.jpg',
            'jenjang' => [
                ['jenjang' => 'LK II', 'pelaksana' => 'Cabang Kabupaten Bandung', 'tahun' => null],
                ['jenjang' => 'SC', 'pelaksana' => 'Cabang Jakarta Selatan', 'tahun' => null],
            ],
            'sindikat' => [
                'Mission HMI',
            ],
        ],
    ],
];
