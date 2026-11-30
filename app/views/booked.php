<?php $heroTitle = 'تم استلام طلب الحجز'; $heroLead = 'سيتواصل معك فريق الاستقبال قريباً لتأكيد الموعد.'; require APP_DIR . '/views/_page_hero.php';
$wa = $b['branch_whatsapp'] ?: main_whatsapp(); ?>
<section class="sec book"><div class="wrap book-done">
  <div class="form-card form-in success">
    <div class="badge"><?= icon('check', 44) ?></div>
    <h3 style="font-size:1.5rem">طلبك قيد التأكيد</h3>
    <p style="color:var(--muted)">احتفظ برقم الطلب لأي استفسار أو تعديل:</p>
    <div class="ref"><?= e($b['ref']) ?></div>
    <div class="summary" style="text-align:right;margin-top:1rem">
      <div><span>التخصص</span><b><?= e($b['specialty_name']) ?></b></div>
      <div><span>الفرع</span><b><?= e($b['branch_name']) ?></b></div>
      <div><span>الطبيب</span><b><?= e($b['doctor_name'] ?: 'أي طبيب متاح') ?></b></div>
      <div><span>الموعد</span><b><?= e(ar_date($b['visit_date'])) ?> · <?= e(ar_time($b['visit_time'])) ?></b></div>
      <div><span>الاسم</span><b><?= e($b['patient_name']) ?></b></div>
    </div>
    <div class="success-actions">
      <a class="btn btn-gold" href="<?= e(wa_link($wa, booking_text($b))) ?>" target="_blank" rel="noopener"><?= icon('wa', 20) ?> تأكيد أسرع عبر واتساب</a>
      <a class="btn btn-line" href="/book">حجز جديد</a>
    </div>
    <p style="color:var(--muted);font-size:.88rem;margin-top:1.2rem"><?= e(setting('lab_note')) ?></p>
  </div>
</div></section>
