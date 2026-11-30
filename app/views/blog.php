<?php $heroTitle = 'نصائح طبية'; $heroLead = 'مقالات ونصائح صحية من فريقنا الطبي.'; require APP_DIR . '/views/_page_hero.php'; ?>
<section class="sec"><div class="wrap">
  <?php if (!$posts): ?><div class="empty-state">لا توجد مقالات منشورة بعد. تابعنا قريباً.</div><?php endif; ?>
  <div class="post-grid"><?php foreach ($posts as $p) require APP_DIR . '/views/_post_card.php'; ?></div>
</div></section>
