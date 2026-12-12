<?php
/**
 * Router sederhana: mencocokkan method + path ke Controller@aksi,
 * memeriksa token CSRF pada POST, dan membatasi akses per peran.
 */
class Router
{
    private array $routes = [];

    public function get(string $pattern, string $handler, array $roles = []): void
    {
        $this->add('GET', $pattern, $handler, $roles);
    }

    public function post(string $pattern, string $handler, array $roles = []): void
    {
        $this->add('POST', $pattern, $handler, $roles);
    }

    private function add(string $method, string $pattern, string $handler, array $roles): void
    {
        $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[A-Za-z0-9_\-]+)', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'roles');
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        $GLOBALS['__current_path'] = $path;
        $methodMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $methodMatched = true;
                continue;
            }

            if ($method === 'POST' && !csrf_verify()) {
                http_response_code(419);
                flash('error', 'Sesi formulir sudah habis. Silakan ulangi.');
                $back = $_SERVER['HTTP_REFERER'] ?? url('/');
                header('Location: ' . $back);
                exit;
            }

            if ($route['roles']) {
                if (!Auth::check()) {
                    if ($method === 'GET') {
                        $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
                    }
                    flash('warning', 'Silakan masuk terlebih dahulu.');
                    redirect('/login');
                }
                if (!Auth::is(...$route['roles'])) {
                    http_response_code(403);
                    (new HomeController())->forbidden();
                    return;
                }
            }

            [$class, $action] = explode('@', $route['handler']);
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $class())->$action(...array_values($params));
            return;
        }

        http_response_code($methodMatched ? 405 : 404);
        (new HomeController())->notFoundPage();
    }
}
