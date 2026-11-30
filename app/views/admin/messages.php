<div class="top"><h1>رسائل «تواصل معنا»</h1></div>
<div class="panel">
<?php foreach ($rows as $m): ?>
  <div style="border-bottom:1px solid var(--line);padding:1rem 0;<?= $m['is_read'] ? 'opacity:.65' : '' ?>">
    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
      <div><b><?= e($m['name']) ?></b> · <a dir="ltr" href="<?= e(tel($m['phone'])) ?>"><?= e(phone_fmt($m['phone'])) ?></a> <span class="muted" style="font-size:.82rem">· <?= e($m['created_at']) ?></span>
        <?php if ($m['subject']): ?><div class="muted"><?= e($m['subject']) ?></div><?php endif; ?></div>
      <form method="post" action="/admin/messages/<?= (int)$m['id'] ?>" style="display:flex;gap:.4rem"><?= csrf_field() ?>
        <a class="btn sm" style="color:#128C4A" target="_blank" rel="noopener" href="<?= e(wa_link($m['phone'])) ?>">واتساب</a>
        <button class="btn sm"><?= $m['is_read'] ? 'غير مقروءة' : 'تمت القراءة' ?></button>
        <?php if (current_user()['role'] === 'ADMIN'): ?><button class="btn sm danger" name="action" value="delete" onclick="return confirm('حذف الرسالة؟')">حذف</button><?php endif; ?>
      </form>
    </div>
    <p style="margin-top:.5rem"><?= nl2br(e($m['message'])) ?></p>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted" style="text-align:center;padding:2rem">لا توجد رسائل.</p><?php endif; ?>
</div>
