<?php
/**
 * İncirPos Ürünleri - Yardımcı fonksiyonlar
 */

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function base_path() {
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $b;
}

function url($p = '') { return base_path() . '/' . ltrim($p, '/'); }

function abs_url($p = '') {
    global $CONFIG;
    $base = rtrim($CONFIG['site_url'] ?? '', '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $base . '/' . ltrim($p, '/');
}

function asset($p) { return url('assets/' . ltrim($p, '/')) . '?v=' . INCIR_VERSION; }

function redirect($p) {
    if (strpos($p, '//') === 0) $p = url('');
    elseif ($p !== '' && $p[0] === '/') { /* zaten tam yol */ }
    elseif (!preg_match('~^https?://~', $p)) $p = url($p);
    header('Location: ' . $p);
    exit;
}

function tbl($n) { global $CONFIG; return '`' . ($CONFIG['db']['prefix'] ?? '') . $n . '`'; }
function tbl_raw($n) { global $CONFIG; return ($CONFIG['db']['prefix'] ?? '') . $n; }

function post($k, $d = null) { return isset($_POST[$k]) ? (is_string($_POST[$k]) ? trim($_POST[$k]) : $_POST[$k]) : $d; }
function get($k, $d = null) { return isset($_GET[$k]) ? (is_string($_GET[$k]) ? trim($_GET[$k]) : $_GET[$k]) : $d; }
function is_post() { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

/* ---------- Ayarlar ---------- */
function setting($k, $default = '') {
    global $SETTINGS;
    if ($SETTINGS === null) {
        $SETTINGS = [];
        try {
            foreach (rows('SELECT k, v FROM ' . tbl('settings')) as $r) $SETTINGS[$r['k']] = $r['v'];
        } catch (Exception $ex) { }
    }
    return array_key_exists($k, $SETTINGS) && $SETTINGS[$k] !== '' ? $SETTINGS[$k] : $default;
}
function set_setting($k, $v) {
    global $SETTINGS;
    q('REPLACE INTO ' . tbl('settings') . ' (k, v) VALUES (?, ?)', [$k, (string)$v]);
    if (is_array($SETTINGS)) $SETTINGS[$k] = (string)$v;
}

/* ---------- CSRF / Flash ---------- */
function csrf_token() {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['_csrf'];
}
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Oturum süresi doldu. Sayfayı yenileyip tekrar deneyin.');
    }
}
function flash($type, $msg) { $_SESSION['_flash'][] = [$type, $msg]; }
function flashes() {
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    $h = '';
    foreach ($f as $x) $h .= '<div class="alert alert-' . e($x[0]) . '">' . e($x[1]) . '</div>';
    return $h;
}

