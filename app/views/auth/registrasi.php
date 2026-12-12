<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card p-4">
            <h1 class="headline-lg mb-1">Daftar akun pengunjung</h1>
            <p class="body-sm text-muted-twp mb-4">Buat akun untuk memesan tiket secara daring dan menyimpan e-tiket kamu.</p>

            <form method="post" action="<?= e(url('/registrasi')) ?>" data-loading novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input type="text" class="form-control <?= error_for('nama') ? 'is-invalid' : '' ?>" id="nama" name="nama" value="<?= e(old('nama')) ?>" required>
                    <?php if (error_for('nama')): ?><div class="invalid-feedback"><?= e(error_for('nama')) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control <?= error_for('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= e(old('username')) ?>" required autocomplete="username">
                    <div class="form-text">Huruf kecil, angka, dan garis bawah, 4 sampai 30 karakter.</div>
                    <?php if (error_for('username')): ?><div class="invalid-feedback"><?= e(error_for('username')) ?></div><?php endif; ?>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control <?= error_for('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
                        <?php if (error_for('email')): ?><div class="invalid-feedback"><?= e(error_for('email')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="tel" class="form-control <?= error_for('no_hp') ? 'is-invalid' : '' ?>" id="no_hp" name="no_hp" value="<?= e(old('no_hp')) ?>" placeholder="081234567890" required>
                        <?php if (error_for('no_hp')): ?><div class="invalid-feedback"><?= e(error_for('no_hp')) ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control <?= error_for('password') ? 'is-invalid' : '' ?>" id="password" name="password" required autocomplete="new-password">
                        <div class="form-text">Minimal 8 karakter.</div>
                        <?php if (error_for('password')): ?><div class="invalid-feedback"><?= e(error_for('password')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="password_konfirmasi">Ulangi password</label>
                        <input type="password" class="form-control <?= error_for('password_konfirmasi') ? 'is-invalid' : '' ?>" id="password_konfirmasi" name="password_konfirmasi" required autocomplete="new-password">
                        <?php if (error_for('password_konfirmasi')): ?><div class="invalid-feedback"><?= e(error_for('password_konfirmasi')) ?></div><?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100" data-loading-text="Mendaftarkan...">Daftar akun</button>
            </form>

            <hr class="my-4">
            <p class="body-sm text-center mb-0">
                Sudah punya akun? <a href="<?= e(url('/login')) ?>" class="fw-semibold">Masuk</a>
            </p>
        </div>
    </div>
</div>
