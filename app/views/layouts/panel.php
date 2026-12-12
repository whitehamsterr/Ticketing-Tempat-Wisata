<?php
$isAdmin = Auth::is('admin');
$menu = $isAdmin ? [
    ['label' => 'Dashboard',          'path' => '/admin',         'exact' => true],
    ['label' => 'Pembelian di loket', 'path' => '/admin/loket',   'exact' => false],
    ['label' => 'Pesanan',            'path' => '/admin/pesanan', 'exact' => false],
    ['label' => 'Kuota harian',       'path' => '/admin/kuota',   'exact' => false],
    ['label' => 'Data wisata',        'path' => '/admin/wisata',  'exact' => false],
    ['label' => 'Laporan penjualan',  'path' => '/admin/laporan', 'exact' => false],
] : [
    ['label' => 'Grafik penjualan (EIS)', 'path' => '/supervisor', 'exact' => true],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - <?= e(config('app_name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="d-lg-flex min-vh-100">
    <!-- Header HP -->
    <header class="d-lg-none navbar-twp px-3 py-2 d-flex align-items-center justify-content-between sticky-top no-print">
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarPanel" aria-controls="sidebarPanel">
            Menu
        </button>
        <span class="fw-bold"><?= e(config('app_name')) ?></span>
        <span class="body-sm text-muted-twp"><?= e(label_role(Auth::role())) ?></span>
    </header>

    <!-- Sidebar desktop + offcanvas HP -->
    <aside class="offcanvas-lg offcanvas-start sidebar-twp no-print" tabindex="-1" id="sidebarPanel" aria-label="Navigasi panel">
        <div class="offcanvas-header border-bottom">
            <span class="fw-bold"><?= e(config('app_name')) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarPanel" aria-label="Tutup"></button>
        </div>
        <div class="d-flex flex-column h-100 p-3 w-100">
            <div class="d-none d-lg-block pb-3 mb-3 border-bottom">
                <div class="fw-bold"><?= e(config('app_name')) ?></div>
                <div class="body-sm text-muted-twp"><?= e(label_role(Auth::role())) ?></div>
            </div>
            <nav class="nav flex-column gap-1 flex-grow-1">
                <?php foreach ($menu as $m): ?>
                    <a class="nav-link <?= is_active($m['path'], $m['exact']) ? 'active' : '' ?>" href="<?= e(url($m['path'])) ?>">
                        <?= e($m['label']) ?>
                    </a>
                <?php endforeach; ?>
                <hr class="my-2">
                <a class="nav-link" href="<?= e(url('/')) ?>">Lihat halaman pengunjung</a>
            </nav>
            <div class="pt-3 border-top mt-3">
                <div class="body-sm fw-semibold mb-2"><?= e(Auth::user()['nama']) ?></div>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Konten utama -->
    <main class="flex-grow-1 p-3 p-lg-4 main-panel" style="min-width: 0;">
        <div class="container-fluid px-0" style="max-width: 1200px;">
            <?php require BASE_PATH . '/app/views/partials/flashes.php'; ?>
            <?= $content ?>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
