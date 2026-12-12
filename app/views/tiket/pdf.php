<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1F2933; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: #1B5E20; }
        .muted { color: #52606D; font-size: 11px; }
        .summary { border: 1px solid #D5DAD3; padding: 12px; margin: 14px 0 18px; }
        .summary table { width: 100%; border-collapse: collapse; }
        .summary td { padding: 3px 6px; vertical-align: top; }
        .ticket { border: 1px solid #1F2933; padding: 16px; margin-bottom: 14px; page-break-inside: avoid; }
        .ticket-head { width: 100%; border-bottom: 1px solid #D5DAD3; padding-bottom: 8px; margin-bottom: 12px; }
        .qr-wrap { text-align: center; margin: 10px 0; }
        .qr-wrap img { width: 200px; height: 200px; }
        .kode { font-size: 13px; font-weight: bold; letter-spacing: 1px; text-align: center; }
    </style>
</head>
<body>
    <h1><?= e(config('app_name')) ?> &mdash; E-tiket</h1>
    <div class="muted">Kode pesanan: <?= e($p['kode_pesanan']) ?> &middot; Dicetak <?= e(waktu_pendek(date('Y-m-d H:i:s'))) ?></div>

    <div class="summary">
        <table>
            <tr>
                <td width="24%" class="muted">Wisata</td>
                <td width="26%"><strong><?= e($p['nama_wisata']) ?></strong></td>
                <td width="24%" class="muted">Tanggal kunjungan</td>
                <td width="26%"><strong><?= e(tanggal_panjang($p['tanggal_kunjungan'], true)) ?></strong></td>
            </tr>
            <tr>
                <td class="muted">Nama pembeli</td>
                <td><?= e($p['nama_pembeli']) ?></td>
                <td class="muted">Jumlah / total</td>
                <td><?= (int) $p['jumlah_tiket'] ?> tiket (<?= e(rupiah($p['total_harga'])) ?>)</td>
            </tr>
        </table>
    </div>

    <?php foreach ($tiket as $i => $t): ?>
    <div class="ticket">
        <table class="ticket-head">
            <tr>
                <td><strong>Tiket <?= $i + 1 ?> dari <?= count($tiket) ?></strong></td>
                <td align="right" class="muted">Status: <?= e(label_status($t['status_tiket'])) ?></td>
            </tr>
        </table>
        <div class="qr-wrap">
            <?php if (!empty($t['qr_img'])): ?>
                <img src="<?= $t['qr_img'] ?>" alt="QR <?= e($t['kode_qr']) ?>">
            <?php endif; ?>
        </div>
        <div class="kode"><?= e($t['kode_qr']) ?></div>
        <div class="muted" style="text-align: center; margin-top: 6px;">
            Satu tiket berlaku untuk satu orang dan hanya dapat dipindai satu kali di gerbang <?= e($p['nama_wisata']) ?>.
        </div>
    </div>
    <?php endforeach; ?>
</body>
</html>
