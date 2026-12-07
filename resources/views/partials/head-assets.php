<?php $theme = static fn (string $file): string => asset('theme/' . $file); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&family=Marcellus&family=Playfair+Display:400,600&display=swap">
<?php if (locale() === 'ar'): ?>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&family=El+Messiri:wght@500;600;700&display=swap">
<?php endif ?>
    <link rel="stylesheet" href="<?= e($theme('css/font-awesome.min.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/animate.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/owl.carousel.min.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/owl.theme.default.min.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/magnific-popup.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/flaticon.css')) ?>">
    <link rel="stylesheet" href="<?= e($theme('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/nuzul.css')) ?>">
<?php if (text_dir() === 'rtl'): ?>
    <link rel="stylesheet" href="<?= e(asset('css/rtl.css')) ?>">
<?php endif ?>
