<?php foreach (get_flashes() as $f):
    $cls = match ($f['type']) {
        'success' => 'alert-success',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
        default   => 'alert-danger',
    };
?>
<div class="alert <?= $cls ?> mb-3" role="alert">
    <?= e($f['message']) ?>
</div>
<?php endforeach; ?>
