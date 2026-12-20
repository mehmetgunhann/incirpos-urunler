<?php
panel_header('Genel Bakış');
$u = current_user();
$h = (int)date('H');
$greet = $h < 6 ? 'İyi geceler' : ($h < 12 ? 'Günaydın' : ($h < 18 ? 'İyi günler' : 'İyi akşamlar'));
echo '<div class="page-head"><h1>' . e($greet . ', ' . explode(' ', $u['name'])[0]) . '</h1><span class="muted">' . e(tr_date(date('Y-m-d')) . ' · ' . tr_days()[date('N')]) . '</span></div>';
$apps = array_filter(installed_apps(), function ($a) { return can_app($a['slug']); });
if (!$apps) {
    echo '<div class="card"><p>Henüz erişebileceğiniz bir uygulama yok.' . (is_admin() ? ' <a href="' . e(url('panel/uygulamalar')) . '">Uygulama kurun →</a>' : ' Yöneticinizden yetki isteyin.') . '</p></div>';
}
$boxes = '';
foreach ($apps as $slug => $app) {
    if (isset($app['dashboard']) && is_callable($app['dashboard'])) {
        try { foreach ((array)call_user_func($app['dashboard']) as $b) $boxes .= $b; } catch (Exception $ex) { }
    }
}
if ($boxes) echo '<div class="stats">' . $boxes . '</div>';
echo '<h2 style="margin-top:8px">Uygulamalarınız</h2><div class="app-cards">';
foreach ($apps as $slug => $app) {
    echo '<a class="app-card" href="' . e(url('panel/' . $slug)) . '"><div class="ai" style="background:' . e($app['color'] ?? '#9E1B32') . '">' . icon($app['icon'] ?? 'grid', 22) . '</div><b>' . e($app['name']) . '</b><p>' . e($app['desc']) . '</p></a>';
}
echo '</div>';
panel_footer();
