<?php
class PembayaranController extends Controller
{
    /** Pengunjung: halaman pembayaran simulasi (FR-06, BR-10). */
    public function bayar(string $kode): void
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p || (int) $p['id_pengguna'] !== Auth::id()) {
            $this->notFound();
        }
        if (in_array($p['status_pesanan'], ['lunas', 'terpakai'], true)) {
            redirect('/tiket/' . $kode);
        }

        $this->view('pembayaran/bayar', [
            'title' => 'Pembayaran',
            'p'     => $p,
        ]);
    }

    /** Proses konfirmasi pembayaran (simulasi berhasil/gagal). */
    public function konfirmasi(string $kode): void
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p || (int) $p['id_pengguna'] !== Auth::id()) {
            $this->notFound();
        }

        $metode = $this->input('metode');
        if (!in_array($metode, Pembayaran::METODE_ONLINE, true)) {
            flash('error', 'Pilih metode pembayaran terlebih dahulu.');
            redirect('/pembayaran/' . $kode);
        }

        $berhasil = $this->input('hasil', 'berhasil') !== 'gagal';
        $model = new Pembayaran();
        try {
            $simulasi = $model->simulasiBayar($berhasil);
            $model->prosesBayar($kode, $metode, $simulasi);

            if ($simulasi) {
                $pBaru = (new Pesanan())->findByKode($kode);
                $tiket = (new Tiket())->getByPesanan((int) $pBaru['id_pesanan']);
                Notifikasi::konfirmasiPembelian($pBaru, $tiket);
                flash('success', 'Pembayaran berhasil. E-tiket kamu sudah terbit.');
                redirect('/tiket/' . $kode);
            } else {
                flash('error', 'Pembayaran gagal atau dibatalkan. Kuota tiket telah dikembalikan.');
                redirect('/pembayaran/' . $kode);
            }
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/pembayaran/' . $kode);
        }
    }
}
