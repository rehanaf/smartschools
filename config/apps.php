<?php

return [
    'school' => [
        'name' => env('SCHOOL_NAME', 'SMAN 7 Cirebon'),
        'tagline' => env('SCHOOL_TAGLINE', 'Layanan Digital Sekolah'),
        'npsn' => env('SCHOOL_NPSN', '20222149'),
        'address' => env('SCHOOL_ADDRESS', 'Jl. Perjuangan, Karyamulya, Sunyaragi, Kota Cirebon'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Aplikasi yang ditautkan dari halaman beranda
    |--------------------------------------------------------------------------
    |
    | Tambahkan/ubah entri di sini untuk mengatur kartu tautan di halaman "/".
    | - url      : alamat lengkap (boleh path internal seperti /portal/masuk)
    | - external : true jika membuka domain/situs lain (tab baru, ikon panah)
    | - tone     : green | blue | amber | slate (warna aksen kartu)
    | - featured : tampilkan lebih menonjol
    |
    */
    'links' => [
        [
            'label' => 'Portal Siswa',
            'description' => 'Lihat absensi harian, rekap kehadiran, dan riwayat izin.',
            'url' => '/portal/masuk',
            'icon' => 'student',
            'tag' => 'NISN + password',
            'tone' => 'green',
            'external' => false,
            'featured' => true,
        ],
        [
            'label' => 'Portal Wali Murid',
            'description' => 'Pantau kehadiran anak melalui akun wali murid.',
            'url' => '/portal/masuk?role=wali',
            'icon' => 'family',
            'tag' => 'Email + password',
            'tone' => 'green',
            'external' => false,
            'featured' => true,
        ],
        [
            'label' => 'CBT / Ujian Online',
            'description' => 'Masuk ke Moodle untuk ujian berbasis komputer.',
            'url' => 'https://cbt-sman7.semestalink.id',
            'icon' => 'exam',
            'tag' => 'Moodle',
            'tone' => 'blue',
            'external' => true,
            'featured' => false,
        ],
        [
            'label' => 'Panel Admin',
            'description' => 'Kelola data sekolah, sinkronisasi, dan audit. Khusus operator.',
            'url' => '/admin',
            'icon' => 'shield',
            'tag' => 'Operator',
            'tone' => 'amber',
            'external' => false,
            'featured' => false,
        ],
        [
            'label' => 'Digisensi',
            'description' => 'Aplikasi absensi dan administrasi sekolah (sumber data).',
            'url' => env('DIGISENSI_PUBLIC_URL', 'https://digisensi-sman7.semestalink.id'),
            'icon' => 'database',
            'tag' => 'Sumber data',
            'tone' => 'slate',
            'external' => true,
            'featured' => false,
        ],
    ],
];
