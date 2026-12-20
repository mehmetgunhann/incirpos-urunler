<?php
/**
 * İncirPos Ürünleri - Panel ve genel sayfa şablonları
 */

function panel_header($title, $activeApp = null) {
    $u = current_user();
    $firm = setting('firm_name', 'İncirPos');
    $route = trim($GLOBALS['ROUTE'] ?? '', '/');
    $logo = setting('firm_logo');
    ?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · <?= e($firm) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<link rel="icon" href="<?= e(asset('logo.svg')) ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head><body class="panel">
<aside class="side" id="side">
  <a class="brand" href="<?= e(url('panel')) ?>"><?= $logo ? '<img src="' . e(img_url($logo)) . '" alt="">' : fig_logo(34) ?><span><b><?= e($firm) ?></b><small>İncirPos Ürünleri</small></span></a>
  <nav>
    <a class="<?= $route === 'panel' ? 'on' : '' ?>" href="<?= e(url('panel')) ?>"><?= icon('home') ?> Genel Bakış</a>
    <?php foreach (installed_apps() as $slug => $app): if (!can_app($slug)) continue; $open = $activeApp === $slug; ?>
      <div class="grp<?= $open ? ' open' : '' ?>">
        <a class="gh<?= $open ? ' on' : '' ?>" href="<?= e(url('panel/' . $slug)) ?>"><?= icon($app['icon'] ?? 'grid') ?> <?= e($app['name']) ?></a>
        <?php if ($open): ?><div class="sub">
          <?php foreach ($app['menu'] as $m):
            $href = isset($m['entity']) ? 'panel/' . $slug . '/e/' . $m['entity'] : 'panel/' . $slug . '/p/' . $m['page'];
            if (!empty($m['admin']) && !is_admin()) continue;
            $on = strpos($route . '/', $href . '/') === 0; ?>
            <a class="<?= $on ? 'on' : '' ?>" href="<?= e(url($href)) ?>"><?= e($m['label']) ?></a>
          <?php endforeach; ?>
          <?php foreach (($app['public'] ?? []) as $p => $pf): if (!empty($pf['hidden'])) continue; ?>
            <a class="ext" target="_blank" href="<?= e(url($p)) ?>"><?= e($pf['label']) ?> <?= icon('external', 13) ?></a>
          <?php endforeach; ?>
        </div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </nav>
  <?php if (is_admin()): ?>
  <div class="side-foot">
    <a class="<?= strpos($route, 'panel/uygulamalar') === 0 ? 'on' : '' ?>" href="<?= e(url('panel/uygulamalar')) ?>"><?= icon('grid') ?> Uygulamalar</a>
    <a class="<?= strpos($route, 'panel/kullanicilar') === 0 ? 'on' : '' ?>" href="<?= e(url('panel/kullanicilar')) ?>"><?= icon('users') ?> Kullanıcılar</a>
    <a class="<?= strpos($route, 'panel/ayarlar') === 0 ? 'on' : '' ?>" href="<?= e(url('panel/ayarlar')) ?>"><?= icon('settings') ?> Ayarlar</a>
  </div>
  <?php endif; ?>
</aside>
<div class="main">
  <header class="top">
    <button class="burger" onclick="document.body.classList.toggle('nav-open')" aria-label="Menü"><span></span><span></span><span></span></button>
    <div class="top-title"><?= e($title) ?></div>
    <div class="top-user"><a href="<?= e(url('panel/profil')) ?>" class="avatar" title="Profilim"><?= e(mb_strtoupper(mb_substr($u['name'] ?? '?', 0, 1))) ?></a><span class="uname"><?= e($u['name'] ?? '') ?></span>
      <a class="ibtn" title="Çıkış" href="<?= e(url('cikis')) ?>"><?= icon('logout') ?></a></div>
  </header>
  <main class="content">
  <?= flashes() ?>
<?php
}

function panel_footer() {
    ?>
  </main>
  <footer class="foot">İncirPos Ürünleri v<?= e(INCIR_VERSION) ?> · ücretsiz ve açık kaynak · <a href="https://incirpos.com" target="_blank">incirpos.com</a></footer>
</div>
<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>
<script src="<?= e(asset('app.js')) ?>"></script>
</body></html><?php
}

/** Herkese açık sayfalar (rezervasyon, menü, geri bildirim vb.) */
function public_header($title, $opts = []) {
    $firm = setting('firm_name', 'İncirPos');
    $logo = setting('firm_logo');
    $theme = $opts['theme'] ?? '';
    ?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($title) ?> · <?= e($firm) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,600;9..144,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<link rel="icon" href="<?= e(asset('logo.svg')) ?>">
<meta name="theme-color" content="#9E1B32">
</head><body class="pub <?= e($theme) ?>">
<header class="pub-head"><a href="<?= e(url('')) ?>" class="pub-brand"><?= $logo ? '<img src="' . e(img_url($logo)) . '" alt="">' : fig_logo(30) ?><span><?= e($firm) ?></span></a><?php if (!empty($opts['right'])) echo $opts['right']; ?></header>
<main class="pub-main<?= !empty($opts['wide']) ? ' wide' : '' ?>">
<?php
}

function public_footer() {
    $phone = setting('firm_phone'); $addr = setting('firm_address');
    ?>
</main>
<footer class="pub-foot"><?= e(setting('firm_name', 'İncirPos')) ?><?= $phone ? ' · <a href="tel:' . e(preg_replace('/\s+/', '', $phone)) . '">' . e($phone) . '</a>' : '' ?><?= $addr ? '<br>' . e($addr) : '' ?><div class="pw">İncirPos ile hazırlandı</div></footer>
<script src="<?= e(asset('app.js')) ?>"></script>
</body></html><?php
}

/** Panel ana sayfasındaki istatistik kutusu */
function stat_box($label, $value, $sub = '', $icon = 'chart') {
    return '<div class="stat"><div class="stat-ic">' . icon($icon, 20) . '</div><div><div class="stat-v">' . $value . '</div><div class="stat-l">' . e($label) . '</div>' . ($sub ? '<div class="stat-s">' . $sub . '</div>' : '') . '</div></div>';
}
