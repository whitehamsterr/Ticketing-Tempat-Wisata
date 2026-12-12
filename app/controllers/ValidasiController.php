<?php
class ValidasiController extends Controller
{
    /** Halaman pemindaian tiket untuk petugas gerbang (FR-08, BR-06, BR-07). */
    public function scan(): void
    {
        $user = Auth::user();
        if (empty($user['id_wisata_tugas'])) {
            flash('error', 'Akun petugas belum ditetapkan ke wisata tertentu. Hubungi admin.');
        }

        $model = new ValidasiTiket();
        $idWisata = (int) ($user['id_wisata_tugas'] ?? 0);
        $ringkas = $idWisata ? $model->ringkasHariIni(Auth::id(), $idWisata) : ['masuk' => 0, 'harapan' => 0, 'ditolak' => 0];
        $riwayat = $model->riwayatHariIni(Auth::id(), 10);

        $hasilTerakhir = $_SESSION['_scan_hasil'] ?? null;
        unset($_SESSION['_scan_hasil']);

        $this->view('petugas/scan', [
            'title'         => 'Validasi tiket',
            'user'          => $user,
            'ringkas'       => $ringkas,
            'riwayat'       => $riwayat,
            'hasilTerakhir' => $hasilTerakhir,
        ], 'petugas');
    }

    /** Proses validasi kode QR (mendukung form POST biasa maupun fetch JSON). */
    public function validasi(): void
    {
        $user = Auth::user();
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (empty($user['id_wisata_tugas'])) {
            $res = ['valid' => false, 'pesan' => 'Tiket ditolak', 'alasan' => 'Akun petugas belum ditetapkan ke lokasi wisata.', 'tiket' => null];
            if ($isAjax) $this->json($res, 400);
            $_SESSION['_scan_hasil'] = $res;
            redirect('/petugas');
        }

        $kode = ValidasiTiket::scan($this->input('kode_qr'));
        if ($kode === '') {
            $res = ['valid' => false, 'pesan' => 'Tiket ditolak', 'alasan' => 'Kode tiket kosong.', 'tiket' => null];
            if ($isAjax) $this->json($res, 400);
            $_SESSION['_scan_hasil'] = $res;
            redirect('/petugas');
        }

        $model = new ValidasiTiket();
        $hasil = $model->validasi($kode, $user);

        if ($isAjax) {
            $ringkas = $model->ringkasHariIni(Auth::id(), (int) $user['id_wisata_tugas']);
            $hasil['ringkas'] = $ringkas;
            $hasil['waktu_scan'] = jam(date('H:i:s'));
            $hasil['tanggal_teks'] = $hasil['tiket'] ? tanggal_panjang($hasil['tiket']['tanggal_kunjungan']) : null;
            $this->json($hasil);
        }

        $_SESSION['_scan_hasil'] = $hasil;
        redirect('/petugas');
    }
}