/* ---------- Biçimlendirme ---------- */
function money($n, $sym = true) { return number_format((float)$n, 2, ',', '.') . ($sym ? ' ₺' : ''); }
function num($n, $dec = 2) { return rtrim(rtrim(number_format((float)$n, $dec, ',', '.'), '0'), ','); }
function tr_date($d) { if (!$d || $d === '0000-00-00') return ''; $t = strtotime($d); return $t ? date('d.m.Y', $t) : ''; }
function tr_datetime($d) { if (!$d) return ''; $t = strtotime($d); return $t ? date('d.m.Y H:i', $t) : ''; }
function hm($t) { return $t ? substr($t, 0, 5) : ''; }
function to_decimal($v) {
    $v = trim((string)$v);
    if ($v === '') return 0;
    if (strpos($v, ',') !== false) { $v = str_replace('.', '', $v); $v = str_replace(',', '.', $v); }
    return (float)$v;
}
function gen_code($len = 6) {
    $c = 'ABCDEFGHJKLMNPRSTUVYZ23456789'; $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $c[random_int(0, strlen($c) - 1)];
    return $s;
}
function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function tr_days() { return ['1' => 'Pazartesi', '2' => 'Salı', '3' => 'Çarşamba', '4' => 'Perşembe', '5' => 'Cuma', '6' => 'Cumartesi', '7' => 'Pazar']; }
function tr_months() { return [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık']; }

function badge($text, $type = '') { return '<span class="badge badge-' . e($type) . '">' . e($text) . '</span>'; }

/* ---------- Dosya yükleme ---------- */
function upload_image($field) {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) return null;
    if ($_FILES[$field]['size'] > 5 * 1024 * 1024) return null;
    if ($ext !== 'svg' && @getimagesize($_FILES[$field]['tmp_name']) === false) return null;
    $dir = ROOT . '/uploads/' . date('Y/m');
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = date('His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . '/' . $name)) return null;
    return 'uploads/' . date('Y/m') . '/' . $name;
}
function img_url($p) { return $p ? url($p) : ''; }

/* ---------- Uygulama kaydı ---------- */
function app_registry() {
    static $reg = null;
    if ($reg !== null) return $reg;
    $reg = [];
    foreach (glob(ROOT . '/apps/*/app.php') as $f) {
        $def = require $f;
        $def['dir'] = dirname($f);
        $reg[$def['slug']] = $def;
    }
    uasort($reg, function ($a, $b) { return ($a['order'] ?? 99) <=> ($b['order'] ?? 99); });
    return $reg;
}
function installed_apps() {
    static $list = null;
    if ($list !== null) return $list;
    $list = [];
    try { foreach (rows('SELECT slug FROM ' . tbl('apps') . ' ORDER BY installed_at') as $r) $list[] = $r['slug']; } catch (Exception $ex) { }
    $reg = app_registry();
    $out = [];
    foreach ($reg as $slug => $d) if (in_array($slug, $list, true)) $out[$slug] = $d;
    return $list = $out;
}
function app_def($slug) { $r = app_registry(); return $r[$slug] ?? null; }
function app_installed($slug) { return isset(installed_apps()[$slug]); }

function paginate($total, $per, $page) {
    $pages = max(1, (int)ceil($total / $per));
    if ($pages <= 1) return '';
    $qs = $_GET; unset($qs['route']);
    $h = '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 12 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 2) { if ($i == 3 || $i == $pages - 2) $h .= '<span>…</span>'; continue; }
        $qs['s'] = $i;
        $h .= '<a class="' . ($i == $page ? 'on' : '') . '" href="?' . e(http_build_query($qs)) . '">' . $i . '</a>';
    }
    return $h . '</div>';
}

function icon($n, $size = 18) {
    $p = [
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'menu' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'cash' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/>',
        'star' => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
        'task' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'bike' => '<circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M6 17l4-8h5l3 8M10 9l-1-3H7M15 9l2-3h2"/>',
        'gift' => '<rect x="3" y="8" width="18" height="4"/><path d="M12 8v13M5 12v9h14v-9M7.5 8a2.5 2.5 0 1 1 4.5-1.5V8M16.5 8A2.5 2.5 0 1 0 12 6.5"/>',
        'bed' => '<path d="M3 18V6M3 14h18v4M21 14v-3a3 3 0 0 0-3-3h-7v6"/><circle cx="7" cy="10" r="2"/>',
        'steam' => '<path d="M8 3c-1 2 1 3 0 5M12 3c-1 2 1 3 0 5M16 3c-1 2 1 3 0 5"/><path d="M4 12h16v3a6 6 0 0 1-6 6h-4a6 6 0 0 1-6-6z"/>',
        'bread' => '<path d="M5 11a4 4 0 0 1 1-7.9C8 2.6 10 3 12 3s4-.4 6 .1A4 4 0 0 1 19 11v8a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/>',
        'apple' => '<path d="M12 7c-2-2-7-2-7 4 0 5 3 10 5 10 1 0 1.5-.5 2-.5s1 .5 2 .5c2 0 5-5 5-10 0-6-5-6-7-4z"/><path d="M12 7c0-2 1-4 3-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1M16 4a4 4 0 0 1 0 8M22 21v-1a6 6 0 0 0-4-5.6"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'print' => '<path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/>',
    ];
    $d = $p[$n] ?? $p['grid'];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
}

function fig_logo($size = 34) {
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 64 64" aria-hidden="true"><path d="M33 8c0 4-1 6-1 6" stroke="#5b7f3a" stroke-width="3" fill="none" stroke-linecap="round"/><path d="M36 9c5-4 11-3 12 0-4 3-9 4-12 0z" fill="#6f9a45"/><path d="M32 14c-9 0-20 10-20 26 0 10 9 18 20 18s20-8 20-18C52 24 41 14 32 14z" fill="#9E1B32"/><path d="M32 22c-6 2-12 9-12 18 0 7 6 12 12 12s12-5 12-12c0-9-6-16-12-18z" fill="#c2394f" opacity=".55"/><g fill="#f6e7c8"><circle cx="27" cy="38" r="1.4"/><circle cx="33" cy="34" r="1.4"/><circle cx="37" cy="41" r="1.4"/><circle cx="30" cy="45" r="1.4"/><circle cx="35" cy="47" r="1.2"/><circle cx="25" cy="44" r="1.2"/></g></svg>';
}

function safe_back($v, $fallback) {
    return (is_string($v) && $v !== '' && $v[0] === '/' && strpos($v, '//') !== 0 && strpos($v, '\\') === false) ? $v : $fallback;
}

/** Panelde yazdırılabilir QR kodu (qrcodejs, cdnjs) */
function qr_block($link, $title, $sub = '') {
    static $n = 0; $n++;
    $h = '';
    if ($n === 1) $h .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>';
    $h .= '<div class="card" style="text-align:center;break-inside:avoid"><h3>' . e($title) . '</h3><div id="qr' . $n . '" style="display:inline-block;padding:10px;background:#fff"></div>'
        . '<p style="margin:8px 0 0;font-size:12.5px;word-break:break-all"><a href="' . e($link) . '" target="_blank">' . e($link) . '</a></p>' . ($sub ? '<p class="muted" style="margin:4px 0 0">' . e($sub) . '</p>' : '')
        . '<script>new QRCode(document.getElementById("qr' . $n . '"),{text:' . json_encode($link) . ',width:180,height:180,colorDark:"#2B1A1D",correctLevel:QRCode.CorrectLevel.M});</script></div>';
    return $h;
}

/** Yöneticiye bildirim e-postası (Ayarlar > Rapor e-postası) */
function notify_admin($subject, $title, $html) {
    $to = setting('report_email', setting('firm_email'));
    if (!$to) return false;
    return send_mail($to, $subject, mail_template($title, $html));
}

/** Basit hız sınırlama (herkese açık formlar için) */
function rate_limit($key, $max = 5, $window = 600) {
    $k = 'rl_' . $key;
    $now = time();
    $list = array_filter((array)($_SESSION[$k] ?? []), function ($t) use ($now, $window) { return $t > $now - $window; });
    if (count($list) >= $max) return false;
    $list[] = $now; $_SESSION[$k] = $list;
    return true;
}

/** Bal küpü (bot) alanı */
function honeypot_field() { return '<input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">'; }
function honeypot_ok() { return empty($_POST['website']); }
