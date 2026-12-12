<?php
use Dompdf\Dompdf;
use Dompdf\Options;

class TiketController extends Controller
{
    /** Tampilkan e-tiket QR (FR-07, FR-13). Bisa diakses pengunjung pemilik dan admin. */
    public function tampil(string $kode): void
    {
        $p = $this->ambilPesananBerhak($kode);
        $tiket = (new Tiket())->getByPesanan((int) $p['id_pesanan']);
        foreach ($tiket as &$t) {
            $t['qr_svg'] = Tiket::generateQr($t['kode_qr']);
        }
        unset($t);

        $this->view('tiket/tampil', [
            'title' => 'E-tiket ' . $p['kode_pesanan'],
            'p'     => $p,
            'tiket' => $tiket,
        ], Auth::is('admin') ? 'panel' : 'public');
    }

    /** Unduh e-tiket dalam format PDF (FR-07, FR-13). */
    public function unduh(string $kode): void
    {
        $p = $this->ambilPesananBerhak($kode);
        $tiket = (new Tiket())->getByPesanan((int) $p['id_pesanan']);
        foreach ($tiket as &$t) {
            $t['qr_img'] = Tiket::generateQrPng($t['kode_qr']) ?: Tiket::generateQr($t['kode_qr']);
        }
        unset($t);

        ob_start();
        require BASE_PATH . '/app/views/tiket/pdf.php';
        $html = ob_get_clean();

        if (!class_exists(Dompdf::class)) {
            echo $html;
            return;
        }

        $opt = new Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($opt);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('E-tiket-' . $p['kode_pesanan'] . '.pdf', ['Attachment' => true]);
        exit;
    }

    private function ambilPesananBerhak(string $kode): array
    {
        $p = (new Pesanan())->findByKode($kode);
        if (!$p) $this->notFound();

        if (Auth::is('pengunjung') && (int) $p['id_pengguna'] !== Auth::id()) {
            http_response_code(403);
            $this->view('errors/403', ['title' => 'Akses ditolak']);
            exit;
        }
        if (!in_array($p['status_pesanan'], ['lunas', 'terpakai'], true)) {
            flash('warning', 'E-tiket hanya tersedia untuk pesanan yang sudah lunas.');
            redirect(Auth::is('admin') ? '/admin/pesanan/' . $kode : '/pesanan');
        }
        return $p;
    }
}
