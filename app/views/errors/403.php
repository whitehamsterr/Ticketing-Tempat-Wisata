<div class="card p-4 mx-auto" style="max-width: 520px;">
    <h1 class="headline-lg mb-2">Akses ditolak</h1>
    <p class="text-muted-twp mb-3">Kamu tidak memiliki hak akses untuk membuka halaman ini.</p>
    <div>
        <a href="<?= e(url(Auth::check() ? Auth::homeFor(Auth::role()) : '/')) ?>" class="btn btn-primary">Kembali ke halaman utama</a>
    </div>
</div>
