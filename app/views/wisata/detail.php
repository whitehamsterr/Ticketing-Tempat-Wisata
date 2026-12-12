<div class="mb-3">
    <a href="<?= e(url('/')) ?>" class="text-decoration-none body-sm fw-semibold">&larr; Semua wisata</a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card overflow-hidden">
            <?php if ($w['foto']): ?>
                <img src="<?= e(url('assets/img/' . $w['foto'])) ?>" class="wisata-card-img" alt="Foto <?= e($w['nama_wisata']) ?>">
            <?php endif; ?>
            <div class="p-3 p-md-4">
                <h1 class="headline-lg mb-2 d-flex align-items-center gap-2">
                    <span class="wisata-dot dot-<?= e(aksen_wisata($w['slug'])) ?>" aria-hidden="true"></span>
                    <span><?= e($w['nama_wisata']) ?></span>
                </h1>
                <?php if ($w['lokasi']): ?>
                    <p class="body-sm text-muted-twp mb-3"><?= e($w['lokasi']) ?></p>
                <?php endif; ?>
                <div class="body-lg mb-0" style="white-space: pre-line;"><?= e($w['deskripsi']) ?></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted-twp">Harga tiket</span>
                <span class="headline-md tnum mb-0"><?= e(rupiah($w['harga_tiket'])) ?> <span class="body-sm text-muted-twp fw-normal">/ orang</span></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                <span class="text-muted-twp">Jam buka</span>
                <span class="tnum fw-semibold"><?= e(jam($w['jam_buka'], false)) ?> &ndash; <?= e(jam($w['jam_tutup'])) ?></span>
            </div>
            <a href="<?= e(url('/pesan?wisata=' . $w['id_wisata'])) ?>" class="btn btn-primary w-100">Pesan tiket</a>
        </div>

        <div class="card p-3 p-md-4">
            <h2 class="headline-md mb-1">Sisa kuota 14 hari ke depan</h2>
            <p class="body-sm text-muted-twp mb-3">Tanggal yang belum tercantum kuotanya belum dibuka untuk pemesanan.</p>
            <div class="table-responsive">
                <table class="table table-twp table-sm">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-end">Sisa kuota</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 0; $i < 14; $i++):
                            $tgl = date('Y-m-d', strtotime($dari . " +{$i} day"));
                            $k = $kuota[$tgl] ?? null;
                        ?>
                        <tr>
                            <td><?= e(tanggal_pendek($tgl)) ?> <span class="text-muted-twp">(<?= e(HARI_PENDEK[(int) date('w', strtotime($tgl))]) ?>)</span></td>
                            <td class="text-end"><?= $k ? indikator_kuota($k['sisa'], (int) $k['kuota_total']) : indikator_kuota(null, null) ?></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
