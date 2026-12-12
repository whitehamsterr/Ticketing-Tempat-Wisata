<?php
/**
 * Fungsi bantu global: konfigurasi, URL, escape output, format angka/tanggal,
 * flash message, input lama, dan label status.
 */

function config(string $key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require BASE_PATH . '/config/config.php';
    }
    return $config[$key] ?? $default;
}

/** Escape output HTML (mencegah XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = rtrim((string) config('base_url', ''), '/');
    if ($configured !== '') {
        return $base = $configured;
    }
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $scriptDir = rtrim($scriptDir, '/');
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    // Saat diakses lewat .htaccess di root proyek, sembunyikan "/public" dari URL
    if (str_ends_with($scriptDir, '/public') && !str_starts_with($uri, $scriptDir . '/') && $uri !== $scriptDir) {
        $scriptDir = substr($scriptDir, 0, -strlen('/public'));
    }
    return $base = $scriptDir;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function current_path(): string
{
    return $GLOBALS['__current_path'] ?? '/';
}

function is_active(string $prefix, bool $exact = false): bool
{
    $p = current_path();
    return $exact ? $p === $prefix : ($p === $prefix || str_starts_with($p, rtrim($prefix, '/') . '/'));
}

/* ---------- Flash message & input lama ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function with_old(array $input, array $errors = []): void
{
    unset($input['password'], $input['password_konfirmasi'], $input['_csrf']);
    $_SESSION['_old'] = $input;
    $_SESSION['_errors'] = $errors;
}

function old(string $key, $default = '')
{
    return $GLOBALS['__old'][$key] ?? $default;
}

function error_for(string $key): ?string
{
    return $GLOBALS['__errors'][$key] ?? null;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/* ---------- Format ---------- */

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function angka($n): string
{
    return number_format((float) $n, 0, ',', '.');
}

const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const HARI_PENDEK = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

/** "12 Desember 2026" (untuk pengunjung) */
function tanggal_panjang($date, bool $denganHari = false): string
{
    if (!$date) return '-';
    $t = strtotime($date);
    $s = (int) date('j', $t) . ' ' . BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $denganHari ? HARI[(int) date('w', $t)] . ', ' . $s : $s;
}

/** "12 Des 2026" (untuk tabel) */
function tanggal_pendek($date): string
{
    if (!$date) return '-';
    $t = strtotime($date);
    return (int) date('j', $t) . ' ' . BULAN_PENDEK[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** "08.00 WIB" */
function jam($time, bool $wib = true): string
{
    if (!$time) return '-';
    return date('H.i', strtotime($time)) . ($wib ? ' WIB' : '');
}

function waktu_pendek($datetime): string
{
    if (!$datetime) return '-';
    return tanggal_pendek($datetime) . ', ' . jam($datetime);
}

/* ---------- Label status (nilai database tidak pernah tampil mentah) ---------- */

function label_status(string $status): string
{
    return [
        'menunggu_bayar' => 'Menunggu bayar',
        'lunas'          => 'Lunas',
        'terpakai'       => 'Terpakai',
        'batal'          => 'Batal',
        'kedaluwarsa'    => 'Kedaluwarsa',
        'aktif'          => 'Aktif',
        'belum_terpakai' => 'Belum terpakai',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function badge_status(string $status): string
{
    $cls = [
        'menunggu_bayar' => 'menunggu',
        'lunas'          => 'lunas',
        'aktif'          => 'lunas',
        'belum_terpakai' => 'lunas',
        'terpakai'       => 'terpakai',
        'batal'          => 'batal',
        'kedaluwarsa'    => 'kedaluwarsa',
    ][$status] ?? 'kedaluwarsa';
    return '<span class="badge-status badge-status-' . $cls . '">' . e(label_status($status)) . '</span>';
}

function label_metode(?string $metode): string
{
    return [
        'qris'     => 'QRIS',
        'transfer' => 'Transfer bank',
        'e-wallet' => 'E-wallet',
        'tunai'    => 'Tunai',
    ][$metode ?? ''] ?? '-';
}

function label_role(string $role): string
{
    return [
        'pengunjung' => 'Pengunjung',
        'admin'      => 'Admin',
        'petugas'    => 'Petugas gerbang',
        'supervisor' => 'Supervisor',
    ][$role] ?? $role;
}

/** Kelas aksen wisata berdasarkan slug: stroberi, kolam, kelinci */
function aksen_wisata(?string $slug): string
{
    return in_array($slug, ['stroberi', 'kolam', 'kelinci'], true) ? $slug : 'stroberi';
}

/** Indikator kuota: teks + warna (design: hijau / kuning <=20% / merah Habis) */
function indikator_kuota(?int $sisa, ?int $total): string
{
    if ($sisa === null || $total === null || $total <= 0) {
        return '<span class="kuota kuota-tutup">Belum dibuka</span>';
    }
    if ($sisa <= 0) {
        return '<span class="kuota kuota-habis">Habis</span>';
    }
    $cls = ($sisa / $total) <= 0.2 ? 'kuota-menipis' : 'kuota-banyak';
    return '<span class="kuota ' . $cls . '">Sisa <span class="tnum">' . angka($sisa) . '</span> tiket</span>';
}

function today(): string
{
    return date('Y-m-d');
}
