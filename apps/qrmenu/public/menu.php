<?php
$locs = rows('SELECT * FROM ' . tbl('qm_locations') . ' WHERE active = 1 ORDER BY sort, name');
$lid = (int)get('l', count($locs) === 1 ? $locs[0]['id'] : 0);
$lang = get('dil') === 'en' ? 'en' : 'tr';
$theme = setting('qm_theme', 'krem') === 'koyu' ? 'dark' : '';
$T = function ($tr, $en) use ($lang) { return $lang === 'en' && $en ? $en : $tr; };
$langLink = '<a class="btn ghost sm" href="?' . e(http_build_query(['l' => $lid ?: null, 'dil' => $lang === 'en' ? 'tr' : 'en'])) . '">' . ($lang === 'en' ? 'TR' : 'EN') . '</a>';
public_header(setting('qm_title', 'Menü'), ['theme' => 'menu-' . ($theme ?: 'light'), 'right' => $langLink]);
if ($theme) echo '<style>.pub.menu-dark{--cream:#1d1416;--cream-2:#2a1f22;--line:#3a2b2f;--sand:#4a383c;--ink:#f6eee4;--ink-2:#e4d6c8;--muted:#b3a39a;--white:#251b1e}.menu-dark .pub-head,.menu-dark .m-item,.menu-dark .card,.menu-dark .m-loc a,.menu-dark .m-cats a,.menu-dark .m-feat{background:#251b1e;color:var(--ink)}.menu-dark .m-cats a.on{background:var(--fig)}</style>';
if (!$lid && count($locs) > 1): ?>
  <div class="hero"><h1><?= e(setting('qm_title', 'Menümüz')) ?></h1><p><?= $lang === 'en' ? 'Please choose a branch' : 'Lütfen şube seçin' ?></p></div>
  <div class="m-loc"><?php foreach ($locs as $l): ?><a href="?l=<?= (int)$l['id'] ?>&dil=<?= $lang ?>"><?= e($l['name']) ?> →</a><?php endforeach; ?></div>
<?php else:
  $loc = $lid ? db_find('qm_locations', $lid) : null;
  $vk = 'qmv_' . $lid . '_' . date('Ymd');
  if (empty($_SESSION[$vk])) {
      $_SESSION[$vk] = 1;
      $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
      db_insert('qm_visits', ['location_id' => $lid ?: null, 'visit_date' => date('Y-m-d'), 'lang' => $lang, 'device' => preg_match('/Mobile|Android|iPhone/i', $ua) ? 'mobil' : 'masaüstü']);
  }
  $cats = rows('SELECT * FROM ' . tbl('qm_categories') . ' WHERE active = 1 AND (location_id IS NULL OR location_id = ?) ORDER BY sort, name', [$lid]);
  $prods = [];
  foreach (rows('SELECT * FROM ' . tbl('qm_products') . ' WHERE active = 1 ORDER BY sort, name') as $p) $prods[$p['category_id']][] = $p;
  $tags = app_def('qrmenu')['entities']['products']['fields']['tag'];
  $feat = rows('SELECT * FROM ' . tbl('qm_products') . ' WHERE active = 1 AND featured = 1 ORDER BY sort LIMIT 6'); ?>
  <div class="hero"><h1><?= e(setting('qm_title', 'Menümüz')) ?></h1><p><?= $loc ? e($loc['name']) : '' ?><?= $loc && $loc['wifi'] ? ' · Wi-Fi: ' . e($loc['wifi']) : '' ?></p></div>
  <nav class="m-cats"><?php foreach ($cats as $i => $c): if (empty($prods[$c['id']])) continue; ?><a href="#k<?= (int)$c['id'] ?>"><?= e($T($c['name'], $c['name_en'])) ?></a><?php endforeach; ?></nav>
  <?php if ($feat): ?><div class="m-sec"><h2><?= $lang === 'en' ? 'Recommended' : 'Önerilerimiz' ?></h2><div class="m-feat">
    <?php foreach ($feat as $p): ?><div class="m-item"><?php if ($p['image']): ?><img src="<?= e(img_url($p['image'])) ?>" alt="" loading="lazy"><?php endif; ?><div style="flex:1"><div class="t"><b><?= e($T($p['name'], $p['name_en'])) ?></b><span class="p"><?= money($p['price']) ?></span></div><p><?= e($T($p['description'], $p['description_en'])) ?></p></div></div><?php endforeach; ?>
  </div></div><?php endif; ?>
  <?php foreach ($cats as $c): if (empty($prods[$c['id']])) continue; ?>
  <section class="m-sec" id="k<?= (int)$c['id'] ?>"><h2><?= e($T($c['name'], $c['name_en'])) ?></h2>
    <?php foreach ($prods[$c['id']] as $p): ?>
    <div class="m-item"><?php if ($p['image']): ?><img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php endif; ?>
      <div style="flex:1"><div class="t"><b><?= e($T($p['name'], $p['name_en'])) ?> <?= $p['tag'] ? badge($tags['options'][$p['tag']], $tags['badges'][$p['tag']]) : '' ?></b><span class="p"><?= money($p['price']) ?></span></div>
      <?php if ($p['description'] || $p['description_en']): ?><p><?= e($T($p['description'], $p['description_en'])) ?></p><?php endif; ?>
      <?php $meta = array_filter([$p['portion'], $p['calories'] ? $p['calories'] . ' kcal' : '', $p['allergens'] ? ($lang === 'en' ? 'Allergens: ' : 'Alerjen: ') . $p['allergens'] : '']); if ($meta): ?><div class="tags"><?= e(implode(' · ', $meta)) ?></div><?php endif; ?></div></div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>
  <?php if (!$cats): ?><div class="card success"><p class="muted">Menü hazırlanıyor.</p></div><?php endif; ?>
  <p class="muted" style="text-align:center;margin-top:24px;font-size:13px"><?= e(setting('qm_footer')) ?></p>
  <script>
  (function(){var links=[].slice.call(document.querySelectorAll('.m-cats a'));var secs=links.map(function(a){return document.querySelector(a.getAttribute('href'))});
  window.addEventListener('scroll',function(){var y=window.scrollY+140,cur=0;secs.forEach(function(s,i){if(s&&s.offsetTop<=y)cur=i});links.forEach(function(a,i){a.classList.toggle('on',i===cur)})},{passive:true});})();
  </script>
<?php endif;
public_footer();
