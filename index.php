<?php
// ─────────────────────────────────────────────────────────────
//  OptiTrack Pro — Front Controller
//  Entry: http://localhost/projectors/
// ─────────────────────────────────────────────────────────────
session_start();

// Force cache busting to guarantee sidebar updates show up
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

define('ROOT_PATH', __DIR__);

// ── Load environment FIRST so APP_URL is available for BASE_URL ──
require_once ROOT_PATH . '/app/DotEnv.php';
DotEnv::load(ROOT_PATH . '/.env');

// Derive BASE_URL from APP_URL in .env — no more hardcoding
define('BASE_URL', rtrim(parse_url($_ENV['APP_URL'] ?? '', PHP_URL_PATH) ?? '', '/'));

// ── Autoloader ────────────────────────────────────────────────
spl_autoload_register(function ($class) {
    // Special mappings where class name != filename
    $map = [
        'Auth' => ROOT_PATH . '/app/Middleware/AuthMiddleware.php',
    ];
    if (isset($map[$class])) {
        require_once $map[$class];
        return;
    }

    // FIX: Use str_starts_with() instead of ltrim() to avoid character-strip bug.
    // ltrim($class, 'Model') would strip ANY leading character that appears in
    // the string "Model" — e.g. "MonitorLog" becomes "onitorLog". Wrong.
    $modelPrefix = 'Model';
    if (str_starts_with($class, $modelPrefix)) {
        $modelAttempt = ROOT_PATH . '/app/Models/' . substr($class, strlen($modelPrefix)) . '.php';
        if (file_exists($modelAttempt)) {
            require_once $modelAttempt;
            return;
        }
    }

    $paths = [
        ROOT_PATH . '/app/Controllers/' . $class . '.php',
        ROOT_PATH . '/app/Models/'      . $class . '.php',
        ROOT_PATH . '/app/Services/'    . $class . '.php',
        ROOT_PATH . '/app/Middleware/'  . $class . '.php',
        ROOT_PATH . '/app/'             . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// ── Router ────────────────────────────────────────────────────
require_once ROOT_PATH . '/app/Router.php';
$router = new Router();

require_once ROOT_PATH . '/app/routes.php';
$router->resolve();