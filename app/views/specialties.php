<?php $heroTitle = 'التخصصات الطبية'; $heroLead = 'خدمات تشخيصية وعلاجية متكاملة بأحدث الأجهزة، يقدمها فريق متخصص في بيئة مريحة وآمنة.'; require APP_DIR . '/views/_page_hero.php'; ?>
<section class="sec">
  <div class="wrap">
    <div class="grid-spec">
      <?php foreach ($specs as $s): ?>
      <a class="spec reveal" href="/specialties/<?= e(rawurlencode($s['slug'])) ?>">
        <span class="ico"><?= icon($s['icon'], 28) ?></span><h3><?= e($s['name']) ?></h3><p><?= e($s['summary']) ?></p>
        <span class="go">التفاصيل والحجز <?= icon('arrow', 16) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
