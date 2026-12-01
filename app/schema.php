<?php
declare(strict_types=1);

/**
 * إنشاء الجداول وترقيتها. يعمل تلقائياً عند أول زيارة بعد كل تحديث.
 * الجداول مكتوبة بصيغة MySQL وتُحوَّل تلقائياً إلى SQLite للتجربة المحلية.
 */
const SCHEMA_VERSION = 4;

const SCHEMA_SQL = [
    'settings' => 'CREATE TABLE IF NOT EXISTS settings (
        name VARCHAR(64) NOT NULL PRIMARY KEY,
        value TEXT NOT NULL)',
    'users' => 'CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT \'RECEPTION\',
        active TINYINT NOT NULL DEFAULT 1,
        last_login DATETIME NULL,
        reset_hash VARCHAR(64) NULL,
        reset_expires DATETIME NULL,
        pw_version INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL)',
    'branches' => 'CREATE TABLE IF NOT EXISTS branches (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        area VARCHAR(120) NOT NULL DEFAULT \'\',
        phone VARCHAR(30) NOT NULL DEFAULT \'\',
        mobile VARCHAR(30) NOT NULL DEFAULT \'\',
        whatsapp VARCHAR(30) NOT NULL DEFAULT \'\',
        map_url VARCHAR(500) NOT NULL DEFAULT \'\',
        is_main TINYINT NOT NULL DEFAULT 0,
        active TINYINT NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0)',
    'specialties' => 'CREATE TABLE IF NOT EXISTS specialties (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        slug VARCHAR(140) NOT NULL UNIQUE,
        icon VARCHAR(20) NOT NULL DEFAULT \'steth\',
        summary VARCHAR(300) NOT NULL DEFAULT \'\',
        body TEXT NULL,
        bookable TINYINT NOT NULL DEFAULT 1,
        active TINYINT NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0)',
    'doctors' => 'CREATE TABLE IF NOT EXISTS doctors (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        title VARCHAR(160) NOT NULL DEFAULT \'\',
        specialty_id INT UNSIGNED NULL,
        branch_id INT UNSIGNED NULL,
        gender CHAR(1) NOT NULL DEFAULT \'F\',
        photo VARCHAR(255) NOT NULL DEFAULT \'\',
        bio TEXT NULL,
        days VARCHAR(20) NOT NULL DEFAULT \'0123456\',
        bookable TINYINT NOT NULL DEFAULT 1,
        active TINYINT NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE SET NULL,
        FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL)',
    'bookings' => 'CREATE TABLE IF NOT EXISTS bookings (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ref VARCHAR(16) NOT NULL UNIQUE,
        branch_id INT UNSIGNED NULL,
        specialty_id INT UNSIGNED NULL,
        doctor_id INT UNSIGNED NULL,
        visit_date DATE NOT NULL,
        visit_time CHAR(5) NOT NULL,
        visit_type VARCHAR(20) NOT NULL DEFAULT \'new\',
        patient_name VARCHAR(120) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        age INT NULL,
        gender CHAR(1) NOT NULL DEFAULT \'M\',
        notes TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT \'pending\',
        staff_note TEXT NULL,
        ip VARCHAR(45) NOT NULL DEFAULT \'\',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
        FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE SET NULL,
        FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL)',
    'bookings_idx' => 'CREATE INDEX idx_bookings_slot ON bookings (visit_date, visit_time)',
    'posts' => 'CREATE TABLE IF NOT EXISTS posts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        slug VARCHAR(220) NOT NULL UNIQUE,
        excerpt VARCHAR(400) NOT NULL DEFAULT \'\',
        body TEXT NOT NULL,
        image VARCHAR(255) NOT NULL DEFAULT \'\',
        published TINYINT NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL)',
    'messages' => 'CREATE TABLE IF NOT EXISTS messages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        subject VARCHAR(160) NOT NULL DEFAULT \'\',
        message TEXT NOT NULL,
        is_read TINYINT NOT NULL DEFAULT 0,
        ip VARCHAR(45) NOT NULL DEFAULT \'\',
        created_at DATETIME NOT NULL)',
];

