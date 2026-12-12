<?php
class Pesanan extends Model
{
    public const STATUS = ['menunggu_bayar', 'lunas', 'terpakai', 'batal', 'kedaluwarsa'];

    public static function hitungTotal(float $harga, int $jumlah): float
    {
        return $harga * $jumlah;
    }

    /**
     * Buat pesanan + tahan kuota dalam SATU transaksi dengan penguncian baris (FR-04, FR-05, NFR konsistensi).
     * $d: id_wisata, tanggal_kunjungan, jumlah_tiket, nama_pembeli, id_pengguna|null, id_admin|null, kanal
     * @return string kode pesanan
     * @throws DomainException bila data tidak valid atau kuota tidak cukup
     */
    public function buatPesanan(array $d): string
    {
        $jumlah = (int) $d['jumlah_tiket'];
        $maks = (int) config('maks_tiket_pesanan', 10);
        if ($jumlah < 1 || $jumlah > $maks) {
            throw new DomainException("Jumlah tiket harus antara 1 sampai {$maks}.");
        }
        if ($d['tanggal_kunjungan'] < today()) {
            throw new DomainException('Tanggal kunjungan sudah lewat. Pilih tanggal lain.');
        }

        $this->db->beginTransaction();
        try {
            $wisata = $this->fetch("SELECT * FROM wisata WHERE id_wisata = ? AND status = 'aktif'", [$d['id_wisata']]);
            if (!$wisata) {
                throw new DomainException('Wisata tidak ditemukan atau sedang tidak menerima pesanan.');
            }

            (new KuotaHarian())->tahanKuota((int) $wisata['id_wisata'], $d['tanggal_kunjungan'], $jumlah);

            $harga = (float) $wisata['harga_tiket'];
            $kode = $this->kodeBaru();
            $batas = date('Y-m-d H:i:s', time() + 60 * (int) config('batas_bayar_menit', 30));

            $this->query(
                'INSERT INTO pesanan (kode_pesanan, id_pengguna, nama_pembeli, id_admin, kanal, id_wisata, tanggal_kunjungan,
                    jumlah_tiket, harga_satuan, total_harga, status_pesanan, batas_bayar)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $kode, $d['id_pengguna'] ?? null, $d['nama_pembeli'], $d['id_admin'] ?? null, $d['kanal'] ?? 'online',
                    $wisata['id_wisata'], $d['tanggal_kunjungan'], $jumlah, $harga, self::hitungTotal($harga, $jumlah),
                    'menunggu_bayar', $batas,
                ]
            );
            $this->db->commit();
            return $kode;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function kodeBaru(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $acak = '';
            for ($i = 0; $i < 4; $i++) $acak .= $chars[random_int(0, strlen($chars) - 1)];
            $kode = 'TWP-' . date('ymd') . '-' . $acak;
        } while ($this->fetch('SELECT 1 FROM pesanan WHERE kode_pesanan = ?', [$kode]));
        return $kode;
    }

    public function findByKode(string $kode, bool $kunci = false): ?array
    {
        return $this->fetch(
            'SELECT ps.*, w.nama_wisata, w.slug, w.jam_buka, w.jam_tutup, w.lokasi,
                    u.username, u.email, u.no_hp, a.nama AS nama_admin,
                    pb.metode, pb.status_bayar, pb.kode_referensi, pb.waktu_bayar
             FROM pesanan ps
             JOIN wisata w ON w.id_wisata = ps.id_wisata
             LEFT JOIN pengguna u ON u.id_pengguna = ps.id_pengguna
             LEFT JOIN pengguna a ON a.id_pengguna = ps.id_admin
             LEFT JOIN pembayaran pb ON pb.id_pesanan = ps.id_pesanan
             WHERE ps.kode_pesanan = ?' . ($kunci ? ' FOR UPDATE' : ''),
            [$kode]
        );
    }

    /**
     * Ubah status oleh admin (FR-12). Batal/kedaluwarsa mengembalikan kuota.
     * Aturan: menunggu bayar -> batal/kedaluwarsa; lunas (belum ada tiket terpakai) -> batal.
     * @throws DomainException
     */
    public function ubahStatus(string $kode, string $statusBaru): void
    {
        if (!in_array($statusBaru, ['batal', 'kedaluwarsa'], true)) {
            throw new DomainException('Status tujuan tidak dikenal.');
        }
        $this->db->beginTransaction();
        try {
            $p = $this->fetch('SELECT * FROM pesanan WHERE kode_pesanan = ? FOR UPDATE', [$kode]);
            if (!$p) throw new DomainException('Pesanan tidak ditemukan.');

            $lama = $p['status_pesanan'];
            if ($lama === 'lunas') {
                if ($statusBaru !== 'batal') {
                    throw new DomainException('Pesanan lunas hanya bisa dibatalkan.');
                }
                $dipakai = (int) $this->fetch("SELECT COUNT(*) n FROM tiket WHERE id_pesanan = ? AND status_tiket = 'terpakai'", [$p['id_pesanan']])['n'];
                if ($dipakai > 0) {
                    throw new DomainException('Pesanan tidak bisa dibatalkan karena sebagian tiketnya sudah dipakai masuk.');
                }
                $this->query("UPDATE tiket SET status_tiket = 'batal' WHERE id_pesanan = ?", [$p['id_pesanan']]);
            } elseif ($lama !== 'menunggu_bayar') {
                throw new DomainException('Status pesanan ' . strtolower(label_status($lama)) . ' tidak bisa diubah lagi.');
            }

            $this->query('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?', [$statusBaru, $p['id_pesanan']]);
            (new KuotaHarian())->kembalikanKuota((int) $p['id_wisata'], $p['tanggal_kunjungan'], (int) $p['jumlah_tiket']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function batalkan(string $kode): void
    {
        $this->ubahStatus($kode, 'batal');
    }

    /** Pesanan menunggu bayar yang lewat batas waktu -> kedaluwarsa, kuota dikembalikan (BR-03, BR-04). */
    public function cekKedaluwarsa(): int
    {
        $ada = $this->fetch("SELECT 1 FROM pesanan WHERE status_pesanan = 'menunggu_bayar' AND batas_bayar < NOW() LIMIT 1");
        if (!$ada) return 0;

        $this->db->beginTransaction();
        try {
            $rows = $this->fetchAll(
                "SELECT id_pesanan, id_wisata, tanggal_kunjungan, jumlah_tiket FROM pesanan
                 WHERE status_pesanan = 'menunggu_bayar' AND batas_bayar < NOW() FOR UPDATE"
            );
            $kuota = new KuotaHarian();
            foreach ($rows as $r) {
                $this->query("UPDATE pesanan SET status_pesanan = 'kedaluwarsa' WHERE id_pesanan = ?", [$r['id_pesanan']]);
                $kuota->kembalikanKuota((int) $r['id_wisata'], $r['tanggal_kunjungan'], (int) $r['jumlah_tiket']);
            }
            $this->db->commit();
            return count($rows);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Riwayat pesanan pengunjung (FR-13). */
    public function getRiwayat(int $idPengguna): array
    {
        return $this->fetchAll(
            'SELECT ps.*, w.nama_wisata, w.slug FROM pesanan ps JOIN wisata w ON w.id_wisata = ps.id_wisata
             WHERE ps.id_pengguna = ? ORDER BY ps.created_at DESC',
            [$idPengguna]
        );
    }

    /** Daftar pesanan untuk admin dengan filter & halaman. */
    public function cari(array $f, int $halaman = 1, int $perHalaman = 20): array
    {
        $where = ['1=1'];
        $p = [];
        if (!empty($f['wisata'])) { $where[] = 'ps.id_wisata = ?'; $p[] = (int) $f['wisata']; }
        if (!empty($f['status']) && in_array($f['status'], self::STATUS, true)) { $where[] = 'ps.status_pesanan = ?'; $p[] = $f['status']; }
        if (!empty($f['kanal']) && in_array($f['kanal'], ['online', 'loket'], true)) { $where[] = 'ps.kanal = ?'; $p[] = $f['kanal']; }
        if (!empty($f['tanggal'])) { $where[] = 'ps.tanggal_kunjungan = ?'; $p[] = $f['tanggal']; }
        if (!empty($f['q'])) {
            $where[] = '(ps.kode_pesanan LIKE ? OR ps.nama_pembeli LIKE ?)';
            $p[] = '%' . $f['q'] . '%';
            $p[] = '%' . $f['q'] . '%';
        }
        $w = implode(' AND ', $where);
        $total = (int) $this->fetch("SELECT COUNT(*) n FROM pesanan ps WHERE {$w}", $p)['n'];
        $offset = max(0, ($halaman - 1) * $perHalaman);
        $rows = $this->fetchAll(
            "SELECT ps.*, w.nama_wisata, w.slug FROM pesanan ps JOIN wisata w ON w.id_wisata = ps.id_wisata
             WHERE {$w} ORDER BY ps.created_at DESC LIMIT {$perHalaman} OFFSET {$offset}",
            $p
        );
        return ['data' => $rows, 'total' => $total, 'halaman' => $halaman, 'jumlah_halaman' => max(1, (int) ceil($total / $perHalaman))];
    }

    /* ================= Laporan & statistik (FR-16, FR-17, FR-18) ================= */

    /** Transaksi lunas (termasuk yang sudah terpakai) berdasarkan tanggal bayar. */
    public function laporan(string $dari, string $sampai, ?int $idWisata = null): array
    {
        $p = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
        $w = '';
        if ($idWisata) { $w = ' AND ps.id_wisata = ?'; $p[] = $idWisata; }
        return $this->fetchAll(
            "SELECT ps.kode_pesanan, ps.nama_pembeli, ps.kanal, ps.tanggal_kunjungan, ps.jumlah_tiket, ps.harga_satuan,
                    ps.total_harga, ps.status_pesanan, w.nama_wisata, w.slug, pb.metode, pb.waktu_bayar, a.nama AS nama_admin
             FROM pesanan ps
             JOIN pembayaran pb ON pb.id_pesanan = ps.id_pesanan AND pb.status_bayar = 'berhasil'
             JOIN wisata w ON w.id_wisata = ps.id_wisata
             LEFT JOIN pengguna a ON a.id_pengguna = ps.id_admin
             WHERE ps.status_pesanan IN ('lunas','terpakai') AND pb.waktu_bayar BETWEEN ? AND ?{$w}
             ORDER BY pb.waktu_bayar",
            $p
        );
    }

    /** Ringkasan per wisata: pendapatan, tiket, pesanan, porsi online/loket. */
    public function ringkasanPerWisata(string $dari, string $sampai, ?int $idWisata = null): array
    {
        $p = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
        $w = '';
        if ($idWisata) { $w = ' AND w.id_wisata = ?'; $p[] = $idWisata; }
        return $this->fetchAll(
            "SELECT w.id_wisata, w.nama_wisata, w.slug,
                    COUNT(ps.id_pesanan) AS jumlah_pesanan,
                    COALESCE(SUM(ps.jumlah_tiket), 0) AS jumlah_tiket,
                    COALESCE(SUM(ps.total_harga), 0) AS pendapatan,
                    COALESCE(SUM(CASE WHEN ps.kanal = 'online' THEN ps.total_harga END), 0) AS pendapatan_online,
                    COALESCE(SUM(CASE WHEN ps.kanal = 'loket' THEN ps.total_harga END), 0) AS pendapatan_loket,
                    COALESCE(SUM(CASE WHEN ps.kanal = 'online' THEN ps.jumlah_tiket END), 0) AS tiket_online,
                    COALESCE(SUM(CASE WHEN ps.kanal = 'loket' THEN ps.jumlah_tiket END), 0) AS tiket_loket
             FROM wisata w
             LEFT JOIN pesanan ps ON ps.id_wisata = w.id_wisata AND ps.status_pesanan IN ('lunas','terpakai')
                AND EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.id_pesanan = ps.id_pesanan AND pb.status_bayar = 'berhasil'
                            AND pb.waktu_bayar BETWEEN ? AND ?)
             WHERE 1=1{$w}
             GROUP BY w.id_wisata, w.nama_wisata, w.slug ORDER BY w.id_wisata",
            $p
        );
    }

    /**
     * Data grafik EIS: penjualan (Rp) & tiket terjual per wisata per hari/bulan,
     * serta jumlah pengunjung masuk (tiket dipindai).
     */
    public function grafik(string $periode, string $dari, string $sampai, ?int $idWisata = null): array
    {
        $fmt = $periode === 'bulanan' ? '%Y-%m' : '%Y-%m-%d';
        $p = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
        $w = '';
        if ($idWisata) { $w = ' AND ps.id_wisata = ?'; $p[] = $idWisata; }

        $jual = $this->fetchAll(
            "SELECT DATE_FORMAT(pb.waktu_bayar, '{$fmt}') AS label, ps.id_wisata,
                    SUM(ps.total_harga) AS pendapatan, SUM(ps.jumlah_tiket) AS tiket
             FROM pesanan ps JOIN pembayaran pb ON pb.id_pesanan = ps.id_pesanan AND pb.status_bayar = 'berhasil'
             WHERE ps.status_pesanan IN ('lunas','terpakai') AND pb.waktu_bayar BETWEEN ? AND ?{$w}
             GROUP BY label, ps.id_wisata",
            $p
        );
        $masuk = $this->fetchAll(
            "SELECT DATE_FORMAT(t.waktu_masuk, '{$fmt}') AS label, ps.id_wisata, COUNT(*) AS pengunjung
             FROM tiket t JOIN pesanan ps ON ps.id_pesanan = t.id_pesanan
             WHERE t.status_tiket = 'terpakai' AND t.waktu_masuk BETWEEN ? AND ?{$w}
             GROUP BY label, ps.id_wisata",
            $p
        );
        return ['jual' => $jual, 'masuk' => $masuk];
    }

    /** Angka ringkas untuk dashboard admin pada satu tanggal. */
    public function statistikHari(string $tanggal): array
    {
        $r = $this->fetch(
            "SELECT COALESCE(SUM(ps.total_harga),0) pendapatan, COALESCE(SUM(ps.jumlah_tiket),0) tiket, COUNT(*) pesanan
             FROM pesanan ps JOIN pembayaran pb ON pb.id_pesanan = ps.id_pesanan AND pb.status_bayar = 'berhasil'
             WHERE ps.status_pesanan IN ('lunas','terpakai') AND DATE(pb.waktu_bayar) = ?",
            [$tanggal]
        );
        $r['menunggu'] = (int) $this->fetch("SELECT COUNT(*) n FROM pesanan WHERE status_pesanan = 'menunggu_bayar'")['n'];
        $r['masuk'] = (int) $this->fetch("SELECT COUNT(*) n FROM tiket WHERE status_tiket = 'terpakai' AND DATE(waktu_masuk) = ?", [$tanggal])['n'];
        $r['kunjungan'] = (int) $this->fetch(
            "SELECT COALESCE(SUM(jumlah_tiket),0) n FROM pesanan WHERE status_pesanan IN ('lunas','terpakai') AND tanggal_kunjungan = ?",
            [$tanggal]
        )['n'];
        return $r;
    }

    /** Ringkasan per wisata untuk tanggal kunjungan tertentu (dashboard). */
    public function kunjunganPerWisata(string $tanggal): array
    {
        return $this->fetchAll(
            "SELECT w.id_wisata, w.nama_wisata, w.slug, w.status, k.kuota_total, k.kuota_terpakai,
                    (SELECT COALESCE(SUM(ps.jumlah_tiket),0) FROM pesanan ps WHERE ps.id_wisata = w.id_wisata
                        AND ps.tanggal_kunjungan = ? AND ps.status_pesanan IN ('lunas','terpakai')) AS tiket_lunas,
                    (SELECT COUNT(*) FROM tiket t JOIN pesanan ps ON ps.id_pesanan = t.id_pesanan WHERE ps.id_wisata = w.id_wisata
                        AND ps.tanggal_kunjungan = ? AND t.status_tiket = 'terpakai') AS sudah_masuk
             FROM wisata w LEFT JOIN kuota_harian k ON k.id_wisata = w.id_wisata AND k.tanggal = ?
             ORDER BY w.id_wisata",
            [$tanggal, $tanggal, $tanggal]
        );
    }

    public function terbaru(int $limit = 8): array
    {
        return $this->fetchAll(
            "SELECT ps.*, w.nama_wisata, w.slug FROM pesanan ps JOIN wisata w ON w.id_wisata = ps.id_wisata
             ORDER BY ps.created_at DESC LIMIT " . (int) $limit
        );
    }
}
