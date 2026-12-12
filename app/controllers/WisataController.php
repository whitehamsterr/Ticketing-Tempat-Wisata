<?php
class WisataController extends Controller
{
    /** Halaman detail wisata publik (FR-01, FR-20). */
    public function detail(string $id): void
    {
        $model = new Wisata();
        $w = ctype_digit($id) ? $model->getDetail((int) $id) : null;
        if (!$w || $w['status'] !== 'aktif') {
            $this->notFound();
        }
        $dari = today();
        $sampai = date('Y-m-d', strtotime('+13 day'));
        $kuota = (new KuotaHarian())->getRange((int) $w['id_wisata'], $dari, $sampai);
        $this->view('wisata/detail', [
            'title' => $w['nama_wisata'],
            'w' => $w,
            'kuota' => $kuota,
            'dari' => $dari,
        ]);
    }

    /* ================= Admin (FR-10, FR-11) ================= */

    public function index(): void
    {
        $this->view('admin/wisata/index', [
            'title' => 'Data wisata',
            'wisata' => (new Wisata())->getDaftar(false),
        ], 'panel');
    }

    public function simpan(): void
    {
        $this->form(null);
    }

    public function ubah(string $id): void
    {
        $w = ctype_digit($id) ? (new Wisata())->getDetail((int) $id) : null;
        if (!$w) $this->notFound();
        $this->form($w);
    }

    private function form(?array $w): void
    {
        $model = new Wisata();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $d = [
                'nama_wisata' => $this->input('nama_wisata'),
                'deskripsi'   => $this->input('deskripsi'),
                'lokasi'      => $this->input('lokasi'),
                'jam_buka'    => $this->input('jam_buka'),
                'jam_tutup'   => $this->input('jam_tutup'),
                'harga_tiket' => preg_replace('/[^0-9]/', '', $this->input('harga_tiket')),
                'status'      => $this->input('status') === 'nonaktif' ? 'nonaktif' : 'aktif',
            ];
            $err = [];
            if (mb_strlen($d['nama_wisata']) < 3 || mb_strlen($d['nama_wisata']) > 100) $err['nama_wisata'] = 'Isi nama wisata (3 sampai 100 karakter).';
            if (mb_strlen($d['deskripsi']) < 10) $err['deskripsi'] = 'Isi deskripsi minimal 10 karakter.';
            if (!preg_match('/^\d{2}:\d{2}$/', $d['jam_buka'])) $err['jam_buka'] = 'Isi jam buka.';
            if (!preg_match('/^\d{2}:\d{2}$/', $d['jam_tutup'])) $err['jam_tutup'] = 'Isi jam tutup.';
            elseif (!isset($err['jam_buka']) && $d['jam_tutup'] <= $d['jam_buka']) $err['jam_tutup'] = 'Jam tutup harus setelah jam buka.';
            if ($d['harga_tiket'] === '' || (int) $d['harga_tiket'] < 1000 || (int) $d['harga_tiket'] > 10000000) $err['harga_tiket'] = 'Isi harga tiket antara Rp 1.000 sampai Rp 10.000.000.';

            // Unggah foto (opsional)
            if (!empty($_FILES['foto']['name'])) {
                $f = $_FILES['foto'];
                $tipe = $f['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$tipe] ?? null;
                if (!$ext) $err['foto'] = 'Foto harus berformat JPG, PNG, atau WEBP.';
                elseif ($f['size'] > 2 * 1024 * 1024) $err['foto'] = 'Ukuran foto maksimal 2 MB.';
                else {
                    $dir = BASE_PATH . '/public/assets/img/wisata';
                    if (!is_dir($dir)) mkdir($dir, 0775, true);
                    $nama = 'wisata/' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($f['tmp_name'], BASE_PATH . '/public/assets/img/' . $nama)) {
                        $d['foto'] = $nama;
                    } else {
                        $err['foto'] = 'Foto gagal diunggah. Coba lagi.';
                    }
                }
            }

            if ($err) {
                with_old($d, $err);
                flash('error', 'Data belum lengkap. Periksa kolom yang ditandai.');
                redirect($w ? '/admin/wisata/' . $w['id_wisata'] . '/ubah' : '/admin/wisata/tambah');
            }

            $d['jam_buka'] .= ':00';
            $d['jam_tutup'] .= ':00';
            $d['harga_tiket'] = (int) $d['harga_tiket'];
            if ($w) {
                $model->simpan($d, (int) $w['id_wisata']);
                flash('success', 'Perubahan data ' . $d['nama_wisata'] . ' tersimpan. Harga baru hanya berlaku untuk pesanan baru.');
            } else {
                $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($d['nama_wisata'])), '-') ?: 'wisata';
                $base = $slug; $i = 2;
                while ($model->slugAda($slug)) $slug = $base . '-' . $i++;
                $d['slug'] = $slug;
                $model->simpan($d);
                flash('success', 'Wisata ' . $d['nama_wisata'] . ' ditambahkan. Atur kuota hariannya agar bisa dipesan.');
            }
            redirect('/admin/wisata');
        }

        $this->view('admin/wisata/form', [
            'title' => $w ? 'Ubah wisata' : 'Tambah wisata',
            'w' => $w,
        ], 'panel');
    }
}
