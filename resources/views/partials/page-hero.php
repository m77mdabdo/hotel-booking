<?php /** Inner page header in the template's hero-wrap-2 style. Vars: $heading, $crumb, ?$image, ?$sub */ ?>
<section class="hero-wrap hero-wrap-2" style="background-image: url('<?= e(image_url($image ?? null, 'assets/img/demo/image_2.jpg', 1920)) ?>');" data-stellar-background-ratio="0.5">
    <div class="overlay"></div>
    <div class="container">
        <div class="row no-gutters slider-text align-items-end justify-content-center">
            <div class="col-md-10 ftco-animate text-center pb-5 mb-md-4">
                <p class="breadcrumbs mb-2"><span class="mr-2"><a href="<?= e(route('home')) ?>"><?= e(__('Home')) ?> <i class="fa fa-chevron-right"></i></a></span> <span><?= e($crumb ?? $heading) ?> <i class="fa fa-chevron-right"></i></span></p>
                <h1 class="mb-0 bread"><?= e($heading) ?></h1>
                <?php if (!empty($sub)): ?><p class="lead-sub mt-2 mb-0"><?= e($sub) ?></p><?php endif ?>
            </div>
        </div>
    </div>
</section>
