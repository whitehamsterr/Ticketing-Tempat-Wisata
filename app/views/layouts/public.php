<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - <?= e(config('app_name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-md navbar-twp sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(url('/')) ?>">
            <span><?= e(config('app_name')) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublik" aria-controls="navPublik" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navPublik">
            <ul class="navbar-nav me-auto gap-1 mt-2 mt-md-0">
                <li class="nav-item">
                    <a class="nav-link <?= is_active('/', true) ? 'active' : '' ?>" href="<?= e(url('/')) ?>">Wisata</a>
                </li>
                <?php if (!Auth::check() || Auth::is('pengunjung')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= is_active('/pesan') ? 'active' : '' ?>" href="<?= e(url('/pesan')) ?>">Pesan tiket</a>
                </li>
                <?php endif; ?>
                <?php if (Auth::is('pengunjung')): ?>
                <li class="nav-item">
                    <a class="nav-link <?= is_active('/pesanan') ? 'active' : '' ?>" href="<?= e(url('/pesanan')) ?>">Pesanan saya</a>
                </li>
                <?php elseif (Auth::check()): ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e(url(Auth::homeFor(Auth::role()))) ?>">Panel <?= e(strtolower(label_role(Auth::role()))) ?></a>
                </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                <?php if (Auth::check()): ?>
                    <span class="body-sm text-muted-twp me-1"><?= e(Auth::user()['nama']) ?></span>
                    <form method="post" action="<?= e(url('/logout')) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Keluar</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(url('/login')) ?>">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('/registrasi')) ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container my-4 flex-grow-1">
    <?php require BASE_PATH . '/app/views/partials/flashes.php'; ?>
    <?= $content ?>
</main>

<footer class="border-top bg-white py-3 mt-auto no-print">
    <div class="container d-flex flex-wrap justify-content-between gap-2 body-sm text-muted-twp">
        <span><?= e(config('app_name')) ?> &mdash; Kebun Stroberi, Kolam Renang, Taman Kelinci</span>
        <span>Jam layanan daring 24 jam (WIB)</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
