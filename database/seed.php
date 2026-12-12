<?php
/**
 * Pembuat data awal (seed).
 *
 * Pemakaian (dari folder proyek):
 *   php database/seed.php            -> membuat file database/ticketing_wisata.sql (skema + data contoh)
 *   php database/seed.php --import   -> membuat file di atas lalu langsung mengimpornya ke MySQL
 *
 * File SQL hasilnya juga bisa diimpor manual lewat phpMyAdmin / HeidiSQL.
 * Kuota dibuat mulai 60 hari ke belakang sampai 45 hari ke depan dari hari ini,
 * plus transaksi contoh agar dashboard, laporan, dan grafik EIS langsung berisi data.
 */

if (PHP_SAPI !== 'cli') {
    exit("Jalankan lewat command line.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/core/helpers.php';
date_default_timezone_set(config('timezone'));
mt_srand(20261212);

function q($v): string
{
    if ($v === null) return 'NULL';
    if (is_int($v) || is_float($v)) return (string) $v;
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'";
}

function insert(string $table, array $rows): string
{
    if (!$rows) return '';
    $cols = array_keys($rows[0]);
    $out = '';
    foreach (array_chunk($rows, 200) as $chunk) {
        $vals = array_map(fn($r) => '(' . implode(', ', array_map('q', array_values($r))) . ')', $chunk);
        $out .= "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES\n" . implode(",\n", $vals) . ";\n\n";
    }
    return $out;
}

function rand_code(int $len, string $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'): string
{
    $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $chars[mt_rand(0, strlen($chars) - 1)];
    return $s;
}

/* ---------------- Wisata ---------------- */
$wisata = [
    [
        'id_wisata' => 1, 'slug' => 'stroberi', 'nama_wisata' => 'Kebun Stroberi',
        'deskripsi' => "Petik stroberi segar langsung dari kebunnya di udara sejuk Puncak. Pengunjung mendapat keranjang untuk memetik sendiri, lalu buah yang dipetik bisa ditimbang dan dibeli di kasir kebun.\n\nCocok untuk keluarga dan anak-anak. Tersedia gazebo, musala, dan area foto di tengah kebun.",
        'lokasi' => 'Jl. Raya Puncak Km 77, Cisarua, Bogor',
        'jam_buka' => '08:00:00', 'jam_tutup' => '17:00:00', 'harga_tiket' => 25000, 'foto' => 'stroberi.jpg', 'status' => 'aktif',
    ],
    [
        'id_wisata' => 2, 'slug' => 'kolam', 'nama_wisata' => 'Kolam Renang',
        'deskripsi' => "Kolam renang air pegunungan dengan pemandangan kebun teh. Tersedia kolam dewasa, kolam anak dengan perosotan, bilas air hangat, dan loker.\n\nPengunjung wajib memakai pakaian renang. Anak di bawah 10 tahun harus didampingi orang dewasa.",
        'lokasi' => 'Jl. Raya Puncak Km 78, Cisarua, Bogor',
        'jam_buka' => '07:00:00', 'jam_tutup' => '17:00:00', 'harga_tiket' => 35000, 'foto' => 'kolam.jpg', 'status' => 'aktif',
    ],
    [
        'id_wisata' => 3, 'slug' => 'kelinci', 'nama_wisata' => 'Taman Kelinci',
        'deskripsi' => "Bermain dan memberi makan ratusan kelinci yang jinak di taman berumput yang luas. Pengunjung bisa membeli wortel dan sayuran untuk pakan di dalam area taman.\n\nTersedia petugas pendamping, area bermain anak, dan tempat cuci tangan.",
        'lokasi' => 'Jl. Raya Puncak Km 79, Cisarua, Bogor',
        'jam_buka' => '08:00:00', 'jam_tutup' => '16:00:00', 'harga_tiket' => 20000, 'foto' => 'kelinci.jpg', 'status' => 'aktif',
    ],
];
$kuotaDasar = [1 => 200, 2 => 300, 3 => 150];

/* ---------------- Pengguna ---------------- */
$hash = fn($p) => password_hash($p, PASSWORD_DEFAULT);
$pengguna = [
    ['id_pengguna' => 1, 'nama' => 'Admin Wisata Puncak', 'username' => 'admin', 'email' => 'admin@wisatapuncak.test', 'no_hp' => '081200000001', 'password' => $hash('admin12345'), 'role' => 'admin', 'id_wisata_tugas' => null],
    ['id_pengguna' => 2, 'nama' => 'Supervisor Wisata', 'username' => 'supervisor', 'email' => 'supervisor@wisatapuncak.test', 'no_hp' => '081200000002', 'password' => $hash('super12345'), 'role' => 'supervisor', 'id_wisata_tugas' => null],
    ['id_pengguna' => 3, 'nama' => 'Petugas Kebun Stroberi', 'username' => 'petugas_stroberi', 'email' => 'petugas.stroberi@wisatapuncak.test', 'no_hp' => '081200000003', 'password' => $hash('petugas12345'), 'role' => 'petugas', 'id_wisata_tugas' => 1],
    ['id_pengguna' => 4, 'nama' => 'Petugas Kolam Renang', 'username' => 'petugas_kolam', 'email' => 'petugas.kolam@wisatapuncak.test', 'no_hp' => '081200000004', 'password' => $hash('petugas12345'), 'role' => 'petugas', 'id_wisata_tugas' => 2],
    ['id_pengguna' => 5, 'nama' => 'Petugas Taman Kelinci', 'username' => 'petugas_kelinci', 'email' => 'petugas.kelinci@wisatapuncak.test', 'no_hp' => '081200000005', 'password' => $hash('petugas12345'), 'role' => 'petugas', 'id_wisata_tugas' => 3],
    ['id_pengguna' => 6, 'nama' => 'Budi Santoso', 'username' => 'budi', 'email' => 'budi@example.com', 'no_hp' => '081234567890', 'password' => $hash('budi12345'), 'role' => 'pengunjung', 'id_wisata_tugas' => null],
];
$namaContoh = ['Siti Aminah', 'Rudi Hartono', 'Dewi Lestari', 'Agus Pratama', 'Rina Wulandari', 'Fajar Nugraha', 'Maya Sari', 'Hendra Wijaya', 'Lina Marlina', 'Yusuf Maulana', 'Putri Ayu', 'Doni Saputra'];
$idPengunjung = [6];
foreach ($namaContoh as $i => $n) {
    $id = 7 + $i;
    $u = strtolower(explode(' ', $n)[0]) . $id;
    $pengguna[] = ['id_pengguna' => $id, 'nama' => $n, 'username' => $u, 'email' => $u . '@example.com', 'no_hp' => '0813' . str_pad((string) mt_rand(10000000, 99999999), 8, '0'), 'password' => $hash('pengunjung123'), 'role' => 'pengunjung', 'id_wisata_tugas' => null];
    $idPengunjung[] = $id;
}
$pembeliLoket = ['Bapak Ujang', 'Ibu Euis', 'Keluarga Asep', 'Rombongan SDN 2 Cisarua', 'Pak Dadang', 'Ibu Neneng', 'Mas Joko', 'Teh Rina', 'Kang Ade', 'Ibu Tuti'];

/* ---------------- Kuota & transaksi ---------------- */
$kuota = [];
$pesanan = [];
$pembayaran = [];
$tiket = [];
$validasi = [];
$idPesanan = 0; $idTiket = 0; $idValidasi = 0;
$usedCodes = [];
$petugasWisata = [1 => 3, 2 => 4, 3 => 5];

$today = new DateTimeImmutable('today');
for ($d = -60; $d <= 45; $d++) {
    $date = $today->modify(($d >= 0 ? '+' : '') . $d . ' day');
    $tgl = $date->format('Y-m-d');
    $isWeekend = in_array((int) $date->format('w'), [0, 6], true);

    foreach ($wisata as $w) {
        $wid = $w['id_wisata'];
        $total = (int) round($kuotaDasar[$wid] * ($isWeekend ? 1.5 : 1));
        $terpakai = 0;

        // Transaksi contoh: masa lalu, hari ini, dan beberapa hari ke depan
        if ($d <= 7) {
            $nOrder = $d < 0 ? mt_rand($isWeekend ? 8 : 3, $isWeekend ? 18 : 9) : ($d === 0 ? mt_rand(4, 7) : mt_rand(0, 4));
            for ($k = 0; $k < $nOrder; $k++) {
                $idPesanan++;
                $online = mt_rand(1, 100) <= 62;
                $jumlah = mt_rand(1, 100) <= 15 ? mt_rand(6, 10) : mt_rand(1, 5);
                if ($terpakai + $jumlah > $total) break;

                // waktu pesan: online 0-5 hari sebelum kunjungan, loket di hari kunjungan
                $hariSebelum = $online ? mt_rand(0, 5) : 0;
                $jamPesan = $online ? mt_rand(6, 22) : mt_rand(8, 15);
                $created = $date->modify("-{$hariSebelum} day")->setTime($jamPesan, mt_rand(0, 59), mt_rand(0, 59));
                if ($created > new DateTimeImmutable('now')) {
                    $created = (new DateTimeImmutable('now'))->modify('-' . mt_rand(5, 300) . ' minutes');
                }

                $r = mt_rand(1, 100);
                $status = $r <= 88 ? 'lunas' : ($r <= 94 ? 'batal' : 'kedaluwarsa');
                if (!$online && $status === 'kedaluwarsa') $status = 'batal';
                if ($d === 0 && $k === 0 && $wid) { $status = 'lunas'; $online = true; }

                do { $kode = 'TWP-' . $created->format('ymd') . '-' . rand_code(4); } while (isset($usedCodes[$kode]));
                $usedCodes[$kode] = true;

                $idUser = $online ? ($d === 0 && $k === 0 ? 6 : $idPengunjung[array_rand($idPengunjung)]) : null;
                $namaPembeli = $online ? $pengguna[$idUser - 1]['nama'] : $pembeliLoket[array_rand($pembeliLoket)];

                $harga = (float) $w['harga_tiket'];
                $waktuBayar = $created->modify('+' . mt_rand(1, 20) . ' minutes');

                $tiketPesanan = [];
                $statusPesanan = $status;
                if ($status === 'lunas') {
                    $terpakai += $jumlah;
                    $semuaMasuk = true;
                    for ($t = 0; $t < $jumlah; $t++) {
                        $idTiket++;
                        do { $kq = 'TKT-' . strtoupper(bin2hex(random_bytes(10))); } while (isset($usedCodes[$kq]));
                        $usedCodes[$kq] = true;
                        $masuk = null; $st = 'belum_terpakai'; $pt = null;
                        if ($d < 0 && mt_rand(1, 100) <= 97) {
                            $masuk = $date->setTime(mt_rand(8, 15), mt_rand(0, 59), mt_rand(0, 59))->format('Y-m-d H:i:s');
                            $st = 'terpakai'; $pt = $petugasWisata[$wid];
                        } elseif ($d === 0 && $k > 1 && mt_rand(1, 100) <= 50 && (int) date('G') >= 9) {
                            $masuk = $date->setTime(8, mt_rand(0, 59), mt_rand(0, 59))->format('Y-m-d H:i:s');
                            $st = 'terpakai'; $pt = $petugasWisata[$wid];
                        }
                        if ($st !== 'terpakai') $semuaMasuk = false;
                        $tiket[] = [
                            'id_tiket' => $idTiket, 'id_pesanan' => $idPesanan, 'kode_qr' => $kq, 'status_tiket' => $st,
                            'waktu_terbit' => $waktuBayar->format('Y-m-d H:i:s'), 'waktu_masuk' => $masuk, 'id_petugas' => $pt,
                        ];
                        if ($st === 'terpakai') {
                            $idValidasi++;
                            $validasi[] = ['id_validasi' => $idValidasi, 'id_tiket' => $idTiket, 'id_petugas' => $pt, 'kode_dipindai' => $kq, 'hasil' => 'valid', 'keterangan' => 'Tiket valid, silakan masuk', 'waktu_scan' => $masuk];
                        }
                    }
                    if ($semuaMasuk) $statusPesanan = 'terpakai';
                }

                $pesanan[] = [
                    'id_pesanan' => $idPesanan, 'kode_pesanan' => $kode, 'id_pengguna' => $idUser, 'nama_pembeli' => $namaPembeli,
                    'id_admin' => $online ? null : 1, 'kanal' => $online ? 'online' : 'loket', 'id_wisata' => $wid,
                    'tanggal_kunjungan' => $tgl, 'jumlah_tiket' => $jumlah, 'harga_satuan' => $harga, 'total_harga' => $harga * $jumlah,
                    'status_pesanan' => $statusPesanan,
                    'batas_bayar' => $online ? $created->modify('+30 minutes')->format('Y-m-d H:i:s') : null,
                    'created_at' => $created->format('Y-m-d H:i:s'), 'updated_at' => $waktuBayar->format('Y-m-d H:i:s'),
                ];

                if ($status === 'lunas' || ($status === 'batal' && mt_rand(0, 1))) {
                    $metode = $online ? ['qris', 'transfer', 'e-wallet'][mt_rand(0, 2)] : ['tunai', 'qris'][mt_rand(0, 1)];
                    $pembayaran[] = [
                        'id_pesanan' => $idPesanan, 'metode' => $metode, 'status_bayar' => $status === 'lunas' ? 'berhasil' : 'gagal',
                        'jumlah' => $harga * $jumlah, 'kode_referensi' => 'SIM-' . strtoupper(bin2hex(random_bytes(6))),
                        'waktu_bayar' => $waktuBayar->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        // Sengaja: hari ke-40 s.d. 45 ke depan Taman Kelinci belum dibuka (contoh BR-02)
        if ($wid === 3 && $d >= 40) continue;

        $kuota[] = ['id_wisata' => $wid, 'tanggal' => $tgl, 'kuota_total' => $total, 'kuota_terpakai' => $terpakai];
    }
}

/* ---------------- Tulis file SQL ---------------- */
$sql = "-- Data awal Website Ticketing Wisata Puncak\n-- Dibuat otomatis oleh database/seed.php pada " . date('Y-m-d H:i:s') . " WIB\n\n";
$sql .= "SET time_zone = '+07:00';\n\n";
$sql .= file_get_contents(__DIR__ . '/schema.sql') . "\n\n";
$sql .= insert('wisata', $wisata);
$sql .= insert('pengguna', $pengguna);
$sql .= insert('kuota_harian', $kuota);
$sql .= insert('pesanan', $pesanan);
$sql .= insert('pembayaran', $pembayaran);
$sql .= insert('tiket', $tiket);
$sql .= insert('validasi_tiket', $validasi);

$file = __DIR__ . '/ticketing_wisata.sql';
file_put_contents($file, $sql);
echo "File SQL dibuat: {$file}\n";
echo sprintf("  %d wisata, %d pengguna, %d kuota, %d pesanan, %d tiket\n", count($wisata), count($pengguna), count($kuota), count($pesanan), count($tiket));

if (in_array('--import', $argv, true)) {
    $db = config('db');
    $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$db['name']}`");
    $pdo->exec($sql);
    echo "Database `{$db['name']}` berhasil diimpor.\n";
}
