<?php
$F = app_def('paket')['entities']['orders']['fields'];
if (is_post()) {
    csrf_check();
    $o = db_find('pk_orders', (int)post('id'));
    if ($o) {
        if (post('courier_id') !== null && post('courier_id') !== '') { db_update('pk_orders', ['courier_id' => (int)post('courier_id') ?: null], $o['id']); }
        $s = (string)post('status');
        if (isset($F['status']['options'][$s])) pk_set_status($o['id'], $s);
    }
    redirect('panel/paket/p/canli');
}
$couriers = rows('SELECT * FROM ' . tbl('pk_couriers') . ' WHERE active = 1 ORDER BY name');
$cols = ['alindi' => 'Yeni', 'hazirlaniyor' => 'Hazırlanıyor', 'hazir' => 'Hazır (kurye bekliyor)', 'yolda' => 'Yolda'];
$next = ['alindi' => 'hazirlaniyor', 'hazirlaniyor' => 'hazir', 'hazir' => 'yolda', 'yolda' => 'teslim'];
$nextL = ['alindi' => 'Hazırlamaya başla', 'hazirlaniyor' => 'Hazır', 'hazir' => 'Yola çıktı', 'yolda' => 'Teslim edildi'];
panel_header('Paket servis · canlı', 'paket');
$done = (int)val('SELECT COUNT(*) FROM ' . tbl('pk_orders') . " WHERE order_date = CURDATE() AND status = 'teslim'");
$avg = val('SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, delivered_at)) FROM ' . tbl('pk_orders') . " WHERE order_date = CURDATE() AND status = 'teslim'");
echo '<div class="page-head" data-refresh="45"><h1>Canlı paket ekranı</h1><div class="btns"><span class="muted">Bugün ' . $done . ' teslim' . ($avg ? ' · ort. ' . round($avg) . ' dk' : '') . ' · 45 sn\'de bir yenilenir</span><a class="btn" href="' . e(url('panel/paket/e/orders/yeni?back=' . urlencode(url('panel/paket/p/canli')))) . '">' . icon('plus', 16) . ' Yeni sipariş</a></div></div>';
echo '<div class="kanban">';
foreach ($cols as $s => $label) {
    $list = rows('SELECT * FROM ' . tbl('pk_orders') . ' WHERE status = ? ORDER BY id', [$s]);
    echo '<div class="kcol"><h3><span>' . e($label) . '</span>' . badge(count($list), $F['status']['badges'][$s]) . '</h3>';
    foreach ($list as $o) {
        $mins = (int)round((time() - strtotime($o['created_at'])) / 60);
        echo '<div class="kcard"><div style="display:flex;justify-content:space-between"><b>' . e($o['customer_name']) . '</b><span class="badge ' . ($mins > 45 ? 'badge-err' : 'badge-muted') . '">' . $mins . ' dk</span></div>';
        echo '<div class="meta"><span>#' . e($o['code']) . '</span><span>' . field_display($F['zone_id'], $o['zone_id']) . '</span><span><b>' . money($o['total']) . '</b> · ' . e($F['payment']['options'][$o['payment']] ?? '') . '</span></div>';
        echo '<div style="font-size:13px;white-space:pre-line;margin-bottom:6px">' . e($o['items']) . '</div><div style="font-size:12.5px" class="muted">' . e($o['address']) . ' · <a href="tel:' . e(preg_replace('/\s+/', '', $o['phone'])) . '">' . e($o['phone']) . '</a>' . ($o['note'] ? '<br>📝 ' . e($o['note']) : '') . '</div>';
        echo '<form method="post" class="acts" style="margin-top:8px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$o['id'] . '">';
        if (in_array($s, ['hazir', 'hazirlaniyor', 'alindi', 'yolda'], true)) {
            echo '<select name="courier_id" style="flex:1;min-width:120px;padding:6px" onchange="this.form.submit()"><option value="">Kurye seç</option>';
            foreach ($couriers as $c) echo '<option value="' . $c['id'] . '"' . ($o['courier_id'] == $c['id'] ? ' selected' : '') . '>' . e($c['name']) . '</option>';
            echo '</select>';
        }
        echo '<button class="btn sm ' . ($s === 'yolda' ? 'ok' : '') . '" name="status" value="' . $next[$s] . '">' . $nextL[$s] . '</button>';
        echo '<a class="ibtn" href="' . e(url('panel/paket/e/orders/duzenle/' . $o['id'] . '?back=' . urlencode(url('panel/paket/p/canli')))) . '">' . icon('edit', 15) . '</a></form></div>';
    }
    if (!$list) echo '<p class="muted" style="font-size:13px">Sipariş yok.</p>';
    echo '</div>';
}
echo '</div>';
panel_footer();
