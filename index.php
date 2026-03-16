<?php
// ─────────────────────────────────────────────────────────────
//  OptiTrack Pro — Front Controller
//  Entry: http://localhost/projectors/
// ─────────────────────────────────────────────────────────────
session_start();

// Force severe cache busting to guarantee sidebar updates show up
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Base URL — the web path to this folder, no trailing slash
define('BASE_URL', '/projectors');
define('ROOT_PATH', __DIR__);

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

    // Support for classes like "Projector" that live in app/Models/Projector.php
    $modelAttempt = ROOT_PATH . '/app/Models/' . ltrim($class, 'Model') . '.php';
    if (file_exists($modelAttempt)) {
        require_once $modelAttempt;
        return;
    }

    $paths = [
        ROOT_PATH . '/app/Controllers/' . $class . '.php',
        ROOT_PATH . '/app/Models/' . $class . '.php',
        ROOT_PATH . '/app/Services/' . $class . '.php',
        ROOT_PATH . '/app/Middleware/' . $class . '.php',
        ROOT_PATH . '/app/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// ── Load environment ──────────────────────────────────────────
require_once ROOT_PATH . '/app/DotEnv.php';
DotEnv::load(ROOT_PATH . '/.env');

// ── Router ────────────────────────────────────────────────────
require_once ROOT_PATH . '/app/Router.php';
$router = new Router();

require_once ROOT_PATH . '/app/routes.php';
$router->resolve();
