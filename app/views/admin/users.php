<div class="top"><h1>فريق العمل</h1></div>
<div class="panel"><p class="muted" style="margin-bottom:1rem">«المدير» يدير كل شيء. «الاستقبال» يرى الحجوزات والرسائل فقط ويغيّر حالاتها. لتغيير كلمة مرور أي مستخدم اضغط «تعديل».</p>
<table><thead><tr><th>الاسم</th><th class="hide-m">البريد</th><th>الدور</th><th>الحالة</th><th class="hide-m">آخر دخول</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?>
<tr>
  <td><b><?= e($u['name']) ?></b><?= (int)$u['id'] === (int)current_user()['id'] ? ' <span class="muted" style="font-size:.8rem">(أنت)</span>' : '' ?></td>
  <td class="hide-m" dir="ltr" style="text-align:right"><?= e($u['email']) ?></td>
  <td><?= e(ROLES[$u['role']] ?? $u['role']) ?></td>
  <td><span class="pill <?= $u['active'] ? 'st-done' : 'st-cancelled' ?>"><?= $u['active'] ? 'نشط' : 'معطّل' ?></span></td>
  <td class="hide-m muted" style="font-size:.82rem"><?= e($u['last_login'] ?? '—') ?></td>
  <td><a class="btn sm" href="<?= (int)$u['id'] === (int)current_user()['id'] ? '/admin/account' : '/admin/users/' . (int)$u['id'] ?>">تعديل / كلمة المرور</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<div class="panel"><h2>إضافة مستخدم</h2>
<form method="post" class="form"><?= csrf_field() ?>
  <div class="g2"><div class="row"><label class="l">الاسم</label><input class="ctl" name="name" required></div><div class="row"><label class="l">البريد</label><input class="ctl" name="email" type="email" required autocomplete="off"></div></div>
  <div class="g2">
    <?php $pwName = 'password'; $pwLabel = 'كلمة المرور (8 أحرف+، حروف وأرقام)'; $pwReq = true; require __DIR__ . '/_pw.php'; ?>
    <?php $pwName = 'confirm'; $pwLabel = 'تأكيد كلمة المرور'; require __DIR__ . '/_pw.php'; ?>
  </div>
  <div class="row"><label class="l">الدور</label><select class="ctl" name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'RECEPTION' ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div><button class="btn pri">إضافة</button></div>
</form></div>
