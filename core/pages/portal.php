<?php
/* Ana sayfa: kurulu uygulamaların herkese açık sayfalarına bağlantılar */
public_header(setting('firm_name', 'İncirPos'), ['wide' => true, 'right' => '<a class="btn sm" href="' . e(url(current_user() ? 'panel' : 'giris')) . '">' . (current_user() ? 'Panele git' : 'Personel girişi') . '</a>']);
$links = [];
foreach (installed_apps() as $slug => $app) foreach (($app['public'] ?? []) as $p => $pd) if (empty($pd['hidden']) && empty($pd['no_portal'])) $links[] = [$p, $pd, $app];
?>
<div class="hero"><h1><?= e(setting('firm_name', 'İncirPos')) ?></h1><p><?= e(setting('firm_slogan', 'Hoş geldiniz')) ?></p></div>
<?php if ($links): ?>
<div class="portal">
<?php foreach ($links as $l): ?>
  <a class="app-card" href="<?= e(url($l[0])) ?>"><div class="ai" style="background:<?= e($l[2]['color'] ?? '#9E1B32') ?>"><?= icon($l[2]['icon'] ?? 'grid', 22) ?></div><b><?= e($l[1]['label']) ?></b><p><?= e($l[1]['desc'] ?? $l[2]['desc']) ?></p></a>
<?php endforeach; ?>
</div>
<?php else: ?>
<div class="card success"><p class="muted">Bu işletmenin herkese açık sayfası bulunmuyor.</p></div>
<?php endif;
public_footer();
