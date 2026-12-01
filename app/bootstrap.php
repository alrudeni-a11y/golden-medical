<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Muscat');

/* ------------------------------------------------------------------ */
/* الإعدادات: ملف gmc-config.php يوضع خارج public_html                 */
/* ------------------------------------------------------------------ */
function config_path(): ?string
{
    $candidates = array_filter([
        getenv('GMC_CONFIG') ?: null,
        dirname(ROOT_DIR) . '/gmc-config.php',
        APP_DIR . '/config.local.php',
    ]);
    foreach ($candidates as $path) {
        if (is_file($path)) return $path;
    }
    return null;
}

function config(?string $key = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $path = config_path();
        $config = $path ? (require $path) : [];
    }
    if ($key === null) return $config;
    return $config[$key] ?? $default;
}

/* ------------------------------------------------------------------ */
/* قاعدة البيانات                                                       */
/* ------------------------------------------------------------------ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = config('db');
    if (!$c) throw new RuntimeException('ملف الإعدادات غير موجود');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'] ?? '127.0.0.1', (int)($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $options);
    }
    return $pdo;
}

function db_driver(): string { return db()->getAttribute(PDO::ATTR_DRIVER_NAME); }

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    q(sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(',', $cols),
        implode(',', array_fill(0, count($cols), '?'))), array_values($data));
    return (int)db()->lastInsertId();
}

function update(string $table, int $id, array $data): void
{
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
}

/* ------------------------------------------------------------------ */
/* الجلسة والأمان                                                       */
/* ------------------------------------------------------------------ */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('gmc_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function verify_csrf(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('انتهت صلاحية الصفحة. ارجع وحدّثها ثم حاول مرة أخرى.');
    }
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function post(string $k, string $d = ''): string { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function get(string $k, string $d = ''): string { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/* ------------------------------------------------------------------ */
/* التوجيه والعرض                                                       */
/* ------------------------------------------------------------------ */
function base_url(): string
{
    if ($c = config('base_url')) return rtrim($c, '/');
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function redirect(string $path): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : '/' . ltrim($path, '/')));
    exit;
}

function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = ['m' => $msg, 't' => $type]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/** يعرض قالباً داخل التخطيط العام (أو تخطيط لوحة التحكم إن بدأ المسار بـ admin/) */
function render(string $view, array $vars = [], string $title = ''): void
{
    extract($vars, EXTR_SKIP);
    $pageTitle = $title;
    ob_start();
    require APP_DIR . "/views/$view.php";
    $content = ob_get_clean();
    require APP_DIR . (str_starts_with($view, 'admin/') ? '/views/admin/_layout.php' : '/views/_layout.php');
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    render('404', [], 'الصفحة غير موجودة');
    exit;
}

/* ------------------------------------------------------------------ */
/* إعدادات الموقع المخزنة في قاعدة البيانات                              */
/* ------------------------------------------------------------------ */
const DEFAULT_SETTINGS = [
    'site_name'      => 'المجمع الذهبي الطبي',
    'site_name_en'   => 'GOLDEN MEDICAL CENTER',
    'tagline'        => 'وجهتك الأولى لرعاية صحية متكاملة',
    'hero_title'     => 'رعاية صحية متكاملة بمعايير ذهبية',
    'hero_gold_word' => 'ذهبية',
    'hero_lead'      => 'وجهتك الأولى للرعاية الصحية: نخبة من الأطباء والاستشاريين، ومختبر وأشعة تحت سقف واحد، بمواعيد تناسب يومك.',
    'phone_unified'  => '26891159',
    'phone_consult'  => '26897610',
    'whatsapp'       => '96891451159',
    'emergency'      => '9999',
    'notify_email'   => '',
    'hours_week_open'  => '08:00',
    'hours_week_close' => '23:00',
    'hours_fri_open'   => '16:30',
    'hours_fri_close'  => '21:30',
    'slot_minutes'     => '30',
    'booking_days'     => '14',
    'booking_lead_min' => '60',
    'walkin_capacity'  => '3',
    'stat_satisfaction' => '97',
    'stat_accuracy'     => '96',
    'stat_team'         => '100',
    'about_offer'  => 'نقدم خدمات تشخيصية وعلاجية متكاملة في تخصصات متعددة، مع مختبر وأشعة وإسعافات أولية واستشارة صيدلانية، لتجد كل ما تحتاجه في زيارة واحدة.',
    'about_values' => 'الجودة في كل تفصيل، والرحمة في التعامل مع كل مريض، والشفافية في التشخيص والتكاليف. نؤمن أن المريض شريك في قرار علاجه.',
    'about_quality'=> 'نلتزم بأعلى معايير مكافحة العدوى وسلامة المرضى، ونستخدم أجهزة حديثة تخضع للمعايرة الدورية، ونطوّر مهارات فريقنا باستمرار.',
    'lab_note'     => 'عند وصولك يُرجى مراجعة قسم التحاليل لاستكمال إجراءات المتابعة.',
    'technicians'  => 'سعيد خان، نهى، أحمد، نسيبة (فنيو مختبر) · مصطفى (فني أشعة)',
];

