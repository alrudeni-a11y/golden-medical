<?php
$siteName = setting('site_name');
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$isHome = $path === '/';
$nav = ['/specialties' => 'التخصصات', '/doctors' => 'الأطباء', '/branches' => 'الفروع', '/blog' => 'نصائح طبية', '/contact' => 'تواصل معنا'];
[$wo, $wc] = [setting('hours_week_open'), setting('hours_week_close')];
[$fo, $fc] = [setting('hours_fri_open'), setting('hours_fri_close')];
$wa = main_whatsapp();
$desc = $metaDesc ?? setting('tagline') . ' – ' . implode('، ', array_column(specialties(), 'name'));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ? $pageTitle . ' | ' : '') . $siteName . ($pageTitle ? '' : ' | ' . setting('tagline'))) ?></title>
<meta name="description" content="<?= e(mb_substr($desc, 0, 300)) ?>">
<link rel="canonical" href="<?= e(base_url() . ($path === '/' ? '/' : $path)) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($pageTitle ?: $siteName) ?>">
<meta property="og:description" content="<?= e(mb_substr($desc, 0, 300)) ?>">
<meta property="og:locale" content="ar_OM">
<meta name="theme-color" content="#0B3B3C">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230B3B3C'/%3E%3Cpath d='M12 6v12M6 12h12' stroke='%23E7C877' stroke-width='2.6' stroke-linecap='round'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Readex+Pro:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/site.css?v=<?= @filemtime(ROOT_DIR . '/assets/site.css') ?>">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'MedicalClinic', 'name' => $siteName, 'url' => base_url(),
    'telephone' => '+968' . setting('phone_unified'),
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'الرستاق', 'addressCountry' => 'OM'],
    'medicalSpecialty' => array_column(specialties(), 'name'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</head>
<body>
<?php require APP_DIR . '/views/_icons.php'; ?>

<div class="topbar">
  <div class="wrap">
    <span><i class="dot-live"></i> <span id="openStatus">نستقبلكم يومياً</span></span>
    <span class="hide-sm">السبت – الخميس: <b><?= e(hours_label($wo, $wc)) ?></b> · الجمعة: <b><?= e(hours_label($fo, $fc)) ?></b></span>
    <span><?= icon('phone', 14) ?> الرقم الموحد: <a href="<?= e(tel(setting('phone_unified'))) ?>"><b dir="ltr"><?= e(phone_fmt(setting('phone_unified'))) ?></b></a></span>
  </div>
</div>

<header class="nav" id="nav">
  <div class="wrap">
    <a href="/" class="brand" aria-label="<?= e($siteName) ?>">
      <span class="brand-mark"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C877" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
      <span class="brand-txt"><b><?= e($siteName) ?></b><small><?= e(setting('site_name_en')) ?></small></span>
    </a>
    <nav class="menu" id="menu">
      <?php foreach ($nav as $href => $label): ?>
        <a href="<?= $href ?>"<?= str_starts_with($path, $href) ? ' class="on"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-cta">
      <a href="<?= e(tel(setting('phone_unified'))) ?>" class="btn btn-line"><?= icon('phone', 18) ?> اتصل بنا</a>
      <a href="/book" class="btn btn-gold">احجز موعدك</a>
      <button class="burger" id="burger" aria-label="القائمة" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main id="top">
<?= $content ?>
</main>

<section class="cta" style="padding-top:<?= $isHome ? '0' : '4rem' ?>">
  <div class="wrap">
    <div style="position:relative;z-index:1"><h2>صحتك تستحق الأفضل</h2><p>احجز موعدك اليوم أو اتصل بنا لاستشارة مجانية.</p></div>
    <div style="display:flex;gap:.7rem;flex-wrap:wrap;position:relative;z-index:1">
      <a href="/book" class="btn btn-dark">احجز الآن</a>
      <a href="<?= e(tel(setting('phone_consult'))) ?>" class="btn" style="background:rgba(255,255,255,.55)"><?= icon('phone', 18) ?> استشارة مجانية</a>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="foot">
      <div>
        <div class="brand" style="margin-bottom:1rem">
          <span class="brand-mark"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C877" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
          <span class="brand-txt"><b><?= e($siteName) ?></b><small><?= e(setting('site_name_en')) ?></small></span>
        </div>
        <p style="font-size:.92rem;max-width:300px"><?= e(setting('tagline')) ?>، بجودة ورحمة وشفافية.</p>
      </div>
      <div><h5>التخصصات</h5><ul>
        <?php foreach (array_slice(specialties(), 0, 6) as $s): ?><li><a href="/specialties/<?= e(rawurlencode($s['slug'])) ?>"><?= e($s['name']) ?></a></li><?php endforeach; ?>
      </ul></div>
      <div><h5>روابط</h5><ul>
        <li><a href="/book">حجز موعد</a></li><li><a href="/doctors">الطاقم الطبي</a></li><li><a href="/branches">الفروع</a></li><li><a href="/blog">نصائح طبية</a></li><li><a href="/contact">تواصل معنا</a></li>
      </ul></div>
      <div><h5>تواصل معنا</h5><ul>
        <li>الرقم الموحد: <a href="<?= e(tel(setting('phone_unified'))) ?>" dir="ltr"><?= e(phone_fmt(setting('phone_unified'))) ?></a></li>
        <?php foreach (branches() as $b): if (!$b['mobile']) continue; ?>
          <li><?= e(str_replace('فرع ', '', $b['name'])) ?>: <a href="<?= e(tel($b['mobile'])) ?>" dir="ltr"><?= e(phone_fmt($b['mobile'])) ?></a></li>
        <?php endforeach; ?>
        <li>ولاية الرستاق، سلطنة عُمان</li>
      </ul></div>
    </div>
    <div class="copy"><span>© <?= date('Y') ?> <?= e($siteName) ?>. جميع الحقوق محفوظة.</span><span>رعاية بمعايير ذهبية</span></div>
  </div>
</footer>

<div class="fab">
  <a class="wa" href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener" aria-label="واتساب"><?= icon('wa', 28) ?></a>
  <a class="call" href="<?= e(tel(setting('phone_unified'))) ?>" aria-label="اتصال"><?= icon('phone', 24) ?></a>
</div>
<div class="mbar">
  <a href="<?= e(tel(setting('phone_unified'))) ?>" style="background:var(--mint);color:var(--teal)"><?= icon('phone', 18) ?> اتصال</a>
  <a href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener" style="background:#e8f9ee;color:#128C4A"><?= icon('wa', 18) ?> واتساب</a>
  <a href="/book" style="background:var(--deep);color:var(--white)"><?= icon('cal', 18) ?> احجز موعد</a>
</div>

<script>
window.GMC_HOURS = <?= json_encode(['week' => [$wo, $wc], 'fri' => [$fo, $fc]]) ?>;
</script>
<script src="/assets/site.js?v=<?= @filemtime(ROOT_DIR . '/assets/site.js') ?>"></script>
</body>
</html>
