<?php
declare(strict_types=1);

/* ===== بيانات مشتركة للواجهة ===== */
function branches(): array { static $b; return $b ??= all('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id'); }
function specialties(bool $bookableOnly = false): array
{
    return all('SELECT * FROM specialties WHERE active = 1' . ($bookableOnly ? ' AND bookable = 1' : '') . ' ORDER BY sort, id');
}
function doctors_list(): array
{
    return all('SELECT d.*, s.name specialty_name, s.slug specialty_slug, b.name branch_name FROM doctors d
        LEFT JOIN specialties s ON s.id = d.specialty_id LEFT JOIN branches b ON b.id = d.branch_id
        WHERE d.active = 1 ORDER BY s.sort, d.sort, d.id');
}
function main_whatsapp(): string
{
    foreach (branches() as $b) if ($b['is_main'] && $b['whatsapp']) return $b['whatsapp'];
    return setting('whatsapp');
}

route('GET', '/', function () {
    render('home', [
        'specs' => specialties(),
        'doctors' => doctors_list(),
        'posts' => all('SELECT * FROM posts WHERE published = 1 ORDER BY created_at DESC LIMIT 3'),
    ]);
});

route('GET', '/specialties', fn() => render('specialties', ['specs' => specialties()], 'التخصصات الطبية'));

route('GET', '/specialties/{slug}', function (string $slug) {
    $s = one('SELECT * FROM specialties WHERE slug = ? AND active = 1', [$slug]) ?? not_found();
    $docs = array_values(array_filter(doctors_list(), fn($d) => (int)$d['specialty_id'] === (int)$s['id']));
    render('specialty', ['s' => $s, 'docs' => $docs], $s['name']);
});

route('GET', '/doctors', fn() => render('doctors', ['doctors' => doctors_list()], 'الطاقم الطبي'));

route('GET', '/branches', fn() => render('branches', [], 'فروعنا'));

route('GET', '/blog', function () {
    render('blog', ['posts' => all('SELECT * FROM posts WHERE published = 1 ORDER BY created_at DESC')], 'نصائح طبية');
});

route('GET', '/blog/{slug}', function (string $slug) {
    $p = one('SELECT * FROM posts WHERE slug = ? AND published = 1', [$slug]) ?? not_found();
    render('post', ['p' => $p], $p['title']);
});

/* ===== الحجز ===== */
route('GET', '/book', function () {
    render('book', [
        'specs' => specialties(true),
        'doctors' => all('SELECT id, name, title, specialty_id, branch_id, days FROM doctors WHERE active = 1 AND bookable = 1 ORDER BY sort, id'),
        'days' => booking_days(),
    ], 'احجز موعدك');
});

route('GET', '/api/slots', function () {
    $slots = available_slots((int)get('branch'), (int)get('specialty'), (int)get('doctor') ?: null, get('date'));
    json_out(['slots' => $slots]);
});

route('POST', '/book', function () {
    $ajax = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    if (post('website') !== '') { // حقل فخ للبرامج الآلية
        $ajax ? json_out(['ok' => false, 'errors' => ['form' => 'تعذّر الإرسال']], 422) : redirect('/book');
    }
    [$b, $err] = create_booking([
        'branch_id' => post('branch_id'), 'specialty_id' => post('specialty_id'), 'doctor_id' => post('doctor_id'),
        'date' => post('date'), 'time' => post('time'), 'name' => post('name'), 'phone' => post('phone'),
        'age' => post('age'), 'gender' => post('gender'), 'visit_type' => post('visit_type'), 'notes' => post('notes'),
        'agree' => post('agree'),
    ]);
    if ($err) {
        if ($ajax) json_out(['ok' => false, 'errors' => $err], 422);
        flash(implode(' · ', $err), 'error');
        redirect('/book');
    }
    $_SESSION['last_booking'] = $b['id'];
    if ($ajax) json_out(['ok' => true, 'redirect' => '/book/done']);
    redirect('/book/done');
});

route('GET', '/book/done', function () {
    $id = (int)($_SESSION['last_booking'] ?? 0);
    $b = $id ? booking_full($id) : null;
    if (!$b) redirect('/book');
    header('Cache-Control: no-store');
    render('booked', ['b' => $b], 'تم استلام طلب الحجز');
});

/* ===== تواصل معنا ===== */
route('GET', '/contact', fn() => render('contact', [], 'تواصل معنا'));

route('POST', '/contact', function () {
    if (post('website') !== '') redirect('/contact');
    $name = post('name');
    $phone = normalize_phone(post('phone'));
    $msg = mb_substr(post('message'), 0, 2000);
    if (mb_strlen($name) < 2 || !preg_match('/^\d{8}$/', $phone) || mb_strlen($msg) < 5) {
        flash('يرجى إدخال الاسم ورقم هاتف صحيح من 8 أرقام ونص الرسالة.', 'error');
        $_SESSION['old'] = $_POST;
        redirect('/contact');
    }
    if ((int)val('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > ?', [client_ip(), date('Y-m-d H:i:s', time() - 3600)]) >= 5) {
        flash('أرسلت عدة رسائل خلال وقت قصير. حاول لاحقاً أو اتصل بنا.', 'error');
        redirect('/contact');
    }
    insert('messages', ['name' => mb_substr($name, 0, 120), 'phone' => $phone, 'subject' => mb_substr(post('subject'), 0, 160),
        'message' => $msg, 'ip' => client_ip(), 'created_at' => date('Y-m-d H:i:s')]);
    flash('وصلتنا رسالتك، وسنتواصل معك قريباً.');
    redirect('/contact');
});

/* ===== تحويل روابط موقع ووردبريس القديم ===== */
foreach (['/clinics' => '/specialties', '/medical-staff' => '/doctors', '/location' => '/branches', '/contact-us' => '/contact',
    '/careers' => '/contact', '/حجز-المواعيد' => '/book'] as $old => $new) {
    route('GET', $old, function () use ($new) { header('Location: ' . $new, true, 301); exit; });
}

route('GET', '/brand/{kind}.png', function (string $kind) {
    if (!in_array($kind, ['mark', 'logo', 'icon'], true)) not_found();
    $f = brand_build($kind) ?? not_found();
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=604800');
    header('Content-Length: ' . filesize($f));
    readfile($f);
});

route('GET', '/favicon.ico', function () {
    $f = has_logo() ? brand_build('icon') : null;
    if (!$f) { http_response_code(204); exit; }
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=604800');
    readfile($f);
});

route('GET', '/media/{name}', function (string $name) {
    if (!preg_match('/^[\w-]+\.(jpg|png|webp)$/', $name, $m)) not_found();
    $file = media_dir() . '/' . $name;
    if (!is_file($file)) not_found();
    header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$m[1]]);
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Content-Length: ' . filesize($file));
    readfile($file);
});

route('GET', '/sitemap.xml', function () {
    header('Content-Type: application/xml; charset=utf-8');
    $u = base_url();
    $urls = ['/', '/specialties', '/doctors', '/branches', '/book', '/blog', '/contact'];
    foreach (specialties() as $s) $urls[] = '/specialties/' . rawurlencode($s['slug']);
    foreach (all('SELECT slug FROM posts WHERE published = 1') as $p) $urls[] = '/blog/' . rawurlencode($p['slug']);
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $p) echo '<url><loc>' . e($u . $p) . '</loc></url>';
    echo '</urlset>';
});

route('GET', '/robots.txt', function () {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nSitemap: " . base_url() . "/sitemap.xml\n";
});
