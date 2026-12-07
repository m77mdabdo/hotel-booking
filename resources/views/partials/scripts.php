<?php $theme = static fn (string $file): string => asset('theme/' . $file); ?>
<?php foreach (['jquery.min.js', 'jquery-migrate-3.0.1.min.js', 'popper.min.js', 'bootstrap.min.js', 'jquery.easing.1.3.js', 'jquery.waypoints.min.js', 'jquery.stellar.min.js', 'owl.carousel.min.js', 'jquery.magnific-popup.min.js', 'jquery.animateNumber.min.js', 'scrollax.min.js', 'main.js'] as $script): ?>
<script src="<?= e($theme('js/' . $script)) ?>"></script>
<?php endforeach ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
