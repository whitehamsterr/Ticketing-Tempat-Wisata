<h1 class="headline-lg mb-1">Kuota harian</h1>
<p class="body-sm text-muted-twp mb-3">Atur kuota per wisata per tanggal. Tanggal tanpa kuota dianggap belum dibuka dan tidak bisa dipesan.</p>

<form method="get" action="<?= e(url('/admin/kuota')) ?>" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-5">
            <label class="form-label" for="filterWisata">Wisata</label>
            <select class="form-select" id="filterWisata" name="wisata">
                <?php foreach ($daftar as $w): ?>
                    <option value="<?= (int) $w['id_wisata'] ?>" <?= (int) $w['id_wisata'] === $idWisata ? 'selected' : '' ?>>
                        <?= e($w['nama_wisata']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-8 col-md-4">
            <label class="form-label" for="filterBulan">Bulan</label>
            <input type="month" class="form-control" id="filterBulan" name="bulan" value="<?= e($bulan) ?>">
        </div>
        <div class="col-4 col-md-3">
            <button type="submit" class="btn btn-outline-primary w-100">Tampilkan</button>
        </div>
    </div>
</form>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4">
            <h2 class="headline-md mb-3">Buat atau ubah kuota</h2>
            <form method="post" action="<?= e(url('/admin/kuota?wisata=' . $idWisata . '&bulan=' . $bulan)) ?>" data-loading
                  data-confirm="Simpan pengaturan kuota untuk tanggal yang dipilih?">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="dari">Dari tanggal</label>
                    <input type="date" class="form-control <?= error_for('dari') ? 'is-invalid' : '' ?>" id="dari" name="dari"
                           value="<?= e(old('dari', today())) ?>" min="<?= e(today()) ?>" required>
                    <?php if (error_for('dari')): ?><div class="invalid-feedback"><?= e(error_for('dari')) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sampai">Sampai tanggal (opsional)</label>
                    <input type="date" class="form-control <?= error_for('sampai') ? 'is-invalid' : '' ?>" id="sampai" name="sampai"
                           value="<?= e(old('sampai', today())) ?>" min="<?= e(today()) ?>">
                    <div class="form-text">Samakan dengan "Dari tanggal" jika hanya mengatur satu hari.</div>
                    <?php if (error_for('sampai')): ?><div class="invalid-feedback"><?= e(error_for('sampai')) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="kuota_total">Jumlah kuota total</label>
                    <input type="number" class="form-control tnum <?= error_for('kuota_total') ? 'is-invalid' : '' ?>" id="kuota_total" name="kuota_total"
                           value="<?= e(old('kuota_total', 200)) ?>" min="1" max="100000" required>
                    <div class="form-text">Tidak boleh lebih kecil dari tiket yang sudah terpakai pada tanggal tersebut.</div>
                    <?php if (error_for('kuota_total')): ?><div class="invalid-feedback"><?= e(error_for('kuota_total')) ?></div><?php endif; ?>
                </div>
                <div class="mb-4">
                    <span class="form-label d-block">Berlaku untuk hari</span>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min'] as $idx => $nm): ?>
                            <label class="form-check form-check-inline m-0 me-2">
                                <input class="form-check-input" type="checkbox" name="hari[]" value="<?= $idx ?>" checked>
                                <span class="form-check-label body-sm"><?= $nm ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100" data-loading-text="Menyimpan...">Simpan kuota</button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="headline-md mb-0">
                    <?= e($wisata['nama_wisata'] ?? 'Wisata') ?> &mdash; <?= e(BULAN[(int) substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4)) ?>
                </h2>
            </div>
            <div class="table-responsive">
                <table class="table table-twp">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Terpakai</th>
                            <th class="text-end">Sisa</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $jumlahHari = (int) date('t', strtotime($awal));
                        for ($d = 1; $d <= $jumlahHari; $d++):
                            $tgl = $bulan . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
                            $k = $kuota[$tgl] ?? null;
                            $hari = HARI_PENDEK[(int) date('w', strtotime($tgl))];
                        ?>
                        <tr>
                            <td><?= e(tanggal_pendek($tgl)) ?> <span class="text-muted-twp">(<?= $hari ?>)</span></td>
                            <td class="text-end tnum"><?= $k ? angka($k['kuota_total']) : '-' ?></td>
                            <td class="text-end tnum"><?= $k ? angka($k['kuota_terpakai']) : '-' ?></td>
                            <td class="text-end"><?= $k ? indikator_kuota($k['sisa'], (int) $k['kuota_total']) : indikator_kuota(null, null) ?></td>
                            <td class="text-end">
                                <?php if ($k && (int) $k['kuota_terpakai'] === 0 && $tgl >= today()): ?>
                                    <form method="post" action="<?= e(url('/admin/kuota?wisata=' . $idWisata . '&bulan=' . $bulan)) ?>" class="d-inline"
                                          data-confirm="Tutup pemesanan untuk tanggal <?= e(tanggal_pendek($tgl)) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="tutup">
                                        <input type="hidden" name="tanggal" value="<?= e($tgl) ?>">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Tutup</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
