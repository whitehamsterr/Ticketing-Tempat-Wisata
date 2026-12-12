<?php
$qEkspor = http_build_query(array_filter(['dari' => $dari, 'sampai' => $sampai, 'wisata' => $idWisata]));
$totalPendapatan = array_sum(array_column($ringkasan, 'pendapatan'));
$totalTiket = array_sum(array_column($ringkasan, 'jumlah_tiket'));
$totalOnline = array_sum(array_column($ringkasan, 'tiket_online'));
$totalLoket = array_sum(array_column($ringkasan, 'tiket_loket'));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="headline-lg mb-0">Laporan penjualan</h1>
        <p class="body-sm text-muted-twp mb-0">Menampilkan semua transaksi lunas (online dan loket) pada periode terpilih.</p>
    </div>
    <?php if ($baris): ?>
    <div class="d-flex gap-2">
        <a href="<?= e(url('/admin/laporan/ekspor?format=excel&' . $qEkspor)) ?>" class="btn btn-outline-primary">Ekspor Excel</a>
        <a href="<?= e(url('/admin/laporan/ekspor?format=pdf&' . $qEkspor)) ?>" class="btn btn-primary">Ekspor PDF</a>
    </div>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(url('/admin/laporan')) ?>" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label" for="wisata">Wisata</label>
            <select class="form-select" id="wisata" name="wisata">
                <option value="">Semua wisata</option>
                <?php foreach ($wisata as $w): ?>
                    <option value="<?= (int) $w['id_wisata'] ?>" <?= (int) $w['id_wisata'] === $idWisata ? 'selected' : '' ?>>
                        <?= e($w['nama_wisata']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="dari">Dari tanggal</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="sampai">Sampai tanggal</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        </div>
        <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-primary w-100">Tampilkan</button>
        </div>
    </div>
</form>

<?php if (!$baris): ?>
<div class="card p-4">
    <p class="mb-0 text-muted-twp">Belum ada transaksi lunas untuk wisata dan periode ini. Ubah filter tanggal atau wisata di atas.</p>
</div>
<?php else: ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Total pendapatan</div>
            <div class="headline-md tnum mb-0"><?= e(rupiah($totalPendapatan)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Total tiket terjual</div>
            <div class="headline-md tnum mb-0"><?= angka($totalTiket) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Penjualan online</div>
            <div class="headline-md tnum mb-0"><?= angka($totalOnline) ?> <span class="body-sm text-muted-twp fw-normal">(<?= $totalTiket ? round($totalOnline / $totalTiket * 100) : 0 ?>%)</span></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Penjualan loket</div>
            <div class="headline-md tnum mb-0"><?= angka($totalLoket) ?> <span class="body-sm text-muted-twp fw-normal">(<?= $totalTiket ? round($totalLoket / $totalTiket * 100) : 0 ?>%)</span></div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="p-3 border-bottom">
        <h2 class="headline-md mb-0">Ringkasan per wisata</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Wisata</th>
                    <th class="text-end">Pesanan</th>
                    <th class="text-end">Tiket online</th>
                    <th class="text-end">Tiket loket</th>
                    <th class="text-end">Total tiket</th>
                    <th class="text-end">Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ringkasan as $r): ?>
                <tr>
                    <td>
                        <span class="d-inline-flex align-items-center gap-2 fw-semibold">
                            <span class="wisata-dot dot-<?= e(aksen_wisata($r['slug'])) ?>"></span>
                            <?= e($r['nama_wisata']) ?>
                        </span>
                    </td>
                    <td class="text-end tnum"><?= angka($r['jumlah_pesanan']) ?></td>
                    <td class="text-end tnum"><?= angka($r['tiket_online']) ?></td>
                    <td class="text-end tnum"><?= angka($r['tiket_loket']) ?></td>
                    <td class="text-end tnum fw-semibold"><?= angka($r['jumlah_tiket']) ?></td>
                    <td class="text-end tnum fw-semibold"><?= e(rupiah($r['pendapatan'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="headline-md mb-0">Rincian transaksi (<?= angka(count($baris)) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Waktu bayar</th>
                    <th>Kode pesanan</th>
                    <th>Pembeli</th>
                    <th>Kanal</th>
                    <th>Metode</th>
                    <th>Wisata</th>
                    <th>Kunjungan</th>
                    <th class="text-end">Tiket</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($baris as $b): ?>
                <tr>
                    <td><?= e(waktu_pendek($b['waktu_bayar'])) ?></td>
                    <td class="tnum fw-semibold"><?= e($b['kode_pesanan']) ?></td>
                    <td><?= e($b['nama_pembeli']) ?></td>
                    <td><?= $b['kanal'] === 'loket' ? 'Loket' : 'Online' ?></td>
                    <td><?= e(label_metode($b['metode'])) ?></td>
                    <td><?= e($b['nama_wisata']) ?></td>
                    <td><?= e(tanggal_pendek($b['tanggal_kunjungan'])) ?></td>
                    <td class="text-end tnum"><?= (int) $b['jumlah_tiket'] ?></td>
                    <td class="text-end tnum fw-semibold"><?= e(rupiah($b['total_harga'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
