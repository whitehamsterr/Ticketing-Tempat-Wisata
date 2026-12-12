<?php
echo "\xEF\xBB\xBF"; // UTF-8 BOM agar Excel membaca huruf dengan benar
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="utf-8"></head>
<body>
    <h3>Laporan Penjualan <?= e(config('app_name')) ?></h3>
    <p>Wisata: <?= e($namaWisata) ?> | Periode: <?= e(tanggal_pendek($dari)) ?> s.d. <?= e(tanggal_pendek($sampai)) ?></p>

    <table border="1" cellspacing="0" cellpadding="4">
        <tr>
            <th>Wisata</th>
            <th>Jumlah pesanan</th>
            <th>Tiket online</th>
            <th>Tiket loket</th>
            <th>Total tiket</th>
            <th>Pendapatan (Rp)</th>
        </tr>
        <?php foreach ($ringkasan as $r): ?>
        <tr>
            <td><?= e($r['nama_wisata']) ?></td>
            <td><?= (int) $r['jumlah_pesanan'] ?></td>
            <td><?= (int) $r['tiket_online'] ?></td>
            <td><?= (int) $r['tiket_loket'] ?></td>
            <td><?= (int) $r['jumlah_tiket'] ?></td>
            <td><?= (int) $r['pendapatan'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <br>
    <table border="1" cellspacing="0" cellpadding="4">
        <tr>
            <th>No</th>
            <th>Waktu bayar</th>
            <th>Kode pesanan</th>
            <th>Nama pembeli</th>
            <th>Kanal</th>
            <th>Metode</th>
            <th>Wisata</th>
            <th>Tanggal kunjungan</th>
            <th>Jumlah tiket</th>
            <th>Total (Rp)</th>
        </tr>
        <?php foreach ($baris as $i => $b): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($b['waktu_bayar']) ?></td>
            <td><?= e($b['kode_pesanan']) ?></td>
            <td><?= e($b['nama_pembeli']) ?></td>
            <td><?= $b['kanal'] === 'loket' ? 'Loket' : 'Online' ?></td>
            <td><?= e(label_metode($b['metode'])) ?></td>
            <td><?= e($b['nama_wisata']) ?></td>
            <td><?= e($b['tanggal_kunjungan']) ?></td>
            <td><?= (int) $b['jumlah_tiket'] ?></td>
            <td><?= (int) $b['total_harga'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
