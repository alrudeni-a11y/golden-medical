<?php
declare(strict_types=1);
/**
 * معالج التثبيت: يُنشئ ملف الإعدادات خارج public_html، والجداول، وحساب المدير.
 * يتوقف تلقائياً بعد التثبيت (عند وجود ملف الإعدادات).
 */
require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/schema.php';

if (config_path()) { header('Location: /admin'); exit; }

$err = '';
$target = dirname(ROOT_DIR) . '/gmc-config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = ['driver' => 'mysql', 'host' => post('host') ?: '127.0.0.1', 'port' => 3306, 'name' => post('dbname'), 'user' => post('dbuser'), 'pass' => $_POST['dbpass'] ?? ''];
    $email = mb_strtolower(post('email'));
    try {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($_POST['password'] ?? '') < 8 || mb_strlen(post('name')) < 2) {
            throw new RuntimeException('أدخل اسم المدير وبريده وكلمة مرور من 8 أحرف على الأقل.');
        }
        $pdo = new PDO(sprintf('mysql:host=%s;port=3306;dbname=%s;charset=utf8mb4', $db['host'], $db['name']), $db['user'], $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $cfg = "<?php\n// إعدادات موقع المجمع الذهبي الطبي – لا تضع هذا الملف داخل public_html\nreturn " . var_export(['db' => $db, 'base_url' => '', 'debug' => false], true) . ";\n";
        if (@file_put_contents($target, $cfg, LOCK_EX) === false) throw new RuntimeException('تعذّر كتابة ملف الإعدادات في: ' . $target);
        @chmod($target, 0600);
        // إعادة تحميل الإعدادات
        putenv('GMC_CONFIG=' . $target);
        install_schema();
        seed_content();
        save_setting('schema_version', (string)SCHEMA_VERSION);
        insert('users', ['name' => post('name'), 'email' => $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'role' => 'ADMIN', 'active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        header('Location: /admin/login');
        exit;
    } catch (Throwable $e) {
        if (is_file($target) && !val_safe()) @unlink($target);
        $err = $e instanceof PDOException ? 'تعذّر الاتصال بقاعدة البيانات: ' . $e->getMessage() : $e->getMessage();
    }
}
function val_safe(): bool { try { return (bool)val('SELECT COUNT(*) FROM users'); } catch (Throwable $e) { return false; } }
?>
<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>تثبيت موقع المجمع الذهبي الطبي</title><link rel="stylesheet" href="/assets/admin.css"></head>
<body><div class="login"><form method="post">
<h1>تثبيت الموقع</h1>
<?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
<p class="muted">قاعدة البيانات (من Hostinger ← قواعد البيانات)</p>
<input class="ctl" name="dbname" placeholder="اسم قاعدة البيانات" required value="<?= e(post('dbname')) ?>">
<input class="ctl" name="dbuser" placeholder="اسم المستخدم" required value="<?= e(post('dbuser')) ?>">
<input class="ctl" name="dbpass" type="password" placeholder="كلمة مرور قاعدة البيانات" autocomplete="off">
<p class="muted">حساب المدير</p>
<input class="ctl" name="name" placeholder="الاسم" required value="<?= e(post('name')) ?>">
<input class="ctl" name="email" type="email" placeholder="البريد" required value="<?= e(post('email')) ?>">
<input class="ctl" name="password" type="password" placeholder="كلمة المرور (8 أحرف+)" minlength="8" required autocomplete="new-password">
<button class="btn pri" style="justify-content:center">تثبيت</button>
</form></div></body></html>
