<?php
declare(strict_types=1);
/**
 * معالج التثبيت: يُنشئ ملف الإعدادات خارج مجلد الموقع، والجداول، وحساب المدير.
 * إن وُجد ووردبريس في المجلد الأعلى يستخدم قاعدة بياناته تلقائياً (بجداول منفصلة لا تمسّ جداوله).
 * يتوقف تلقائياً بعد التثبيت (عند وجود ملف الإعدادات).
 */
require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/schema.php';

if (config_path()) { header('Location: /admin'); exit; }

/** يقرأ بيانات قاعدة البيانات من wp-config.php إن وُجد */
function wp_db(): ?array
{
    foreach ([dirname(ROOT_DIR) . '/wp-config.php', dirname(ROOT_DIR, 2) . '/wp-config.php'] as $f) {
        if (!is_file($f)) continue;
        $src = (string)file_get_contents($f);
        $get = function (string $k) use ($src): ?string {
            return preg_match("/define\\(\\s*['\"]" . $k . "['\"]\\s*,\\s*(['\"])(.*?)\\1\\s*\\)/s", $src, $m) ? stripcslashes($m[2]) : null;
        };
        $name = $get('DB_NAME'); $user = $get('DB_USER'); $pass = $get('DB_PASSWORD'); $host = $get('DB_HOST');
        if ($name && $user && $pass !== null) {
            return ['driver' => 'mysql', 'host' => $host ?: '127.0.0.1', 'port' => 3306, 'name' => $name, 'user' => $user, 'pass' => $pass];
        }
    }
    return null;
}

$wp = wp_db();
$err = '';
$target = dirname(ROOT_DIR) . '/gmc-config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = $wp ?? ['driver' => 'mysql', 'host' => post('host') ?: '127.0.0.1', 'port' => 3306, 'name' => post('dbname'), 'user' => post('dbuser'), 'pass' => $_POST['dbpass'] ?? ''];
    $email = mb_strtolower(post('email'));
    try {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($_POST['password'] ?? '') < 8 || mb_strlen(post('name')) < 2) {
            throw new RuntimeException('أدخل اسمك وبريدك وكلمة مرور من 8 أحرف على الأقل.');
        }
        $host = $db['host'];
        $port = 3306;
        if (str_contains($host, ':')) [$host, $port] = [explode(':', $host)[0], (int)explode(':', $host)[1]];
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $db['name']), $db['user'], $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db['host'] = $host;
        $db['port'] = $port;
        // لا نستخدم قاعدة بيانات فيها جداول بنفس الأسماء
        $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $clash = array_intersect(array_map('strtolower', $existing), ['settings', 'users', 'branches', 'specialties', 'doctors', 'bookings', 'posts', 'messages']);
        if ($clash) throw new RuntimeException('قاعدة البيانات فيها جداول بنفس أسماء جداول الموقع (' . implode('، ', $clash) . '). استخدم قاعدة بيانات أخرى.');

        $cfg = "<?php\n// إعدادات موقع المجمع الذهبي الطبي – لا تنشر هذا الملف\nreturn " . var_export(['db' => $db, 'base_url' => '', 'debug' => false], true) . ";\n";
        if (@file_put_contents($target, $cfg, LOCK_EX) === false) throw new RuntimeException('تعذّر كتابة ملف الإعدادات في: ' . $target);
        @chmod($target, 0600);
        install_schema();
        seed_content();
        migrate_staff_photos();
        save_setting('schema_version', (string)SCHEMA_VERSION);
        insert('users', ['name' => post('name'), 'email' => $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'role' => 'ADMIN', 'active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        $done = true;
    } catch (Throwable $e) {
        if (empty($done) && is_file($target)) @unlink($target);
        $err = $e instanceof PDOException ? 'تعذّر الاتصال بقاعدة البيانات: ' . $e->getMessage() : $e->getMessage();
    }
}
?>
<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>تثبيت موقع المجمع الذهبي الطبي</title>
<style><?= file_get_contents(__DIR__ . '/assets/admin.css') ?></style></head>
<body><div class="login">
<?php if (!empty($done)): ?>
  <form onsubmit="return false"><h1>تم التثبيت ✓</h1><p>أُنشئ حساب المدير والجداول، ونُقل محتوى الموقع.</p><p class="muted">أخبر Claude أن التثبيت تمّ ليُكمل تحويل الموقع.</p></form>
<?php else: ?>
<form method="post">
<h1>تثبيت الموقع</h1>
<?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
<?php if ($wp): ?>
  <div class="flash success">سيستخدم الموقع قاعدة بيانات ووردبريس الحالية بجداول منفصلة، دون أن يمسّ بياناته.</div>
<?php else: ?>
  <p class="muted">قاعدة البيانات (من Hostinger ← قواعد البيانات)</p>
  <input class="ctl" name="dbname" placeholder="اسم قاعدة البيانات" required value="<?= e(post('dbname')) ?>">
  <input class="ctl" name="dbuser" placeholder="اسم المستخدم" required value="<?= e(post('dbuser')) ?>">
  <input class="ctl" name="dbpass" type="password" placeholder="كلمة مرور قاعدة البيانات" autocomplete="off">
<?php endif; ?>
<p class="muted">حساب المدير للوحة التحكم</p>
<input class="ctl" name="name" placeholder="الاسم" required value="<?= e(post('name')) ?>">
<input class="ctl" name="email" type="email" placeholder="البريد" required value="<?= e(post('email')) ?>">
<input class="ctl" name="password" type="password" placeholder="كلمة المرور (8 أحرف+)" minlength="8" required autocomplete="new-password">
<button class="btn pri" style="justify-content:center">تثبيت</button>
</form>
<?php endif; ?>
</div></body></html>
