<?php

/**
 * Katalog referensi Struktural & 13 Instruktur BPL HMI Cabang (P) Kabupaten Bekasi
 * (bersumber dari folder STRUKTURAL BPL & dokumen rekapitulasi Jenjang Training + Sindikat).
 *
 * Dipakai oleh DirektoriPublikService untuk memperkaya data database secara dinamis:
 * apabila kader/pengurus sudah diinput di database, data database (foto, sertifikat,
 * spesialisasi, jabatan) tetap menjadi prioritas utama tanpa duplikasi.
 */
return [
    'instruktur_bpl' => [
        [
            'nama' => 'Faris Muammar',
            'jabatan' => 'Ketua Umum BPL',
            'level' => 1,
            'urutan' => 1,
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
            'level' => 2,
            'urutan' => 2,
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
            'nama' => 'Arman Wijaya',
            'jabatan' => 'Ketua Bidang Pembinaan Instruktur dan Kurikulum',
            'level' => 3,
            'urutan' => 3,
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
            'level' => 4,
            'urutan' => 4,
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
            'level' => 3,
            'urutan' => 5,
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
            'level' => 4,
            'urutan' => 6,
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
            'level' => 3,
            'urutan' => 7,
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
            'level' => 4,
            'urutan' => 8,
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
            'level' => 5,
            'urutan' => 9,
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
            'level' => 5,
            'urutan' => 10,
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
            'level' => 5,
            'urutan' => 11,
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
            'level' => 5,
            'urutan' => 12,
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
            'level' => 5,
            'urutan' => 13,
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
