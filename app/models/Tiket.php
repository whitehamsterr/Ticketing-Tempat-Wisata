<?php
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class Tiket extends Model
{
    /** Terbitkan e-tiket: satu tiket per orang dengan kode QR acak dan unik (BR-05). */
    public function terbitkan(int $idPesanan, int $jumlah): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO tiket (id_pesanan, kode_qr, status_tiket, waktu_terbit) VALUES (?, ?, 'belum_terpakai', NOW())"
        );
        for ($i = 0; $i < $jumlah; $i++) {
            // 80 bit acak (kriptografis) -> praktis tidak bisa ditebak; UNIQUE index menjamin tidak ganda
            for ($coba = 0; $coba < 5; $coba++) {
                try {
                    $stmt->execute([$idPesanan, self::kodeAcak()]);
                    break;
                } catch (PDOException $e) {
                    if ($e->errorInfo[1] != 1062 || $coba === 4) throw $e;
                }
            }
        }
    }

    public static function kodeAcak(): string
    {
        return 'TKT-' . strtoupper(bin2hex(random_bytes(10)));
    }

    /** Gambar QR (SVG data URI) dari kode tiket. */
    public static function generateQr(string $kode): string
    {
        if (!class_exists(QRCode::class)) {
            return '';
        }
        $options = new QROptions([
            'outputType'   => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel'     => QRCode::ECC_M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => true,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
        ]);
        return (new QRCode($options))->render($kode);
    }

    /** Gambar QR PNG (data URI) untuk PDF. */
    public static function generateQrPng(string $kode): string
    {
        if (!class_exists(QRCode::class) || !extension_loaded('gd')) {
            return '';
        }
        $options = new QROptions([
            'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel'     => QRCode::ECC_M,
            'scale'        => 8,
            'quietzoneSize' => 2,
            'outputBase64' => true,
        ]);
        return (new QRCode($options))->render($kode);
    }

    public function getByPesanan(int $idPesanan): array
    {
        return $this->fetchAll(
            'SELECT t.*, u.nama AS nama_petugas FROM tiket t LEFT JOIN pengguna u ON u.id_pengguna = t.id_petugas
             WHERE t.id_pesanan = ? ORDER BY t.id_tiket',
            [$idPesanan]
        );
    }

    /** Tandai satu tiket terpakai. Dipanggil di dalam transaksi validasi. */
    public function tandaiTerpakai(int $idTiket, int $idPetugas): void
    {
        $this->query(
            "UPDATE tiket SET status_tiket = 'terpakai', waktu_masuk = NOW(), id_petugas = ? WHERE id_tiket = ? AND status_tiket = 'belum_terpakai'",
            [$idPetugas, $idTiket]
        );
    }
}
