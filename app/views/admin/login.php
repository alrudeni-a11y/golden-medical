<div class="login">
  <form method="post" action="/admin/login">
    <?= csrf_field() ?>
    <h1>لوحة تحكم <?= e(setting('site_name')) ?></h1>
    <?php foreach (take_flash() as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
    <div class="row"><label class="l" for="email">البريد الإلكتروني</label><input class="ctl" id="email" name="email" type="email" autocomplete="username" required></div>
    <div class="row"><label class="l" for="password">كلمة المرور</label><input class="ctl" id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn pri" style="justify-content:center">دخول</button>
    <a href="/admin/forgot" style="text-align:center;color:var(--teal);font-weight:600;font-size:.9rem">نسيت كلمة المرور؟</a>
  </form>
</div>
