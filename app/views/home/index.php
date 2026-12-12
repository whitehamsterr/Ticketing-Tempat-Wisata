<section class="mb-4">
    <h1 class="headline-display mb-2">Tiket wisata Puncak tanpa antre</h1>
    <p class="body-lg text-muted-twp mb-0" style="max-width: 680px;">
        Pilih wisata, tentukan tanggal kunjungan, dan dapatkan e-tiket berkode QR langsung di HP. Berlaku untuk semua usia dengan harga yang sama.
    </p>
</section>

<?php if (!$wisata): ?>
    <div class="card p-4">
        <p class="mb-0 text-muted-twp">Saat ini belum ada wisata yang dibuka untuk pemesanan.</p>
    </div>
<?php else: ?>
<section class="row g-3 g-lg-4 mb-4">
    <?php foreach ($wisata as $w):
        $sisa = $w['kuota_total'] !== null ? (int) $w['sisa_kuota'] : null;
        $total = $w['kuota_total'] !== null ? (int) $w['kuota_total'] : null;
    ?>
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card wisata-card h-100 d-flex flex-column position-relative">
            <?php if ($w['foto']): ?>
                <img src="<?= e(url('assets/img/' . $w['foto'])) ?>" class="wisata-card-img" alt="Foto <?= e($w['nama_wisata']) ?>">
            <?php endif; ?>
            <div class="p-3 d-flex flex-column flex-grow-1">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="headline-md mb-0 d-flex align-items-center gap-2">
                        <span class="wisata-dot dot-<?= e(aksen_wisata($w['slug'])) ?>" aria-hidden="true"></span>
                        <a href="<?= e(url('/wisata/' . $w['id_wisata'])) ?>" class="text-decoration-none text-reset stretched-link">
                            <?= e($w['nama_wisata']) ?>
                        </a>
                    </h2>
                </div>
                <p class="body-sm text-muted-twp mb-3 flex-grow-1">
                    <?= e(mb_strimwidth(str_replace("\n", ' ', $w['deskripsi']), 0, 120, '...')) ?>
                </p>
                <div class="border-top pt-3 d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between align-items-center body-sm">
                        <span class="text-muted-twp">Jam buka</span>
                        <span class="tnum"><?= e(jam($w['jam_buka'], false)) ?> &ndash; <?= e(jam($w['jam_tutup'])) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="body-sm text-muted-twp">Harga tiket</span>
                        <span class="label-lg tnum"><?= e(rupiah($w['harga_tiket'])) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="body-sm text-muted-twp">Kuota hari ini</span>
                        <?= indikator_kuota($sisa, $total) ?>
                    </div>
                </div>
                <div class="mt-3 position-relative" style="z-index: 2;">
                    <div class="d-flex gap-2">
                        <a href="<?= e(url('/wisata/' . $w['id_wisata'])) ?>" class="btn btn-outline-primary flex-fill">Lihat info</a>
                        <a href="<?= e(url('/pesan?wisata=' . $w['id_wisata'])) ?>" class="btn btn-primary flex-fill">Pesan tiket</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="card p-3 p-md-4">
    <h2 class="headline-md mb-3">Cara memesan tiket</h2>
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="fw-semibold mb-1">1. Pilih wisata &amp; tanggal</div>
            <p class="body-sm text-muted-twp mb-0">Lihat sisa kuota harian sebelum memesan. Harga tiket sama untuk semua usia.</p>
        </div>
        <div class="col-12 col-md-4">
            <div class="fw-semibold mb-1">2. Bayar secara daring</div>
            <p class="body-sm text-muted-twp mb-0">Pilih QRIS, transfer bank, atau e-wallet (simulasi). Kuota ditahan selama <?= (int) config('batas_bayar_menit', 30) ?> menit.</p>
        </div>
        <div class="col-12 col-md-4">
            <div class="fw-semibold mb-1">3. Tunjukkan e-tiket QR</div>
            <p class="body-sm text-muted-twp mb-0">E-tiket langsung terbit dan bisa diunduh. Pindai kode QR di gerbang wisata saat berkunjung.</p>
        </div>
    </div>
</section>
