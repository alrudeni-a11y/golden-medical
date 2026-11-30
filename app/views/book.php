<?php
$heroTitle = 'احجز موعدك'; $heroLead = 'اختر التخصص والطبيب والوقت المناسب، وسيتواصل معك فريق الاستقبال لتأكيد الموعد.';
require APP_DIR . '/views/_page_hero.php';
$pre = ['s' => (int)get('s'), 'b' => (int)get('b'), 'd' => (int)get('d')];
if ($pre['d']) foreach ($doctors as $d) if ((int)$d['id'] === $pre['d']) $pre['s'] = (int)$d['specialty_id'];
$data = [
    'branches' => array_map(fn($b) => ['id' => (int)$b['id'], 'name' => $b['name']], branches()),
    'specs' => array_map(fn($s) => ['id' => (int)$s['id'], 'name' => $s['name']], $specs),
    'doctors' => array_map(fn($d) => ['id' => (int)$d['id'], 'name' => $d['name'], 'title' => $d['title'], 's' => (int)$d['specialty_id'], 'b' => $d['branch_id'] ? (int)$d['branch_id'] : null, 'days' => $d['days']], $doctors),
    'pre' => $pre,
];
$flashes = take_flash();
?>
<section class="sec book" id="booking">
  <div class="wrap book-grid">
    <aside class="book-aside">
      <span class="eyebrow">حجز المواعيد</span>
      <h2>احجز موعدك في أقل من دقيقة</h2>
      <p>الحجز مجاني، وسيتواصل معك فريق الاستقبال لتأكيد الموعد.</p>
      <ol class="steps-list" id="stepsList">
        <li class="on"><span class="n">1</span><span><b>التخصص والفرع</b><small>أين تودّ زيارتنا؟</small></span></li>
        <li><span class="n">2</span><span><b>الطبيب والموعد</b><small>اليوم والوقت المفضل</small></span></li>
        <li><span class="n">3</span><span><b>بيانات المريض</b><small>معلومات التواصل</small></span></li>
        <li><span class="n">4</span><span><b>المراجعة والتأكيد</b><small>تأكد من التفاصيل</small></span></li>
      </ol>
      <div class="note"><span style="flex-shrink:0;color:var(--danger)"><?= icon('aid', 22) ?></span><span>في الحالات الطارئة الخطرة اتصل بالإسعاف على <b dir="ltr"><?= e(setting('emergency')) ?></b> مباشرةً ولا تنتظر الحجز.</span></div>
    </aside>

    <div class="form-card">
      <div class="progress"><i id="prog"></i></div>
      <form class="form-in" id="bookForm" method="post" action="/book" novalidate>
        <?= csrf_field() ?>
        <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
        <?php foreach ($flashes as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
        <div class="flash error" id="formErr" hidden></div>

        <div class="step on" data-step="1">
          <h3>اختر التخصص</h3>
          <p>ما القسم الذي تحتاج زيارته؟</p>
          <div class="opt-grid">
            <?php foreach ($specs as $s): ?>
            <div class="opt"><input type="radio" name="specialty_id" id="sp<?= (int)$s['id'] ?>" value="<?= (int)$s['id'] ?>"><label for="sp<?= (int)$s['id'] ?>"><span class="ico"><?= icon($s['icon'], 20) ?></span><?= e($s['name']) ?></label></div>
            <?php endforeach; ?>
          </div>
          <div class="err-msg" id="e-specialty"></div>
          <h3 style="margin-top:1.6rem;font-size:1.1rem">الفرع</h3>
          <div class="opt-grid branch-opt" style="margin-top:.8rem;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
            <?php foreach (branches() as $i => $b): ?>
            <div class="opt"><input type="radio" name="branch_id" id="br<?= (int)$b['id'] ?>" value="<?= (int)$b['id'] ?>"<?= $i === 0 ? ' checked' : '' ?>><label for="br<?= (int)$b['id'] ?>"><span class="ico"><?= icon('pin', 20) ?></span><span><?= e(str_replace('فرع ', '', $b['name'])) ?><small style="display:block"><?= e(str_replace('ولاية ', '', $b['area'])) ?></small></span></label></div>
            <?php endforeach; ?>
          </div>
          <div class="err-msg" id="e-branch"></div>
        </div>

        <div class="step" data-step="2">
          <h3>الطبيب والموعد</h3>
          <p id="s2sub">اختر الطبيب واليوم والوقت المناسب.</p>
          <div class="stack">
            <div class="field">
              <label for="doctor">الطبيب</label>
              <select class="ctl" id="doctor" name="doctor_id"></select>
              <div class="err-msg" id="e-doctor"></div>
            </div>
            <div class="field">
              <label>اليوم <span class="req">*</span></label>
              <div class="days" id="days">
                <?php foreach ($days as $i => $d): ?>
                <div class="opt day"><input type="radio" name="date" id="d<?= $i ?>" value="<?= e($d['date']) ?>" data-dow="<?= $d['dow'] ?>"><label for="d<?= $i ?>"><small><?= e($d['label']) ?></small><b><?= $d['day'] ?></b><small><?= e($d['month']) ?></small></label></div>
                <?php endforeach; ?>
              </div>
              <div class="err-msg" id="e-date"></div>
            </div>
            <div class="field">
              <label>الوقت <span class="req">*</span></label>
              <div id="slots"><div class="empty">اختر اليوم أولاً لعرض الأوقات المتاحة</div></div>
              <div class="err-msg" id="e-time"></div>
            </div>
          </div>
        </div>

        <div class="step" data-step="3">
          <h3>بيانات المريض</h3>
          <p>نستخدم هذه البيانات لتأكيد موعدك فقط.</p>
          <div class="stack">
            <div class="field">
              <label>نوع الزيارة</label>
              <div class="seg">
                <input type="radio" name="visit_type" id="v1" value="new" checked><label for="v1">زيارة جديدة</label>
                <input type="radio" name="visit_type" id="v2" value="followup"><label for="v2">متابعة</label>
              </div>
            </div>
            <div class="field">
              <label for="name">الاسم الكامل <span class="req">*</span></label>
              <input class="ctl" id="name" name="name" autocomplete="name" maxlength="120" placeholder="مثال: سالم بن خلفان الريامي">
              <div class="err-msg" id="e-name"></div>
            </div>
            <div class="g2">
              <div class="field">
                <label for="phone">رقم الهاتف <span class="req">*</span></label>
                <div class="phone"><span>+968</span><input class="ctl" id="phone" name="phone" type="tel" inputmode="numeric" maxlength="8" placeholder="9XXXXXXX" autocomplete="tel-national"></div>
                <div class="err-msg" id="e-phone"></div>
              </div>
              <div class="field">
                <label for="age">العمر</label>
                <input class="ctl" id="age" name="age" type="number" inputmode="numeric" min="0" max="120" placeholder="بالسنوات">
                <div class="err-msg" id="e-age"></div>
              </div>
            </div>
            <div class="field">
              <label>الجنس</label>
              <div class="seg">
                <input type="radio" name="gender" id="g1" value="M" checked><label for="g1">ذكر</label>
                <input type="radio" name="gender" id="g2" value="F"><label for="g2">أنثى</label>
              </div>
            </div>
            <div class="field">
              <label for="notes">سبب الزيارة <small style="color:var(--muted);font-weight:400">(اختياري)</small></label>
              <textarea class="ctl" id="notes" name="notes" rows="3" maxlength="1000" placeholder="صف الأعراض أو سبب الزيارة باختصار"></textarea>
            </div>
            <label class="check"><input type="checkbox" id="agree" name="agree" value="1"> <span>أوافق على تواصل المجمع معي هاتفياً أو عبر واتساب لتأكيد الموعد.</span></label>
            <div class="err-msg" id="e-agree"></div>
          </div>
        </div>

        <div class="step" data-step="4">
          <h3>راجع تفاصيل موعدك</h3>
          <p>تأكد من صحة البيانات قبل الإرسال.</p>
          <div class="summary" id="summary"></div>
        </div>

        <div class="form-nav" id="formNav">
          <button type="button" class="btn btn-line" id="prevBtn" style="visibility:hidden"><?= icon('arrow-r', 18) ?> السابق</button>
          <button type="button" class="btn btn-dark" id="nextBtn">التالي <?= icon('arrow', 18) ?></button>
        </div>
      </form>
    </div>
  </div>
</section>
<script>window.GMC_BOOK = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
