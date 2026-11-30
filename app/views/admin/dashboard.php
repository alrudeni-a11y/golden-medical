<div class="top"><h1>مرحباً، <?= e(current_user()['name']) ?></h1><a class="btn gold" href="/admin/bookings/new">+ حجز هاتفي جديد</a></div>
<div class="cards">
  <a class="stat" href="/admin/bookings?date=<?= date('Y-m-d') ?>"><b><?= $todayCount ?></b><span>مواعيد اليوم</span></a>
  <a class="stat" href="/admin/bookings?status=pending&from=<?= date('Y-m-d') ?>"><b style="color:#8a6a10"><?= $pending ?></b><span>بانتظار التأكيد</span></a>
  <a class="stat" href="/admin/bookings?from=<?= date('Y-m-d') ?>&to=<?= date('Y-m-d', strtotime('+6 day')) ?>"><b><?= $weekCount ?></b><span>مواعيد الأسبوع</span></a>
  <a class="stat" href="/admin/messages"><b><?= $unread ?></b><span>رسائل غير مقروءة</span></a>
</div>
<div class="panel"><h2>مواعيد اليوم – <?= e(ar_date(date('Y-m-d'))) ?></h2><?php $list = $todayList; require __DIR__ . '/_table.php'; ?></div>
<div class="panel"><h2>أحدث الطلبات</h2><?php $list = $latest; require __DIR__ . '/_table.php'; ?></div>
