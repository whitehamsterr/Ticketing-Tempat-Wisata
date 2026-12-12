<?php
class KuotaController extends Controller
{
    /** API ringan: sisa kuota satu wisata untuk N hari ke depan (FR-20). */
    public function cekKuota(): void
    {
        $id = (int) $this->input('wisata');
        $w = $id ? (new Wisata())->getDetail($id) : null;
        if (!$w || $w['status'] !== 'aktif') {
            $this->json(['error' => 'Wisata tidak ditemukan'], 404);
        }
        $dari = today();
        $sampai = date('Y-m-d', strtotime('+' . ((int) config('hari_pesan_ke_depan', 30) - 1) . ' day'));
        $data = [];
        foreach ((new KuotaHarian())->getRange($id, $dari, $sampai) as $tgl => $k) {
            $data[] = ['tanggal' => $tgl, 'total' => (int) $k['kuota_total'], 'sisa' => max(0, $k['sisa'])];
        }
        $this->json(['wisata' => $id, 'harga' => (float) $w['harga_tiket'], 'kuota' => $data]);
    }

    /** Kelola kuota harian per wisata (FR-11, 9.4). */
    public function aturKuota(): void
    {
        $wisataModel = new Wisata();
        $daftar = $wisataModel->getDaftar(false);
        $idWisata = (int) ($this->input('wisata') ?: ($daftar[0]['id_wisata'] ?? 0));
        $bulan = $this->input('bulan');
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) $bulan = date('Y-m');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $kuota = new KuotaHarian();
            $aksi = $this->input('aksi');
            $kembali = '/admin/kuota?wisata=' . $idWisata . '&bulan=' . $bulan;

            if (!$wisataModel->getDetail($idWisata)) {
                flash('error', 'Pilih wisata terlebih dahulu.');
                redirect('/admin/kuota');
            }

            if ($aksi === 'tutup') {
                $tgl = $this->input('tanggal');
                if ($kuota->tutupTanggal($idWisata, $tgl)) {
                    flash('success', 'Tanggal ' . tanggal_pendek($tgl) . ' ditutup dari pemesanan.');
                } else {
                    flash('error', 'Tanggal ' . tanggal_pendek($tgl) . ' tidak bisa ditutup karena sudah ada tiket yang dipesan.');
                }
                redirect($kembali);
            }

            // Atur kuota untuk satu tanggal atau rentang tanggal
            $dari = $this->input('dari');
            $sampai = $this->input('sampai') ?: $dari;
            $total = $this->input('kuota_total');
            $hari = array_map('intval', (array) ($_POST['hari'] ?? [0, 1, 2, 3, 4, 5, 6]));
            $err = [];
            if (!$this->tanggalValid($dari)) $err['dari'] = 'Pilih tanggal mulai.';
            if (!$this->tanggalValid($sampai)) $err['sampai'] = 'Pilih tanggal akhir.';
            elseif (!isset($err['dari']) && $sampai < $dari) $err['sampai'] = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
            elseif (!isset($err['dari']) && (strtotime($sampai) - strtotime($dari)) / 86400 > 366) $err['sampai'] = 'Rentang maksimal satu tahun.';
            if (!ctype_digit($total) || (int) $total < 1 || (int) $total > 100000) $err['kuota_total'] = 'Isi kuota antara 1 sampai 100.000 tiket.';
            if (!$err && $dari < today()) $err['dari'] = 'Tanggal yang sudah lewat tidak bisa diubah.';

            if ($err) {
                with_old($_POST, $err);
                flash('error', 'Kuota belum tersimpan. Periksa kolom yang ditandai.');
                redirect($kembali);
            }

            $berhasil = 0;
            $gagal = [];
            for ($t = strtotime($dari); $t <= strtotime($sampai); $t += 86400) {
                if (!in_array((int) date('w', $t), $hari, true)) continue;
                try {
                    $kuota->aturKuota($idWisata, date('Y-m-d', $t), (int) $total);
                    $berhasil++;
                } catch (DomainException $e) {
                    $gagal[] = $e->getMessage();
                }
            }
            if ($berhasil) flash('success', "Kuota {$berhasil} tanggal tersimpan.");
            foreach (array_slice($gagal, 0, 5) as $g) flash('error', $g);
            if (count($gagal) > 5) flash('error', 'Dan ' . (count($gagal) - 5) . ' tanggal lain tidak diubah karena alasan yang sama.');
            if (!$berhasil && !$gagal) flash('warning', 'Tidak ada tanggal yang cocok dengan pilihan hari.');
            redirect('/admin/kuota?wisata=' . $idWisata . '&bulan=' . substr($dari, 0, 7));
        }

        $awal = $bulan . '-01';
        $akhir = date('Y-m-t', strtotime($awal));
        $kuota = $idWisata ? (new KuotaHarian())->getRange($idWisata, $awal, $akhir) : [];

        $this->view('admin/kuota', [
            'title' => 'Kuota harian',
            'daftar' => $daftar,
            'idWisata' => $idWisata,
            'wisata' => $wisataModel->getDetail($idWisata),
            'bulan' => $bulan,
            'awal' => $awal,
            'akhir' => $akhir,
            'kuota' => $kuota,
        ], 'panel');
    }

    private function tanggalValid(string $t): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $t);
        return $d && $d->format('Y-m-d') === $t;
    }
}
