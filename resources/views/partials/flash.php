<?php
$success = flash('success');
$error = flash('error');
$errors = app(App\Core\Session\Session::class)->getFlash('errors', []);
$bookingError = is_array($errors) ? ($errors['booking'] ?? null) : null;
?>
<?php if ($success || $error || $bookingError): ?>
<div class="flash-wrap stack" style="--gap: 8px" role="status">
    <?php if ($success): ?><div class="alert alert-success"><?= icon('check') ?><span><?= e($success) ?></span></div><?php endif ?>
    <?php if ($error): ?><div class="alert alert-error"><?= icon('alert') ?><span><?= e($error) ?></span></div><?php endif ?>
    <?php if ($bookingError): ?><div class="alert alert-error"><?= icon('alert') ?><span><?= e($bookingError) ?></span></div><?php endif ?>
</div>
<?php endif ?>
