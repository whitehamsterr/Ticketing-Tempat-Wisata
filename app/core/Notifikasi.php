<?php
/**
 * Notifikasi konfirmasi pembelian (FR-19).
 * Mode 'log' (bawaan): isi email disimpan ke storage/logs/notifikasi.log (simulasi).
 * Mode 'mail': dikirim lewat mail() PHP, misalnya ke Mailpit bawaan Laragon.
 */
class Notifikasi
{
    public static function konfirmasiPembelian(array $pesanan, array $tiket): bool
    {
        $email = $pesanan['email'] ?? null;
        if (!$email) {
            return false; // pembeli loket tanpa akun: e-tiket dicetak
        }
        $subjek = 'E-tiket ' . $pesanan['nama_wisata'] . ' - ' . $pesanan['kode_pesanan'];
        $baris = [
            'Halo ' . $pesanan['nama_pembeli'] . ',',
            '',
            'Pembayaran pesanan kamu sudah kami terima. Berikut ringkasannya:',
            'Kode pesanan     : ' . $pesanan['kode_pesanan'],
            'Wisata           : ' . $pesanan['nama_wisata'],
            'Tanggal kunjungan: ' . tanggal_panjang($pesanan['tanggal_kunjungan'], true),
            'Jumlah tiket     : ' . $pesanan['jumlah_tiket'],
            'Total            : ' . rupiah($pesanan['total_harga']),
            '',
            'Tunjukkan kode QR e-tiket di gerbang masuk. E-tiket bisa dibuka kapan saja di:',
            url('/tiket/' . $pesanan['kode_pesanan']),
            '',
            'Kode tiket:',
        ];
        foreach ($tiket as $i => $t) {
            $baris[] = '  ' . ($i + 1) . '. ' . $t['kode_qr'];
        }
        $baris[] = '';
        $baris[] = 'Terima kasih, sampai jumpa di ' . $pesanan['nama_wisata'] . '.';
        $isi = implode("\n", $baris);

        if (config('notifikasi') === 'mail') {
            $headers = 'From: ' . config('mail_from') . "\r\nContent-Type: text/plain; charset=UTF-8";
            if (@mail($email, $subjek, $isi, $headers)) {
                return true;
            }
        }
        $log = '[' . date('Y-m-d H:i:s') . "] Kepada: {$email} (WA: " . ($pesanan['no_hp'] ?? '-') . ")\nSubjek: {$subjek}\n{$isi}\n" . str_repeat('-', 60) . "\n";
        return (bool) @file_put_contents(BASE_PATH . '/storage/logs/notifikasi.log', $log, FILE_APPEND);
    }
}
