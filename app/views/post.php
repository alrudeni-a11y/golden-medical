<?php $heroTitle = $p['title']; $heroLead = $p['excerpt']; $crumbs = ['/blog' => 'نصائح طبية']; require APP_DIR . '/views/_page_hero.php'; ?>
<section class="sec"><div class="wrap">
  <article class="prose">
    <p style="color:var(--muted);font-size:.9rem"><?= e(ar_date(substr($p['created_at'], 0, 10))) ?></p>
    <?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="" style="width:100%;border-radius:20px;margin:1rem 0 2rem"><?php endif; ?>
    <?= paragraphs($p['body']) ?>
    <p style="margin-top:2rem;padding:1rem 1.2rem;background:var(--mint);border-radius:14px;font-size:.92rem">هذه المعلومات للتثقيف العام ولا تغني عن استشارة الطبيب. <a href="/book" style="color:var(--teal);font-weight:600">احجز موعداً</a> لتقييم حالتك.</p>
  </article>
</div></section>
