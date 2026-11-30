<?php $heroTitle = 'تواصل معنا'; $heroLead = 'نسعد بتواصلك. اتصل بنا أو راسلنا وسنرد عليك في أقرب وقت.'; require APP_DIR . '/views/_page_hero.php';
$old = $_SESSION['old'] ?? []; unset($_SESSION['old']); ?>
<section class="sec"><div class="wrap contact-grid">
  <div class="stack">
    <div class="card"><div class="contact-row"><span class="ico"><?= icon('phone', 20) ?></span><span>الرقم الموحد للحجز: <a dir="ltr" style="font-weight:700" href="<?= e(tel(setting('phone_unified'))) ?>"><?= e(phone_fmt(setting('phone_unified'))) ?></a></span></div></div>
    <div class="card"><div class="contact-row"><span class="ico"><?= icon('pill', 20) ?></span><span>اسأل الصيدلي (استشارة مجانية): <a dir="ltr" style="font-weight:700" href="<?= e(tel(setting('phone_consult'))) ?>"><?= e(phone_fmt(setting('phone_consult'))) ?></a></span></div></div>
    <div class="card"><div class="contact-row"><span class="ico" style="color:#25D366"><?= icon('wa', 20) ?></span><span>واتساب: <a dir="ltr" style="font-weight:700" target="_blank" rel="noopener" href="<?= e(wa_link(main_whatsapp())) ?>">+<?= e(main_whatsapp()) ?></a></span></div></div>
    <div class="note" style="margin-top:0"><span style="color:var(--danger)"><?= icon('aid', 22) ?></span><span>في الحالات الطارئة الخطرة اتصل بالإسعاف على <b dir="ltr"><?= e(setting('emergency')) ?></b> مباشرةً.</span></div>
  </div>
  <form class="form-card form-in" method="post" action="/contact">
    <?= csrf_field() ?>
    <?php foreach (take_flash() as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
    <h3 style="font-size:1.3rem;margin-bottom:1.2rem">أرسل لنا رسالة</h3>
    <div class="stack">
      <div class="g2">
        <div class="field"><label for="c_name">الاسم <span class="req">*</span></label><input class="ctl" id="c_name" name="name" required maxlength="120" value="<?= e($old['name'] ?? '') ?>"></div>
        <div class="field"><label for="c_phone">الهاتف <span class="req">*</span></label><div class="phone"><span>+968</span><input class="ctl" id="c_phone" name="phone" type="tel" inputmode="numeric" maxlength="8" required value="<?= e($old['phone'] ?? '') ?>"></div></div>
      </div>
      <div class="field"><label for="c_sub">الموضوع</label><input class="ctl" id="c_sub" name="subject" maxlength="160" value="<?= e($old['subject'] ?? '') ?>"></div>
      <div class="field"><label for="c_msg">الرسالة <span class="req">*</span></label><textarea class="ctl" id="c_msg" name="message" rows="5" required maxlength="2000"><?= e($old['message'] ?? '') ?></textarea></div>
      <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
      <button class="btn btn-dark">إرسال الرسالة</button>
    </div>
  </form>
</div></section>
<section class="sec" style="padding-top:0"><div class="wrap"><?php require APP_DIR . '/views/_branches_cards.php'; ?></div></section>
