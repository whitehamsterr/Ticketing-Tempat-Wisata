<div class="row g-2 mb-3">
    <div class="col-6">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Masuk hari ini</div>
            <div class="headline-md tnum mb-0" id="statMasuk"><?= angka($ringkas['masuk']) ?> <span class="body-sm text-muted-twp fw-normal">/ <?= angka($ringkas['harapan']) ?></span></div>
        </div>
    </div>
    <div class="col-6">
        <div class="card p-3">
            <div class="body-sm text-muted-twp">Ditolak hari ini</div>
            <div class="headline-md tnum mb-0" id="statDitolak"><?= angka($ringkas['ditolak']) ?></div>
        </div>
    </div>
</div>

<!-- Panel hasil pemindaian -->
<div id="panelHasil" class="mb-3 <?= $hasilTerakhir ? '' : 'd-none' ?>">
    <?php
    $v = $hasilTerakhir['valid'] ?? false;
    $t = $hasilTerakhir['tiket'] ?? null;
    ?>
    <div id="boxHasil" class="scanner-result <?= $v ? 'scanner-valid' : 'scanner-ditolak' ?>">
        <div class="d-flex align-items-start gap-3">
            <div id="ikonHasil" style="font-size: 32px; line-height: 1;" aria-hidden="true"><?= $v ? '&#10003;' : '&#10005;' ?></div>
            <div class="flex-grow-1">
                <div class="scanner-result-title" id="judulHasil"><?= e($hasilTerakhir['pesan'] ?? '') ?></div>
                <div class="mt-1" id="alasanHasil" style="font-size: 18px;">
                    <?php if (!empty($hasilTerakhir['alasan'])): ?>
                        <?= e($hasilTerakhir['alasan']) ?>
                    <?php elseif ($t): ?>
                        <?= e($t['nama_pembeli']) ?> &middot; <?= e($t['kode_pesanan']) ?>
                        <?php if (isset($t['sisa_belum_masuk']) && $t['sisa_belum_masuk'] > 0): ?>
                            (masih <?= (int) $t['sisa_belum_masuk'] ?> tiket lagi dalam pesanan ini)
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <button type="button" id="btnBerikutnya" class="btn bg-white text-dark w-100 mt-3">Pindai tiket berikutnya</button>
    </div>
</div>

<!-- Area pindai kamera & input kode -->
<div class="card p-3 p-md-4 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="headline-md mb-0">Pindai QR tiket</h1>
        <button type="button" id="btnKamera" class="btn btn-outline-primary btn-sm">Buka kamera</button>
    </div>

    <div id="areaKamera" class="d-none mb-3 text-center">
        <div id="qr-reader"></div>
        <p class="body-sm text-muted-twp mt-2 mb-0" id="statusKamera">Arahkan kamera ke kode QR pada e-tiket pengunjung.</p>
    </div>

    <form method="post" action="<?= e(url('/petugas/validasi')) ?>" id="formScan">
        <?= csrf_field() ?>
        <label class="form-label" for="kode_qr">Atau ketik / tempel kode tiket</label>
        <div class="d-flex gap-2">
            <input type="text" class="form-control tnum" id="kode_qr" name="kode_qr"
                   placeholder="TKT-..." autocomplete="off" autofocus required>
            <button type="submit" class="btn btn-primary" id="btnPeriksa">Periksa</button>
        </div>
    </form>
</div>

