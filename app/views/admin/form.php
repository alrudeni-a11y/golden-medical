<div class="top"><h1><?= e($pageTitle) ?></h1><a class="btn" href="/admin/c/<?= e($key) ?>">← <?= e($r['title']) ?></a></div>
<div class="panel">
<form method="post" class="form" enctype="multipart/form-data"><?= csrf_field() ?>
  <?php foreach ($r['fields'] as $name => $def): [$label, $type] = $def; $req = $def[2] ?? false;
    $v = $row[$name] ?? ($type === 'bool' ? 1 : ($type === 'days' ? '0123456' : ($type === 'number' ? 0 : ''))); ?>
    <?php if ($type === 'bool'): ?>
      <label class="chk"><input type="checkbox" name="<?= $name ?>" value="1"<?= $v ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php else: ?>
    <div class="row">
      <label class="l" for="f_<?= $name ?>"><?= e($label) ?><?= $req ? ' *' : '' ?></label>
      <?php if ($type === 'textarea'): ?>
        <textarea class="ctl" id="f_<?= $name ?>" name="<?= $name ?>" rows="<?= $name === 'body' ? 12 : 4 ?>"<?= $req ? ' required' : '' ?>><?= e($v) ?></textarea>
      <?php elseif ($type === 'select'): ?>
        <select class="ctl" id="f_<?= $name ?>" name="<?= $name ?>"><?php foreach ($def[3] as $k => $l): ?><option value="<?= e($k) ?>"<?= (string)$v === (string)$k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <?php elseif ($type === 'days'): ?>
        <div><?php foreach ([6, 0, 1, 2, 3, 4, 5] as $d): ?><label class="chk"><input type="checkbox" name="days[]" value="<?= $d ?>"<?= str_contains((string)$v, (string)$d) ? ' checked' : '' ?>> <?= AR_DAYS[$d] ?></label><?php endforeach; ?></div>
      <?php elseif ($type === 'image'): ?>
        <?php if ($v): ?><div style="display:flex;gap:1rem;align-items:center"><img src="<?= e($v) ?>" class="thumb" style="width:80px;height:80px" alt=""><label class="chk"><input type="checkbox" name="<?= $name ?>_remove" value="1"> حذف الصورة</label></div><?php endif; ?>
        <input class="ctl" type="file" id="f_<?= $name ?>" name="<?= $name ?>" accept="image/jpeg,image/png,image/webp">
      <?php else: ?>
        <input class="ctl" id="f_<?= $name ?>" name="<?= $name ?>" type="<?= $type === 'number' ? 'number' : 'text' ?>" value="<?= e($v) ?>"<?= $req ? ' required' : '' ?><?= $type === 'slug' ? ' dir="ltr" placeholder="يُنشأ تلقائياً إن تُرك فارغاً"' : '' ?>>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
  <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-top:.5rem">
    <button class="btn pri">حفظ</button>
  </div>
</form>
<?php if ($row): ?>
<form method="post" style="margin-top:1.5rem;border-top:1px solid var(--line);padding-top:1rem" onsubmit="return confirm('هل أنت متأكد من الحذف؟ لا يمكن التراجع.')"><?= csrf_field() ?>
  <button class="btn danger sm" name="action" value="delete">حذف <?= e($r['one']) ?></button>
  <span class="muted" style="font-size:.85rem;margin-right:.5rem">أو ألغِ «ظاهر في الموقع» لإخفائه دون حذف.</span>
</form>
<?php endif; ?>
</div>
