<?php
/**
 * Front controller: semua permintaan masuk lewat file ini.
 */

// Untuk server bawaan PHP (php -S): biarkan file statis dilayani langsung
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

// Ubah pesanan yang lewat batas bayar menjadi kedaluwarsa & kembalikan kuotanya (BR-03, BR-04)
(new Pesanan())->cekKedaluwarsa();

$router = new Router();

/* ---------- Publik ---------- */
$router->get('/', 'HomeController@index');
$router->get('/wisata/{id}', 'WisataController@detail');
$router->get('/api/kuota', 'KuotaController@cekKuota');

/* ---------- Autentikasi ---------- */
$router->get('/login', 'AuthController@login');
$router->post('/login', 'AuthController@login');
$router->get('/registrasi', 'AuthController@registrasi');
$router->post('/registrasi', 'AuthController@registrasi');
$router->post('/logout', 'AuthController@logout');

/* ---------- Pengunjung ---------- */
$P = ['pengunjung'];
$router->get('/pesan', 'PesananController@buat', $P);
$router->post('/pesan', 'PesananController@buat', $P);
$router->get('/pesanan', 'PesananController@riwayat', $P);
$router->get('/pembayaran/{kode}', 'PembayaranController@bayar', $P);
$router->post('/pembayaran/{kode}', 'PembayaranController@konfirmasi', $P);

/* ---------- E-tiket (pengunjung pemilik & admin) ---------- */
$router->get('/tiket/{kode}', 'TiketController@tampil', ['pengunjung', 'admin']);
$router->get('/tiket/{kode}/unduh', 'TiketController@unduh', ['pengunjung', 'admin']);

/* ---------- Admin ---------- */
$A = ['admin'];
$router->get('/admin', 'LaporanController@dashboard', $A);
$router->get('/admin/wisata', 'WisataController@index', $A);
$router->get('/admin/wisata/tambah', 'WisataController@simpan', $A);
$router->post('/admin/wisata/tambah', 'WisataController@simpan', $A);
$router->get('/admin/wisata/{id}/ubah', 'WisataController@ubah', $A);
$router->post('/admin/wisata/{id}/ubah', 'WisataController@ubah', $A);
$router->get('/admin/kuota', 'KuotaController@aturKuota', $A);
$router->post('/admin/kuota', 'KuotaController@aturKuota', $A);
$router->get('/admin/pesanan', 'PesananController@index', $A);
$router->get('/admin/pesanan/{kode}', 'PesananController@detail', $A);
$router->post('/admin/pesanan/{kode}/status', 'PesananController@ubahStatus', $A);
$router->get('/admin/loket', 'LoketController@index', $A);
$router->post('/admin/loket', 'LoketController@buat', $A);
$router->get('/admin/loket/{kode}/bayar', 'LoketController@bayar', $A);
$router->post('/admin/loket/{kode}/bayar', 'LoketController@konfirmasi', $A);
$router->get('/admin/laporan', 'LaporanController@laporan', $A);
$router->get('/admin/laporan/ekspor', 'LaporanController@ekspor', $A);

/* ---------- Petugas gerbang ---------- */
$router->get('/petugas', 'ValidasiController@scan', ['petugas']);
$router->post('/petugas/validasi', 'ValidasiController@validasi', ['petugas']);

/* ---------- Supervisor (EIS) ---------- */
$router->get('/supervisor', 'LaporanController@grafikEIS', ['supervisor']);

/* ---------- Jalankan ---------- */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_url();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
// Akses langsung ke /public/... saat proyek berada di subfolder
if (str_starts_with($path, '/public/') || $path === '/public') {
    $path = substr($path, 7) ?: '/';
}
if (str_starts_with($path, '/index.php')) {
    $path = substr($path, 10) ?: '/';
}
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', rawurldecode($path));
