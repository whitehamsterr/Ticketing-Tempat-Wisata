<?php
class Wisata extends Model
{
    /** Daftar wisata. $hanyaAktif = true untuk halaman publik. Sertakan kuota hari ini. */
    public function getDaftar(bool $hanyaAktif = true, ?string $tanggal = null): array
    {
        $tanggal = $tanggal ?? today();
        $sql = 'SELECT w.*, k.kuota_total, k.kuota_terpakai, (k.kuota_total - k.kuota_terpakai) AS sisa_kuota
                FROM wisata w
                LEFT JOIN kuota_harian k ON k.id_wisata = w.id_wisata AND k.tanggal = ?'
            . ($hanyaAktif ? " WHERE w.status = 'aktif'" : '')
            . ' ORDER BY w.id_wisata';
        return $this->fetchAll($sql, [$tanggal]);
    }

    public function getDetail(int $id): ?array
    {
        return $this->fetch('SELECT * FROM wisata WHERE id_wisata = ?', [$id]);
    }

    /** Tambah (id null) atau ubah data wisata (FR-10, FR-11). */
    public function simpan(array $d, ?int $id = null): int
    {
        $params = [$d['nama_wisata'], $d['deskripsi'], $d['lokasi'], $d['jam_buka'], $d['jam_tutup'], $d['harga_tiket'], $d['status']];
        if ($id === null) {
            $this->query(
                'INSERT INTO wisata (nama_wisata, deskripsi, lokasi, jam_buka, jam_tutup, harga_tiket, status, slug, foto)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [...$params, $d['slug'], $d['foto'] ?? '']
            );
            return (int) $this->db->lastInsertId();
        }
        $this->query(
            'UPDATE wisata SET nama_wisata = ?, deskripsi = ?, lokasi = ?, jam_buka = ?, jam_tutup = ?, harga_tiket = ?, status = ?'
            . (isset($d['foto']) ? ', foto = ?' : '') . ' WHERE id_wisata = ?',
            isset($d['foto']) ? [...$params, $d['foto'], $id] : [...$params, $id]
        );
        return $id;
    }

    /** Ubah harga saja. Pesanan lama tetap memakai total yang tersimpan (BR-08). */
    public function ubahHarga(int $id, float $harga): bool
    {
        return $this->query('UPDATE wisata SET harga_tiket = ? WHERE id_wisata = ?', [$harga, $id])->rowCount() > 0;
    }

    public function slugAda(string $slug): bool
    {
        return (bool) $this->fetch('SELECT 1 FROM wisata WHERE slug = ?', [$slug]);
    }
}
