<?php

return [
    'nama_sistem' => 'Dashboard PA × BPL',
    'organisasi' => 'Bidang Pembinaan Anggota × BPL HMI Cabang (P) Kabupaten Bekasi',

    // Disk penyimpanan file privat (mudah dialihkan ke s3/r2 via .env tanpa ubah kode)
    'docs_disk' => env('FILESYSTEM_DOCS_DISK', 'private_docs'),

    // Batas ukuran unggahan (KB)
    'pdf_max_kb' => (int) env('PABPL_PDF_MAX_KB', 5120),    // 5 MB
    'foto_max_kb' => (int) env('PABPL_FOTO_MAX_KB', 5120),  // 5 MB
    'xlsx_max_kb' => (int) env('PABPL_XLSX_MAX_KB', 5120),  // 5 MB

    // Proteksi brute-force login (dual-layer: per IP+identifier & lockout lintas IP)
    'login_max_attempts' => (int) env('PABPL_LOGIN_MAX_ATTEMPTS', 5),
    'login_lockout_minutes' => (int) env('PABPL_LOGIN_LOCKOUT_MINUTES', 15),

    // Label peran resmi sesuai Flowchart
    'label_peran' => [
        'super_admin' => 'Super Admin',
        'admin_pa' => 'Admin Pembinaan Anggota',
        'admin_bpl' => 'Admin BPL',
        'komisariat' => 'Komisariat',
        'kader' => 'Kader',
        'instruktur' => 'Instruktur',
    ],

    // Urutan baku jenjang training HMI
    'urutan_jenjang' => ['LK I', 'LK II', 'LK III', 'LKK', 'SC', 'LPP'],

    // Notifikasi WhatsApp otomatis (aktif langsung tanpa menu konfigurasi dashboard)
    'whatsapp' => [
        'enabled' => filter_var(env('WHATSAPP_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'provider' => env('WHATSAPP_PROVIDER', ''),
        'endpoint' => env('WHATSAPP_ENDPOINT', 'http://127.0.0.1:3001/send'),
        'token' => env('WHATSAPP_TOKEN', ''),
        'footer' => env('WHATSAPP_FOOTER', 'Dashboard PA × BPL HMI Cabang (P) Kabupaten Bekasi'),
    ],
];
