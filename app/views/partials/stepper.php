<?php
/** @var int $langkahAktif 1 = Pilih tiket, 2 = Bayar, 3 = E-tiket */
$langkah = [
    1 => 'Pilih tiket',
    2 => 'Bayar',
    3 => 'E-tiket',
];
?>
<nav aria-label="Tahapan pemesanan" class="stepper">
    <?php foreach ($langkah as $no => $label):
        $cls = $no < $langkahAktif ? 'done' : ($no === $langkahAktif ? 'active' : '');
    ?>
        <div class="stepper-item <?= $cls ?>">
            <span class="stepper-num"><?= $no < $langkahAktif ? '&#10003;' : $no ?></span>
            <span><?= e($label) ?></span>
        </div>
        <?php if ($no < 3): ?><div class="stepper-line" aria-hidden="true"></div><?php endif; ?>
    <?php endforeach; ?>
</nav>
