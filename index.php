<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
}

require __DIR__ . '/app/bootstrap.php';

if (!config_path()) {
    header('Location: /install.php');
    exit;
}

require APP_DIR . '/schema.php';
require APP_DIR . '/booking.php';
require APP_DIR . '/brand.php';

start_session();
run_migrations();

$routes = [];
function route(string $method, string $pattern, callable $handler): void
{
    global $routes;
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#u';
    $routes[] = [$method, $regex, $handler];
}

require APP_DIR . '/controllers/public.php';
require APP_DIR . '/controllers/admin.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = $path !== '/' ? rtrim($path, '/') : '/';
if ($path === '/index.php') $path = '/';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

if ($method === 'POST') verify_csrf();

try {
    foreach ($routes as [$m, $regex, $handler]) {
        if ($m === $method && preg_match($regex, $path, $match)) {
            $handler(...array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
            exit;
        }
    }
    not_found();
} catch (Throwable $e) {
    error_log('[GMC] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (config('debug')) { echo '<pre>' . e((string)$e) . '</pre>'; exit; }
    try { render('error', [], 'حدث خطأ'); }
    catch (Throwable $e2) { echo 'حدث خطأ غير متوقع. حاول مرة أخرى بعد قليل.'; }
}
