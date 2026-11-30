<div class="top"><h1>إعدادات الموقع</h1></div>
<form method="post" class="form" style="max-width:none" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="panel" style="margin:0"><h2>الشعار</h2>
    <div style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap">
      <?php if (has_logo()): ?><img src="/brand/logo.png?v=<?= e(substr(md5(setting('logo_file')), 0, 6)) ?>" alt="" style="height:90px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:.5rem"><?php else: ?><span class="muted">لا يوجد شعار.</span><?php endif; ?>
      <div class="form" style="gap:.5rem">
        <label class="l" for="logo">رفع شعار جديد (PNG بخلفية شفافة يفضَّل)</label>
        <input class="ctl" type="file" id="logo" name="logo" accept="image/png,image/webp,image/jpeg">
        <?php if (setting('logo_file') !== ''): ?><label class="chk"><input type="checkbox" name="logo_reset" value="1"> الرجوع إلى الشعار الأصلي</label><?php endif; ?>
        <span class="muted" style="font-size:.82rem">يُقصّ الرمز تلقائياً للهيدر وأيقونة المتصفح.</span>
      </div>
    </div>
  </div>
<?php foreach ($groups as $title => $fields): ?>
  <div class="panel" style="margin:0"><h2><?= e($title) ?></h2>
    <div class="form">
    <?php foreach ($fields as $k => $def): [$label, $type] = is_array($def) ? $def : [$def, 'text']; ?>
      <div class="row"><label class="l" for="s_<?= $k ?>"><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?><textarea class="ctl" id="s_<?= $k ?>" name="<?= $k ?>" rows="3"><?= e(setting($k)) ?></textarea>
        <?php else: ?><input class="ctl" id="s_<?= $k ?>" name="<?= $k ?>" type="<?= $type ?>" value="<?= e(setting($k)) ?>"<?= $type === 'number' ? ' min="0"' : '' ?>><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
<?php endforeach; ?>
  <div><button class="btn pri">حفظ الإعدادات</button></div>
</form>
