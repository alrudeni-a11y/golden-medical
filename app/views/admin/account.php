<div class="top"><h1>حسابي</h1></div>
<div class="panel"><h2>تغيير كلمة المرور</h2>
<form method="post" class="form"><?= csrf_field() ?>
  <div class="row"><label class="l">كلمة المرور الحالية</label><input class="ctl" type="password" name="current" required autocomplete="current-password"></div>
  <div class="g2"><div class="row"><label class="l">الجديدة (8 أحرف+)</label><input class="ctl" type="password" name="new" minlength="8" required autocomplete="new-password"></div>
  <div class="row"><label class="l">تأكيد الجديدة</label><input class="ctl" type="password" name="confirm" minlength="8" required autocomplete="new-password"></div></div>
  <div><button class="btn pri">حفظ</button></div>
</form></div>
