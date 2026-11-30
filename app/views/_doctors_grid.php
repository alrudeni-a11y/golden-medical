<?php
$colors = ['#12615F', '#0B3B3C', '#1C8A84', '#8A6A22', '#2F5D73', '#5B4A7A'];
$fspecs = [];
foreach ($doctors as $d) if ($d['specialty_slug']) $fspecs[$d['specialty_slug']] = $d['specialty_name'];
?>
<?php if (count($fspecs) > 1): ?>
<div class="filters" data-filter="docGrid">
  <button class="chip on" data-f="all">الكل</button>
  <?php foreach ($fspecs as $slug => $name): ?><button class="chip" data-f="<?= e($slug) ?>"><?= e($name) ?></button><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!$doctors): ?><div class="empty-state">سيتم إضافة الأطباء قريباً.</div><?php endif; ?>
<div class="docs" id="docGrid">
  <?php foreach ($doctors as $i => $d):
      $initial = mb_substr(trim(preg_replace('/^د\.\s*/u', '', $d['name'])), 0, 1);
      $short = trim(preg_replace('/^د\.\s*/u', '', $d['name']));
      $short = explode(' ', $short)[0]; ?>
  <article class="doc" data-s="<?= e($d['specialty_slug']) ?>">
    <div class="doc-top">
      <span class="ava" style="background:linear-gradient(145deg,<?= $colors[$i % 6] ?>,<?= $colors[($i + 2) % 6] ?>)"><?php if ($d['photo']): ?><img src="<?= e($d['photo']) ?>" alt="<?= e($d['name']) ?>" loading="lazy"><?php else: ?><?= e($initial) ?><?php endif; ?></span>
      <div><h4><?= e($d['name']) ?></h4><small><?= e($d['title']) ?><?= $d['branch_name'] ? ' · ' . e($d['branch_name']) : '' ?></small></div>
    </div>
    <?php if ($d['bio']): ?><p style="color:var(--muted);font-size:.88rem"><?= e(mb_strimwidth($d['bio'], 0, 140, '…')) ?></p><?php endif; ?>
    <?php if ($d['bookable']): ?>
    <a class="btn btn-line" href="/book?d=<?= (int)$d['id'] ?>"><?= icon('cal', 18) ?> احجز مع <?= e($short) ?></a>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</div>
<?php $tech = setting('technicians'); if ($tech !== ''): ?>
<div class="techs reveal">
  <span class="ico" style="background:var(--white)"><?= icon('lab', 22) ?></span>
  <span><b>فريق المختبر والأشعة:</b> <?= e($tech) ?></span>
</div>
<?php endif; ?>
