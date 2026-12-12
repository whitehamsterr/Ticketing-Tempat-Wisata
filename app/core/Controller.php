<?php
/**
 * Kelas dasar controller: render view, JSON, dan cek akses.
 */
abstract class Controller
{
    /**
     * Render view di dalam layout.
     * @param string $view   path relatif di app/views tanpa .php
     * @param array  $data   variabel untuk view
     * @param string|null $layout 'public', 'panel', 'petugas', 'print' atau null (tanpa layout)
     */
    protected function view(string $view, array $data = [], ?string $layout = 'public'): void
    {
        $data['title'] = $data['title'] ?? config('app_name');
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/app/views/' . $view . '.php';
        $content = ob_get_clean();
        if ($layout === null) {
            echo $content;
            return;
        }
        require BASE_PATH . '/app/views/layouts/' . $layout . '.php';
    }

    protected function json($data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** AuthController::cekAkses(role) dipanggil lewat router; ini cadangan di level aksi. */
    protected function cekAkses(string ...$roles): void
    {
        if (!Auth::check()) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            flash('warning', 'Silakan masuk terlebih dahulu.');
            redirect('/login');
        }
        if ($roles && !Auth::is(...$roles)) {
            http_response_code(403);
            $this->view('errors/403', ['title' => 'Akses ditolak']);
            exit;
        }
    }

    protected function notFound(): never
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => 'Halaman tidak ditemukan']);
        exit;
    }

    protected function input(string $key, $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : (string) $default;
    }
}
