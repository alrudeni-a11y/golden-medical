<?php
declare(strict_types=1);

/**
 * شعار الموقع: يُقصّ تلقائياً من صورة الشعار الأصلية (PNG شفافة) ويُحفظ مؤقتاً.
 *  - mark: الرمز فقط (الهلال) للهيدر والفوتر
 *  - logo: الشعار كاملاً
 *  - icon: أيقونة مربعة للمتصفح
 */
const DEFAULT_LOGO = '/wp-content/uploads/2025/12/نسخة-من-968-91451159-1200-x-1200-بيكسل-1200-x-800-بيكسل-1200-x-600-بيكسل.png';

function logo_source(): ?string
{
    $s = setting('logo_file');
    $candidates = $s !== '' ? [$s] : [];
    $candidates[] = dirname(ROOT_DIR) . DEFAULT_LOGO;
    foreach ($candidates as $p) {
        if (str_starts_with($p, '/media/')) $p = media_dir() . '/' . basename($p);
        if (is_file($p)) return $p;
    }
    return null;
}

function brand_cache_path(string $kind): string
{
    return media_dir() . '/brand-' . $kind . '-' . substr(md5((string)logo_source() . setting('logo_file')), 0, 8) . '.png';
}

function has_logo(): bool
{
    static $ok = null;
    return $ok ??= (logo_source() !== null && function_exists('imagecreatefromstring'));
}

function brand_build(string $kind): ?string
{
    $out = brand_cache_path($kind);
    if (is_file($out)) return $out;
    $src = logo_source();
    if (!$src || !function_exists('imagecreatefromstring')) return null;
    $im = @imagecreatefromstring((string)file_get_contents($src));
    if (!$im) return null;
    imagepalettetotruecolor($im);
    $w = imagesx($im); $h = imagesy($im);

    // الصفوف والأعمدة غير الشفافة
    $visible = function (int $x, int $y) use ($im): bool {
        $c = imagecolorat($im, $x, $y);
        $a = ($c >> 24) & 0x7F;
        if ($a > 105) return false;                       // شفاف
        $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
        return !($r > 245 && $g > 245 && $b > 245);       // خلفية بيضاء
    };
    $step = max(1, intdiv(max($w, $h), 600));
    $rows = [];
    for ($y = 0; $y < $h; $y += $step) {
        $has = false;
        for ($x = 0; $x < $w; $x += $step) if ($visible($x, $y)) { $has = true; break; }
        $rows[$y] = $has;
    }
    $segs = []; $start = null; $last = 0;
    foreach ($rows as $y => $has) {
        if ($has && $start === null) $start = $y;
        if (!$has && $start !== null) { $segs[] = [$start, $last]; $start = null; }
        $last = $y;
    }
    if ($start !== null) $segs[] = [$start, $last];
    if (!$segs) return null;

    [$y0, $y1] = $kind === 'logo' ? [$segs[0][0], end($segs)[1]] : $segs[0];
    $x0 = $w; $x1 = 0;
    for ($y = $y0; $y <= $y1; $y += $step) for ($x = 0; $x < $w; $x += $step) {
        if ($visible($x, $y)) { $x0 = min($x0, $x); $x1 = max($x1, $x); }
    }
    $x0 = max(0, $x0 - $step); $y0 = max(0, $y0 - $step);
    $cw = min($w, $x1 + $step) - $x0 + 1; $ch = min($h, $y1 + $step) - $y0 + 1;

    $th = $kind === 'logo' ? 240 : ($kind === 'icon' ? 52 : 160);
    $tw = (int)round($cw * $th / $ch);
    $cw2 = $kind === 'icon' ? 64 : $tw; $ch2 = $kind === 'icon' ? 64 : $th;
    if ($kind === 'icon' && $tw > 56) { $tw = 56; $th = (int)round($ch * 56 / $cw); }
    $dst = imagecreatetruecolor($cw2, $ch2);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagealphablending($dst, true);
    imagecopyresampled($dst, $im, intdiv($cw2 - $tw, 2), intdiv($ch2 - $th, 2), $x0, $y0, $tw, $th, $cw, $ch);
    if (!is_dir(media_dir())) @mkdir(media_dir(), 0755, true);
    imagepng($dst, $out, 9);
    return is_file($out) ? $out : null;
}

function brand_mark_html(): string
{
    if (has_logo()) {
        return '<span class="brand-mark has-logo"><img src="/brand/mark.png?v=' . e(substr(md5(setting('logo_file')), 0, 6)) . '" alt="" width="46" height="46"></span>';
    }
    return '<span class="brand-mark"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#E7C877" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>';
}
