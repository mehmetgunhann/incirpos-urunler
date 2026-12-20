<?php
/**
 * İncirPos Ürünleri - Başlatıcı
 */
define('ROOT', dirname(__DIR__));
define('INCIR_VERSION', '1.0.0');

error_reporting(E_ALL);
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');

$SETTINGS = null;
$CONFIG = [];

require ROOT . '/core/helpers.php';
require ROOT . '/core/db.php';
require ROOT . '/core/schema.php';
require ROOT . '/core/auth.php';
require ROOT . '/core/mailer.php';
require ROOT . '/core/layout.php';
require ROOT . '/core/crud.php';
require ROOT . '/core/pos.php';

function incir_is_installed() {
    return is_file(ROOT . '/config/config.php') && is_file(ROOT . '/config/installed.lock');
}

function incir_boot() {
    global $CONFIG;
    if (!incir_is_installed()) {
        header('Location: ' . base_path() . '/install.php');
        exit;
    }
    $CONFIG = require ROOT . '/config/config.php';
    date_default_timezone_set($CONFIG['timezone'] ?? 'Europe/Istanbul');
    if (!empty($CONFIG['debug'])) ini_set('display_errors', '1');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('incirpos_' . substr(md5(ROOT), 0, 6));
    session_set_cookie_params(['lifetime' => 0, 'path' => base_path() ?: '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

set_exception_handler(function ($ex) {
    global $CONFIG;
    http_response_code(500);
    error_log('[incirpos] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    echo '<!doctype html><meta charset="utf-8"><div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:20px;border:1px solid #eadfd0;border-radius:12px">';
    echo '<h2 style="color:#9E1B32">Bir hata oluştu</h2><p>İşlem tamamlanamadı. Sorun devam ederse yöneticinize başvurun.</p>';
    if (!empty($CONFIG['debug'])) echo '<pre style="white-space:pre-wrap;background:#fbf5ec;padding:10px">' . htmlspecialchars($ex->getMessage() . "\n" . $ex->getFile() . ':' . $ex->getLine()) . '</pre>';
    echo '</div>';
});
