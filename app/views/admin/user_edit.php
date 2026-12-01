<div class="top"><h1>تعديل: <?= e($u['name']) ?></h1><a class="btn" href="/admin/users">← فريق العمل</a></div>
<form method="post" class="form" style="max-width:none" autocomplete="off"><?= csrf_field() ?>
  <div class="panel" style="margin:0"><h2>البيانات والصلاحية</h2>
    <div class="form">
      <div class="g2"><div class="row"><label class="l">الاسم</label><input class="ctl" name="name" value="<?= e($u['name']) ?>" required></div>
      <div class="row"><label class="l">البريد (للدخول واستعادة كلمة المرور)</label><input class="ctl" name="email" type="email" value="<?= e($u['email']) ?>" required dir="ltr"></div></div>
      <div class="row"><label class="l">الدور</label><select class="ctl" name="role"><?php foreach (ROLES as $k => $l): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <label class="chk"><input type="checkbox" name="active" value="1"<?= $u['active'] ? ' checked' : '' ?>> الحساب نشط (إلغاؤه يمنع الدخول فوراً)</label>
      <p class="muted" style="font-size:.85rem">آخر دخول: <?= e($u['last_login'] ?? '—') ?> · أُنشئ: <?= e($u['created_at']) ?></p>
    </div>
  </div>
  <div class="panel" style="margin:0"><h2>تعيين كلمة مرور جديدة</h2>
    <p class="muted" style="margin-bottom:.8rem">اتركها فارغة إن لم ترد تغييرها. عند تغييرها يخرج المستخدم من كل الأجهزة ويدخل بالكلمة الجديدة.</p>
    <div class="g2">
      <?php $pwName = 'password'; $pwLabel = 'كلمة المرور الجديدة (8 أحرف+، حروف وأرقام)'; $pwReq = false; require __DIR__ . '/_pw.php'; ?>
      <?php $pwName = 'confirm'; $pwLabel = 'تأكيد كلمة المرور'; require __DIR__ . '/_pw.php'; ?>
    </div>
  </div>
  <div><button class="btn pri">حفظ</button></div>
</form>
