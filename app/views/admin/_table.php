<table>
  <thead><tr><th>الموعد</th><th>المريض</th><th class="hide-m">الهاتف</th><th class="hide-m">التخصص / الطبيب</th><th class="hide-m">الفرع</th><th>الحالة</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($list as $b): ?>
    <tr>
      <td><b><?= e(ar_time($b['visit_time'])) ?></b><div class="muted" style="font-size:.8rem"><?= e($b['visit_date']) ?></div></td>
      <td><a href="/admin/bookings/<?= (int)$b['id'] ?>"><b><?= e($b['patient_name']) ?></b></a><div class="muted" style="font-size:.78rem"><?= e($b['ref']) ?><?= $b['visit_type'] === 'followup' ? ' · متابعة' : '' ?></div></td>
      <td class="hide-m" dir="ltr" style="text-align:right"><a href="<?= e(tel($b['phone'])) ?>"><?= e(phone_fmt($b['phone'])) ?></a></td>
      <td class="hide-m"><?= e($b['specialty_name']) ?><div class="muted" style="font-size:.8rem"><?= e($b['doctor_name'] ?: 'أي طبيب') ?></div></td>
      <td class="hide-m"><?= e($b['branch_name']) ?></td>
      <td><?php $st = $b['status']; require __DIR__ . '/_status.php'; ?></td>
      <td><a class="btn sm" href="/admin/bookings/<?= (int)$b['id'] ?>">فتح</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:2rem">لا توجد حجوزات.</td></tr><?php endif; ?>
  </tbody>
</table>
