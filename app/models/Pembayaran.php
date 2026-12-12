<?php
/**
 * Pembayaran (simulasi, BR-10). Struktur data sudah siap bila nanti diganti payment gateway asli:
 * cukup ganti simulasiBayar() dengan pemanggilan API gateway dan callback-nya ke prosesBayar().
 */
class Pembayaran extends Model
{
    public const METODE_ONLINE = ['qris', 'transfer', 'e-wallet'];
    public const METODE_LOKET = ['tunai', 'qris'];

    /** Simulasi respons gateway. Di versi ini hasil ditentukan oleh tombol yang ditekan. */
    public function simulasiBayar(bool $berhasil = true): bool
    {
        return $berhasil;
    }

    /**
     * Proses pembayaran satu pesanan dalam satu transaksi.
     * Berhasil: pesanan lunas + e-tiket terbit sebanyak jumlah tiket (FR-07, BR-05).
     * Gagal: pesanan batal + kuota kembali (9.1, 9.2).
     * @throws DomainException
     */
    public function prosesBayar(string $kodePesanan, string $metode, bool $berhasil): array
    {
        $this->db->beginTransaction();
        try {
            $p = $this->fetch('SELECT * FROM pesanan WHERE kode_pesanan = ? FOR UPDATE', [$kodePesanan]);
            if (!$p) throw new DomainException('Pesanan tidak ditemukan.');
            if ($p['status_pesanan'] !== 'menunggu_bayar') {
                throw new DomainException('Pesanan ini sudah ' . strtolower(label_status($p['status_pesanan'])) . ', tidak bisa dibayar lagi.');
            }

            $kuota = new KuotaHarian();
            if ($p['batas_bayar'] && strtotime($p['batas_bayar']) < time()) {
                $this->query("UPDATE pesanan SET status_pesanan = 'kedaluwarsa' WHERE id_pesanan = ?", [$p['id_pesanan']]);
                $kuota->kembalikanKuota((int) $p['id_wisata'], $p['tanggal_kunjungan'], (int) $p['jumlah_tiket']);
                $this->db->commit();
                throw new DomainException('Batas waktu pembayaran sudah lewat. Pesanan kedaluwarsa, silakan pesan ulang.');
            }

            $ref = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
            $this->query(
                'INSERT INTO pembayaran (id_pesanan, metode, status_bayar, jumlah, kode_referensi, waktu_bayar) VALUES (?, ?, ?, ?, ?, NOW())',
                [$p['id_pesanan'], $metode, $berhasil ? 'berhasil' : 'gagal', $p['total_harga'], $ref]
            );

            if ($berhasil) {
                $this->query("UPDATE pesanan SET status_pesanan = 'lunas' WHERE id_pesanan = ?", [$p['id_pesanan']]);
                (new Tiket())->terbitkan((int) $p['id_pesanan'], (int) $p['jumlah_tiket']);
            } else {
                $this->query("UPDATE pesanan SET status_pesanan = 'batal' WHERE id_pesanan = ?", [$p['id_pesanan']]);
                $kuota->kembalikanKuota((int) $p['id_wisata'], $p['tanggal_kunjungan'], (int) $p['jumlah_tiket']);
            }
            $this->db->commit();
            return ['berhasil' => $berhasil, 'kode_referensi' => $ref];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
