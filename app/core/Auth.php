<?php
/**
 * Sesi login dan pembatasan akses per peran.
 */
class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']) ? (int) $_SESSION['user']['id_pengguna'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return self::check() && in_array(self::role(), $roles, true);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Halaman awal setelah login, sesuai peran. */
    public static function homeFor(?string $role): string
    {
        return match ($role) {
            'admin'      => '/admin',
            'petugas'    => '/petugas',
            'supervisor' => '/supervisor',
            default      => '/',
        };
    }
}
