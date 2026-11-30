<div class="login">
  <form method="post" action="/admin/forgot">
    <?= csrf_field() ?>
    <h1>استعادة كلمة المرور</h1>
    <?php foreach (take_flash() as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
    <p class="muted">أدخل بريد حسابك، وسنرسل لك رابطاً لتعيين كلمة مرور جديدة.</p>
    <div class="row"><label class="l" for="email">البريد الإلكتروني</label><input class="ctl" id="email" name="email" type="email" autocomplete="username" required></div>
    <button class="btn pri" style="justify-content:center">إرسال رابط الاستعادة</button>
    <a href="/admin/login" style="text-align:center;color:var(--muted);font-size:.9rem">← العودة لتسجيل الدخول</a>
  </form>
</div>