<!-- Riwayat hari ini -->
<div class="card">
    <div class="p-3 border-bottom">
        <h2 class="headline-md mb-0">Pemindaian terakhir hari ini</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-twp">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode</th>
                    <th>Hasil</th>
                </tr>
            </thead>
            <tbody id="tabelRiwayat">
                <?php if (!$riwayat): ?>
                    <tr id="rowKosong"><td colspan="3" class="text-center text-muted-twp py-3">Belum ada tiket dipindai hari ini.</td></tr>
                <?php else: foreach ($riwayat as $r): ?>
                <tr>
                    <td class="tnum"><?= e(jam($r['waktu_scan'])) ?></td>
                    <td class="tnum">
                        <div class="fw-semibold"><?= e($r['kode_dipindai']) ?></div>
                        <?php if ($r['nama_pembeli']): ?><div class="body-sm text-muted-twp"><?= e($r['nama_pembeli']) ?></div><?php endif; ?>
                    </td>
                    <td>
                        <span class="badge-status <?= $r['hasil'] === 'valid' ? 'badge-status-lunas' : 'badge-status-batal' ?>">
                            <?= $r['hasil'] === 'valid' ? 'Valid' : 'Ditolak' ?>
                        </span>
                        <?php if ($r['hasil'] !== 'valid'): ?>
                            <div class="body-sm text-muted-twp mt-1"><?= e($r['keterangan']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const form = document.getElementById('formScan');
    const input = document.getElementById('kode_qr');
    const btnPeriksa = document.getElementById('btnPeriksa');
    const panel = document.getElementById('panelHasil');
    const box = document.getElementById('boxHasil');
    const ikon = document.getElementById('ikonHasil');
    const judul = document.getElementById('judulHasil');
    const alasan = document.getElementById('alasanHasil');
    const tabel = document.getElementById('tabelRiwayat');
    const csrf = form.querySelector('input[name="_csrf"]').value;

    let sedangKirim = false;
    let jedaScan = false;
    let scanner = null;
    let kameraAktif = false;

    function tampilHasil(d) {
        panel.classList.remove('d-none');
        box.className = 'scanner-result ' + (d.valid ? 'scanner-valid' : 'scanner-ditolak');
        ikon.innerHTML = d.valid ? '&#10003;' : '&#10005;';
        judul.textContent = d.pesan;
        if (d.alasan) {
            alasan.textContent = d.alasan;
        } else if (d.tiket) {
            let txt = d.tiket.nama_pembeli + ' · ' + d.tiket.kode_pesanan;
            if (d.tiket.sisa_belum_masuk > 0) {
                txt += ' (masih ' + d.tiket.sisa_belum_masuk + ' tiket lagi dalam pesanan ini)';
            }
            alasan.textContent = txt;
        } else {
            alasan.textContent = '';
        }

        if (d.ringkas) {
            document.getElementById('statMasuk').innerHTML = d.ringkas.masuk + ' <span class="body-sm text-muted-twp fw-normal">/ ' + d.ringkas.harapan + '</span>';
            document.getElementById('statDitolak').textContent = d.ringkas.ditolak;
        }

        const rowKosong = document.getElementById('rowKosong');
        if (rowKosong) rowKosong.remove();
        const tr = document.createElement('tr');
        tr.innerHTML = '<td class="tnum"></td><td class="tnum"><div class="fw-semibold"></div></td><td></td>';
        tr.children[0].textContent = d.waktu_scan || '';
        tr.children[1].children[0].textContent = d.kode || '';
        if (d.tiket?.nama_pembeli) {
            const sub = document.createElement('div');
            sub.className = 'body-sm text-muted-twp';
            sub.textContent = d.tiket.nama_pembeli;
            tr.children[1].appendChild(sub);
        }
        const badge = document.createElement('span');
        badge.className = 'badge-status ' + (d.valid ? 'badge-status-lunas' : 'badge-status-batal');
        badge.textContent = d.valid ? 'Valid' : 'Ditolak';
        tr.children[2].appendChild(badge);
        if (!d.valid && d.alasan) {
            const ket = document.createElement('div');
            ket.className = 'body-sm text-muted-twp mt-1';
            ket.textContent = d.alasan;
            tr.children[2].appendChild(ket);
        }
        tabel.prepend(tr);
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    async function kirimKode(kode) {
        if (sedangKirim || !kode.trim()) return;
        sedangKirim = true;
        btnPeriksa.disabled = true;
        try {
            const body = new URLSearchParams({ _csrf: csrf, kode_qr: kode.trim() });
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await res.json();
            tampilHasil(data);
            input.value = '';
        } catch (_) {
            form.submit();
        } finally {
            sedangKirim = false;
            btnPeriksa.disabled = false;
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        kirimKode(input.value);
    });

    document.getElementById('btnBerikutnya').addEventListener('click', () => {
        panel.classList.add('d-none');
        jedaScan = false;
        input.value = '';
        input.focus();
    });

    const btnKamera = document.getElementById('btnKamera');
    const areaKamera = document.getElementById('areaKamera');
    const statusKamera = document.getElementById('statusKamera');

    btnKamera.addEventListener('click', async () => {
        if (typeof Html5Qrcode === 'undefined') {
            statusKamera.textContent = 'Pemindai kamera gagal dimuat. Gunakan kolom ketik kode.';
            areaKamera.classList.remove('d-none');
            return;
        }
        if (kameraAktif && scanner) {
            await scanner.stop();
            kameraAktif = false;
            areaKamera.classList.add('d-none');
            btnKamera.textContent = 'Buka kamera';
            return;
        }
        areaKamera.classList.remove('d-none');
        btnKamera.textContent = 'Tutup kamera';
        scanner = scanner || new Html5Qrcode('qr-reader');
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decoded) => {
                    if (jedaScan) return;
                    jedaScan = true;
                    kirimKode(decoded);
                }
            );
            kameraAktif = true;
            statusKamera.textContent = 'Arahkan kamera ke kode QR pada e-tiket pengunjung.';
        } catch (_) {
            statusKamera.textContent = 'Kamera tidak dapat diakses. Izinkan akses kamera di browser atau ketik kode tiket.';
            kameraAktif = false;
            btnKamera.textContent = 'Buka kamera';
        }
    });
})();
</script>
