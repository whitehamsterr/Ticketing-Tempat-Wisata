<?php
class PesananController extends Controller
{
    /** Pengunjung: buat pesanan baru (FR-04, FR-05, FR-20). */
    public function buat(): void
    {
        $wisataModel = new Wisata();
        $daftarWisata = $wisataModel->getDaftar(true);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idWisata = (int) $this->input('id_wisata');
            $tanggal  = $this->input('tanggal_kunjungan');
            $jumlah   = (int) $this->input('jumlah_tiket');

            $err = [];
            if ($idWisata <= 0) $err['id_wisata'] = 'Pilih tempat wisata terlebih dahulu.';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $err['tanggal_kunjungan'] = 'Pilih tanggal kunjungan.';
            $maks = (int) config('maks_tiket_pesanan', 10);
            if ($jumlah < 1 || $jumlah > $maks) $err['jumlah_tiket'] = "Jumlah tiket antara 1 sampai {$maks}.";

            if ($err) {
                with_old($_POST, $err);
                flash('error', 'Data pemesanan belum lengkap. Periksa kolom yang ditandai.');
                redirect('/pesan?wisata=' . $idWisata . '&tanggal=' . urlencode($tanggal));
            }

            $user = Auth::user();
            try {
                $kode = (new Pesanan())->buatPesanan([
                    'id_wisata'         => $idWisata,
                    'tanggal_kunjungan' => $tanggal,
                    'jumlah_tiket'      => $jumlah,
                    'nama_pembeli'      => $user['nama'],
                    'id_pengguna'       => $user['id_pengguna'],
                    'kanal'             => 'online',
                ]);
                redirect('/pembayaran/' . $kode);
            } catch (DomainException $e) {
                with_old($_POST);
                flash('error', $e->getMessage());
                redirect('/pesan?wisata=' . $idWisata . '&tanggal=' . urlencode($tanggal));
            }
        }

        $wisataTerpilih = (int) ($this->input('wisata') ?: old('id_wisata') ?: ($daftarWisata[0]['id_wisata'] ?? 0));
        $tanggalTerpilih = $this->input('tanggal') ?: old('tanggal_kunjungan') ?: '';
        $dari = today();
        $sampai = date('Y-m-d', strtotime('+' . ((int) config('hari_pesan_ke_depan', 30) - 1) . ' day'));
        $kuota = $wisataTerpilih ? (new KuotaHarian())->getRange($wisataTerpilih, $dari, $sampai) : [];

        $this->view('pesanan/buat', [
            'title'           => 'Pesan tiket',
            'daftarWisata'    => $daftarWisata,
            'wisataTerpilih'  => $wisataTerpilih,
            'tanggalTerpilih' => $tanggalTerpilih,
            'kuota'           => $kuota,
            'maksTiket'       => (int) config('maks_tiket_pesanan', 10),
        ]);
    }

    /** Pengunjung: riwayat pesanan (FR-13). */
    public function riwayat(): void
    {
        $pesanan = (new Pesanan())->getRiwayat(Auth::id());
        $this->view('pesanan/riwayat', [
            'title'   => 'Pesanan saya',
            'pesanan' => $pesanan,
        ]);
    }

    /* ================= Admin (FR-12) ================= */

    public function index(): void
    {
        $f = [
            'wisata'  => $this->input('wisata'),
            'status'  => $this->input('status'),
            'kanal'   => $this->input('kanal'),
            'tanggal' => $this->input('tanggal'),
            'q'       => $this->input('q'),
        ];
        $halaman = max(1, (int) $this->input('halaman', 1));
        $hasil = (new Pesanan())->cari($f, $halaman);

        $this->view('admin/pesanan/index', [
            'title'  => 'Daftar pesanan',
            'wisata' => (new Wisata())->getDaftar(false),
            'f'      => $f,
            'hasil'  => $hasil,
        ], 'panel');
    }

    public function detail(string $kode): void
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p) $this->notFound();
        $tiket = (new Tiket())->getByPesanan((int) $p['id_pesanan']);

        $this->view('admin/pesanan/detail', [
            'title' => 'Pesanan ' . $p['kode_pesanan'],
            'p'     => $p,
            'tiket' => $tiket,
        ], 'panel');
    }

    public function ubahStatus(string $kode): void
    {
        $status = $this->input('status');
        try {
            (new Pesanan())->ubahStatus($kode, $status);
            flash('success', 'Status pesanan diperbarui menjadi ' . label_status($status) . '. Kuota kunjungan telah dikembalikan.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/pesanan/' . $kode);
    }
}
