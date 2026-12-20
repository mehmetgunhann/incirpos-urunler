<?php
require_admin();
if (is_post()) {
    csrf_check();
    $slug = (string)post('slug');
    if (post('act') === 'install' && app_def($slug)) {
        install_app($slug, (bool)post('seed'));
        flash('ok', app_def($slug)['name'] . ' kuruldu.');
    }
    if (post('act') === 'remove' && app_def($slug)) {
        q('DELETE FROM ' . tbl('apps') . ' WHERE slug = ?', [$slug]);
        flash('ok', app_def($slug)['name'] . ' kaldırıldı. Verileri silinmedi; yeniden kurarsanız kaldığınız yerden devam eder.');
    }
    redirect('panel/uygulamalar');
}
panel_header('Uygulamalar');
echo '<div class="page-head"><h1>Uygulamalar</h1></div><p class="muted intro">İlk kurulumda seçmediğiniz uygulamaları buradan istediğiniz zaman ekleyebilirsiniz.</p><div class="app-cards">';
foreach (app_registry() as $slug => $a) {
    $ins = app_installed($slug);
    echo '<div class="app-card"><div class="ai" style="background:' . e($a['color'] ?? '#9E1B32') . '">' . icon($a['icon'], 22) . '</div><b>' . e($a['name']) . ' ' . ($ins ? badge('Kurulu', 'ok') : '') . '</b><p>' . e($a['desc']) . '</p>';
    echo '<form method="post" class="row" style="margin-top:auto;align-items:center">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($slug) . '">';
    if ($ins) echo '<input type="hidden" name="act" value="remove"><a class="btn sm" href="' . e(url('panel/' . $slug)) . '">Aç</a><button class="btn ghost sm" onclick="return confirm(\'Uygulama menüden kaldırılsın mı? Veriler silinmez.\')">Kaldır</button>';
    else echo '<input type="hidden" name="act" value="install"><label style="margin:0;font-weight:500;font-size:12.5px"><input type="checkbox" name="seed" value="1"> Örnek veri</label><button class="btn sm">Kur</button>';
    echo '</form></div>';
}
echo '</div>';
panel_footer();
