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
<header class="navbar-twp px-3 py-2">
    <div class="container d-flex align-items-center justify-content-between gap-2" style="max-width: 680px;">
        <div>
            <div class="fw-bold d-flex align-items-center gap-2">
                <?php if (!empty(Auth::user()['slug_wisata_tugas'])): ?>
                    <span class="wisata-dot dot-<?= e(aksen_wisata(Auth::user()['slug_wisata_tugas'])) ?>"></span>
                <?php endif; ?>
                <span><?= e(Auth::user()['nama_wisata_tugas'] ?? 'Petugas gerbang') ?></span>
            </div>
            <div class="body-sm text-muted-twp"><?= e(Auth::user()['nama']) ?> &middot; <?= e(tanggal_panjang(today())) ?></div>
        </div>
        <form method="post" action="<?= e(url('/logout')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-primary btn-sm">Keluar</button>
        </form>
    </div>
</header>

<main class="container my-3 flex-grow-1" style="max-width: 680px;">
    <?php require BASE_PATH . '/app/views/partials/flashes.php'; ?>
    <?= $content ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
