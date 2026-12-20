<?php
/**
 * İncirPos Ürünleri - Ön denetleyici (tüm istekler buradan geçer)
 * Ücretsiz ve açık kaynak · https://incirpos.com
 */
require __DIR__ . '/core/bootstrap.php';
incir_boot();

$ROUTE = trim((string)($_GET['route'] ?? ''), '/');
if ($ROUTE === '' && isset($_SERVER['REQUEST_URI'])) {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $bp = base_path();
    if ($bp && strpos($path, $bp) === 0) $path = substr($path, strlen($bp));
    $ROUTE = trim(preg_replace('~^/?index\.php~', '', $path), '/');
}
$ROUTE = preg_replace('~[^a-zA-Z0-9_\-/]~', '', $ROUTE);
$seg = $ROUTE === '' ? [] : explode('/', $ROUTE);

/* ---------- Giriş / çıkış ---------- */
if ($ROUTE === 'giris') { require ROOT . '/core/pages/login.php'; exit; }
if ($ROUTE === 'cikis') { logout(); redirect('giris'); }

/* ---------- Panel ---------- */
if (($seg[0] ?? '') === 'panel') {
    require_login();
    $s1 = $seg[1] ?? '';
    if ($s1 === '') { require ROOT . '/core/pages/dashboard.php'; exit; }
    if (in_array($s1, ['ayarlar', 'kullanicilar', 'uygulamalar', 'profil'], true)) { require ROOT . '/core/pages/' . $s1 . '.php'; exit; }
    $slug = $s1;
    $app = app_def($slug);
    if (!$app) { http_response_code(404); panel_header('Bulunamadı'); echo '<div class="card">Sayfa bulunamadı.</div>'; panel_footer(); exit; }
    require_app($slug);
    $kind = $seg[2] ?? '';
    if ($kind === '') {
        $m = $app['menu'][0];
        redirect('panel/' . $slug . (isset($m['entity']) ? '/e/' . $m['entity'] : '/p/' . $m['page']));
    }
    if ($kind === 'e') {
        $ent = $seg[3] ?? '';
        if (!empty($app['entities'][$ent]['admin_only']) && !is_admin()) require_admin();
        crud_page($slug, $ent, $seg[4] ?? '', (int)($seg[5] ?? 0));
        exit;
    }
    if ($kind === 'p') {
        $page = preg_replace('~[^a-z0-9_\-]~', '', $seg[3] ?? '');
        $file = $app['dir'] . '/pages/' . $page . '.php';
        if ($page && is_file($file)) { require $file; exit; }
    }
    http_response_code(404); panel_header('Bulunamadı', $slug); echo '<div class="card">Sayfa bulunamadı.</div>'; panel_footer(); exit;
}

/* ---------- Herkese açık uygulama sayfaları ---------- */
if ($seg) {
    foreach (installed_apps() as $slug => $app) {
        foreach (($app['public'] ?? []) as $path => $pdef) {
            if ($seg[0] === $path) {
                $SUB = array_slice($seg, 1);
                require $app['dir'] . '/' . $pdef['file'];
                exit;
            }
        }
    }
    http_response_code(404);
    public_header('Sayfa bulunamadı');
    echo '<div class="card success"><h2>Sayfa bulunamadı</h2><p class="muted">Aradığınız sayfa taşınmış veya kaldırılmış olabilir.</p><a class="btn" href="' . e(url('')) . '">Ana sayfa</a></div>';
    public_footer();
    exit;
}

/* ---------- Ana sayfa (portal) ---------- */
require ROOT . '/core/pages/portal.php';
