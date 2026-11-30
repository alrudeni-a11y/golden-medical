<?php
$title = setting('hero_title');
$gold = setting('hero_gold_word');
$titleHtml = e($title);
if ($gold !== '' && str_contains($title, $gold)) $titleHtml = str_replace(e($gold), '<em>' . e($gold) . '</em>', $titleHtml);
$br = branches();
$colors = ['#12615F', '#0B3B3C', '#1C8A84', '#8A6A22', '#2F5D73', '#5B4A7A'];
$docSpecs = [];
foreach ($doctors as $d) if ($d['specialty_id']) $docSpecs[$d['specialty_slug']] = $d['specialty_name'];
?>
<section class="hero">
  <div class="wrap">
    <div>
      <span class="pill"><?= icon('pin', 16) ?> <?= count($br) > 1 ? count($br) . ' فروع' : 'فرعنا' ?> في ولاية الرستاق · <?= e(implode(' و', array_map(fn($b) => str_replace('فرع ', '', $b['name']), $br))) ?></span>
      <h1><?= $titleHtml ?></h1>
      <p class="lead"><?= e(setting('hero_lead')) ?></p>
      <div class="hero-actions">
        <a href="/book" class="btn btn-gold"><?= icon('cal', 20) ?> احجز موعدك أونلاين</a>
        <a href="/doctors" class="btn btn-ghost">تعرّف على أطبائنا</a>
      </div>
      <div class="trust">
        <div><b><?= count(array_filter($doctors, fn($d) => str_starts_with($d['name'], 'د.'))) ?>+</b><small>طبيباً واستشارياً</small></div>
        <div><b><?= count($specs) ?></b><small>تخصصات وخدمات</small></div>
        <div><b><?= e(setting('stat_satisfaction')) ?>%</b><small>رضا المرضى</small></div>
      </div>
    </div>

    <form class="quick" action="/book" method="get">
      <h3>حجز سريع</h3>
      <p>اختر التخصص والفرع، وأكمل باقي التفاصيل في خطوة واحدة.</p>
      <div class="row">
        <div class="field">
          <label for="qSpec">التخصص</label>
          <select class="ctl" id="qSpec" name="s">
            <?php foreach ($specs as $s): if (!$s['bookable']) continue; ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="qBranch">الفرع</label>
          <select class="ctl" id="qBranch" name="b">
            <?php foreach ($br as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-dark" type="submit">متابعة الحجز <?= icon('arrow', 18) ?></button>
      </div>
      <div class="hours">
        <div><span>السبت – الخميس</span><b><?= e(hours_label(setting('hours_week_open'), setting('hours_week_close'))) ?></b></div>
        <div><span>الجمعة</span><b><?= e(hours_label(setting('hours_fri_open'), setting('hours_fri_close'))) ?></b></div>
      </div>
    </form>
  </div>
</section>

<section class="strip">
  <div class="wrap">
    <a href="/book"><span class="ico"><?= icon('cal') ?></span><span><b>احجز موعداً</b><small>أونلاين خلال دقيقة</small></span></a>
    <a href="<?= e(tel(setting('phone_consult'))) ?>"><span class="ico"><?= icon('pill') ?></span><span><b>اسأل الصيدلي</b><small>استشارة دوائية مجانية</small></span></a>
    <?php $lab = array_values(array_filter($specs, fn($s) => $s['icon'] === 'lab'))[0] ?? null; ?>
    <a href="<?= $lab ? '/specialties/' . e(rawurlencode($lab['slug'])) : '/specialties' ?>"><span class="ico"><?= icon('lab') ?></span><span><b>المختبر الطبي</b><small>نتائج دقيقة وسريعة</small></span></a>
    <a href="/branches"><span class="ico"><?= icon('pin') ?></span><span><b>كيف أصل؟</b><small><?= count($br) ?> فروع في الرستاق</small></span></a>
  </div>
</section>

<section class="sec" id="specialties">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow">التخصصات الطبية</span>
      <h2>كل ما تحتاجه عائلتك في مكان واحد</h2>
      <p>خدمات تشخيصية وعلاجية بأحدث الأجهزة الطبية، يقدمها فريق متخصص في بيئة مريحة وآمنة.</p>
    </div>
    <div class="grid-spec">
      <?php foreach ($specs as $s): ?>
      <a class="spec reveal" href="/specialties/<?= e(rawurlencode($s['slug'])) ?>">
        <span class="ico"><?= icon($s['icon'], 28) ?></span><h3><?= e($s['name']) ?></h3><p><?= e($s['summary']) ?></p>
        <span class="go">التفاصيل والحجز <?= icon('arrow', 16) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec why" id="about">
  <div class="wrap why-grid">
    <div>
      <div class="sec-head reveal" style="margin-bottom:2rem">
        <span class="eyebrow">لماذا <?= e(setting('site_name')) ?>؟</span>
        <h2>رعاية تبدأ بالإصغاء وتنتهي بالاطمئنان</h2>
      </div>
      <div class="tabs" role="tablist">
        <button class="tab on" data-tab="0" role="tab">ماذا نقدم؟</button>
        <button class="tab" data-tab="1" role="tab">قيمنا</button>
        <button class="tab" data-tab="2" role="tab">معايير الجودة</button>
      </div>
      <p class="tab-body" id="tabBody" data-tabs="<?= e(json_encode([setting('about_offer'), setting('about_values'), setting('about_quality')], JSON_UNESCAPED_UNICODE)) ?>"><?= e(setting('about_offer')) ?></p>
      <div class="feats" style="margin-top:1.6rem">
        <div class="feat reveal"><span class="ico"><?= icon('users') ?></span><h4>نخبة من الأطباء</h4><p>أطباء واستشاريون بخبرات متنوعة في كل تخصص.</p></div>
        <div class="feat reveal"><span class="ico"><?= icon('aid') ?></span><h4>إسعافات أولية</h4><p>استجابة سريعة للحالات الطارئة خلال ساعات العمل.</p></div>
        <div class="feat reveal"><span class="ico"><?= icon('clock') ?></span><h4>مواعيد مرنة</h4><p>نعمل حتى <?= e(ar_time(setting('hours_week_close'))) ?> لتناسب أوقات عملك.</p></div>
        <div class="feat reveal"><span class="ico"><?= icon('shield') ?></span><h4>خصوصية وأمان</h4><p>بياناتك الطبية في أيدٍ أمينة.</p></div>
      </div>
    </div>
    <div class="meters reveal" id="meters">
      <h3 style="font-size:1.25rem">أرقام نفخر بها</h3>
      <?php foreach ([['فريق متخصص', 'stat_team'], ['رضا المرضى', 'stat_satisfaction'], ['دقة التشخيص', 'stat_accuracy']] as [$l, $k]): $v = (int)setting($k); ?>
      <div><div class="meter-top"><span><?= e($l) ?></span><b><?= $v ?>%</b></div><div class="bar"><i data-w="<?= $v ?>"></i></div></div>
      <?php endforeach; ?>
      <a href="/book" class="btn btn-gold" style="margin-top:.5rem">ابدأ رحلة علاجك معنا</a>
    </div>
  </div>
</section>

<section class="sec" id="doctors">
  <div class="wrap">
    <div class="sec-head reveal">
      <span class="eyebrow">الطاقم الطبي</span>
      <h2>أطباء تثق بهم</h2>
      <p>اختر طبيبك واحجز معه مباشرة.</p>
    </div>
    <?php require APP_DIR . '/views/_doctors_grid.php'; ?>
  </div>
</section>

<?php if ($posts): ?>
<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="sec-head reveal"><span class="eyebrow">نصائح طبية</span><h2>اقرأ لتطمئن</h2></div>
    <div class="post-grid"><?php foreach ($posts as $p) require APP_DIR . '/views/_post_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>

<section class="sec" style="padding-top:0" id="faq">
  <div class="wrap faq-grid">
    <div class="sec-head reveal">
      <span class="eyebrow">الأسئلة الشائعة</span>
      <h2>إجابات سريعة لأسئلتك</h2>
      <p>لم تجد ما تبحث عنه؟ اتصل على الرقم الموحد <b dir="ltr"><?= e(phone_fmt(setting('phone_unified'))) ?></b>.</p>
    </div>
    <div class="reveal">
      <details open><summary>كيف أحجز موعداً؟</summary><p>من صفحة <a href="/book" style="color:var(--teal);font-weight:600">حجز المواعيد</a>، أو بالاتصال على الرقم الموحد، أو عبر واتساب الفرع. سيتواصل معك فريق الاستقبال لتأكيد الموعد.</p></details>
      <details><summary>هل يمكنني تعديل الموعد أو إلغاؤه؟</summary><p>نعم، تواصل مع الفرع هاتفياً أو عبر واتساب مع ذكر رقم الطلب، ويُفضّل قبل الموعد بوقت كافٍ.</p></details>
      <details><summary>هل تقدمون فحوصات العمالة الوافدة؟</summary><p>نعم، يتوفر فحص العمالة الوافدة ضمن خدمات المختبر والأشعة، ويمكنك حجزه أونلاين.</p></details>
      <details><summary>كيف أستلم نتائج التحاليل؟</summary><p><?= e(setting('lab_note')) ?> وسيُبلغك الفريق بموعد جاهزية النتائج وطريقة استلامها.</p></details>
      <details><summary>ما هي خدمة «اسأل الصيدلي»؟</summary><p>استشارة مجانية مع الصيدلي حول الأدوية وجرعاتها وتداخلاتها. اتصل على <span dir="ltr"><?= e(phone_fmt(setting('phone_consult'))) ?></span>.</p></details>
    </div>
  </div>
</section>
