<div class="login">
  <form method="post" action="/admin/reset/<?= e($token) ?>">
    <?= csrf_field() ?>
    <h1>كلمة مرور جديدة</h1>
    <?php foreach (take_flash() as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
    <p class="muted">للحساب: <b dir="ltr"><?= e($u['email']) ?></b></p>
    <input type="email" name="username" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
    <div class="row"><label class="l" for="password">كلمة المرور الجديدة (8 أحرف+)</label><input class="ctl" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
    <div class="row"><label class="l" for="confirm">تأكيد كلمة المرور</label><input class="ctl" id="confirm" name="confirm" type="password" minlength="8" autocomplete="new-password" required></div>
    <button class="btn pri" style="justify-content:center">حفظ كلمة المرور</button>
  </form>
</div>
