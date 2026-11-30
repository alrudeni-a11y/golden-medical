<div class="top"><h1>فريق العمل</h1></div>
<div class="panel"><p class="muted" style="margin-bottom:1rem">«المدير» يدير كل شيء. «الاستقبال» يرى الحجوزات والرسائل فقط ويغيّر حالاتها.</p>
<table><thead><tr><th>الاسم</th><th>البريد</th><th>الدور</th><th>نشط</th><th class="hide-m">كلمة مرور جديدة</th><th class="hide-m">آخر دخول</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?>
<tr><?php $fid = 'u' . (int)$u['id']; ?>
  <td><b><?= e($u['name']) ?></b></td><td><?= e($u['email']) ?></td>
  <td><select class="ctl" name="role" form="<?= $fid ?>"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></td>
  <td><input type="checkbox" name="active" value="1" form="<?= $fid ?>"<?= $u['active'] ? ' checked' : '' ?>></td>
  <td class="hide-m"><input class="ctl" type="password" name="password" form="<?= $fid ?>" placeholder="اتركه فارغاً" autocomplete="new-password"></td>
  <td class="hide-m muted" style="font-size:.82rem"><?= e($u['last_login'] ?? '—') ?></td>
  <td><form method="post" id="<?= $fid ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn sm">حفظ</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="panel"><h2>إضافة مستخدم</h2>
<form method="post" class="form"><?= csrf_field() ?>
  <div class="g2"><div class="row"><label class="l">الاسم</label><input class="ctl" name="name" required></div><div class="row"><label class="l">البريد</label><input class="ctl" name="email" type="email" required></div></div>
  <div class="g2"><div class="row"><label class="l">كلمة المرور (8 أحرف+)</label><input class="ctl" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
  <div class="row"><label class="l">الدور</label><select class="ctl" name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'RECEPTION' ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div></div>
  <div><button class="btn pri">إضافة</button></div>
</form></div>
