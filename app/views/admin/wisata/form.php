<?php
$aksi = $w ? url('/admin/wisata/' . $w['id_wisata'] . '/ubah') : url('/admin/wisata/tambah');
$val = fn(string $k, $def = '') => old($k, $w[$k] ?? $def);
$jamVal = fn(string $k) => substr((string) $val($k, '08:00'), 0, 5);
?>
<div class="mb-3">
    <a href="<?= e(url('/admin/wisata')) ?>" class="text-decoration-none body-sm fw-semibold">&larr; Kembali ke data wisata</a>
</div>

<div class="card p-3 p-md-4" style="max-width: 720px;">
    <h1 class="headline-lg mb-3"><?= e($title) ?></h1>

    <form method="post" action="<?= e($aksi) ?>" enctype="multipart/form-data" data-loading novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="nama_wisata">Nama wisata</label>
            <input type="text" class="form-control <?= error_for('nama_wisata') ? 'is-invalid' : '' ?>" id="nama_wisata" name="nama_wisata" value="<?= e($val('nama_wisata')) ?>" required>
            <?php if (error_for('nama_wisata')): ?><div class="invalid-feedback"><?= e(error_for('nama_wisata')) ?></div><?php endif; ?>
        </div>

        <div class="mb-3">
            <label class="form-label" for="lokasi">Lokasi</label>
            <input type="text" class="form-control" id="lokasi" name="lokasi" value="<?= e($val('lokasi')) ?>" placeholder="Contoh: Jl. Raya Puncak Km 77, Cisarua">
        </div>

        <div class="mb-3">
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea class="form-control <?= error_for('deskripsi') ? 'is-invalid' : '' ?>" id="deskripsi" name="deskripsi" rows="4" required><?= e($val('deskripsi')) ?></textarea>
            <?php if (error_for('deskripsi')): ?><div class="invalid-feedback"><?= e(error_for('deskripsi')) ?></div><?php endif; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-sm-4">
                <label class="form-label" for="jam_buka">Jam buka</label>
                <input type="time" class="form-control <?= error_for('jam_buka') ? 'is-invalid' : '' ?>" id="jam_buka" name="jam_buka" value="<?= e($jamVal('jam_buka')) ?>" required>
                <?php if (error_for('jam_buka')): ?><div class="invalid-feedback"><?= e(error_for('jam_buka')) ?></div><?php endif; ?>
            </div>
            <div class="col-6 col-sm-4">
                <label class="form-label" for="jam_tutup">Jam tutup</label>
                <input type="time" class="form-control <?= error_for('jam_tutup') ? 'is-invalid' : '' ?>" id="jam_tutup" name="jam_tutup" value="<?= e($jamVal('jam_tutup')) ?>" required>
                <?php if (error_for('jam_tutup')): ?><div class="invalid-feedback"><?= e(error_for('jam_tutup')) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-sm-4">
                <label class="form-label" for="harga_tiket">Harga tiket (Rp)</label>
                <input type="number" class="form-control tnum <?= error_for('harga_tiket') ? 'is-invalid' : '' ?>" id="harga_tiket" name="harga_tiket" value="<?= e((int) $val('harga_tiket', 25000)) ?>" min="1000" step="500" required>
                <div class="form-text">Perubahan harga tidak mengubah pesanan lama.</div>
                <?php if (error_for('harga_tiket')): ?><div class="invalid-feedback"><?= e(error_for('harga_tiket')) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="aktif" <?= $val('status', 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif (tampil di website)</option>
                    <option value="nonaktif" <?= $val('status') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option>
                </select>
            </div>
            <div class="col-12 col-sm-6">
                <label class="form-label" for="foto">Foto wisata (opsional)</label>
                <input type="file" class="form-control <?= error_for('foto') ? 'is-invalid' : '' ?>" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">JPG, PNG, atau WEBP maksimal 2 MB.</div>
                <?php if (error_for('foto')): ?><div class="invalid-feedback"><?= e(error_for('foto')) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">Simpan perubahan</button>
            <a href="<?= e(url('/admin/wisata')) ?>" class="btn btn-outline-primary">Batal</a>
        </div>
    </form>
</div>
