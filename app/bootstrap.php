<?php
/**
 * Bootstrap aplikasi: konfigurasi, sesi, autoload, dan penanganan error.
 */
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/core/helpers.php';
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

date_default_timezone_set(config('timezone', 'Asia/Jakarta'));

// Autoload kelas aplikasi dari app/core, app/models, app/controllers
spl_autoload_register(function (string $class) {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = BASE_PATH . "/app/{$dir}/{$class}.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

// Sesi yang aman
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('TWPSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Header keamanan dasar
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

// Ambil input lama & error validasi dari redirect sebelumnya
$GLOBALS['__old'] = $_SESSION['_old'] ?? [];
$GLOBALS['__errors'] = $_SESSION['_errors'] ?? [];
unset($_SESSION['_old'], $_SESSION['_errors']);

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    @file_put_contents(BASE_PATH . '/storage/logs/error.log', '[' . date('Y-m-d H:i:s') . '] ' . $e . "\n\n", FILE_APPEND);
    http_response_code(500);
    $isDb = $e instanceof PDOException;
    $title = 'Terjadi kesalahan';
    $pesan = $isDb
        ? 'Tidak dapat terhubung ke database. Pastikan MySQL berjalan dan pengaturan di config/config.php benar.'
        : 'Maaf, terjadi kesalahan pada sistem. Silakan coba lagi beberapa saat lagi.';
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title><style>body{font-family:system-ui,sans-serif;background:#F6F7F4;color:#1F2933;padding:32px}'
        . '.box{max-width:560px;margin:auto;background:#fff;border:1px solid #D5DAD3;border-radius:12px;padding:24px}</style></head>'
        . '<body><div class="box"><h1 style="font-size:24px">' . e($title) . '</h1><p>' . e($pesan) . '</p>'
        . '<p><a href="' . e(url('/')) . '" style="color:#2E7D32">Kembali ke beranda</a></p></div></body></html>';
});
