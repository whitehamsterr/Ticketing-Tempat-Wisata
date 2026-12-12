<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="headline-lg mb-0">Dashboard</h1>
        <p class="body-sm text-muted-twp mb-0">Ringkasan hari ini, <?= e(tanggal_panjang($hariIni, true)) ?></p>
    </div>
    <a href="<?= e(url('/admin/loket')) ?>" class="btn btn-primary">Buka pembelian loket</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card p-3 h-100">
            <div class="body-sm text-muted-twp mb-1">Pendapatan hari ini</div>
            <div class="headline-md tnum mb-0"><?= e(rupiah($stat['pendapatan'])) ?></div>
            <div class="body-sm text-muted-twp mt-1 tnum"><?= angka($stat['pesanan']) ?> pesanan lunas</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3 h-100">
            <div class="body-sm text-muted-twp mb-1">Tiket terjual hari ini</div>
            <div class="headline-md tnum mb-0"><?= angka($stat['tiket']) ?></div>
            <div class="body-sm text-muted-twp mt-1">Transaksi dibayar hari ini</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3 h-100">
            <div class="body-sm text-muted-twp mb-1">Pengunjung masuk</div>
            <div class="headline-md tnum mb-0"><?= angka($stat['masuk']) ?> <span class="body-sm text-muted-twp fw-normal">/ <?= angka($stat['kunjungan']) ?></span></div>
            <div class="body-sm text-muted-twp mt-1">Sudah dipindai di gerbang</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3 h-100">
            <div class="body-sm text-muted-twp mb-1">Menunggu bayar</div>
            <div class="headline-md tnum mb-0"><?= angka($stat['menunggu']) ?></div>
            <div class="body-sm text-muted-twp mt-1">Semua tanggal kunjungan</div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="headline-md mb-0">Kuota &amp; kunjungan hari ini per wisata</h2>
        <a href="<?= e(url('/admin/kuota')) ?>" class="body-sm fw-semibold text-decoration-none">Atur kuota</a>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Wisata</th>
                    <th class="text-end">Kuota total</th>
                    <th class="text-end">Terpesan</th>
                    <th class="text-end">Sisa</th>
                    <th class="text-end">Sudah masuk</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($perWisata as $w):
                    $total = $w['kuota_total'] !== null ? (int) $w['kuota_total'] : null;
                    $terpakai = $w['kuota_terpakai'] !== null ? (int) $w['kuota_terpakai'] : null;
                    $sisa = ($total !== null) ? max(0, $total - $terpakai) : null;
                ?>
                <tr>
                    <td>
                        <span class="d-inline-flex align-items-center gap-2 fw-semibold">
                            <span class="wisata-dot dot-<?= e(aksen_wisata($w['slug'])) ?>"></span>
                            <?= e($w['nama_wisata']) ?>
                        </span>
                    </td>
                    <td class="text-end tnum"><?= $total !== null ? angka($total) : '-' ?></td>
                    <td class="text-end tnum"><?= $terpakai !== null ? angka($terpakai) : '-' ?></td>
                    <td class="text-end"><?= indikator_kuota($sisa, $total) ?></td>
                    <td class="text-end tnum"><?= angka($w['sudah_masuk']) ?> / <?= angka($w['tiket_lunas']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="headline-md mb-0">Pesanan terbaru</h2>
        <a href="<?= e(url('/admin/pesanan')) ?>" class="body-sm fw-semibold text-decoration-none">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Kode pesanan</th>
                    <th>Pembeli</th>
                    <th>Wisata</th>
                    <th>Kunjungan</th>
                    <th class="text-end">Tiket</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$terbaru): ?>
                    <tr><td colspan="8" class="text-center text-muted-twp py-4">Belum ada pesanan.</td></tr>
                <?php else: foreach ($terbaru as $p): ?>
                <tr>
                    <td class="tnum fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                    <td>
                        <?= e($p['nama_pembeli']) ?>
                        <span class="body-sm text-muted-twp">(<?= $p['kanal'] === 'loket' ? 'Loket' : 'Online' ?>)</span>
                    </td>
                    <td>
                        <span class="d-inline-flex align-items-center gap-2">
                            <span class="wisata-dot dot-<?= e(aksen_wisata($p['slug'])) ?>"></span>
                            <?= e($p['nama_wisata']) ?>
                        </span>
                    </td>
                    <td><?= e(tanggal_pendek($p['tanggal_kunjungan'])) ?></td>
                    <td class="text-end tnum"><?= (int) $p['jumlah_tiket'] ?></td>
                    <td class="text-end tnum"><?= e(rupiah($p['total_harga'])) ?></td>
                    <td><?= badge_status($p['status_pesanan']) ?></td>
                    <td class="text-end">
                        <a href="<?= e(url('/admin/pesanan/' . $p['kode_pesanan'])) ?>" class="btn btn-outline-primary btn-sm">Detail</a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
