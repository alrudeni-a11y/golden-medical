<?php
declare(strict_types=1);

/* ================= الدخول ================= */
route('GET', '/admin/login', function () {
    if (current_user()) redirect('/admin');
    render('admin/login', [], 'دخول لوحة التحكم');
});

route('POST', '/admin/login', function () {
    $_SESSION['login_fails'] = array_filter($_SESSION['login_fails'] ?? [], fn($t) => $t > time() - 900);
    if (count($_SESSION['login_fails']) >= 5) {
        flash('محاولات كثيرة. انتظر 15 دقيقة ثم حاول مجدداً.', 'error');
        redirect('/admin/login');
    }
    $u = one('SELECT * FROM users WHERE email = ? AND active = 1', [mb_strtolower(post('email'))]);
    if (!$u || !password_verify(post('password'), $u['password_hash'])) {
        $_SESSION['login_fails'][] = time();
        usleep(400000);
        flash('البريد أو كلمة المرور غير صحيحة.', 'error');
        redirect('/admin/login');
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['pwv'] = (int)($u['pw_version'] ?? 0);
    unset($_SESSION['login_fails']);
    q('UPDATE users SET last_login = ?, reset_hash = NULL, reset_expires = NULL WHERE id = ?', [date('Y-m-d H:i:s'), $u['id']]);
    $to = $_SESSION['after_login'] ?? '/admin';
    unset($_SESSION['after_login']);
    redirect(str_starts_with($to, '/admin') ? $to : '/admin');
});

/* ================= استعادة كلمة المرور ================= */
function send_mail(string $to, string $subject, string $body): bool
{
    $host = preg_replace('/^www\./', '', parse_url(base_url(), PHP_URL_HOST) ?: 'localhost');
    $headers = 'From: =?UTF-8?B?' . base64_encode(setting('site_name')) . "?= <no-reply@$host>\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    try { return (bool)@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers); }
    catch (Throwable $e) { error_log('[GMC mail] ' . $e->getMessage()); return false; }
}

route('GET', '/admin/forgot', function () {
    if (current_user()) redirect('/admin');
    render('admin/forgot', [], 'استعادة كلمة المرور');
});

route('POST', '/admin/forgot', function () {
    $_SESSION['reset_reqs'] = array_filter($_SESSION['reset_reqs'] ?? [], fn($t) => $t > time() - 3600);
    $email = mb_strtolower(post('email'));
    if (count($_SESSION['reset_reqs']) < 3 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['reset_reqs'][] = time();
        $u = one('SELECT id, name, email, reset_expires FROM users WHERE email = ? AND active = 1', [$email]);
        // رابط واحد كل دقيقتين على الأكثر لكل حساب
        if ($u && (!$u['reset_expires'] || strtotime($u['reset_expires']) < time() + 3600 - 120)) {
            $token = bin2hex(random_bytes(32));
            update('users', (int)$u['id'], ['reset_hash' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', time() + 3600)]);
            $link = base_url() . '/admin/reset/' . $token;
            send_mail($u['email'], 'استعادة كلمة المرور – ' . setting('site_name'),
                "مرحباً {$u['name']}،\n\nطُلبت استعادة كلمة المرور لحسابك في لوحة تحكم " . setting('site_name') . ".\n"
                . "لتعيين كلمة مرور جديدة افتح الرابط التالي (صالح لمدة ساعة واحدة ولمرة واحدة):\n\n$link\n\n"
                . "إن لم تطلب ذلك فتجاهل هذه الرسالة، ولن يتغيّر شيء.");
        }
    }
    // نفس الرسالة دائماً حتى لا يُعرف إن كان البريد مسجّلاً
    flash('إن كان البريد مسجّلاً لدينا فستصلك رسالة فيها رابط لتعيين كلمة مرور جديدة خلال دقائق. تحقّق من صندوق الرسائل غير المرغوبة أيضاً.');
    redirect('/admin/login');
});

function reset_user(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    return one('SELECT id, name, email FROM users WHERE reset_hash = ? AND reset_expires > ? AND active = 1',
        [hash('sha256', $token), date('Y-m-d H:i:s')]);
}

route('GET', '/admin/reset/{token}', function (string $token) {
    $u = reset_user($token);
    if (!$u) { flash('الرابط غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.', 'error'); redirect('/admin/forgot'); }
    header('Referrer-Policy: no-referrer');
    render('admin/reset', ['u' => $u, 'token' => $token], 'كلمة مرور جديدة');
});

route('POST', '/admin/reset/{token}', function (string $token) {
    $u = reset_user($token);
    if (!$u) { flash('الرابط غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.', 'error'); redirect('/admin/forgot'); }
    $p = $_POST['password'] ?? '';
    if (!is_string($p) || ($perr = password_problem($p, (string)($_POST['confirm'] ?? '')))) {
        flash($perr ?? 'كلمة المرور غير صالحة.', 'error');
        redirect('/admin/reset/' . $token);
    }
    set_password((int)$u['id'], $p);
    unset($_SESSION['login_fails']);
    flash('تم تعيين كلمة المرور الجديدة. سجّل الدخول الآن.');
    redirect('/admin/login');
});

route('POST', '/admin/logout', function () {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('/admin/login');
});

/* ================= الرئيسية ================= */
route('GET', '/admin', function () {
    require_staff();
    $today = date('Y-m-d');
    render('admin/dashboard', [
        'todayCount' => (int)val('SELECT COUNT(*) FROM bookings WHERE visit_date = ? AND status IN (' . status_in() . ')', [$today]),
        'pending' => (int)val("SELECT COUNT(*) FROM bookings WHERE status = 'pending' AND visit_date >= ?", [$today]),
        'weekCount' => (int)val('SELECT COUNT(*) FROM bookings WHERE visit_date BETWEEN ? AND ? AND status IN (' . status_in() . ')', [$today, date('Y-m-d', strtotime('+6 day'))]),
        'unread' => (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'),
        'todayList' => bookings_query(['date' => $today, 'active' => 1], 100)[0],
        'latest' => bookings_query([], 8)[0],
    ], 'لوحة التحكم');
});

/* ================= الحجوزات ================= */
function bookings_query(array $f, int $limit = 50, int $offset = 0): array
{
    $where = ['1=1'];
    $p = [];
    if (!empty($f['date'])) { $where[] = 'b.visit_date = ?'; $p[] = $f['date']; }
    if (!empty($f['from'])) { $where[] = 'b.visit_date >= ?'; $p[] = $f['from']; }
    if (!empty($f['to'])) { $where[] = 'b.visit_date <= ?'; $p[] = $f['to']; }
    if (!empty($f['status']) && isset(BOOKING_STATUSES[$f['status']])) { $where[] = 'b.status = ?'; $p[] = $f['status']; }
    if (!empty($f['active'])) $where[] = 'b.status IN (' . status_in() . ')';
    if (!empty($f['branch'])) { $where[] = 'b.branch_id = ?'; $p[] = (int)$f['branch']; }
    if (!empty($f['specialty'])) { $where[] = 'b.specialty_id = ?'; $p[] = (int)$f['specialty']; }
    if (!empty($f['q'])) {
        $where[] = '(b.patient_name LIKE ? OR b.phone LIKE ? OR b.ref LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($p, $like, $like, $like);
    }
    $w = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM bookings b WHERE $w", $p);
    $order = !empty($f['date']) ? 'b.visit_time' : 'b.visit_date DESC, b.visit_time DESC';
    if (!empty($f['upcoming'])) $order = 'b.visit_date, b.visit_time';
    $rows = all("SELECT b.*, br.name branch_name, s.name specialty_name, d.name doctor_name FROM bookings b
        LEFT JOIN branches br ON br.id = b.branch_id LEFT JOIN specialties s ON s.id = b.specialty_id
        LEFT JOIN doctors d ON d.id = b.doctor_id WHERE $w ORDER BY $order LIMIT $limit OFFSET $offset", $p);
    return [$rows, $total];
}

function booking_filters(): array
{
    return ['q' => get('q'), 'status' => get('status'), 'branch' => get('branch'), 'specialty' => get('specialty'),
        'from' => get('from'), 'to' => get('to'), 'date' => get('date')];
}

route('GET', '/admin/bookings', function () {
    require_staff();
    $f = booking_filters();
    $page = max(1, (int)get('page', '1'));
    [$rows, $total] = bookings_query($f, 40, ($page - 1) * 40);
    render('admin/bookings', ['rows' => $rows, 'total' => $total, 'page' => $page, 'f' => $f,
        'branchesAll' => all('SELECT id, name FROM branches ORDER BY sort'), 'specsAll' => all('SELECT id, name FROM specialties ORDER BY sort')], 'الحجوزات');
});

route('GET', '/admin/bookings/export', function () {
    require_staff();
    [$rows] = bookings_query(booking_filters(), 5000);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bookings-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['رقم الطلب', 'التاريخ', 'الوقت', 'الفرع', 'التخصص', 'الطبيب', 'المريض', 'الهاتف', 'العمر', 'الجنس', 'نوع الزيارة', 'الحالة', 'سبب الزيارة', 'ملاحظة الاستقبال', 'وقت الطلب']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['ref'], $r['visit_date'], $r['visit_time'], $r['branch_name'], $r['specialty_name'], $r['doctor_name'] ?: 'أي طبيب',
            $r['patient_name'], $r['phone'], $r['age'], $r['gender'] === 'F' ? 'أنثى' : 'ذكر', $r['visit_type'] === 'followup' ? 'متابعة' : 'جديدة',
            BOOKING_STATUSES[$r['status']] ?? $r['status'], $r['notes'], $r['staff_note'], $r['created_at']]);
    }
    exit;
});

route('GET', '/admin/bookings/new', function () {
    require_staff();
    render('admin/booking_new', ['specsAll' => all('SELECT * FROM specialties WHERE active = 1 ORDER BY sort'),
        'docsAll' => all('SELECT id, name, specialty_id FROM doctors WHERE active = 1 ORDER BY sort'), 'branchesAll' => branches()], 'حجز جديد');
});

route('POST', '/admin/bookings/new', function () {
    require_staff();
    $phone = normalize_phone(post('phone'));
    $name = post('name');
    $date = post('date');
    $time = post('time');
    if (mb_strlen($name) < 2 || !preg_match('/^\d{8}$/', $phone) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
        flash('أكمل الاسم ورقم الهاتف (8 أرقام) والتاريخ والوقت.', 'error');
        redirect('/admin/bookings/new');
    }
    $id = insert('bookings', [
        'ref' => new_ref(), 'branch_id' => (int)post('branch_id') ?: null, 'specialty_id' => (int)post('specialty_id') ?: null,
        'doctor_id' => (int)post('doctor_id') ?: null, 'visit_date' => $date, 'visit_time' => $time,
        'visit_type' => post('visit_type') === 'followup' ? 'followup' : 'new', 'patient_name' => $name, 'phone' => $phone,
        'age' => post('age') === '' ? null : (int)post('age'), 'gender' => post('gender') === 'F' ? 'F' : 'M',
        'notes' => post('notes'), 'status' => 'confirmed', 'staff_note' => 'أُضيف من الاستقبال – ' . current_user()['name'],
        'ip' => client_ip(), 'created_at' => date('Y-m-d H:i:s'),
    ]);
    flash('تم إضافة الحجز.');
    redirect('/admin/bookings/' . $id);
});

route('GET', '/admin/bookings/{id}', function (string $id) {
    require_staff();
    $b = booking_full((int)$id) ?? not_found();
    render('admin/booking', ['b' => $b, 'docsAll' => all('SELECT id, name FROM doctors WHERE active = 1 AND (specialty_id = ? OR ? IS NULL) ORDER BY sort', [$b['specialty_id'], $b['specialty_id']])], 'الحجز ' . $b['ref']);
});

route('POST', '/admin/bookings/{id}', function (string $id) {
    require_staff();
    $b = one('SELECT * FROM bookings WHERE id = ?', [(int)$id]) ?? not_found();
    $data = ['updated_at' => date('Y-m-d H:i:s')];
    if (isset(BOOKING_STATUSES[post('status')])) $data['status'] = post('status');
    if (isset($_POST['staff_note'])) $data['staff_note'] = mb_substr(post('staff_note'), 0, 2000);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', post('visit_date'))) $data['visit_date'] = post('visit_date');
    if (preg_match('/^\d{2}:\d{2}$/', post('visit_time'))) $data['visit_time'] = post('visit_time');
    if (isset($_POST['doctor_id'])) $data['doctor_id'] = (int)post('doctor_id') ?: null;
    update('bookings', (int)$b['id'], $data);
    flash('تم تحديث الحجز.');
    redirect(post('back') === 'list' ? '/admin/bookings?' . http_build_query(['date' => $b['visit_date']]) : '/admin/bookings/' . $b['id']);
});

/* ================= الرسائل ================= */
route('GET', '/admin/messages', function () {
    require_staff();
    render('admin/messages', ['rows' => all('SELECT * FROM messages ORDER BY id DESC LIMIT 200')], 'الرسائل');
});
route('POST', '/admin/messages/{id}', function (string $id) {
    require_staff();
    if (post('action') === 'delete') { require_staff('ADMIN'); q('DELETE FROM messages WHERE id = ?', [(int)$id]); }
    else q('UPDATE messages SET is_read = 1 - is_read WHERE id = ?', [(int)$id]);
    redirect('/admin/messages');
});

/* ================= إدارة المحتوى (عام) ================= */
/** تعريف الأقسام القابلة للإدارة: الجدول، والحقول، والعناوين */
function admin_resources(): array
{
    $icons = ICONS;
    $specOpts = ['' => '— بدون —'] + array_column(all('SELECT id, name FROM specialties ORDER BY sort'), 'name', 'id');
    $branchOpts = ['' => 'كل الفروع'] + array_column(all('SELECT id, name FROM branches ORDER BY sort'), 'name', 'id');
    return [
        'specialties' => ['table' => 'specialties', 'title' => 'التخصصات', 'one' => 'تخصص', 'order' => 'sort, id',
            'cols' => ['name' => 'الاسم', 'summary' => 'الوصف المختصر'],
            'fields' => [
                'name' => ['الاسم', 'text', true], 'slug' => ['الرابط (بالإنجليزية)', 'slug'],
                'icon' => ['الأيقونة', 'select', false, $icons], 'summary' => ['الوصف المختصر', 'text'],
                'body' => ['تفاصيل القسم (يظهر في صفحة التخصص)', 'textarea'],
                'bookable' => ['متاح للحجز أونلاين', 'bool'], 'active' => ['ظاهر في الموقع', 'bool'], 'sort' => ['الترتيب', 'number'],
            ]],
        'doctors' => ['table' => 'doctors', 'title' => 'الأطباء', 'one' => 'طبيب', 'order' => 'specialty_id, sort, id',
            'cols' => ['name' => 'الاسم', 'title' => 'المسمى'],
            'fields' => [
                'name' => ['الاسم (مع د.)', 'text', true], 'title' => ['المسمى الوظيفي', 'text', true],
                'specialty_id' => ['التخصص', 'select', false, $specOpts], 'branch_id' => ['الفرع', 'select', false, $branchOpts],
                'gender' => ['الجنس', 'select', false, ['F' => 'طبيبة', 'M' => 'طبيب']],
                'days' => ['أيام العمل', 'days'], 'photo' => ['الصورة', 'image'], 'bio' => ['نبذة', 'textarea'],
                'bookable' => ['يقبل الحجز أونلاين', 'bool'], 'active' => ['ظاهر في الموقع', 'bool'], 'sort' => ['الترتيب', 'number'],
            ]],
        'branches' => ['table' => 'branches', 'title' => 'الفروع', 'one' => 'فرع', 'order' => 'sort, id',
            'cols' => ['name' => 'الاسم', 'phone' => 'الهاتف', 'mobile' => 'النقال'],
            'fields' => [
                'name' => ['اسم الفرع', 'text', true], 'area' => ['المنطقة / الولاية', 'text'],
                'phone' => ['الهاتف الأرضي', 'text'], 'mobile' => ['النقال', 'text'],
                'whatsapp' => ['واتساب (مع 968)', 'text'], 'map_url' => ['رابط خرائط Google', 'text'],
                'is_main' => ['الفرع الرئيسي', 'bool'], 'active' => ['ظاهر في الموقع', 'bool'], 'sort' => ['الترتيب', 'number'],
            ]],
        'posts' => ['table' => 'posts', 'title' => 'النصائح الطبية', 'one' => 'مقال', 'order' => 'created_at DESC',
            'cols' => ['title' => 'العنوان', 'created_at' => 'التاريخ'],
            'fields' => [
                'title' => ['العنوان', 'text', true], 'slug' => ['الرابط', 'slug'], 'excerpt' => ['ملخص قصير', 'text'],
                'body' => ['نص المقال (سطر فارغ بين الفقرات، و## للعناوين)', 'textarea', true], 'image' => ['صورة', 'image'],
                'published' => ['منشور', 'bool'],
            ]],
    ];
}

function resource_or_404(string $key): array
{
    $r = admin_resources()[$key] ?? null;
    if (!$r) not_found();
    return $r;
}

route('GET', '/admin/c/{key}', function (string $key) {
    require_staff('ADMIN');
    $r = resource_or_404($key);
    $extra = $key === 'doctors' ? ', (SELECT name FROM specialties s WHERE s.id = specialty_id) spec' : '';
    render('admin/list', ['key' => $key, 'r' => $r, 'rows' => all("SELECT *$extra FROM {$r['table']} ORDER BY {$r['order']}")], $r['title']);
});

route('GET', '/admin/c/{key}/{id}', function (string $key, string $id) {
    require_staff('ADMIN');
    $r = resource_or_404($key);
    $row = $id === 'new' ? null : (one("SELECT * FROM {$r['table']} WHERE id = ?", [(int)$id]) ?? not_found());
    render('admin/form', ['key' => $key, 'r' => $r, 'row' => $row], ($row ? 'تعديل ' : 'إضافة ') . $r['one']);
});

route('POST', '/admin/c/{key}/{id}', function (string $key, string $id) {
    require_staff('ADMIN');
    $r = resource_or_404($key);
    $isNew = $id === 'new';
    $old = $isNew ? null : (one("SELECT * FROM {$r['table']} WHERE id = ?", [(int)$id]) ?? not_found());

    if (!$isNew && post('action') === 'delete') {
        try {
            q("DELETE FROM {$r['table']} WHERE id = ?", [(int)$id]);
            flash('تم الحذف.');
        } catch (Throwable $e) {
            flash('لا يمكن الحذف لارتباطه ببيانات أخرى. يمكنك إخفاؤه بدلاً من ذلك.', 'error');
        }
        redirect("/admin/c/$key");
    }

    $data = [];
    try {
        foreach ($r['fields'] as $name => $def) {
            [$label, $type] = $def;
            $required = $def[2] ?? false;
            switch ($type) {
                case 'bool': $data[$name] = isset($_POST[$name]) ? 1 : 0; break;
                case 'number': $data[$name] = (int)post($name, '0'); break;
                case 'select': $v = post($name); $data[$name] = ($v === '' ? null : (array_key_exists($v, $def[3]) ? $v : null)); break;
                case 'days': $data[$name] = implode('', array_intersect(['0', '1', '2', '3', '4', '5', '6'], (array)($_POST[$name] ?? []))); break;
                case 'image':
                    $up = upload_image($name);
                    if ($up) $data[$name] = $up;
                    elseif (isset($_POST[$name . '_remove'])) $data[$name] = '';
                    elseif ($isNew) $data[$name] = '';
                    break;
                case 'slug':
                    $v = post($name);
                    $base = $v !== '' ? slugify($v) : slugify(post(array_key_first($r['fields'])));
                    $slug = $base; $n = 2;
                    while (val("SELECT 1 FROM {$r['table']} WHERE $name = ? AND id <> ?", [$slug, $isNew ? 0 : (int)$id])) $slug = $base . '-' . $n++;
                    $data[$name] = $slug;
                    break;
                default:
                    $v = post($name);
                    if ($required && $v === '') throw new RuntimeException("الحقل «{$label}» مطلوب.");
                    $data[$name] = $v;
            }
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'error');
        redirect("/admin/c/$key/$id");
    }
    if ($key === 'specialties' && $data['icon'] === null) $data['icon'] = 'steth';
    if ($key === 'doctors') $data['gender'] ??= 'F';
    if ($key === 'branches' && $data['is_main']) q('UPDATE branches SET is_main = 0');
    if ($key === 'posts' && $isNew) $data['created_at'] = date('Y-m-d H:i:s');

    if ($isNew) $newId = insert($r['table'], $data);
    else update($r['table'], (int)$id, $data);
    flash('تم الحفظ.');
    redirect("/admin/c/$key");
});

/* ================= الإعدادات ================= */
function settings_groups(): array
{
    return [
        'هوية الموقع' => ['site_name' => 'اسم المجمع', 'site_name_en' => 'الاسم بالإنجليزية', 'tagline' => 'الشعار'],
        'الواجهة الرئيسية' => ['hero_title' => 'العنوان الرئيسي', 'hero_gold_word' => 'الكلمة الذهبية في العنوان', 'hero_lead' => ['النص التعريفي', 'textarea'],
            'stat_satisfaction' => 'رضا المرضى %', 'stat_accuracy' => 'دقة التشخيص %', 'stat_team' => 'فريق متخصص %'],
        'من نحن' => ['about_offer' => ['ماذا نقدم؟', 'textarea'], 'about_values' => ['قيمنا', 'textarea'], 'about_quality' => ['معايير الجودة', 'textarea'],
            'technicians' => 'فريق المختبر والأشعة', 'lab_note' => 'ملاحظة المختبر للمرضى'],
        'التواصل' => ['phone_unified' => 'الرقم الموحد', 'phone_consult' => 'رقم الاستشارة / اسأل الصيدلي', 'whatsapp' => 'واتساب الاحتياطي (مع 968)',
            'emergency' => 'رقم الطوارئ', 'notify_email' => 'بريد إشعارات الحجوزات الجديدة'],
        'الدوام والحجز' => ['hours_week_open' => ['بداية الدوام (السبت–الخميس)', 'time'], 'hours_week_close' => ['نهاية الدوام (السبت–الخميس)', 'time'],
            'hours_fri_open' => ['بداية الدوام (الجمعة)', 'time'], 'hours_fri_close' => ['نهاية الدوام (الجمعة)', 'time'],
            'slot_minutes' => ['مدة الموعد بالدقائق', 'number'], 'booking_days' => ['عدد الأيام المتاحة للحجز مسبقاً', 'number'],
            'booking_lead_min' => ['أقل مهلة قبل الموعد (دقائق)', 'number'], 'walkin_capacity' => ['سعة الأقسام بدون أطباء لكل وقت', 'number']],
    ];
}

route('GET', '/admin/settings', function () {
    require_staff('ADMIN');
    render('admin/settings', ['groups' => settings_groups()], 'الإعدادات');
});

route('POST', '/admin/settings', function () {
    require_staff('ADMIN');
    foreach (settings_groups() as $fields) foreach ($fields as $k => $_) {
        if (isset($_POST[$k])) save_setting($k, mb_substr(post($k), 0, 2000));
    }
    try {
        if ($logo = upload_image('logo')) save_setting('logo_file', $logo);
        elseif (isset($_POST['logo_reset'])) save_setting('logo_file', '');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'error');
        redirect('/admin/settings');
    }
    flash('تم حفظ الإعدادات.');
    redirect('/admin/settings');
});

/* ================= الفريق والحساب ================= */
function password_problem(string $p, string $confirm): ?string
{
    if (mb_strlen($p) < 8) return 'كلمة المرور 8 أحرف على الأقل.';
    if ($p !== $confirm) return 'كلمة المرور وتأكيدها غير متطابقين.';
    if (!preg_match('/\d/', $p) || !preg_match('/\p{L}/u', $p)) return 'كلمة المرور يجب أن تحتوي على حروف وأرقام.';
    return null;
}

/** تغيير كلمة المرور يُخرج المستخدم من كل الأجهزة الأخرى */
function set_password(int $userId, string $plain): void
{
    q('UPDATE users SET password_hash = ?, pw_version = pw_version + 1, reset_hash = NULL, reset_expires = NULL WHERE id = ?',
        [password_hash($plain, PASSWORD_DEFAULT), $userId]);
    if ((int)($_SESSION['uid'] ?? 0) === $userId) $_SESSION['pwv'] = (int)val('SELECT pw_version FROM users WHERE id = ?', [$userId]);
}

route('GET', '/admin/users', function () {
    require_staff('ADMIN');
    render('admin/users', ['rows' => all('SELECT id, name, email, role, active, last_login FROM users ORDER BY id')], 'فريق العمل');
});

route('POST', '/admin/users', function () {
    require_staff('ADMIN');
    $email = mb_strtolower(post('email'));
    $role = isset(ROLES[post('role')]) ? post('role') : 'RECEPTION';
    if (mb_strlen(post('name')) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('أدخل الاسم وبريداً صحيحاً.', 'error');
        redirect('/admin/users');
    }
    if ($err = password_problem($_POST['password'] ?? '', $_POST['confirm'] ?? '')) { flash($err, 'error'); redirect('/admin/users'); }
    if (val('SELECT 1 FROM users WHERE email = ?', [$email])) { flash('البريد مستخدم مسبقاً.', 'error'); redirect('/admin/users'); }
    insert('users', ['name' => post('name'), 'email' => $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT),
        'role' => $role, 'active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
    flash('تمت إضافة المستخدم.');
    redirect('/admin/users');
});

route('GET', '/admin/users/{id}', function (string $id) {
    require_staff('ADMIN');
    $u = one('SELECT id, name, email, role, active, last_login, created_at FROM users WHERE id = ?', [(int)$id]) ?? not_found();
    render('admin/user_edit', ['u' => $u], 'تعديل مستخدم');
});

route('POST', '/admin/users/{id}', function (string $id) {
    $me = require_staff('ADMIN');
    $u = one('SELECT * FROM users WHERE id = ?', [(int)$id]) ?? not_found();
    $self = (int)$u['id'] === (int)$me['id'];
    $back = '/admin/users/' . $u['id'];

    $email = mb_strtolower(post('email'));
    $role = isset(ROLES[post('role')]) ? post('role') : $u['role'];
    $active = isset($_POST['active']) ? 1 : 0;
    if (mb_strlen(post('name')) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('أدخل الاسم وبريداً صحيحاً.', 'error'); redirect($back); }
    if (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $u['id']])) { flash('البريد مستخدم لحساب آخر.', 'error'); redirect($back); }
    if ($self && ($role !== 'ADMIN' || !$active)) { flash('لا يمكنك إلغاء صلاحية المدير أو تعطيل حسابك بنفسك.', 'error'); redirect($back); }
    if (!$self && $u['role'] === 'ADMIN' && ($role !== 'ADMIN' || !$active)
        && (int)val("SELECT COUNT(*) FROM users WHERE role = 'ADMIN' AND active = 1") <= 1) {
        flash('يجب أن يبقى مدير واحد نشط على الأقل.', 'error'); redirect($back);
    }
    $newPass = $_POST['password'] ?? '';
    if ($newPass !== '' && ($err = password_problem($newPass, $_POST['confirm'] ?? ''))) { flash($err, 'error'); redirect($back); }

    update('users', (int)$u['id'], ['name' => post('name'), 'email' => $email, 'role' => $role, 'active' => $active]);
    if (!$active && !$self) q('UPDATE users SET pw_version = pw_version + 1 WHERE id = ?', [$u['id']]);
    if ($newPass !== '') set_password((int)$u['id'], $newPass);
    flash($newPass !== '' ? 'تم الحفظ، وتغيّرت كلمة المرور. سيُطلب من المستخدم الدخول بها من جديد.' : 'تم الحفظ.');
    redirect('/admin/users');
});

