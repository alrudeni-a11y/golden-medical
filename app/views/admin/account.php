<div class="top"><h1>حسابي</h1></div>
<div class="panel"><h2>تغيير كلمة المرور</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <input type="email" name="username" value="<?= e($me['email']) ?>" autocomplete="username" hidden>
  <?php $pwName = 'current'; $pwLabel = 'كلمة المرور الحالية'; $pwAuto = 'current-password'; $pwReq = true; require __DIR__ . '/_pw.php'; $pwAuto = 'new-password'; ?>
  <div class="g2">
    <?php $pwName = 'new'; $pwLabel = 'كلمة المرور الجديدة (8 أحرف+، حروف وأرقام)'; require __DIR__ . '/_pw.php'; ?>
    <?php $pwName = 'confirm'; $pwLabel = 'تأكيد كلمة المرور الجديدة'; require __DIR__ . '/_pw.php'; ?>
  </div>
  <p class="muted" style="font-size:.85rem">بعد التغيير تبقى مسجّلاً على هذا الجهاز، وتخرج من الأجهزة الأخرى.</p>
  <div><button class="btn pri">تغيير كلمة المرور</button></div>
</form></div>
<div class="panel"><h2>بياناتي</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
  <div class="g2"><div class="row"><label class="l">الاسم</label><input class="ctl" name="name" value="<?= e($me['name']) ?>" required></div>
  <div class="row"><label class="l">البريد</label><input class="ctl" name="email" type="email" value="<?= e($me['email']) ?>" required dir="ltr"></div></div>
  <?php $pwName = 'current'; $pwLabel = 'كلمة المرور الحالية (للتأكيد)'; $pwAuto = 'current-password'; $pwReq = true; require __DIR__ . '/_pw.php'; ?>
  <div><button class="btn pri">حفظ البيانات</button></div>
</form></div>
