<div class="mb-3">
    <a href="<?= e(url('/admin/pesanan')) ?>" class="text-decoration-none body-sm fw-semibold">&larr; Kembali ke daftar pesanan</a>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="headline-lg mb-0 tnum">Pesanan <?= e($p['kode_pesanan']) ?></h1>
    <?= badge_status($p['status_pesanan']) ?>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card p-3 p-md-4 mb-3">
            <h2 class="headline-md mb-3">Rincian pesanan</h2>
            <table class="table table-sm mb-0">
                <tr><td class="text-muted-twp" width="40%">Wisata</td><td class="fw-semibold"><?= e($p['nama_wisata']) ?></td></tr>
                <tr><td class="text-muted-twp">Tanggal kunjungan</td><td><?= e(tanggal_panjang($p['tanggal_kunjungan'], true)) ?></td></tr>
                <tr><td class="text-muted-twp">Jumlah tiket</td><td class="tnum"><?= (int) $p['jumlah_tiket'] ?> tiket (<?= e(rupiah($p['harga_satuan'])) ?> / tiket)</td></tr>
                <tr><td class="text-muted-twp">Total harga</td><td class="fw-bold tnum"><?= e(rupiah($p['total_harga'])) ?></td></tr>
                <tr><td class="text-muted-twp">Kanal pembelian</td><td><?= $p['kanal'] === 'loket' ? 'Loket (dilayani ' . e($p['nama_admin'] ?? '-') . ')' : 'Online' ?></td></tr>
                <tr><td class="text-muted-twp">Nama pembeli</td><td><?= e($p['nama_pembeli']) ?></td></tr>
                <?php if ($p['email']): ?>
                    <tr><td class="text-muted-twp">Kontak akun</td><td><?= e($p['email']) ?> &middot; <?= e($p['no_hp']) ?></td></tr>
                <?php endif; ?>
                <tr><td class="text-muted-twp">Waktu pesan</td><td><?= e(waktu_pendek($p['created_at'])) ?></td></tr>
                <?php if ($p['metode']): ?>
                    <tr><td class="text-muted-twp">Pembayaran</td><td><?= e(label_metode($p['metode'])) ?> (<?= e($p['kode_referensi']) ?>) &middot; <?= e(waktu_pendek($p['waktu_bayar'])) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <?php if ($tiket): ?>
        <div class="card">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="headline-md mb-0">Daftar tiket</h2>
                <a href="<?= e(url('/tiket/' . $p['kode_pesanan'])) ?>" class="btn btn-primary btn-sm">Buka e-tiket QR</a>
            </div>
            <div class="table-responsive">
                <table class="table table-twp">
                    <thead>
                        <tr>
                            <th>Kode QR</th>
                            <th>Status</th>
                            <th>Waktu masuk</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tiket as $t): ?>
                        <tr>
                            <td class="tnum fw-semibold"><?= e($t['kode_qr']) ?></td>
                            <td><?= badge_status($t['status_tiket']) ?></td>
                            <td><?= $t['waktu_masuk'] ? e(waktu_pendek($t['waktu_masuk'])) : '-' ?></td>
                            <td><?= e($t['nama_petugas'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4">
            <h2 class="headline-md mb-2">Kelola status pesanan</h2>
            <?php if ($p['status_pesanan'] === 'menunggu_bayar'): ?>
                <p class="body-sm text-muted-twp mb-3">Membatalkan atau menandai kedaluwarsa akan mengembalikan <?= (int) $p['jumlah_tiket'] ?> kuota ke tanggal <?= e(tanggal_pendek($p['tanggal_kunjungan'])) ?>.</p>
                <div class="d-flex flex-column gap-2">
                    <?php if ($p['kanal'] === 'loket'): ?>
                        <a href="<?= e(url('/admin/loket/' . $p['kode_pesanan'] . '/bayar')) ?>" class="btn btn-primary">Lanjutkan pembayaran loket</a>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/admin/pesanan/' . $p['kode_pesanan'] . '/status')) ?>"
                          data-confirm="Batalkan pesanan ini dan kembalikan kuota?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="batal">
                        <button type="submit" class="btn btn-danger w-100">Batalkan pesanan</button>
                    </form>
                    <form method="post" action="<?= e(url('/admin/pesanan/' . $p['kode_pesanan'] . '/status')) ?>"
                          data-confirm="Tandai pesanan ini kedaluwarsa dan kembalikan kuota?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="kedaluwarsa">
                        <button type="submit" class="btn btn-outline-primary w-100">Tandai kedaluwarsa</button>
                    </form>
                </div>
            <?php elseif ($p['status_pesanan'] === 'lunas'): ?>
                <p class="body-sm text-muted-twp mb-3">Pesanan sudah lunas. Pembatalan hanya bisa dilakukan jika belum ada tiket yang dipindai di gerbang, dan akan mengembalikan kuota.</p>
                <form method="post" action="<?= e(url('/admin/pesanan/' . $p['kode_pesanan'] . '/status')) ?>"
                      data-confirm="Batalkan pesanan lunas ini dan kembalikan kuota?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="batal">
                    <button type="submit" class="btn btn-danger w-100">Batalkan pesanan</button>
                </form>
            <?php else: ?>
                <p class="body-sm text-muted-twp mb-0">Pesanan berstatus <strong><?= e(label_status($p['status_pesanan'])) ?></strong> dan tidak dapat diubah lagi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
