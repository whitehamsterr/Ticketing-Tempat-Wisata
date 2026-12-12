<?php
$langkahAktif = 1;
require BASE_PATH . '/app/views/partials/stepper.php';

$wisataMap = [];
foreach ($daftarWisata as $w) {
    $wisataMap[(int) $w['id_wisata']] = $w;
}
$wAktif = $wisataMap[$wisataTerpilih] ?? ($daftarWisata[0] ?? null);
$jumlahAwal = max(1, min($maksTiket, (int) old('jumlah_tiket', 1)));
?>

<h1 class="headline-lg mb-3">Pesan tiket</h1>

<?php if (!$daftarWisata): ?>
    <div class="card p-4">
        <p class="mb-0 text-muted-twp">Belum ada wisata yang aktif untuk pemesanan.</p>
    </div>
<?php else: ?>
<form method="post" action="<?= e(url('/pesan')) ?>" id="formPesan" data-loading>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card p-3 p-md-4 mb-3">
                <label class="form-label" for="id_wisata">1. Pilih wisata</label>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($daftarWisata as $w): ?>
                    <label class="option-card d-flex align-items-center justify-content-between gap-2">
                        <span class="d-flex align-items-center gap-2">
                            <input class="form-check-input mt-0" type="radio" name="id_wisata" value="<?= (int) $w['id_wisata'] ?>"
                                <?= (int) $w['id_wisata'] === (int) $wAktif['id_wisata'] ? 'checked' : '' ?>>
                            <span class="wisata-dot dot-<?= e(aksen_wisata($w['slug'])) ?>" aria-hidden="true"></span>
                            <span class="fw-semibold"><?= e($w['nama_wisata']) ?></span>
                        </span>
                        <span class="tnum fw-semibold"><?= e(rupiah($w['harga_tiket'])) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php if (error_for('id_wisata')): ?><div class="text-danger body-sm mt-1"><?= e(error_for('id_wisata')) ?></div><?php endif; ?>
            </div>

            <div class="card p-3 p-md-4 mb-3">
                <label class="form-label" for="tanggal_kunjungan">2. Pilih tanggal kunjungan</label>
                <select class="form-select <?= error_for('tanggal_kunjungan') ? 'is-invalid' : '' ?>" id="tanggal_kunjungan" name="tanggal_kunjungan" required>
                    <option value="">-- Pilih tanggal yang tersedia --</option>
                    <?php foreach ($kuota as $tgl => $k):
                        $sisa = max(0, (int) $k['sisa']);
                        $hari = HARI[(int) date('w', strtotime($tgl))];
                    ?>
                        <option value="<?= e($tgl) ?>" data-sisa="<?= $sisa ?>" data-total="<?= (int) $k['kuota_total'] ?>"
                            <?= $tgl === $tanggalTerpilih ? 'selected' : '' ?>
                            <?= $sisa <= 0 ? 'disabled' : '' ?>>
                            <?= e(tanggal_panjang($tgl)) ?> (<?= e($hari) ?>) &mdash; <?= $sisa > 0 ? "Sisa {$sisa} tiket" : 'Habis' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Hanya tanggal yang sudah dibuka kuotanya yang tampil di daftar.</div>
                <?php if (error_for('tanggal_kunjungan')): ?><div class="invalid-feedback"><?= e(error_for('tanggal_kunjungan')) ?></div><?php endif; ?>

                <div class="mt-3 d-flex align-items-center justify-content-between" id="infoKuotaBox">
                    <span class="body-sm text-muted-twp">Sisa kuota tanggal terpilih</span>
                    <span id="infoKuotaBadge"><?= indikator_kuota(null, null) ?></span>
                </div>
            </div>

            <div class="card p-3 p-md-4">
                <label class="form-label" for="jumlah_tiket">3. Jumlah tiket</label>
                <div class="d-flex align-items-center gap-2" style="max-width: 220px;">
                    <button type="button" class="btn btn-outline-primary" id="btnKurang" aria-label="Kurangi jumlah tiket">&minus;</button>
                    <input type="number" class="form-control text-center tnum <?= error_for('jumlah_tiket') ? 'is-invalid' : '' ?>"
                           id="jumlah_tiket" name="jumlah_tiket" min="1" max="<?= $maksTiket ?>" value="<?= $jumlahAwal ?>" required>
                    <button type="button" class="btn btn-outline-primary" id="btnTambah" aria-label="Tambah jumlah tiket">+</button>
                </div>
                <div class="form-text">Maksimal <?= $maksTiket ?> tiket per pesanan. Satu tiket berlaku untuk satu orang.</div>
                <?php if (error_for('jumlah_tiket')): ?><div class="invalid-feedback d-block"><?= e(error_for('jumlah_tiket')) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card p-3 p-md-4 sticky-lg-top" style="top: 84px;">
                <h2 class="headline-md mb-3">Ringkasan pesanan</h2>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted-twp">Wisata</span>
                    <span class="fw-semibold" id="sumWisata"><?= e($wAktif['nama_wisata']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted-twp">Tanggal</span>
                    <span class="fw-semibold" id="sumTanggal"><?= $tanggalTerpilih ? e(tanggal_panjang($tanggalTerpilih)) : 'Belum dipilih' ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted-twp">Harga satuan</span>
                    <span class="tnum" id="sumHarga"><?= e(rupiah($wAktif['harga_tiket'])) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                    <span class="text-muted-twp">Jumlah tiket</span>
                    <span class="tnum" id="sumJumlah"><?= $jumlahAwal ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="label-lg">Total bayar</span>
                    <span class="headline-md tnum mb-0" id="sumTotal"><?= e(rupiah($wAktif['harga_tiket'] * $jumlahAwal)) ?></span>
                </div>

                <div class="sticky-cta-mobile">
                    <button type="submit" class="btn btn-primary w-100" id="btnPesan" data-loading-text="Menahan kuota...">
                        Lanjut ke pembayaran
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(() => {
    const wisataData = <?= json_encode(array_map(fn($w) => [
        'id' => (int) $w['id_wisata'],
        'nama' => $w['nama_wisata'],
        'harga' => (float) $w['harga_tiket'],
    ], $daftarWisata), JSON_UNESCAPED_UNICODE) ?>;
    const maksTiket = <?= $maksTiket ?>;
    const apiUrl = <?= json_encode(url('/api/kuota')) ?>;
    const bulan = <?= json_encode(BULAN) ?>;
    const hari = <?= json_encode(HARI) ?>;

    const selTanggal = document.getElementById('tanggal_kunjungan');
    const inpJumlah = document.getElementById('jumlah_tiket');
    const infoBadge = document.getElementById('infoKuotaBadge');
    const btnPesan = document.getElementById('btnPesan');

    let hargaAktif = <?= (float) $wAktif['harga_tiket'] ?>;

    function fmtTanggal(iso) {
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        return d + ' ' + bulan[m] + ' ' + y + ' (' + hari[dt.getDay()] + ')';
    }

    function updateRingkasan() {
        const jml = Math.max(1, Math.min(maksTiket, parseInt(inpJumlah.value || '1', 10)));
        inpJumlah.value = jml;
        document.getElementById('sumJumlah').textContent = jml;
        document.getElementById('sumHarga').textContent = formatRupiah(hargaAktif);
        document.getElementById('sumTotal').textContent = formatRupiah(hargaAktif * jml);

        const opt = selTanggal.options[selTanggal.selectedIndex];
        if (!opt || !opt.value) {
            document.getElementById('sumTanggal').textContent = 'Belum dipilih';
            infoBadge.innerHTML = '<span class="kuota kuota-tutup">Pilih tanggal</span>';
            return;
        }
        document.getElementById('sumTanggal').textContent = opt.text.split('—')[0].trim();
        const sisa = parseInt(opt.dataset.sisa || '0', 10);
        const total = parseInt(opt.dataset.total || '0', 10);

        if (sisa <= 0) {
            infoBadge.innerHTML = '<span class="kuota kuota-habis">Habis</span>';
            btnPesan.disabled = true;
        } else {
            const cls = (total > 0 && sisa / total <= 0.2) ? 'kuota-menipis' : 'kuota-banyak';
            infoBadge.innerHTML = '<span class="kuota ' + cls + '">Sisa <span class="tnum">' + sisa + '</span> tiket</span>';
            btnPesan.disabled = jml > sisa;
        }
    }

    document.querySelectorAll('input[name="id_wisata"]').forEach((r) => {
        r.addEventListener('change', async () => {
            const w = wisataData.find((x) => x.id === parseInt(r.value, 10));
            if (!w) return;
            hargaAktif = w.harga;
            document.getElementById('sumWisata').textContent = w.nama;
            const prev = selTanggal.value;
            selTanggal.innerHTML = '<option value="">Memuat tanggal...</option>';
            try {
                const res = await fetch(apiUrl + '?wisata=' + w.id);
                const json = await res.json();
                selTanggal.innerHTML = '<option value="">-- Pilih tanggal yang tersedia --</option>';
                (json.kuota || []).forEach((k) => {
                    const o = document.createElement('option');
                    o.value = k.tanggal;
                    o.dataset.sisa = k.sisa;
                    o.dataset.total = k.total;
                    o.textContent = fmtTanggal(k.tanggal) + ' — ' + (k.sisa > 0 ? 'Sisa ' + k.sisa + ' tiket' : 'Habis');
                    if (k.sisa <= 0) o.disabled = true;
                    if (k.tanggal === prev && k.sisa > 0) o.selected = true;
                    selTanggal.appendChild(o);
                });
            } catch (_) {
                selTanggal.innerHTML = '<option value="">Gagal memuat kuota. Muat ulang halaman.</option>';
            }
            updateRingkasan();
        });
    });

    selTanggal.addEventListener('change', updateRingkasan);
    inpJumlah.addEventListener('input', updateRingkasan);
    document.getElementById('btnKurang').addEventListener('click', () => {
        inpJumlah.value = Math.max(1, parseInt(inpJumlah.value || '1', 10) - 1);
        updateRingkasan();
    });
    document.getElementById('btnTambah').addEventListener('click', () => {
        inpJumlah.value = Math.min(maksTiket, parseInt(inpJumlah.value || '1', 10) + 1);
        updateRingkasan();
    });

    updateRingkasan();
})();
</script>
<?php endif; ?>
