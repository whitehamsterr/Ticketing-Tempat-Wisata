<h1 class="headline-lg mb-3">Daftar pesanan</h1>

<form method="get" action="<?= e(url('/admin/pesanan')) ?>" class="card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <label class="form-label" for="q">Cari kode atau nama</label>
            <input type="text" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="TWP-... atau nama">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="wisata">Wisata</label>
            <select class="form-select" id="wisata" name="wisata">
                <option value="">Semua</option>
                <?php foreach ($wisata as $w): ?>
                    <option value="<?= (int) $w['id_wisata'] ?>" <?= (string) $w['id_wisata'] === $f['wisata'] ? 'selected' : '' ?>>
                        <?= e($w['nama_wisata']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">Semua</option>
                <?php foreach (Pesanan::STATUS as $st): ?>
                    <option value="<?= e($st) ?>" <?= $st === $f['status'] ? 'selected' : '' ?>><?= e(label_status($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="kanal">Kanal</label>
            <select class="form-select" id="kanal" name="kanal">
                <option value="">Semua</option>
                <option value="online" <?= $f['kanal'] === 'online' ? 'selected' : '' ?>>Online</option>
                <option value="loket" <?= $f['kanal'] === 'loket' ? 'selected' : '' ?>>Loket</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="tanggal">Tanggal kunjungan</label>
            <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?= e($f['tanggal']) ?>">
        </div>
        <div class="col-12 col-md-1">
            <button type="submit" class="btn btn-primary w-100">Cari</button>
        </div>
    </div>
</form>

<div class="card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="body-sm text-muted-twp tnum">Ditemukan <?= angka($hasil['total']) ?> pesanan</span>
        <?php if (array_filter($f)): ?>
            <a href="<?= e(url('/admin/pesanan')) ?>" class="body-sm fw-semibold text-decoration-none">Reset filter</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Kode pesanan</th>
                    <th>Pembeli</th>
                    <th>Kanal</th>
                    <th>Wisata</th>
                    <th>Kunjungan</th>
                    <th class="text-end">Tiket</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$hasil['data']): ?>
                    <tr><td colspan="9" class="text-center text-muted-twp py-4">Tidak ada pesanan yang cocok dengan filter.</td></tr>
                <?php else: foreach ($hasil['data'] as $p): ?>
                <tr>
                    <td class="tnum fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                    <td><?= e($p['nama_pembeli']) ?></td>
                    <td><?= $p['kanal'] === 'loket' ? 'Loket' : 'Online' ?></td>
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

<?php if ($hasil['jumlah_halaman'] > 1): ?>
<nav class="mt-3 d-flex justify-content-between align-items-center" aria-label="Halaman pesanan">
    <span class="body-sm text-muted-twp tnum">Halaman <?= $hasil['halaman'] ?> dari <?= $hasil['jumlah_halaman'] ?></span>
    <div class="d-flex gap-2">
        <?php if ($hasil['halaman'] > 1): ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(url('/admin/pesanan?' . http_build_query(array_merge($f, ['halaman' => $hasil['halaman'] - 1])))) ?>">Sebelumnya</a>
        <?php endif; ?>
        <?php if ($hasil['halaman'] < $hasil['jumlah_halaman']): ?>
            <a class="btn btn-outline-primary btn-sm" href="<?= e(url('/admin/pesanan?' . http_build_query(array_merge($f, ['halaman' => $hasil['halaman'] + 1])))) ?>">Berikutnya</a>
        <?php endif; ?>
    </div>
</nav>
<?php endif; ?>
