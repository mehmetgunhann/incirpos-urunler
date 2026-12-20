<?php
/* Reçete bazlı maliyet: (hammadde + işçilik) × (1 + genel gider%) ÷ parti verimi */
$defOh = (float)setting('fr_overhead', '25');
$target = (float)setting('fr_target_margin', '35');
if (is_post()) {
    csrf_check();
    $p = db_find('fr_products', (int)post('id'));
    if ($p) { db_update('fr_products', ['price' => round(to_decimal(post('price')), 2), 'updated_at' => date('Y-m-d H:i:s')], $p['id']); flash('ok', $p['name'] . ' fiyatı güncellendi.'); }
    redirect('panel/firin/p/maliyet');
}
$prods = rows('SELECT * FROM ' . tbl('fr_products') . ' ORDER BY name');
$rc = [];
foreach (rows('SELECT r.product_id, r.qty, i.name, i.unit, i.unit_price FROM ' . tbl('fr_recipes') . ' r JOIN ' . tbl('fr_ingredients') . ' i ON i.id = r.ingredient_id') as $r) $rc[$r['product_id']][] = $r;
panel_header('Maliyet & fiyat', 'firin');
echo '<div class="page-head"><h1>Maliyet & fiyat analizi</h1><div class="btns"><a class="btn ghost" href="' . e(url('panel/firin/e/recipes/yeni')) . '">' . icon('plus', 16) . ' Reçete satırı</a><button class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></div></div>';
echo '<p class="muted intro">Birim maliyet = (reçete hammaddeleri + parti işçiliği) × (1 + genel gider %) ÷ partiden çıkan miktar. Önerilen fiyat, hedef marj %' . num($target) . ' ve KDV dahil hesaplanır. Ayarlar &gt; Uygulama ayarlarından değiştirebilirsiniz.</p>';
echo '<div class="card table-wrap"><table class="tbl"><thead><tr><th>Ürün</th><th class="r">Hammadde/parti</th><th class="r">İşçilik/parti</th><th class="r">Verim</th><th class="r">Birim maliyet</th><th class="r">Satış fiyatı</th><th class="r">Kâr / birim</th><th class="r">Marj</th><th class="r">Önerilen fiyat</th><th></th></tr></thead><tbody>';
foreach ($prods as $p) {
    $mat = 0; $det = [];
    foreach ($rc[$p['id']] ?? [] as $r) { $mat += $r['qty'] * $r['unit_price']; $det[] = num($r['qty'], 3) . ' ' . $r['unit'] . ' ' . $r['name']; }
    $oh = $p['overhead_pct'] > 0 ? (float)$p['overhead_pct'] : $defOh;
    $yield = max(0.001, (float)$p['batch_yield']);
    $unit = ($mat + $p['labor_cost']) * (1 + $oh / 100) / $yield;
    $net = $p['price'] / (1 + $p['vat'] / 100);
    $profit = $net - $unit;
    $margin = $net > 0 ? $profit / $net * 100 : 0;
    $sug = $target < 100 ? $unit / (1 - $target / 100) * (1 + $p['vat'] / 100) : 0;
    $cls = !$det ? 'muted' : ($margin < 0 ? 'err' : ($margin < $target * 0.6 ? 'warn' : 'ok'));
    echo '<tr><td><b>' . e($p['name']) . '</b><br><small class="muted">' . ($det ? e(implode(', ', $det)) : 'Reçete girilmemiş') . '</small></td>';
    echo '<td class="r">' . money($mat) . '</td><td class="r">' . money($p['labor_cost']) . '</td><td class="r">' . num($yield, 3) . ' ' . e($p['unit']) . '</td>';
    echo '<td class="r"><b>' . ($det ? money($unit) : '—') . '</b></td><td class="r">' . money($p['price']) . '</td><td class="r">' . ($det ? money($profit) : '—') . '</td><td class="r">' . ($det ? badge('%' . num($margin, 1), $cls) : '—') . '</td>';
    echo '<td class="r">' . ($det ? '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><input type="hidden" name="price" value="' . e(number_format(ceil($sug * 4) / 4, 2, ',', '')) . '"><button class="btn ghost sm" title="Satış fiyatını bu değerle güncelle" onclick="return confirm(\'Satış fiyatı güncellensin mi?\')">' . money(ceil($sug * 4) / 4) . '</button></form>' : '—') . '</td>';
    echo '<td class="r"><a class="ibtn" href="' . e(url('panel/firin/e/recipes?f_product_id=' . $p['id'])) . '" title="Reçete">' . icon('list', 16) . '</a></td></tr>';
}
if (!$prods) echo '<tr><td colspan="10" class="empty">Önce ürün ekleyin.</td></tr>';
echo '</tbody></table></div>';
panel_footer();
