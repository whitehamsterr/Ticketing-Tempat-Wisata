<?php
use Dompdf\Dompdf;
use Dompdf\Options;

class LaporanController extends Controller
{
    /** Dashboard ringkasan admin (FR-16). */
    public function dashboard(): void
    {
        $model = new Pesanan();
        $hariIni = today();
        $this->view('admin/dashboard', [
            'title'     => 'Dashboard',
            'stat'      => $model->statistikHari($hariIni),
            'perWisata' => $model->kunjunganPerWisata($hariIni),
            'terbaru'   => $model->terbaru(8),
            'hariIni'   => $hariIni,
        ], 'panel');
    }

    /** Laporan penjualan per wisata & periode (FR-17). */
    public function laporan(): void
    {
        [$dari, $sampai, $idWisata] = $this->filterLaporan();
        $model = new Pesanan();

        $this->view('admin/laporan/index', [
            'title'     => 'Laporan penjualan',
            'wisata'    => (new Wisata())->getDaftar(false),
            'dari'      => $dari,
            'sampai'    => $sampai,
            'idWisata'  => $idWisata,
            'ringkasan' => $model->ringkasanPerWisata($dari, $sampai, $idWisata),
            'baris'     => $model->laporan($dari, $sampai, $idWisata),
        ], 'panel');
    }

    /** Ekspor laporan ke Excel (.xls) atau PDF (FR-17). */
    public function ekspor(): void
    {
        [$dari, $sampai, $idWisata] = $this->filterLaporan();
        $format = $this->input('format', 'pdf');
        $model = new Pesanan();
        $baris = $model->laporan($dari, $sampai, $idWisata);
        $ringkasan = $model->ringkasanPerWisata($dari, $sampai, $idWisata);

        $namaWisata = 'Semua wisata';
        if ($idWisata) {
            $w = (new Wisata())->getDetail($idWisata);
            if ($w) $namaWisata = $w['nama_wisata'];
        }

        if ($format === 'excel') {
            $filename = 'Laporan-Penjualan-' . $dari . '-sd-' . $sampai . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            require BASE_PATH . '/app/views/admin/laporan/excel.php';
            exit;
        }

        ob_start();
        require BASE_PATH . '/app/views/admin/laporan/pdf.php';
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
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream('Laporan-Penjualan-' . $dari . '-sd-' . $sampai . '.pdf', ['Attachment' => true]);
        exit;
    }

    /** Grafik penjualan EIS untuk supervisor (FR-18, 9.5). */
    public function grafikEIS(): void
    {
        $periode = $this->input('periode', 'harian') === 'bulanan' ? 'bulanan' : 'harian';
        $idWisata = ctype_digit($this->input('wisata')) ? (int) $this->input('wisata') : null;

        $dariDefault = $periode === 'bulanan'
            ? date('Y-m-01', strtotime('-5 months'))
            : date('Y-m-d', strtotime('-13 days'));
        $dari = $this->tanggalValid($this->input('dari')) ? $this->input('dari') : $dariDefault;
        $sampai = $this->tanggalValid($this->input('sampai')) ? $this->input('sampai') : today();
        if ($sampai < $dari) $sampai = $dari;

        $model = new Pesanan();
        $wisata = (new Wisata())->getDaftar(false);
        $ringkasan = $model->ringkasanPerWisata($dari, $sampai, $idWisata);
        $grafikRaw = $model->grafik($periode, $dari, $sampai, $idWisata);

        // Bangun sumbu waktu berurutan agar titik tanggal/bulan tanpa transaksi tetap tampil 0
        $labels = [];
        $labelTampil = [];
        if ($periode === 'bulanan') {
            $cur = new DateTimeImmutable(substr($dari, 0, 7) . '-01');
            $end = new DateTimeImmutable(substr($sampai, 0, 7) . '-01');
            while ($cur <= $end) {
                $k = $cur->format('Y-m');
                $labels[] = $k;
                $labelTampil[] = BULAN_PENDEK[(int) $cur->format('n')] . ' ' . $cur->format('Y');
                $cur = $cur->modify('+1 month');
            }
        } else {
            $cur = new DateTimeImmutable($dari);
            $end = new DateTimeImmutable($sampai);
            while ($cur <= $end) {
                $k = $cur->format('Y-m-d');
                $labels[] = $k;
                $labelTampil[] = (int) $cur->format('j') . ' ' . BULAN_PENDEK[(int) $cur->format('n')];
                $cur = $cur->modify('+1 day');
            }
        }

        // Petakan data per wisata
        $seriJual = [];
        $seriMasuk = [];
        foreach ($wisata as $w) {
            $wid = (int) $w['id_wisata'];
            if ($idWisata && $wid !== $idWisata) continue;
            $seriJual[$wid] = array_fill(0, count($labels), 0);
            $seriMasuk[$wid] = array_fill(0, count($labels), 0);
        }
        $idx = array_flip($labels);
        foreach ($grafikRaw['jual'] as $r) {
            $wid = (int) $r['id_wisata'];
            if (isset($idx[$r['label']], $seriJual[$wid])) {
                $seriJual[$wid][$idx[$r['label']]] = (float) $r['pendapatan'];
            }
        }
        foreach ($grafikRaw['masuk'] as $r) {
            $wid = (int) $r['id_wisata'];
            if (isset($idx[$r['label']], $seriMasuk[$wid])) {
                $seriMasuk[$wid][$idx[$r['label']]] = (int) $r['pengunjung'];
            }
        }

        $this->view('supervisor/eis', [
            'title'       => 'Grafik penjualan (EIS)',
            'wisata'      => $wisata,
            'idWisata'    => $idWisata,
            'periode'     => $periode,
            'dari'        => $dari,
            'sampai'      => $sampai,
            'ringkasan'   => $ringkasan,
            'labelTampil' => $labelTampil,
            'seriJual'    => $seriJual,
            'seriMasuk'   => $seriMasuk,
        ], 'panel');
    }

    private function filterLaporan(): array
    {
        $dari = $this->tanggalValid($this->input('dari')) ? $this->input('dari') : date('Y-m-01');
        $sampai = $this->tanggalValid($this->input('sampai')) ? $this->input('sampai') : today();
        if ($sampai < $dari) $sampai = $dari;
        $idWisata = ctype_digit($this->input('wisata')) ? (int) $this->input('wisata') : null;
        return [$dari, $sampai, $idWisata];
    }

    private function tanggalValid(string $t): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $t);
        return $d && $d->format('Y-m-d') === $t;
    }
}
