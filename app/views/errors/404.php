<div class="card p-4 mx-auto" style="max-width: 520px;">
    <h1 class="headline-lg mb-2">Halaman tidak ditemukan</h1>
    <p class="text-muted-twp mb-3">Alamat yang kamu buka tidak tersedia atau sudah dipindahkan.</p>
    <div>
        <a href="<?= e(url(Auth::check() ? Auth::homeFor(Auth::role()) : '/')) ?>" class="btn btn-primary">Kembali ke beranda</a>
    </div>
</div>
