<?php
class LoketController extends Controller
{
    /** Halaman pembelian tiket di loket (FR-14, FR-15, BR-09). */
    public function index(): void
    {
        $daftarWisata = (new Wisata())->getDaftar(true);
        $wisataTerpilih = (int) ($this->input('wisata') ?: old('id_wisata') ?: ($daftarWisata[0]['id_wisata'] ?? 0));
        $dari = today();
        $sampai = date('Y-m-d', strtotime('+' . ((int) config('hari_pesan_ke_depan', 30) - 1) . ' day'));
        $kuota = $wisataTerpilih ? (new KuotaHarian())->getRange($wisataTerpilih, $dari, $sampai) : [];

        $terbaru = (new Pesanan())->cari(['kanal' => 'loket'], 1, 10)['data'];

        $this->view('admin/loket/index', [
            'title'          => 'Pembelian di loket',
            'daftarWisata'   => $daftarWisata,
            'wisataTerpilih' => $wisataTerpilih,
            'kuota'          => $kuota,
            'maksTiket'      => (int) config('maks_tiket_pesanan', 10),
            'terbaru'        => $terbaru,
        ], 'panel');
    }

    public function buat(): void
    {
        $nama     = $this->input('nama_pembeli');
        $idWisata = (int) $this->input('id_wisata');
        $tanggal  = $this->input('tanggal_kunjungan') ?: today();
        $jumlah   = (int) $this->input('jumlah_tiket');

        $err = [];
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) $err['nama_pembeli'] = 'Isi nama pembeli (2 sampai 100 karakter).';
        if ($idWisata <= 0) $err['id_wisata'] = 'Pilih tempat wisata.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $err['tanggal_kunjungan'] = 'Pilih tanggal kunjungan.';
        $maks = (int) config('maks_tiket_pesanan', 10);
        if ($jumlah < 1 || $jumlah > $maks) $err['jumlah_tiket'] = "Jumlah tiket antara 1 sampai {$maks}.";

        if ($err) {
            with_old($_POST, $err);
            flash('error', 'Data pembelian loket belum lengkap. Periksa kolom yang ditandai.');
            redirect('/admin/loket?wisata=' . $idWisata);
        }

        try {
            $kode = (new Pesanan())->buatPesanan([
                'id_wisata'         => $idWisata,
                'tanggal_kunjungan' => $tanggal,
                'jumlah_tiket'      => $jumlah,
                'nama_pembeli'      => $nama,
                'id_pengguna'       => null,
                'id_admin'          => Auth::id(),
                'kanal'             => 'loket',
            ]);
            redirect('/admin/loket/' . $kode . '/bayar');
        } catch (DomainException $e) {
            with_old($_POST);
            flash('error', $e->getMessage());
            redirect('/admin/loket?wisata=' . $idWisata);
        }
    }

    public function bayar(string $kode): void
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p || $p['kanal'] !== 'loket') $this->notFound();

        if (in_array($p['status_pesanan'], ['lunas', 'terpakai'], true)) {
            redirect('/tiket/' . $kode);
        }

        $this->view('admin/loket/bayar', [
            'title' => 'Pembayaran loket',
            'p'     => $p,
        ], 'panel');
    }

    public function konfirmasi(string $kode): void
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p || $p['kanal'] !== 'loket') $this->notFound();

        $aksi = $this->input('aksi', 'terima');
        if ($aksi === 'batal') {
            try {
                (new Pesanan())->batalkan($kode);
                flash('warning', 'Pesanan loket ' . $kode . ' dibatalkan. Kuota dikembalikan.');
            } catch (DomainException $e) {
                flash('error', $e->getMessage());
            }
            redirect('/admin/loket');
        }

        $metode = $this->input('metode');
        if (!in_array($metode, Pembayaran::METODE_LOKET, true)) {
            flash('error', 'Pilih metode pembayaran (Tunai atau QRIS).');
            redirect('/admin/loket/' . $kode . '/bayar');
        }

        try {
            (new Pembayaran())->prosesBayar($kode, $metode, true);
            flash('success', 'Pembayaran loket diterima. E-tiket siap dicetak.');
            redirect('/tiket/' . $kode);
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/admin/loket/' . $kode . '/bayar');
        }
    }
}
