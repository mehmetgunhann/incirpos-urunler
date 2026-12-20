<?php
/* Gerçek birim maliyet = alış ÷ (1 − fire%) + gider payı (aylık gider ÷ aylık miktar) */
$exp = (float)setting('mn_monthly_expense', '60000');
$vol = max(1, (float)setting('mn_monthly_volume', '6000'));
$share = $exp / $vol;
$target = (float)setting('mn_target_margin', '20');
if (is_post()) {
    csrf_check();
    $p = db_find('mn_products', (int)post('id'));
    if ($p) { db_update('mn_products', ['price' => round(to_decimal(post('price')), 2), 'updated_at' => date('Y-m-d H:i:s')], $p['id']); flash('ok', $p['name'] . ' fiyatı güncellendi.'); }
    redirect('panel/manav/p/maliyet');
}
$avg = [];
foreach (rows('SELECT product_id, SUM(qty*unit_price)/NULLIF(SUM(qty),0) a FROM ' . tbl('mn_purchases') . ' WHERE purchase_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY product_id') as $r) $avg[$r['product_id']] = (float)$r['a'];
$sold = [];
foreach (rows('SELECT i.product_id, SUM(i.qty) q FROM ' . tbl('mn_sale_items') . ' i JOIN ' . tbl('mn_sales') . " s ON s.id = i.sale_id WHERE s.status='tamam' AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY i.product_id") as $r) $sold[$r['product_id']] = (float)$r['q'];
$prods = rows('SELECT * FROM ' . tbl('mn_products') . ' WHERE active = 1 ORDER BY name');
panel_header('Maliyet & fiyat', 'manav');
echo '<div class="page-head"><h1>Maliyet & fiyat analizi</h1><div class="btns"><a class="btn ghost" href="' . e(url('panel/manav/e/purchases/yeni')) . '">' . icon('plus', 16) . ' Alım gir</a><button class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></div></div>';
echo '<div class="stats">' . stat_box('Birim gider payı', money($share), money($exp) . ' ÷ ' . num($vol, 0) . ' birim', 'chart') . stat_box('Hedef marj', '%' . num($target, 1), 'Ayarlardan değiştirilebilir', 'cash') . '</div>';
echo '<p class="muted intro">Alış fiyatı: son 30 günün ağırlıklı ortalaması (alım yoksa ürün kartındaki son alış). Fireli maliyet = alış ÷ (1 − fire%). Gerçek maliyet = fireli maliyet + gider payı.</p>';
echo '<div class="card table-wrap"><table class="tbl"><thead><tr><th>Ürün</th><th class="r">Alış</th><th class="r">Fire</th><th class="r">Fireli</th><th class="r">Gerçek maliyet</th><th class="r">Satış</th><th class="r">Kâr / birim</th><th class="r">Marj</th><th class="r">30 gün satış</th><th class="r">Önerilen</th></tr></thead><tbody>';
foreach ($prods as $p) {
    $buy = $avg[$p['id']] ?? (float)$p['purchase_price'];
    $w = min(90, max(0, (float)$p['waste_pct']));
    $fired = $buy / (1 - $w / 100);
    $cost = $fired + $share;
    $net = $p['price'] / (1 + $p['vat'] / 100);
    $profit = $net - $cost;
    $margin = $net > 0 ? $profit / $net * 100 : 0;
    $sug = ceil($cost / (1 - min(95, $target) / 100) * (1 + $p['vat'] / 100) * 4) / 4;
    $cls = $buy <= 0 ? 'muted' : ($margin < 0 ? 'err' : ($margin < $target * 0.6 ? 'warn' : 'ok'));
    echo '<tr><td><b>' . e($p['name']) . '</b> <small class="muted">/' . e($p['unit']) . '</small>' . (isset($avg[$p['id']]) ? '' : '<br><small class="muted">30 günde alım yok</small>') . '</td>';
    echo '<td class="r">' . money($buy) . '</td><td class="r">%' . num($w, 1) . '</td><td class="r">' . money($fired) . '</td><td class="r"><b>' . money($cost) . '</b></td><td class="r">' . money($p['price']) . '</td>';
    echo '<td class="r">' . money($profit) . '</td><td class="r">' . ($buy > 0 ? badge('%' . num($margin, 1), $cls) : '—') . '</td><td class="r">' . num($sold[$p['id']] ?? 0, 3) . '</td>';
    echo '<td class="r">' . ($buy > 0 ? '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><input type="hidden" name="price" value="' . e(number_format($sug, 2, ',', '')) . '"><button class="btn ghost sm" onclick="return confirm(\'Satış fiyatı güncellensin mi?\')">' . money($sug) . '</button></form>' : '—') . '</td></tr>';
}
if (!$prods) echo '<tr><td colspan="10" class="empty">Önce ürün ekleyin.</td></tr>';
echo '</tbody></table></div>';
panel_footer();
