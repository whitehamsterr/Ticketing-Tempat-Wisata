<?php
/**
 * Konfigurasi aplikasi.
 * Salin nilai yang perlu diubah ke config/config.local.php (opsional) supaya
 * pengaturan lokal tidak ikut ter-commit ke GitHub.
 */
$config = [
    'app_name'   => 'Tiket Wisata Puncak',
    'timezone'   => 'Asia/Jakarta',
    // Kosongkan agar base URL dideteksi otomatis. Isi jika perlu, contoh: 'http://ticketing.test'
    'base_url'   => '',

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'ticketing_wisata',
        'user'     => 'root',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ],

    // Aturan bisnis (keputusan atas pertanyaan terbuka PRD bagian 16)
    'batas_bayar_menit'   => 30,   // pesanan online kedaluwarsa setelah 30 menit
    'maks_tiket_pesanan'  => 10,   // jumlah tiket maksimal per pesanan
    'hari_pesan_ke_depan' => 30,   // tanggal yang ditampilkan saat memesan

    // Notifikasi konfirmasi (FR-19). 'log' = disimulasikan ke storage/logs/notifikasi.log,
    // 'mail' = dikirim lewat fungsi mail() PHP (misal ke Mailpit di Laragon).
    'notifikasi' => 'log',
    'mail_from'  => 'noreply@wisatapuncak.test',
];

if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}

return $config;
