<div class="branches">
  <?php foreach (branches() as $i => $b): ?>
  <article class="branch reveal">
    <div class="branch-map"<?= $i % 2 ? ' style="background:linear-gradient(135deg,#f3ead2,#dcefeb)"' : '' ?>><svg viewBox="0 0 400 170" preserveAspectRatio="none"><path d="<?= $i % 2 ? 'M0 60 C100 90 160 30 240 70 S360 130 400 100' : 'M0 120 C80 90 120 140 200 110 S330 60 400 90' ?>" stroke="#fff" stroke-width="14" fill="none" opacity=".7"/><path d="<?= $i % 2 ? 'M250 0 L220 170' : 'M140 0 L170 170' ?>" stroke="#fff" stroke-width="9" opacity=".6"/></svg><span class="pin"<?= $i % 2 ? ' style="background:var(--gold)"' : '' ?>><i<?= $i % 2 ? ' style="background:var(--deep)"' : '' ?>></i></span></div>
    <div class="branch-body">
      <h3><small><?= $b['is_main'] ? 'الفرع الرئيسي' : 'فرع' ?></small><?= e($b['name']) ?><?= $b['area'] ? ' – ' . e(str_replace('ولاية ', '', $b['area'])) : '' ?></h3>
      <div class="contact-row"><span class="ico"><?= icon('phone', 20) ?></span><span>
        <?php if ($b['phone']): ?>هاتف: <a href="<?= e(tel($b['phone'])) ?>"><?= e(phone_fmt($b['phone'])) ?></a><?php endif; ?>
        <?php if ($b['phone'] && $b['mobile']): ?> · <?php endif; ?>
        <?php if ($b['mobile']): ?>نقال: <a href="<?= e(tel($b['mobile'])) ?>"><?= e(phone_fmt($b['mobile'])) ?></a><?php endif; ?>
      </span></div>
      <div class="contact-row"><span class="ico"><?= icon('clock', 20) ?></span><span>السبت – الخميس <?= e(hours_label(setting('hours_week_open'), setting('hours_week_close'))) ?> · الجمعة <?= e(hours_label(setting('hours_fri_open'), setting('hours_fri_close'))) ?></span></div>
      <div class="branch-actions">
        <?php if ($b['map_url']): ?><a class="btn btn-dark" target="_blank" rel="noopener" href="<?= e($b['map_url']) ?>"><?= icon('pin', 18) ?> الاتجاهات</a><?php endif; ?>
        <?php if ($b['whatsapp']): ?><a class="btn btn-line" href="<?= e(wa_link($b['whatsapp'])) ?>" target="_blank" rel="noopener"><span style="color:#25D366;display:inline-flex"><?= icon('wa', 18) ?></span> واتساب</a><?php endif; ?>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>
