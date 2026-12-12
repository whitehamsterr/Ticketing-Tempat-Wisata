<?php
$totalPendapatan = array_sum(array_column($ringkasan, 'pendapatan'));
$totalTiket = array_sum(array_column($ringkasan, 'jumlah_tiket'));
$totalOnline = array_sum(array_column($ringkasan, 'tiket_online'));
$totalLoket = array_sum(array_column($ringkasan, 'tiket_loket'));

$aksenWarna = ['stroberi' => '#C62828', 'kolam' => '#1565C0', 'kelinci' => '#7B5B2E'];
$polaGaris  = ['stroberi' => [], 'kolam' => [6, 4], 'kelinci' => [2, 3]];
$gayaTitik  = ['stroberi' => 'circle', 'kolam' => 'triangle', 'kelinci' => 'rect'];

$datasetJual = [];
$datasetMasuk = [];
foreach ($wisata as $w) {
    $wid = (int) $w['id_wisata'];
    if (!isset($seriJual[$wid])) continue;
    $slug = aksen_wisata($w['slug']);
    $warna = $aksenWarna[$slug] ?? '#2E7D32';
    $common = [
        'label'           => $w['nama_wisata'],
        'borderColor'     => $warna,
        'backgroundColor' => $warna,
        'borderDash'      => $polaGaris[$slug] ?? [],
        'pointStyle'      => $gayaTitik[$slug] ?? 'circle',
        'pointRadius'     => 4,
        'tension'         => 0.2,
    ];
    $datasetJual[]  = $common + ['data' => $seriJual[$wid]];
    $datasetMasuk[] = $common + ['data' => $seriMasuk[$wid]];
}
?>

<h1 class="headline-lg mb-1">Grafik penjualan (EIS)</h1>
<p class="body-sm text-muted-twp mb-4">Pantau pendapatan dan jumlah pengunjung masuk per wisata pada periode harian atau bulanan.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Total pendapatan</div>
            <div class="headline-md tnum mb-0"><?= e(rupiah($totalPendapatan)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Tiket terjual</div>
            <div class="headline-md tnum mb-0"><?= angka($totalTiket) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Porsi online</div>
            <div class="headline-md tnum mb-0"><?= angka($totalOnline) ?> <span class="body-sm text-muted-twp fw-normal">(<?= $totalTiket ? round($totalOnline / $totalTiket * 100) : 0 ?>%)</span></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Porsi loket</div>
            <div class="headline-md tnum mb-0"><?= angka($totalLoket) ?> <span class="body-sm text-muted-twp fw-normal">(<?= $totalTiket ? round($totalLoket / $totalTiket * 100) : 0 ?>%)</span></div>
        </div>
    </div>
</div>

<form method="get" action="<?= e(url('/supervisor')) ?>" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-3">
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
        <div class="col-6 col-md-2">
            <label class="form-label" for="periode">Periode</label>
            <select class="form-select" id="periode" name="periode">
                <option value="harian" <?= $periode === 'harian' ? 'selected' : '' ?>>Harian</option>
                <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="dari">Dari tanggal</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="sampai">Sampai tanggal</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>">
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-primary w-100">Terapkan</button>
        </div>
    </div>
</form>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card p-3 p-md-4 h-100">
            <h2 class="headline-md mb-3">Pendapatan penjualan (Rp)</h2>
            <div style="position: relative; height: 290px;">
                <canvas id="chartJual"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card p-3 p-md-4 h-100">
            <h2 class="headline-md mb-3">Pengunjung masuk (tiket dipindai)</h2>
            <div style="position: relative; height: 290px;">
                <canvas id="chartMasuk"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="p-3 border-bottom">
        <h2 class="headline-md mb-0">Perbandingan antar wisata (<?= e(tanggal_pendek($dari)) ?> &ndash; <?= e(tanggal_pendek($sampai)) ?>)</h2>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(() => {
    const labels = <?= json_encode($labelTampil, JSON_UNESCAPED_UNICODE) ?>;
    const opsiUmum = (formatY) => ({
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, font: { size: 13 } } },
        },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 12 }, color: '#52606D' } },
            y: { beginAtZero: true, ticks: { font: { size: 12 }, color: '#52606D', callback: formatY } }
        }
    });

    new Chart(document.getElementById('chartJual'), {
        type: 'line',
        data: { labels, datasets: <?= json_encode($datasetJual, JSON_UNESCAPED_UNICODE) ?> },
        options: opsiUmum((v) => 'Rp ' + Number(v).toLocaleString('id-ID')),
    });

    new Chart(document.getElementById('chartMasuk'), {
        type: 'line',
        data: { labels, datasets: <?= json_encode($datasetMasuk, JSON_UNESCAPED_UNICODE) ?> },
        options: opsiUmum((v) => Number(v).toLocaleString('id-ID')),
    });
})();
</script>
