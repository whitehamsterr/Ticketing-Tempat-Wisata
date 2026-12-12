<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="headline-lg mb-0">Pesanan saya</h1>
    <a href="<?= e(url('/pesan')) ?>" class="btn btn-primary">Pesan tiket baru</a>
</div>

<?php if (!$pesanan): ?>
<div class="card p-4">
    <p class="mb-3 text-muted-twp">Belum ada pesanan. Pilih wisata dan tanggal untuk memesan tiket.</p>
    <div>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary">Lihat daftar wisata</a>
    </div>
</div>
<?php else: ?>
<div class="d-flex flex-column gap-3">
    <?php foreach ($pesanan as $p): ?>
    <div class="card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
                <div class="body-sm text-muted-twp tnum mb-1"><?= e($p['kode_pesanan']) ?></div>
                <h2 class="headline-md mb-0 d-flex align-items-center gap-2">
                    <span class="wisata-dot dot-<?= e(aksen_wisata($p['slug'])) ?>"></span>
                    <span><?= e($p['nama_wisata']) ?></span>
                </h2>
            </div>
            <?= badge_status($p['status_pesanan']) ?>
        </div>

        <div class="row g-2 body-sm my-2">
            <div class="col-6 col-md-3">
                <span class="text-muted-twp d-block">Tanggal kunjungan</span>
                <span class="fw-semibold"><?= e(tanggal_pendek($p['tanggal_kunjungan'])) ?></span>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted-twp d-block">Jumlah tiket</span>
                <span class="fw-semibold tnum"><?= (int) $p['jumlah_tiket'] ?> tiket</span>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted-twp d-block">Total bayar</span>
                <span class="fw-semibold tnum"><?= e(rupiah($p['total_harga'])) ?></span>
            </div>
            <div class="col-6 col-md-3">
                <span class="text-muted-twp d-block">Waktu pesan</span>
                <span><?= e(waktu_pendek($p['created_at'])) ?></span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
            <?php if ($p['status_pesanan'] === 'menunggu_bayar'): ?>
                <a href="<?= e(url('/pembayaran/' . $p['kode_pesanan'])) ?>" class="btn btn-primary btn-sm">Bayar sekarang</a>
            <?php elseif (in_array($p['status_pesanan'], ['lunas', 'terpakai'], true)): ?>
                <a href="<?= e(url('/tiket/' . $p['kode_pesanan'])) ?>" class="btn btn-primary btn-sm">Lihat e-tiket</a>
                <a href="<?= e(url('/tiket/' . $p['kode_pesanan'] . '/unduh')) ?>" class="btn btn-outline-primary btn-sm">Unduh PDF</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
