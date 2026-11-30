<div class="top"><h1>الحجوزات <span class="muted" style="font-size:1rem">(<?= $total ?>)</span></h1>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap"><a class="btn" href="/admin/bookings/export?<?= e(http_build_query(array_filter($f))) ?>">تصدير Excel (CSV)</a><a class="btn gold" href="/admin/bookings/new">+ حجز جديد</a></div></div>
<form class="filters panel" method="get">
  <input class="ctl" name="q" value="<?= e($f['q']) ?>" placeholder="اسم، هاتف، رقم طلب">
  <select class="ctl" name="status"><option value="">كل الحالات</option><?php foreach (BOOKING_STATUSES as $k => $v): ?><option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <select class="ctl" name="branch"><option value="">كل الفروع</option><?php foreach ($branchesAll as $b): ?><option value="<?= $b['id'] ?>"<?= $f['branch'] == $b['id'] ? ' selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
  <select class="ctl" name="specialty"><option value="">كل التخصصات</option><?php foreach ($specsAll as $s): ?><option value="<?= $s['id'] ?>"<?= $f['specialty'] == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
  <label class="muted" style="font-size:.8rem">يوم <input class="ctl" type="date" name="date" value="<?= e($f['date']) ?>"></label>
  <label class="muted" style="font-size:.8rem">من <input class="ctl" type="date" name="from" value="<?= e($f['from']) ?>"></label>
  <label class="muted" style="font-size:.8rem">إلى <input class="ctl" type="date" name="to" value="<?= e($f['to']) ?>"></label>
  <button class="btn pri">بحث</button><a class="btn" href="/admin/bookings">مسح</a>
</form>
<div class="panel"><?php $list = $rows; require __DIR__ . '/_table.php'; ?>
<?php $pages = (int)ceil($total / 40); if ($pages > 1): ?><div class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="btn sm<?= $i === $page ? ' pri' : '' ?>" href="?<?= e(http_build_query(array_filter($f) + ['page' => $i])) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?>
</div>
