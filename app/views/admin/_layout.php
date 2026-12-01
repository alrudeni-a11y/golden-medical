<?php
$me = current_user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$unread = $me ? (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0') : 0;
$pending = $me ? (int)val("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND visit_date >= ?", [date('Y-m-d')]) : 0;
$link = function (string $href, string $label, int $badge = 0) use ($path) {
    $on = $href === '/admin' ? $path === '/admin' : str_starts_with($path, $href);
    return '<a class="nl' . ($on ? ' on' : '') . '" href="' . $href . '"><span>' . e($label) . '</span>' . ($badge ? '<span class="badge">' . $badge . '</span>' : '') . '</a>';
};
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><?php if (has_logo()): ?><link rel="icon" type="image/png" href="/brand/icon.png"><?php endif; ?>
<title><?= e($pageTitle) ?> | لوحة التحكم</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Readex+Pro:wght@600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/admin.css?v=<?= @filemtime(ROOT_DIR . '/assets/admin.css') ?>">
</head>
<body>
<?php if (!$me): ?>
<?= $content ?>
<?php else: ?>
<div class="mtop"><b><?= e(setting('site_name')) ?></b><button onclick="document.querySelector('.side').classList.toggle('open')" aria-label="القائمة">☰</button></div>
<div class="shell">
  <aside class="side">
    <a class="brand" href="/admin"><?php if (has_logo()): ?><i style="background:#fff"><img src="/brand/mark.png" alt="" style="width:26px;height:26px;object-fit:contain"></i><?php else: ?><i>+</i><?php endif; ?><span><?= e(setting('site_name')) ?></span></a>
    <?= $link('/admin', 'الرئيسية') ?>
    <?= $link('/admin/bookings', 'الحجوزات', $pending) ?>
    <?= $link('/admin/messages', 'الرسائل', $unread) ?>
    <?php if ($me['role'] === 'ADMIN'): ?>
      <div class="sep">محتوى الموقع</div>
      <?= $link('/admin/c/doctors', 'الأطباء') ?>
      <?= $link('/admin/c/specialties', 'التخصصات') ?>
      <?= $link('/admin/c/branches', 'الفروع') ?>
      <?= $link('/admin/c/posts', 'النصائح الطبية') ?>
      <?= $link('/admin/settings', 'الإعدادات') ?>
      <?= $link('/admin/users', 'فريق العمل') ?>
    <?php endif; ?>
    <div class="sep">الحساب</div>
    <?= $link('/admin/account', 'حسابي وكلمة المرور') ?>
    <a class="nl" href="/" target="_blank">عرض الموقع ↗</a>
    <form method="post" action="/admin/logout"><?= csrf_field() ?><button>تسجيل الخروج</button></form>
  </aside>
  <main>
    <?php foreach (take_flash() as $f): ?><div class="flash <?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<?php endif; ?>
</body>
</html>
