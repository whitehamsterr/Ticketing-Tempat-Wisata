<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1F2933; margin: 18px; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #1B5E20; }
        .muted { color: #52606D; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #D5DAD3; padding: 5px 6px; }
        th { background-color: #F6F7F4; text-align: left; font-size: 9px; text-transform: uppercase; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan &mdash; <?= e(config('app_name')) ?></h1>
    <div class="muted">Wisata: <?= e($namaWisata) ?> | Periode: <?= e(tanggal_panjang($dari)) ?> s.d. <?= e(tanggal_panjang($sampai)) ?> | Dicetak: <?= e(waktu_pendek(date('Y-m-d H:i:s'))) ?></div>

    <table>
        <thead>
            <tr>
                <th>Wisata</th>
                <th class="num">Pesanan</th>
                <th class="num">Tiket online</th>
                <th class="num">Tiket loket</th>
                <th class="num">Total tiket</th>
                <th class="num">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            <?php $totP = 0; $totT = 0; foreach ($ringkasan as $r): $totP += $r['pendapatan']; $totT += $r['jumlah_tiket']; ?>
            <tr>
                <td><?= e($r['nama_wisata']) ?></td>
                <td class="num"><?= angka($r['jumlah_pesanan']) ?></td>
                <td class="num"><?= angka($r['tiket_online']) ?></td>
                <td class="num"><?= angka($r['tiket_loket']) ?></td>
                <td class="num"><?= angka($r['jumlah_tiket']) ?></td>
                <td class="num"><?= e(rupiah($r['pendapatan'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <th colspan="4">Total keseluruhan</th>
                <th class="num"><?= angka($totT) ?></th>
                <th class="num"><?= e(rupiah($totP)) ?></th>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu bayar</th>
                <th>Kode pesanan</th>
                <th>Pembeli</th>
                <th>Kanal</th>
                <th>Metode</th>
                <th>Wisata</th>
                <th>Kunjungan</th>
                <th class="num">Tiket</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($baris as $i => $b): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e(waktu_pendek($b['waktu_bayar'])) ?></td>
                <td><?= e($b['kode_pesanan']) ?></td>
                <td><?= e($b['nama_pembeli']) ?></td>
                <td><?= $b['kanal'] === 'loket' ? 'Loket' : 'Online' ?></td>
                <td><?= e(label_metode($b['metode'])) ?></td>
                <td><?= e($b['nama_wisata']) ?></td>
                <td><?= e(tanggal_pendek($b['tanggal_kunjungan'])) ?></td>
                <td class="num"><?= (int) $b['jumlah_tiket'] ?></td>
                <td class="num"><?= e(rupiah($b['total_harga'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
