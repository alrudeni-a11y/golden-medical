<a class="post-card reveal" href="/blog/<?= e(rawurlencode($p['slug'])) ?>">
  <div class="thumb"><?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php else: ?><?= icon('heart', 44) ?><?php endif; ?></div>
  <div class="in">
    <small><?= e(ar_date(substr($p['created_at'], 0, 10))) ?></small>
    <h3><?= e($p['title']) ?></h3>
    <?php if ($p['excerpt']): ?><p><?= e($p['excerpt']) ?></p><?php endif; ?>
  </div>
</a>
