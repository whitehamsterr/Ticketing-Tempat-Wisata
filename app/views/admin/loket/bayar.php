<div class="mb-3">
    <a href="<?= e(url('/admin/loket')) ?>" class="text-decoration-none body-sm fw-semibold">&larr; Kembali ke loket</a>
</div>

<div class="card p-3 p-md-4" style="max-width: 600px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="headline-lg mb-0">Pembayaran loket</h1>
        <?= badge_status($p['status_pesanan']) ?>
    </div>

    <div class="border rounded p-3 mb-4" style="background-color: var(--twp-neutral);">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted-twp">Kode pesanan</span>
            <span class="fw-semibold tnum"><?= e($p['kode_pesanan']) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted-twp">Pembeli</span>
            <span class="fw-semibold"><?= e($p['nama_pembeli']) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted-twp">Wisata &amp; tanggal</span>
            <span><?= e($p['nama_wisata']) ?> &middot; <?= e(tanggal_pendek($p['tanggal_kunjungan'])) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted-twp">Jumlah tiket</span>
            <span class="tnum"><?= (int) $p['jumlah_tiket'] ?> tiket</span>
        </div>
        <div class="d-flex justify-content-between pt-2 border-top mt-2">
            <span class="label-lg">Total tagihan</span>
            <span class="headline-md tnum mb-0"><?= e(rupiah($p['total_harga'])) ?></span>
        </div>
    </div>

    <?php if ($p['status_pesanan'] === 'menunggu_bayar'): ?>
    <form method="post" action="<?= e(url('/admin/loket/' . $p['kode_pesanan'] . '/bayar')) ?>" data-loading>
        <?= csrf_field() ?>
        <div class="mb-4">
            <span class="form-label d-block">Metode pembayaran di loket</span>
            <div class="d-flex flex-column gap-2">
                <label class="option-card d-flex align-items-center gap-3">
                    <input class="form-check-input mt-0" type="radio" name="metode" value="tunai" checked>
                    <div>
                        <div class="fw-semibold">Tunai</div>
                        <div class="body-sm text-muted-twp">Uang tunai diterima langsung oleh admin loket</div>
                    </div>
                </label>
                <label class="option-card d-flex align-items-center gap-3">
                    <input class="form-check-input mt-0" type="radio" name="metode" value="qris">
                    <div>
                        <div class="fw-semibold">QRIS</div>
                        <div class="body-sm text-muted-twp">Pembeli memindai QRIS loket</div>
                    </div>
                </label>
            </div>
        </div>

        <div class="d-flex flex-column gap-2">
            <button type="submit" name="aksi" value="terima" class="btn btn-primary w-100" data-loading-text="Menerbitkan e-tiket...">
                Terima pembayaran &amp; terbitkan e-tiket
            </button>
            <button type="submit" name="aksi" value="batal" class="btn btn-outline-primary w-100" data-no-disable
                    onclick="return confirm('Pembayaran tidak diterima? Pesanan akan dibatalkan dan kuota dikembalikan.')">
                Pembayaran tidak diterima (batalkan)
            </button>
        </div>
    </form>
    <?php endif; ?>
</div>
