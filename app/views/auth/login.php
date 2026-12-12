<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card p-4">
            <h1 class="headline-lg mb-1">Masuk</h1>
            <p class="body-sm text-muted-twp mb-4">Masuk untuk memesan tiket, melihat e-tiket, atau membuka panel petugas.</p>

            <form method="post" action="<?= e(url('/login')) ?>" data-loading>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Username atau email</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= e(old('username')) ?>" required autofocus autocomplete="username">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100" data-loading-text="Memeriksa...">Masuk</button>
            </form>

            <hr class="my-4">
            <p class="body-sm text-center mb-0">
                Belum punya akun pengunjung?
                <a href="<?= e(url('/registrasi')) ?>" class="fw-semibold">Daftar sekarang</a>
            </p>
        </div>

        <div class="card p-3 mt-3 body-sm">
            <div class="fw-semibold mb-2">Akun contoh untuk pengujian:</div>
            <div class="text-muted-twp">
                Pengunjung: <code>budi</code> / <code>budi12345</code><br>
                Admin: <code>admin</code> / <code>admin12345</code><br>
                Petugas Kebun Stroberi: <code>petugas_stroberi</code> / <code>petugas12345</code><br>
                Supervisor: <code>supervisor</code> / <code>super12345</code>
            </div>
        </div>
    </div>
</div>