function &settings_cache(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (all('SELECT name, value FROM settings') as $r) $cache[$r['name']] = $r['value']; }
        catch (Throwable $e) { $cache = []; }
    }
    return $cache;
}

function setting(string $name): string
{
    return settings_cache()[$name] ?? (DEFAULT_SETTINGS[$name] ?? '');
}

function save_setting(string $name, string $value): void
{
    if (db_driver() === 'sqlite') {
        q('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$name, $value]);
    } else {
        q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
    }
    $c = &settings_cache();
    $c[$name] = $value;
}

/* ------------------------------------------------------------------ */
/* المستخدمون (فريق الإدارة والاستقبال)                                 */
/* ------------------------------------------------------------------ */
const ROLES = ['ADMIN' => 'مدير', 'RECEPTION' => 'استقبال'];

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? one('SELECT id, name, email, role, active, pw_version FROM users WHERE id = ?', [$id]) : null;
    // حساب معطّل أو تغيّرت كلمة مروره من جهاز آخر: خروج
    if ($u && (!$u['active'] || (int)$u['pw_version'] !== (int)($_SESSION['pwv'] ?? 0))) { unset($_SESSION['uid'], $_SESSION['pwv']); $u = null; }
    return $u;
}

function require_staff(string ...$roles): array
{
    $u = current_user();
    if (!$u) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/admin'; redirect('/admin/login'); }
    if ($roles && !in_array($u['role'], $roles, true)) { flash('هذه الصفحة للمدير فقط.', 'error'); redirect('/admin'); }
    return $u;
}

/* ------------------------------------------------------------------ */
/* مساعدات العرض                                                       */
/* ------------------------------------------------------------------ */
function phone_fmt(string $p): string
{
    $p = preg_replace('/\D/', '', $p);
    return strlen($p) === 8 ? substr($p, 0, 4) . ' ' . substr($p, 4) : $p;
}
function tel(string $p): string
{
    $p = preg_replace('/\D/', '', $p);
    return 'tel:+' . (strlen($p) === 8 ? '968' . $p : $p);
}
function wa_link(string $num, string $text = ''): string
{
    $n = preg_replace('/\D/', '', $num);
    if (strlen($n) === 8) $n = '968' . $n;
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

const AR_DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
const AR_MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

function ar_date(string $ymd): string
{
    $t = strtotime($ymd);
    return AR_DAYS[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' ' . AR_MONTHS[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

function ar_time(string $hm): string
{
    [$h, $m] = array_map('intval', explode(':', $hm));
    return (($h + 11) % 12 + 1) . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ' ' . ($h < 12 ? 'ص' : 'م');
}

function hours_label(string $open, string $close): string { return ar_time($open) . ' – ' . ar_time($close); }

function slugify(string $s): string
{
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(trim($s)));
    return trim($s, '-') ?: bin2hex(random_bytes(3));
}

/** فقرات نصية آمنة: كل سطر فارغ يبدأ فقرة جديدة */
function paragraphs(string $text): string
{
    $out = '';
    foreach (preg_split("/\R{2,}/u", trim($text)) as $p) {
        if ($p === '') continue;
        $p = e($p);
        if (preg_match('/^##\s*(.+)$/u', $p, $m)) { $out .= '<h2>' . $m[1] . '</h2>'; continue; }
        $out .= '<p>' . nl2br($p) . '</p>';
    }
    return $out;
}

function icon(string $name, int $size = 24): string
{
    return '<svg width="' . $size . '" height="' . $size . '" aria-hidden="true"><use href="#i-' . e($name) . '"/></svg>';
}

const ICONS = ['steth' => 'سماعة', 'baby' => 'طفل', 'women' => 'نساء', 'ent' => 'أذن', 'tooth' => 'سن', 'eye' => 'عين',
    'physio' => 'علاج طبيعي', 'lab' => 'مختبر', 'xray' => 'أشعة', 'id' => 'بطاقة', 'heart' => 'قلب', 'aid' => 'إسعاف', 'pill' => 'دواء', 'shield' => 'درع'];

/** مجلد الصور المرفوعة: خارج مجلد الموقع حتى لا يُحذف عند النشر من GitHub */
function media_dir(): string { return config('media_dir') ?: dirname(ROOT_DIR) . '/gmc-uploads'; }

/** رفع صورة (للأطباء والمقالات) */
function upload_image(string $field): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) throw new RuntimeException('تعذّر رفع الصورة (الحد الأقصى 3 ميغابايت).');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('الصورة يجب أن تكون JPG أو PNG أو WEBP.');
    $dir = media_dir();
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('تعذّر حفظ الصورة.');
    return '/media/' . $name;
}
