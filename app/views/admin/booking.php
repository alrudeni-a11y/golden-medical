<?php
$confirmMsg = "مرحباً {$b['patient_name']}، نؤكد موعدك في " . setting('site_name') . " – {$b['branch_name']}\n"
    . "القسم: {$b['specialty_name']}" . ($b['doctor_name'] ? " مع {$b['doctor_name']}" : '') . "\n"
    . 'الموعد: ' . ar_date($b['visit_date']) . ' الساعة ' . ar_time($b['visit_time']) . "\nرقم الطلب: {$b['ref']}\nنرجو الحضور قبل الموعد بـ 10 دقائق.";
?>
<div class="top"><h1>الحجز <?= e($b['ref']) ?> <?php $st = $b['status']; require __DIR__ . '/_status.php'; ?></h1><a class="btn" href="/admin/bookings?date=<?= e($b['visit_date']) ?>">← حجوزات اليوم نفسه</a></div>
<div class="panel">
  <div class="kv">
    <span>المريض</span><b><?= e($b['patient_name']) ?> <span class="muted" style="font-weight:400">(<?= $b['gender'] === 'F' ? 'أنثى' : 'ذكر' ?><?= $b['age'] !== null ? '، ' . (int)$b['age'] . ' سنة' : '' ?>)</span></b>
    <span>الهاتف</span><span dir="ltr" style="text-align:right;color:inherit"><a href="<?= e(tel($b['phone'])) ?>"><b>+968 <?= e(phone_fmt($b['phone'])) ?></b></a></span>
    <span>الموعد</span><b><?= e(ar_date($b['visit_date'])) ?> · <?= e(ar_time($b['visit_time'])) ?></b>
    <span>القسم</span><b><?= e($b['specialty_name']) ?> · <?= e($b['branch_name']) ?></b>
    <span>الطبيب</span><b><?= e($b['doctor_name'] ?: 'أي طبيب متاح') ?></b>
    <span>نوع الزيارة</span><b><?= $b['visit_type'] === 'followup' ? 'متابعة' : 'زيارة جديدة' ?></b>
    <span>سبب الزيارة</span><span style="color:inherit"><?= nl2br(e($b['notes'] ?: '—')) ?></span>
    <span>وقت الطلب</span><span style="color:inherit"><?= e($b['created_at']) ?></span>
  </div>
  <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1.2rem">
    <a class="btn" style="color:#128C4A" target="_blank" rel="noopener" href="<?= e(wa_link($b['phone'], $confirmMsg)) ?>">واتساب: إرسال تأكيد للمريض</a>
    <a class="btn" href="<?= e(tel($b['phone'])) ?>">اتصال بالمريض</a>
  </div>
</div>
<div class="panel">
  <h2>تغيير الحالة</h2>
  <form method="post" class="status-btns"><?= csrf_field() ?>
    <?php foreach (BOOKING_STATUSES as $k => $v): ?><button class="btn sm<?= $b['status'] === $k ? ' pri' : '' ?>" name="status" value="<?= $k ?>"><?= e($v) ?></button><?php endforeach; ?>
  </form>
</div>
<div class="panel">
  <h2>تعديل الموعد</h2>
  <form method="post" class="form"><?= csrf_field() ?>
    <div class="g2">
      <div class="row"><label class="l">التاريخ</label><input class="ctl" type="date" name="visit_date" value="<?= e($b['visit_date']) ?>"></div>
      <div class="row"><label class="l">الوقت</label><input class="ctl" type="time" name="visit_time" value="<?= e($b['visit_time']) ?>"></div>
    </div>
    <div class="row"><label class="l">الطبيب</label><select class="ctl" name="doctor_id"><option value="">أي طبيب متاح</option><?php foreach ($docsAll as $d): ?><option value="<?= $d['id'] ?>"<?= (int)$b['doctor_id'] === (int)$d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="row"><label class="l">ملاحظة داخلية (لا يراها المريض)</label><textarea class="ctl" name="staff_note" rows="3"><?= e($b['staff_note']) ?></textarea></div>
    <div><button class="btn pri">حفظ</button></div>
  </form>
</div>
