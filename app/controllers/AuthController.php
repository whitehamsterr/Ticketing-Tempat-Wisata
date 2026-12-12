<?php
class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) {
            redirect(Auth::homeFor(Auth::role()));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $identitas = $this->input('username');
            $password = (string) ($_POST['password'] ?? '');

            // Batasi percobaan login sederhana per sesi
            $gagal = $_SESSION['_login_gagal'] ?? ['n' => 0, 't' => 0];
            if ($gagal['n'] >= 5 && time() - $gagal['t'] < 60) {
                with_old(['username' => $identitas]);
                flash('error', 'Terlalu banyak percobaan masuk. Tunggu 1 menit lalu coba lagi.');
                redirect('/login');
            }

            $user = ($identitas !== '' && $password !== '') ? (new Pengguna())->login($identitas, $password) : null;
            if (!$user) {
                $_SESSION['_login_gagal'] = ['n' => $gagal['n'] + 1, 't' => time()];
                with_old(['username' => $identitas]);
                // Tidak menyebut apakah username atau password yang salah
                flash('error', 'Username atau password tidak sesuai. Periksa lagi lalu coba masuk.');
                redirect('/login');
            }

            unset($_SESSION['_login_gagal']);
            Auth::login($user);
            $tujuan = $_SESSION['_intended'] ?? null;
            unset($_SESSION['_intended']);
            if ($tujuan && $user['role'] === 'pengunjung' && str_starts_with($tujuan, base_url() . '/')) {
                header('Location: ' . $tujuan);
                exit;
            }
            redirect(Auth::homeFor($user['role']));
        }

        $this->view('auth/login', ['title' => 'Masuk']);
    }

    public function registrasi(): void
    {
        if (Auth::check()) {
            redirect(Auth::homeFor(Auth::role()));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $d = [
                'nama'     => $this->input('nama'),
                'username' => strtolower($this->input('username')),
                'email'    => strtolower($this->input('email')),
                'no_hp'    => preg_replace('/[\s\-]/', '', $this->input('no_hp')),
                'password' => (string) ($_POST['password'] ?? ''),
            ];
            $konfirmasi = (string) ($_POST['password_konfirmasi'] ?? '');
            $err = [];
            $model = new Pengguna();

            if (mb_strlen($d['nama']) < 3 || mb_strlen($d['nama']) > 100) $err['nama'] = 'Isi nama lengkap (3 sampai 100 karakter).';
            if (!preg_match('/^[a-z0-9_]{4,30}$/', $d['username'])) $err['username'] = 'Username 4 sampai 30 karakter, hanya huruf kecil, angka, dan garis bawah.';
            elseif ($model->usernameAda($d['username'])) $err['username'] = 'Username ini sudah dipakai. Coba username lain.';
            if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email belum benar, contoh: nama@email.com.';
            elseif ($model->emailAda($d['email'])) $err['email'] = 'Email ini sudah terdaftar. Silakan masuk.';
            if (!preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $d['no_hp'])) $err['no_hp'] = 'Nomor HP belum benar, contoh: 081234567890.';
            if (strlen($d['password']) < 8) $err['password'] = 'Password minimal 8 karakter.';
            elseif ($d['password'] !== $konfirmasi) $err['password_konfirmasi'] = 'Konfirmasi password tidak sama.';

            if ($err) {
                with_old($d, $err);
                flash('error', 'Data belum lengkap. Periksa kolom yang ditandai.');
                redirect('/registrasi');
            }

            $id = $model->registrasi($d);
            $user = (new Pengguna())->findById($id);
            Auth::login($user);
            flash('success', 'Akun berhasil dibuat. Selamat datang, ' . $d['nama'] . '.');
            $tujuan = $_SESSION['_intended'] ?? null;
            unset($_SESSION['_intended']);
            if ($tujuan && str_starts_with($tujuan, base_url() . '/')) {
                header('Location: ' . $tujuan);
                exit;
            }
            redirect('/pesan');
        }

        $this->view('auth/registrasi', ['title' => 'Daftar akun']);
    }

    public function logout(): void
    {
        Auth::logout();
        session_start();
        flash('success', 'Kamu sudah keluar.');
        redirect('/login');
    }
}
