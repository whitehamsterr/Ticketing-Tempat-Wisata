<?php
class KuotaHarian extends Model
{
    public function get(int $idWisata, string $tanggal): ?array
    {
        return $this->fetch('SELECT * FROM kuota_harian WHERE id_wisata = ? AND tanggal = ?', [$idWisata, $tanggal]);
    }

    /** Kuota per tanggal dalam rentang, di-key berdasarkan tanggal (Y-m-d). */
    public function getRange(int $idWisata, string $dari, string $sampai): array
    {
        $rows = $this->fetchAll(
            'SELECT * FROM kuota_harian WHERE id_wisata = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal',
            [$idWisata, $dari, $sampai]
        );
        $out = [];
        foreach ($rows as $r) {
            $r['sisa'] = (int) $r['kuota_total'] - (int) $r['kuota_terpakai'];
            $out[$r['tanggal']] = $r;
        }
        return $out;
    }

    public static function hitungSisa(?array $kuota): int
    {
        return $kuota ? max(0, (int) $kuota['kuota_total'] - (int) $kuota['kuota_terpakai']) : 0;
    }

    /** Cek tanpa mengunci (untuk tampilan). Tanggal tanpa kuota = belum dibuka (BR-02). */
    public function cekKetersediaan(int $idWisata, string $tanggal, int $jumlah): bool
    {
        return self::hitungSisa($this->get($idWisata, $tanggal)) >= $jumlah;
    }

    /**
     * Tahan kuota dengan penguncian baris (SELECT ... FOR UPDATE).
     * HARUS dipanggil di dalam transaksi database yang sudah dimulai.
     * @throws DomainException jika kuota belum dibuka atau tidak cukup
     */
    public function tahanKuota(int $idWisata, string $tanggal, int $jumlah): void
    {
        $k = $this->fetch(
            'SELECT * FROM kuota_harian WHERE id_wisata = ? AND tanggal = ? FOR UPDATE',
            [$idWisata, $tanggal]
        );
        if (!$k) {
            throw new DomainException('Tanggal ini belum dibuka untuk pemesanan. Pilih tanggal lain.');
        }
        $sisa = self::hitungSisa($k);
        if ($sisa < $jumlah) {
            throw new DomainException($sisa > 0
                ? "Kuota tanggal ini tidak cukup (sisa {$sisa} tiket). Pilih tanggal lain atau kurangi jumlah tiket."
                : 'Kuota tanggal ini sudah habis. Pilih tanggal lain.');
        }
        $this->query('UPDATE kuota_harian SET kuota_terpakai = kuota_terpakai + ? WHERE id_kuota = ?', [$jumlah, $k['id_kuota']]);
    }

    /** Kembalikan kuota saat pesanan batal atau kedaluwarsa (BR-03). */
    public function kembalikanKuota(int $idWisata, string $tanggal, int $jumlah): void
    {
        $this->query(
            'UPDATE kuota_harian SET kuota_terpakai = GREATEST(CAST(kuota_terpakai AS SIGNED) - ?, 0) WHERE id_wisata = ? AND tanggal = ?',
            [$jumlah, $idWisata, $tanggal]
        );
    }

    /**
     * Buat atau ubah kuota satu tanggal (FR-11, 9.4).
     * Kuota baru tidak boleh lebih kecil dari kuota yang sudah terpakai.
     * @throws DomainException
     */
    public function aturKuota(int $idWisata, string $tanggal, int $total): void
    {
        $ownTx = !$this->db->inTransaction();
        if ($ownTx) $this->db->beginTransaction();
        try {
            $k = $this->fetch('SELECT * FROM kuota_harian WHERE id_wisata = ? AND tanggal = ? FOR UPDATE', [$idWisata, $tanggal]);
            if ($k) {
                if ($total < (int) $k['kuota_terpakai']) {
                    throw new DomainException('Kuota ' . tanggal_pendek($tanggal) . " tidak boleh kurang dari {$k['kuota_terpakai']} tiket yang sudah terpakai.");
                }
                $this->query('UPDATE kuota_harian SET kuota_total = ? WHERE id_kuota = ?', [$total, $k['id_kuota']]);
            } else {
                $this->query('INSERT INTO kuota_harian (id_wisata, tanggal, kuota_total, kuota_terpakai) VALUES (?, ?, ?, 0)', [$idWisata, $tanggal, $total]);
            }
            if ($ownTx) $this->db->commit();
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Hapus kuota tanggal yang belum terpakai sama sekali (menutup tanggal). */
    public function tutupTanggal(int $idWisata, string $tanggal): bool
    {
        return $this->query(
            'DELETE FROM kuota_harian WHERE id_wisata = ? AND tanggal = ? AND kuota_terpakai = 0',
            [$idWisata, $tanggal]
        )->rowCount() > 0;
    }
}
