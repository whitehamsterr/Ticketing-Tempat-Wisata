<?php
$wisataMap = [];
foreach ($daftarWisata as $w) $wisataMap[(int) $w['id_wisata']] = $w;
$wAktif = $wisataMap[$wisataTerpilih] ?? ($daftarWisata[0] ?? null);
?>

<h1 class="headline-lg mb-1">Pembelian di loket</h1>
<p class="body-sm text-muted-twp mb-4">Layani pembelian langsung tanpa akun pembeli. Transaksi lunas otomatis masuk ke laporan penjualan.</p>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4">
            <h2 class="headline-md mb-3">Buat pesanan loket</h2>
            <?php if (!$daftarWisata): ?>
                <p class="text-muted-twp mb-0">Belum ada wisata aktif.</p>
            <?php else: ?>
            <form method="post" action="<?= e(url('/admin/loket')) ?>" data-loading novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="nama_pembeli">Nama pembeli</label>
                    <input type="text" class="form-control <?= error_for('nama_pembeli') ? 'is-invalid' : '' ?>" id="nama_pembeli" name="nama_pembeli"
                           value="<?= e(old('nama_pembeli')) ?>" placeholder="Contoh: Bapak Ujang" required>
                    <?php if (error_for('nama_pembeli')): ?><div class="invalid-feedback"><?= e(error_for('nama_pembeli')) ?></div><?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="loket_wisata">Wisata</label>
                    <select class="form-select" id="loket_wisata" name="id_wisata" required>
                        <?php foreach ($daftarWisata as $w): ?>
                            <option value="<?= (int) $w['id_wisata'] ?>" data-harga="<?= (float) $w['harga_tiket'] ?>"
                                <?= (int) $w['id_wisata'] === (int) $wAktif['id_wisata'] ? 'selected' : '' ?>>
                                <?= e($w['nama_wisata']) ?> (<?= e(rupiah($w['harga_tiket'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="loket_tanggal">Tanggal kunjungan</label>
                    <select class="form-select <?= error_for('tanggal_kunjungan') ? 'is-invalid' : '' ?>" id="loket_tanggal" name="tanggal_kunjungan" required>
                        <?php foreach ($kuota as $tgl => $k):
                            $sisa = max(0, (int) $k['sisa']);
                        ?>
                            <option value="<?= e($tgl) ?>" <?= $tgl === old('tanggal_kunjungan', today()) ? 'selected' : '' ?> <?= $sisa <= 0 ? 'disabled' : '' ?>>
                                <?= e(tanggal_pendek($tgl)) ?> &mdash; <?= $sisa > 0 ? "Sisa {$sisa} tiket" : 'Habis' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (error_for('tanggal_kunjungan')): ?><div class="invalid-feedback"><?= e(error_for('tanggal_kunjungan')) ?></div><?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="loket_jumlah">Jumlah tiket</label>
                    <input type="number" class="form-control tnum <?= error_for('jumlah_tiket') ? 'is-invalid' : '' ?>" id="loket_jumlah" name="jumlah_tiket"
                           value="<?= e(old('jumlah_tiket', 1)) ?>" min="1" max="<?= $maksTiket ?>" required>
                    <?php if (error_for('jumlah_tiket')): ?><div class="invalid-feedback"><?= e(error_for('jumlah_tiket')) ?></div><?php endif; ?>
                </div>

                <div class="d-flex justify-content-between align-items-center py-2 px-3 mb-3 rounded" style="background-color: var(--twp-neutral);">
                    <span class="text-muted-twp">Total tagihan</span>
                    <span class="headline-md tnum mb-0" id="loketTotal"><?= e(rupiah($wAktif['harga_tiket'])) ?></span>
                </div>

                <button type="submit" class="btn btn-primary w-100" data-loading-text="Membuat pesanan...">Lanjut ke pembayaran loket</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="p-3 border-bottom">
                <h2 class="headline-md mb-0">Transaksi loket terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-twp">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pembeli</th>
                            <th>Wisata</th>
                            <th class="text-end">Tiket</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$terbaru): ?>
                            <tr><td colspan="7" class="text-center text-muted-twp py-4">Belum ada transaksi loket.</td></tr>
                        <?php else: foreach ($terbaru as $p): ?>
                        <tr>
                            <td class="tnum fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                            <td><?= e($p['nama_pembeli']) ?></td>
                            <td><?= e($p['nama_wisata']) ?></td>
                            <td class="text-end tnum"><?= (int) $p['jumlah_tiket'] ?></td>
                            <td class="text-end tnum"><?= e(rupiah($p['total_harga'])) ?></td>
                            <td><?= badge_status($p['status_pesanan']) ?></td>
                            <td class="text-end">
                                <?php if ($p['status_pesanan'] === 'menunggu_bayar'): ?>
                                    <a href="<?= e(url('/admin/loket/' . $p['kode_pesanan'] . '/bayar')) ?>" class="btn btn-primary btn-sm">Bayar</a>
                                <?php elseif (in_array($p['status_pesanan'], ['lunas', 'terpakai'], true)): ?>
                                    <a href="<?= e(url('/tiket/' . $p['kode_pesanan'])) ?>" class="btn btn-outline-primary btn-sm">Cetak</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const selW = document.getElementById('loket_wisata');
    const selT = document.getElementById('loket_tanggal');
    const inpJ = document.getElementById('loket_jumlah');
    const lblT = document.getElementById('loketTotal');
    if (!selW) return;
    const apiUrl = <?= json_encode(url('/api/kuota')) ?>;
    const bulan = <?= json_encode(BULAN_PENDEK) ?>;

    function hitung() {
        const opt = selW.options[selW.selectedIndex];
        const harga = parseFloat(opt?.dataset.harga || '0');
        const j = Math.max(1, parseInt(inpJ.value || '1', 10));
        lblT.textContent = formatRupiah(harga * j);
    }

    selW.addEventListener('change', async () => {
        hitung();
        selT.innerHTML = '<option value="">Memuat tanggal...</option>';
        const res = await fetch(apiUrl + '?wisata=' + selW.value);
        const json = await res.json();
        selT.innerHTML = '';
        (json.kuota || []).forEach((k) => {
            const [y, m, d] = k.tanggal.split('-').map(Number);
            const o = document.createElement('option');
            o.value = k.tanggal;
            o.textContent = d + ' ' + bulan[m] + ' ' + y + ' — ' + (k.sisa > 0 ? 'Sisa ' + k.sisa + ' tiket' : 'Habis');
            if (k.sisa <= 0) o.disabled = true;
            selT.appendChild(o);
        });
    });
    inpJ.addEventListener('input', hitung);
    hitung();
})();
</script>
