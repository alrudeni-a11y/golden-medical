<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs"><a href="/">الرئيسية</a><span>/</span><?php foreach (($crumbs ?? []) as $href => $label): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><span>/</span><?php endforeach; ?><span><?= e($heroTitle) ?></span></nav>
    <?php if (!empty($heroIcon)): ?><div class="spec-hero-ico" style="margin-top:1rem"><?= icon($heroIcon, 34) ?></div><?php endif; ?>
    <h1><?= e($heroTitle) ?></h1>
    <?php if (!empty($heroLead)): ?><p><?= e($heroLead) ?></p><?php endif; ?>
  </div>
</section>
