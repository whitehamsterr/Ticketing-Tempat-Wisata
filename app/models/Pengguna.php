<?php
class Pengguna extends Model
{
    /** Registrasi pengunjung baru (FR-02). Password disimpan sebagai hash. */
    public function registrasi(array $data): int
    {
        $this->query(
            'INSERT INTO pengguna (nama, username, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?, ?)',
            [$data['nama'], $data['username'], $data['email'], $data['no_hp'], password_hash($data['password'], PASSWORD_DEFAULT), 'pengunjung']
        );
        return (int) $this->db->lastInsertId();
    }

    /** Login dengan username (atau email) dan password (FR-03). */
    public function login(string $identitas, string $password): ?array
    {
        $user = $this->fetch(
            'SELECT p.*, w.nama_wisata AS nama_wisata_tugas, w.slug AS slug_wisata_tugas
             FROM pengguna p LEFT JOIN wisata w ON w.id_wisata = p.id_wisata_tugas
             WHERE p.username = ? OR p.email = ? LIMIT 1',
            [$identitas, $identitas]
        );
        if (!$user || !password_verify($password, $user['password'])) {
            // Samakan waktu respons agar tidak membocorkan username yang terdaftar
            if (!$user) password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            return null;
        }
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->query('UPDATE pengguna SET password = ? WHERE id_pengguna = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id_pengguna']]);
        }
        return $user;
    }

    public function findById(int $id): ?array
    {
        return $this->fetch('SELECT * FROM pengguna WHERE id_pengguna = ?', [$id]);
    }

    public function usernameAda(string $username): bool
    {
        return (bool) $this->fetch('SELECT 1 FROM pengguna WHERE username = ?', [$username]);
    }

    public function emailAda(string $email): bool
    {
        return (bool) $this->fetch('SELECT 1 FROM pengguna WHERE email = ?', [$email]);
    }
}
