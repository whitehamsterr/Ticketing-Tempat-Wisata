<?php
if (Auth::is('pengunjung')) {
    $langkahAktif = 3;
    echo '<div class="no-print">';
    require BASE_PATH . '/app/views/partials/stepper.php';
    echo '</div>';
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h1 class="headline-lg mb-0">E-tiket <?= e($p['kode_pesanan']) ?></h1>
        <p class="body-sm text-muted-twp mb-0">Tunjukkan kode QR di bawah kepada petugas gerbang saat masuk.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('/tiket/' . $p['kode_pesanan'] . '/unduh')) ?>" class="btn btn-primary">Unduh e-tiket (PDF)</a>
        <button type="button" class="btn btn-outline-primary" onclick="window.print()">Cetak e-tiket</button>
    </div>
</div>

<div class="card p-3 p-md-4 mb-4">
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="body-sm text-muted-twp">Wisata</div>
            <div class="fw-semibold d-flex align-items-center gap-2">
                <span class="wisata-dot dot-<?= e(aksen_wisata($p['slug'])) ?>"></span>
                <span><?= e($p['nama_wisata']) ?></span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="body-sm text-muted-twp">Tanggal kunjungan</div>
            <div class="fw-semibold"><?= e(tanggal_panjang($p['tanggal_kunjungan'], true)) ?></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="body-sm text-muted-twp">Pemesan / pembeli</div>
            <div class="fw-semibold"><?= e($p['nama_pembeli']) ?></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="body-sm text-muted-twp">Status pesanan</div>
            <div><?= badge_status($p['status_pesanan']) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($tiket as $i => $t): ?>
    <div class="col-12 col-md-6">
        <div class="ticket-card text-center h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="label-lg">Tiket <?= $i + 1 ?> dari <?= count($tiket) ?></span>
                    <?= badge_status($t['status_tiket']) ?>
                </div>
                <div class="qr-box mb-3">
                    <?php if ($t['qr_svg']): ?>
                        <img src="<?= e($t['qr_svg']) ?>" alt="Kode QR <?= e($t['kode_qr']) ?>">
                    <?php endif; ?>
                </div>
                <div class="fw-bold tnum mb-1" style="letter-spacing: 0.04em;"><?= e($t['kode_qr']) ?></div>
            </div>
            <div class="body-sm text-muted-twp border-top pt-2 mt-2">
                <?= e($p['nama_wisata']) ?> &middot; <?= e(tanggal_panjang($p['tanggal_kunjungan'])) ?>
                <?php if ($t['waktu_masuk']): ?>
                    <br>Dipindai: <?= e(waktu_pendek($t['waktu_masuk'])) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="mt-4 no-print">
    <?php if (Auth::is('admin')): ?>
        <a href="<?= e(url('/admin/loket')) ?>" class="btn btn-outline-primary">Kembali ke loket</a>
        <a href="<?= e(url('/admin/pesanan/' . $p['kode_pesanan'])) ?>" class="btn btn-outline-primary">Detail pesanan</a>
    <?php else: ?>
        <a href="<?= e(url('/pesanan')) ?>" class="btn btn-outline-primary">Lihat semua pesanan</a>
    <?php endif; ?>
</div>
