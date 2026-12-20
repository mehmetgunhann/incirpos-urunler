<?php
/**
 * İncirPos Ürünleri - Oturum ve yetki
 * Roller: admin (her şey), personel (yalnızca izin verilen uygulamalar)
 */

function current_user() {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = db_find('users', $_SESSION['uid']);
        if ($u && !$u['active']) $u = null;
    }
    return $u;
}

function is_admin() { $u = current_user(); return $u && $u['role'] === 'admin'; }

function user_apps($u = null) {
    $u = $u ?: current_user();
    if (!$u) return [];
    if ($u['role'] === 'admin') return array_keys(installed_apps());
    return array_values(array_filter(array_map('trim', explode(',', (string)$u['apps']))));
}

function can_app($slug) { return in_array($slug, user_apps(), true); }

function require_login() {
    if (!current_user()) {
        $_SESSION['_back'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('giris');
    }
}
function require_admin() {
    require_login();
    if (!is_admin()) { http_response_code(403); panel_header('Yetkisiz'); echo '<div class="card"><p>Bu sayfa için yönetici yetkisi gerekir.</p></div>'; panel_footer(); exit; }
}
function require_app($slug) {
    require_login();
    if (!app_installed($slug) || !can_app($slug)) { http_response_code(403); panel_header('Yetkisiz'); echo '<div class="card"><p>Bu uygulamaya erişim yetkiniz yok.</p></div>'; panel_footer(); exit; }
}

function attempt_login($username, $password) {
    $key = 'login_fail_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . $username);
    $fails = (int)($_SESSION[$key] ?? 0);
    if ($fails >= 8) return 'Çok fazla hatalı deneme. Birkaç dakika sonra tekrar deneyin.';
    $u = row('SELECT * FROM ' . tbl('users') . ' WHERE (username = ? OR email = ?) AND active = 1 LIMIT 1', [$username, $username]);
    if (!$u || !password_verify($password, $u['password'])) {
        $_SESSION[$key] = $fails + 1;
        usleep(300000);
        return 'Kullanıcı adı veya şifre hatalı.';
    }
    unset($_SESSION[$key]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE ' . tbl('users') . ' SET last_login = NOW() WHERE id = ?', [$u['id']]);
    return true;
}

function logout() {
    $_SESSION = [];
    session_destroy();
}
