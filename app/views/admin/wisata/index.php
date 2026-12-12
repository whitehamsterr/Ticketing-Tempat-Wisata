<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="headline-lg mb-0">Data wisata</h1>
        <p class="body-sm text-muted-twp mb-0">Kelola nama, jam operasional, harga tiket, dan status wisata.</p>
    </div>
    <a href="<?= e(url('/admin/wisata/tambah')) ?>" class="btn btn-primary">Tambah wisata</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Wisata</th>
                    <th>Jam buka</th>
                    <th class="text-end">Harga tiket</th>
                    <th class="text-end">Kuota hari ini</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($wisata as $w):
                    $total = $w['kuota_total'] !== null ? (int) $w['kuota_total'] : null;
                    $sisa = $w['kuota_total'] !== null ? (int) $w['sisa_kuota'] : null;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2 fw-semibold">
                            <span class="wisata-dot dot-<?= e(aksen_wisata($w['slug'])) ?>"></span>
                            <span><?= e($w['nama_wisata']) ?></span>
                        </div>
                        <div class="body-sm text-muted-twp"><?= e($w['lokasi']) ?></div>
                    </td>
                    <td class="tnum"><?= e(jam($w['jam_buka'], false)) ?> &ndash; <?= e(jam($w['jam_tutup'])) ?></td>
                    <td class="text-end tnum fw-semibold"><?= e(rupiah($w['harga_tiket'])) ?></td>
                    <td class="text-end"><?= indikator_kuota($sisa, $total) ?></td>
                    <td>
                        <span class="badge-status <?= $w['status'] === 'aktif' ? 'badge-status-lunas' : 'badge-status-kedaluwarsa' ?>">
                            <?= $w['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="<?= e(url('/admin/wisata/' . $w['id_wisata'] . '/ubah')) ?>" class="btn btn-outline-primary btn-sm">Ubah</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
