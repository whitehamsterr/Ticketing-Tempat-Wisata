<?php
$langkahAktif = 2;
require BASE_PATH . '/app/views/partials/stepper.php';
$menunggu = $p['status_pesanan'] === 'menunggu_bayar';
?>

<h1 class="headline-lg mb-3">Pembayaran pesanan</h1>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card p-3 p-md-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-semibold tnum"><?= e($p['kode_pesanan']) ?></span>
                <?= badge_status($p['status_pesanan']) ?>
            </div>

            <?php if ($menunggu && $p['batas_bayar']): ?>
                <div class="alert alert-warning mb-3">
                    Selesaikan pembayaran sebelum <strong><?= e(waktu_pendek($p['batas_bayar'])) ?></strong>. Jika lewat batas waktu, pesanan otomatis kedaluwarsa dan kuota dikembalikan.
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted-twp">Wisata</span>
                <span class="fw-semibold d-flex align-items-center gap-2">
                    <span class="wisata-dot dot-<?= e(aksen_wisata($p['slug'])) ?>"></span>
                    <?= e($p['nama_wisata']) ?>
                </span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted-twp">Tanggal kunjungan</span>
                <span><?= e(tanggal_panjang($p['tanggal_kunjungan'], true)) ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted-twp">Jumlah tiket</span>
                <span class="tnum"><?= (int) $p['jumlah_tiket'] ?> tiket</span>
            </div>
            <div class="d-flex justify-content-between pt-2 border-top mt-2">
                <span class="label-lg">Total bayar</span>
                <span class="headline-md tnum mb-0"><?= e(rupiah($p['total_harga'])) ?></span>
            </div>
        </div>

        <?php if ($menunggu): ?>
        <form method="post" action="<?= e(url('/pembayaran/' . $p['kode_pesanan'])) ?>" data-loading>
            <?= csrf_field() ?>
            <div class="card p-3 p-md-4 mb-3">
                <h2 class="headline-md mb-1">Pilih metode pembayaran</h2>
                <p class="body-sm text-muted-twp mb-3">Pembayaran pada versi ini disimulasikan (tidak memotong saldo sungguhan).</p>

                <div class="d-flex flex-column gap-2 mb-4">
                    <label class="option-card d-flex align-items-center gap-3">
                        <input class="form-check-input mt-0" type="radio" name="metode" value="qris" checked>
                        <div>
                            <div class="fw-semibold">QRIS</div>
                            <div class="body-sm text-muted-twp">Pindai kode QR lewat aplikasi bank atau e-wallet</div>
                        </div>
                    </label>
                    <label class="option-card d-flex align-items-center gap-3">
                        <input class="form-check-input mt-0" type="radio" name="metode" value="transfer">
                        <div>
                            <div class="fw-semibold">Transfer bank</div>
                            <div class="body-sm text-muted-twp">Virtual account / transfer antar bank</div>
                        </div>
                    </label>
                    <label class="option-card d-flex align-items-center gap-3">
                        <input class="form-check-input mt-0" type="radio" name="metode" value="e-wallet">
                        <div>
                            <div class="fw-semibold">E-wallet</div>
                            <div class="body-sm text-muted-twp">Dompet digital (GoPay, OVO, DANA)</div>
                        </div>
                    </label>
                </div>

                <div class="sticky-cta-mobile d-flex flex-column gap-2">
                    <button type="submit" name="hasil" value="berhasil" class="btn btn-primary w-100" data-loading-text="Memproses pembayaran...">
                        Bayar sekarang
                    </button>
                    <button type="submit" name="hasil" value="gagal" class="btn btn-outline-primary w-100" data-no-disable>
                        Simulasikan pembayaran gagal
                    </button>
                </div>
            </div>
        </form>
        <?php else: ?>
        <div class="card p-3 p-md-4">
            <p class="mb-3">Pesanan ini berstatus <strong><?= e(label_status($p['status_pesanan'])) ?></strong> dan tidak dapat dibayar lagi.</p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= e(url('/pesan')) ?>" class="btn btn-primary">Pesan tiket baru</a>
                <a href="<?= e(url('/pesanan')) ?>" class="btn btn-outline-primary">Lihat riwayat pesanan</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
