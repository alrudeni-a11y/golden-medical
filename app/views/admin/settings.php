<div class="top"><h1>إعدادات الموقع</h1></div>
<form method="post" class="form" style="max-width:none"><?= csrf_field() ?>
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
