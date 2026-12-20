<?php
declare(strict_types=1);
require __DIR__ . '/lib/core.php';
require __DIR__ . '/lib/site.php';
require __DIR__ . '/lib/media.php';
require __DIR__ . '/lib/content.php';
require __DIR__ . '/lib/view.php';

send_security_headers();
if (!is_installed()) {
    header('Location: install.php');
    exit;
}
$user = require_login();

$routes = [
    'dashboard' => 'dashboard', 'pages' => 'pages', 'edit' => 'edit', 'slides' => 'slides', 'media' => 'media',
    'news' => 'news', 'translations' => 'translations', 'changelog' => 'changelog', 'profile' => 'profile',
    'site' => 'site', 'users' => 'users', 'settings' => 'settings',
];
$p = (string)($_GET['p'] ?? 'dashboard');
if (!isset($routes[$p])) {
    http_response_code(404);
    $p = 'dashboard';
}
if (in_array($p, ['site', 'users', 'settings'], true) && !is_admin()) {
    http_response_code(403);
    layout_start('Accesso negato', 'dashboard', ['h1' => 'Accesso negato']);
    echo '<p>Questa sezione è riservata agli amministratori.</p>';
    layout_end();
    exit;
}
try {
    require __DIR__ . '/views/' . $routes[$p] . '.php';
} catch (Throwable $ex) {
    @file_put_contents(ADMIN_DIR . '/storage/error.log', '[' . now() . '] view ' . $p . ': ' . $ex->getMessage() . ' @' . $ex->getFile() . ':' . $ex->getLine() . "\n", FILE_APPEND);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Errore</title><link rel="stylesheet" href="assets/admin.css"><body class="auth-body"><main class="login-card"><h1>Si è verificato un errore</h1><p class="muted">' . e($ex->getMessage()) . '</p><p><a class="btn" href="index.php">Torna alla panoramica</a></p></main>';
}
