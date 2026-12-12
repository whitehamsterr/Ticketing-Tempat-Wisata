# Website Ticketing Tiga Tempat Wisata di Puncak

Sistem penjualan dan validasi tiket untuk Kebun Stroberi, Kolam Renang, dan Taman Kelinci menggunakan PHP native (MVC), MySQL, dan Bootstrap 5.

## Menjalankan di Laragon

1. Pastikan Apache dan MySQL di Laragon berjalan.
2. Impor file `database/ticketing_wisata.sql` ke MySQL (lewat phpMyAdmin atau HeidiSQL) atau jalankan:
   ```bash
   php database/seed.php --import
   ```
3. Sesuaikan pengaturan database di `config/config.php` (atau buat `config/config.local.php`).
4. Buka di browser: `http://localhost/ticketing_wisata/public` (atau `http://ticketing_wisata.test` jika memakai virtual host Laragon).

## Akun Contoh

| Peran | Username | Password |
| :--- | :--- | :--- |
| Pengunjung | `budi` | `budi12345` |
| Admin | `admin` | `admin12345` |
| Petugas Kebun Stroberi | `petugas_stroberi` | `petugas12345` |
| Petugas Kolam Renang | `petugas_kolam` | `petugas12345` |
| Petugas Taman Kelinci | `petugas_kelinci` | `petugas12345` |
| Supervisor | `supervisor` | `super12345` |