function ddl(string $sql): string
{
    if (db_driver() !== 'sqlite') {
        return str_starts_with($sql, 'CREATE TABLE')
            ? $sql . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            : $sql;
    }
    $sql = str_replace('INT UNSIGNED AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = str_replace('CREATE INDEX ', 'CREATE INDEX IF NOT EXISTS ', $sql);
    return str_replace(' UNSIGNED', '', $sql);
}

function column_exists(string $table, string $column): bool
{
    if (db_driver() === 'sqlite') {
        foreach (all("PRAGMA table_info($table)") as $c) if ($c['name'] === $column) return true;
        return false;
    }
    return (bool)one("SHOW COLUMNS FROM `$table` LIKE " . db()->quote($column));
}

function install_schema(): void
{
    foreach (SCHEMA_SQL as $sql) {
        try { db()->exec(ddl($sql)); }
        catch (PDOException $e) { if (!str_contains($e->getMessage(), 'Duplicate key name')) throw $e; }
    }
}

function run_migrations(): void
{
    if ((int)setting('schema_version') >= SCHEMA_VERSION) return;
    $from = (int)setting('schema_version');
    install_schema();
    if ((int)val('SELECT COUNT(*) FROM specialties') === 0) seed_content();
    if ($from < 2) migrate_staff_photos();
    if ($from < 3) {
        // v3: استعادة كلمة المرور
        foreach (['reset_hash' => 'VARCHAR(64) NULL', 'reset_expires' => 'DATETIME NULL'] as $col => $type) {
            if (!column_exists('users', $col)) db()->exec("ALTER TABLE users ADD COLUMN $col $type");
        }
    }
    // v4: إصدار كلمة المرور (لإنهاء الجلسات الأخرى عند تغييرها)
    if ($from < 4 && !column_exists('users', 'pw_version')) db()->exec('ALTER TABLE users ADD COLUMN pw_version INT NOT NULL DEFAULT 0');
    save_setting('schema_version', (string)SCHEMA_VERSION);
}

/** المحتوى الأولي منقول من موقع ووردبريس السابق */
function seed_content(): void
{
    $b1 = insert('branches', ['name' => 'فرع فلج الشراة', 'area' => 'ولاية الرستاق', 'phone' => '26897610', 'mobile' => '91451159',
        'whatsapp' => '96891451159', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('المجمع الذهبي الطبي فلج الشراة الرستاق'),
        'is_main' => 1, 'sort' => 1]);
    $b2 = insert('branches', ['name' => 'فرع العراقي', 'area' => 'ولاية الرستاق', 'phone' => '22842718', 'mobile' => '79912661',
        'whatsapp' => '96879912661', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('المجمع الذهبي الطبي العراقي الرستاق'),
        'is_main' => 0, 'sort' => 2]);

    $specs = [
        ['الطب العام', 'gp', 'steth', 'تشخيص وعلاج الحالات المرضية الشائعة والفحوصات الدورية للكبار.'],
        ['طب الأطفال', 'pediatrics', 'baby', 'رعاية صحية شاملة لأطفالك من الولادة حتى المراهقة.'],
        ['النساء والولادة', 'obgyn', 'women', 'متابعة الحمل والصحة الإنجابية ورعاية المرأة في كل مراحلها.'],
        ['الأنف والأذن والحنجرة', 'ent', 'ent', 'تشخيص وعلاج مشاكل السمع والجيوب الأنفية والحلق.'],
        ['الأسنان', 'dental', 'tooth', 'علاج وتجميل الأسنان وتنظيفها والعناية بصحة الفم.'],
        ['العيون', 'ophthalmology', 'eye', 'فحص النظر وتشخيص أمراض العيون على يد استشاري متخصص.'],
        ['العلاج الطبيعي', 'physiotherapy', 'physio', 'برامج تأهيل لآلام الظهر والمفاصل والإصابات الرياضية.'],
        ['المختبر الطبي', 'laboratory', 'lab', 'تحاليل مخبرية شاملة بأجهزة حديثة ونتائج دقيقة.'],
        ['الأشعة', 'radiology', 'xray', 'تصوير إشعاعي تشخيصي بإشراف فني أشعة مختص.'],
        ['فحص العمالة الوافدة', 'expat-screening', 'id', 'إجراءات فحص العمالة الوافدة بسرعة وسهولة.'],
    ];
    $ids = [];
    foreach ($specs as $i => [$name, $slug, $icon, $sum]) {
        $ids[$slug] = insert('specialties', ['name' => $name, 'slug' => $slug, 'icon' => $icon, 'summary' => $sum, 'sort' => $i + 1]);
    }

    $docs = [
        ['د. سونيا السيّد', 'طبيبة عامة', 'gp', 'F'], ['د. أسامة', 'طبيب عام', 'gp', 'M'], ['د. شاكيكالا', 'طبيبة عامة', 'gp', 'F'],
        ['د. آرتي', 'طبيبة عامة', 'gp', 'F'], ['د. سلمى', 'طبيبة عامة', 'gp', 'F'],
        ['د. شيماء', 'أخصائية أطفال', 'pediatrics', 'F'],
        ['د. ماريا', 'أخصائية نساء وولادة', 'obgyn', 'F'], ['د. أسماء حمادة', 'أخصائية نساء وولادة', 'obgyn', 'F'],
        ['د. بدور', 'طبيبة أسنان', 'dental', 'F'], ['د. أماني', 'طبيبة أسنان', 'dental', 'F'], ['د. مشاعل المعمري', 'طبيبة أسنان', 'dental', 'F'],
        ['د. باتيا', 'استشاري أول عيون', 'ophthalmology', 'M'],
        ['د. أحمد محسن', 'أخصائي علاج طبيعي', 'physiotherapy', 'M'], ['د. إيناس منصور', 'أخصائية علاج طبيعي', 'physiotherapy', 'F'],
    ];
    foreach ($docs as $i => [$name, $title, $spec, $g]) {
        insert('doctors', ['name' => $name, 'title' => $title, 'specialty_id' => $ids[$spec], 'branch_id' => null, 'gender' => $g, 'sort' => $i + 1]);
    }
}

/**
 * v2: صور الطاقم الطبي من موقع ووردبريس السابق + إضافة فنيي المختبر والأشعة كبطاقات.
 * الصور تُنسخ إلى مجلد الصور وتُصغَّر (WebP) حتى لا يعتمد الموقع على ملفات ووردبريس.
 */
const STAFF_PHOTOS = [
    ['د. أحمد محسن', ''], ['د. سونيا السيّد', '-1'], ['د. بدور', '-2'], ['د. باتيا', '-18'], ['سعيد خان', '-3', 'فني مختبر', 'laboratory', 'M'],
    ['د. أسامة', '-4'], ['د. ماريا', '-5'], ['د. إيناس منصور', '-17'], ['د. شاكيكالا', '-6'], ['نهى', '-7', 'فنية مختبر', 'laboratory', 'F'],
    ['د. شيماء', '-8'], ['د. آرتي', '-16'], ['مصطفى', '-9', 'فني أشعة', 'radiology', 'M'], ['د. سلمى', '-10'], ['أحمد', '-11', 'فني مختبر', 'laboratory', 'M'],
    ['د. أماني', '-15'], ['د. أسماء حمادة', '-12'], ['نسيبة', '-13', 'فنية مختبر', 'laboratory', 'F'], ['د. مشاعل المعمري', '-14'],
];

function import_staff_photo(string $suffix): ?string
{
    $src = dirname(ROOT_DIR) . '/wp-content/uploads/2026/03/تصميم-بدون-عنوان' . $suffix . '.png';
    if (!is_file($src) || !function_exists('imagecreatefrompng')) return null;
    $im = @imagecreatefrompng($src);
    if (!$im) return null;
    $w = imagesx($im); $h = imagesy($im);
    $tw = min(420, $w); $th = (int)round($h * $tw / $w);
    $dst = imagecreatetruecolor($tw, $th);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $tw, $th, $w, $h);
    if (!is_dir(media_dir())) @mkdir(media_dir(), 0755, true);
    $name = 'staff-' . substr(md5($suffix . 'gmc'), 0, 10);
    if (function_exists('imagewebp')) { $ok = imagewebp($dst, media_dir() . "/$name.webp", 82); $name .= '.webp'; }
    else { $ok = imagepng($dst, media_dir() . "/$name.png", 9); $name .= '.png'; }
    return $ok ? '/media/' . $name : null;
}

function migrate_staff_photos(): void
{
    $sort = 100;
    foreach (STAFF_PHOTOS as $row) {
        [$name, $suffix] = $row;
        $doc = one('SELECT id, photo FROM doctors WHERE name = ?', [$name]);
        if (!$doc && isset($row[2])) {
            $spec = val('SELECT id FROM specialties WHERE slug = ?', [$row[3]]);
            $id = insert('doctors', ['name' => $name, 'title' => $row[2], 'specialty_id' => $spec ?: null, 'branch_id' => null,
                'gender' => $row[4], 'bookable' => 0, 'sort' => $sort++]);
            $doc = ['id' => $id, 'photo' => ''];
        }
        if (!$doc || $doc['photo'] !== '') continue;
        try {
            if ($photo = import_staff_photo($suffix)) q('UPDATE doctors SET photo = ? WHERE id = ?', [$photo, $doc['id']]);
        } catch (Throwable $e) {
            error_log('[GMC photos] ' . $e->getMessage());
        }
    }
    if (setting('technicians') === DEFAULT_SETTINGS['technicians']) save_setting('technicians', '');
}
