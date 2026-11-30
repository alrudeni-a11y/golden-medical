<div class="top"><h1><?= e($r['title']) ?> <span class="muted" style="font-size:1rem">(<?= count($rows) ?>)</span></h1><a class="btn gold" href="/admin/c/<?= e($key) ?>/new">+ إضافة <?= e($r['one']) ?></a></div>
<div class="panel">
<table>
  <thead><tr>
    <?php if (isset($r['fields']['photo']) || isset($r['fields']['image'])): ?><th></th><?php endif; ?>
    <?php foreach ($r['cols'] as $c => $l): ?><th><?= e($l) ?></th><?php endforeach; ?>
    <?php if ($key === 'doctors'): ?><th class="hide-m">التخصص</th><?php endif; ?>
    <th>الحالة</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $row): $img = $row['photo'] ?? $row['image'] ?? null; $on = (int)($row['active'] ?? $row['published'] ?? 1); ?>
    <tr>
      <?php if (isset($r['fields']['photo']) || isset($r['fields']['image'])): ?><td><?php if ($img): ?><img class="thumb" src="<?= e($img) ?>" alt=""><?php else: ?><span class="thumb" style="display:inline-block"></span><?php endif; ?></td><?php endif; ?>
      <?php foreach ($r['cols'] as $c => $l): ?><td><?= e(mb_strimwidth((string)$row[$c], 0, 80, '…')) ?></td><?php endforeach; ?>
      <?php if ($key === 'doctors'): ?><td class="hide-m"><?= e($row['spec'] ?? '—') ?></td><?php endif; ?>
      <td><span class="pill <?= $on ? 'st-done' : 'st-cancelled' ?>"><?= $on ? 'ظاهر' : 'مخفي' ?></span></td>
      <td><a class="btn sm" href="/admin/c/<?= e($key) ?>/<?= (int)$row['id'] ?>">تعديل</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="muted" style="text-align:center;padding:2rem">لا يوجد شيء بعد.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
