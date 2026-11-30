<?php $heroTitle = $s['name']; $heroLead = $s['summary']; $heroIcon = $s['icon']; $crumbs = ['/specialties' => 'التخصصات']; require APP_DIR . '/views/_page_hero.php'; ?>
<section class="sec">
  <div class="wrap" style="display:grid;gap:3rem">
    <?php if (trim((string)$s['body']) !== ''): ?><div class="prose"><?= paragraphs($s['body']) ?></div><?php endif; ?>
    <?php if ($s['bookable']): ?>
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;background:var(--gold-soft);border-color:#efdfb5">
      <div><h3 style="font-size:1.2rem">احجز موعدك في قسم <?= e($s['name']) ?></h3><p style="color:var(--muted)">اختر الفرع واليوم والوقت المناسب لك.</p></div>
      <a class="btn btn-dark" href="/book?s=<?= (int)$s['id'] ?>"><?= icon('cal', 18) ?> احجز الآن</a>
    </div>
    <?php endif; ?>
    <?php if ($docs): ?>
    <div>
      <div class="sec-head" style="margin-bottom:1.5rem"><span class="eyebrow">أطباء القسم</span><h2 style="font-size:1.8rem">فريق <?= e($s['name']) ?></h2></div>
      <?php $doctors = $docs; require APP_DIR . '/views/_doctors_grid.php'; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