route('GET', '/admin/account', function () {
    $me = require_staff();
    render('admin/account', ['me' => $me], 'حسابي');
});

route('POST', '/admin/account', function () {
    $me = require_staff();
    $u = one('SELECT * FROM users WHERE id = ?', [$me['id']]);
    if (!password_verify($_POST['current'] ?? '', $u['password_hash'])) { flash('كلمة المرور الحالية غير صحيحة.', 'error'); redirect('/admin/account'); }

    if (post('action') === 'profile') {
        $email = mb_strtolower(post('email'));
        if (mb_strlen(post('name')) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('أدخل الاسم وبريداً صحيحاً.', 'error'); redirect('/admin/account'); }
        if (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $u['id']])) { flash('البريد مستخدم لحساب آخر.', 'error'); redirect('/admin/account'); }
        update('users', (int)$u['id'], ['name' => post('name'), 'email' => $email]);
        flash('تم تحديث بياناتك.');
        redirect('/admin/account');
    }

    if ($err = password_problem($_POST['new'] ?? '', $_POST['confirm'] ?? '')) { flash($err, 'error'); redirect('/admin/account'); }
    if (password_verify($_POST['new'], $u['password_hash'])) { flash('كلمة المرور الجديدة مطابقة للحالية.', 'error'); redirect('/admin/account'); }
    set_password((int)$u['id'], $_POST['new']);
    flash('تم تغيير كلمة المرور، وخرجت جلساتك على الأجهزة الأخرى.');
    redirect('/admin/account');
});
