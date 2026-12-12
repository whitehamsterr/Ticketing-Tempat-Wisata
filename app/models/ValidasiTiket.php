<?php
/**
 * Validasi tiket di gerbang (FR-08, BR-06) beserta log setiap pemindaian.
 */
class ValidasiTiket extends Model
{
    /** Ambil kode tiket dari teks hasil pindai (QR bisa berisi kode saja). */
    public static function scan(string $teks): string
    {
        $teks = strtoupper(trim($teks));
        if (preg_match('/TKT-[0-9A-F]{20}/', $teks, $m)) {
            return $m[0];
        }
        return substr($teks, 0, 100);
    }

    /**
     * Periksa syarat tiket lalu tandai terpakai bila sah. Semua di dalam transaksi
     * dengan penguncian baris tiket, sehingga tiket yang sama tidak bisa lolos dua kali
     * walaupun dipindai bersamaan di dua HP.
     *
     * @return array ['valid'=>bool, 'pesan'=>string, 'alasan'=>?string, 'tiket'=>?array]
     */
    public function validasi(string $kode, array $petugas): array
    {
        $idPetugas = (int) $petugas['id_pengguna'];
        $idWisataTugas = (int) $petugas['id_wisata_tugas'];

        $this->db->beginTransaction();
        try {
            $t = $this->fetch(
                'SELECT t.*, ps.kode_pesanan, ps.id_pesanan, ps.id_wisata, ps.tanggal_kunjungan, ps.status_pesanan,
                        ps.nama_pembeli, ps.jumlah_tiket, w.nama_wisata
                 FROM tiket t JOIN pesanan ps ON ps.id_pesanan = t.id_pesanan JOIN wisata w ON w.id_wisata = ps.id_wisata
                 WHERE t.kode_qr = ? FOR UPDATE',
                [$kode]
            );

            $alasan = null;
            if (!$t) {
                $alasan = 'Tiket tidak ditemukan.';
            } elseif ((int) $t['id_wisata'] !== $idWisataTugas) {
                $alasan = 'Bukan untuk wisata ini. Tiket ini untuk ' . $t['nama_wisata'] . '.';
            } elseif ($t['tanggal_kunjungan'] !== today()) {
                $alasan = 'Bukan untuk tanggal ini. Tiket berlaku ' . tanggal_panjang($t['tanggal_kunjungan']) . '.';
            } elseif ($t['status_tiket'] === 'terpakai') {
                $alasan = 'Sudah terpakai pada ' . jam($t['waktu_masuk']) . '.';
            } elseif (!in_array($t['status_pesanan'], ['lunas', 'terpakai'], true) || $t['status_tiket'] === 'batal') {
                $alasan = $t['status_pesanan'] === 'batal' || $t['status_tiket'] === 'batal'
                    ? 'Pesanan sudah dibatalkan.'
                    : 'Pesanan belum lunas.';
            }

            if ($alasan === null) {
                (new Tiket())->tandaiTerpakai((int) $t['id_tiket'], $idPetugas);
                // Jika semua tiket dalam pesanan sudah dipindai -> pesanan terpakai (BR-04)
                $sisa = (int) $this->fetch(
                    "SELECT COUNT(*) n FROM tiket WHERE id_pesanan = ? AND status_tiket = 'belum_terpakai'",
                    [$t['id_pesanan']]
                )['n'];
                if ($sisa === 0) {
                    $this->query("UPDATE pesanan SET status_pesanan = 'terpakai' WHERE id_pesanan = ?", [$t['id_pesanan']]);
                }
                $t['sisa_belum_masuk'] = $sisa;
            }

            $this->catatLog($t['id_tiket'] ?? null, $idPetugas, $kode, $alasan === null, $alasan ?? 'Tiket valid, silakan masuk');
            $this->db->commit();

            return [
                'valid'  => $alasan === null,
                'pesan'  => $alasan === null ? 'Tiket valid, silakan masuk' : 'Tiket ditolak',
                'alasan' => $alasan,
                'tiket'  => $t,
                'kode'   => $kode,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function catatLog(?int $idTiket, int $idPetugas, string $kode, bool $valid, string $keterangan): void
    {
        $this->query(
            'INSERT INTO validasi_tiket (id_tiket, id_petugas, kode_dipindai, hasil, keterangan, waktu_scan) VALUES (?, ?, ?, ?, ?, NOW())',
            [$idTiket, $idPetugas, $kode === '' ? '-' : $kode, $valid ? 'valid' : 'ditolak', mb_substr($keterangan, 0, 150)]
        );
    }

    public function riwayatHariIni(int $idPetugas, int $limit = 10): array
    {
        return $this->fetchAll(
            'SELECT v.*, ps.nama_pembeli FROM validasi_tiket v
             LEFT JOIN tiket t ON t.id_tiket = v.id_tiket LEFT JOIN pesanan ps ON ps.id_pesanan = t.id_pesanan
             WHERE v.id_petugas = ? AND DATE(v.waktu_scan) = CURDATE() ORDER BY v.id_validasi DESC LIMIT ' . (int) $limit,
            [$idPetugas]
        );
    }

    public function ringkasHariIni(int $idPetugas, int $idWisata): array
    {
        $masuk = (int) $this->fetch(
            "SELECT COUNT(*) n FROM tiket t JOIN pesanan ps ON ps.id_pesanan = t.id_pesanan
             WHERE ps.id_wisata = ? AND t.status_tiket = 'terpakai' AND DATE(t.waktu_masuk) = CURDATE()",
            [$idWisata]
        )['n'];
        $harapan = (int) $this->fetch(
            "SELECT COALESCE(SUM(jumlah_tiket),0) n FROM pesanan WHERE id_wisata = ? AND tanggal_kunjungan = CURDATE()
             AND status_pesanan IN ('lunas','terpakai')",
            [$idWisata]
        )['n'];
        $ditolak = (int) $this->fetch(
            "SELECT COUNT(*) n FROM validasi_tiket WHERE id_petugas = ? AND hasil = 'ditolak' AND DATE(waktu_scan) = CURDATE()",
            [$idPetugas]
        )['n'];
        return compact('masuk', 'harapan', 'ditolak');
    }
}
