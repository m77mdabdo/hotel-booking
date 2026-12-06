<?php
$success = flash('success');
$error = flash('error');
$errors = app(App\Core\Session\Session::class)->getFlash('errors', []);
$bookingError = is_array($errors) ? ($errors['booking'] ?? null) : null;
?>
<?php if ($success || $error || $bookingError): ?>
<div class="pt-4" role="status">
    <?php if ($success): ?><div class="alert alert-success mb-2"><span class="fa fa-check-circle mr-2"></span><?= e(__($success)) ?></div><?php endif ?>
    <?php if ($error): ?><div class="alert alert-danger mb-2"><span class="fa fa-exclamation-circle mr-2"></span><?= e(__($error)) ?></div><?php endif ?>
    <?php if ($bookingError): ?><div class="alert alert-danger mb-2"><span class="fa fa-exclamation-circle mr-2"></span><?= e(__($bookingError)) ?></div><?php endif ?>
</div>
<?php endif ?>
