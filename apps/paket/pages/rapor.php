<?php
$from = get('bas', date('Y-m-d')); $to = get('bit', date('Y-m-d'));
foreach ([&$from, &$to] as &$d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $d = date('Y-m-d');
unset($d);
$rows = rows('SELECT c.id, c.name, c.per_delivery, COUNT(o.id) n, COALESCE(SUM(o.total),0) t, COALESCE(SUM(CASE WHEN o.payment="nakit" THEN o.total ELSE 0 END),0) cash, COALESCE(SUM(CASE WHEN o.payment="kart" THEN o.total ELSE 0 END),0) card, AVG(TIMESTAMPDIFF(MINUTE, o.picked_at, o.delivered_at)) road FROM ' . tbl('pk_couriers') . ' c LEFT JOIN ' . tbl('pk_orders') . " o ON o.courier_id = c.id AND o.status = 'teslim' AND o.order_date BETWEEN ? AND ? GROUP BY c.id, c.name, c.per_delivery ORDER BY n DESC", [$from, $to]);
$sum = row('SELECT COUNT(*) n, COALESCE(SUM(total),0) t, COALESCE(SUM(delivery_fee),0) f FROM ' . tbl('pk_orders') . " WHERE status = 'teslim' AND order_date BETWEEN ? AND ?", [$from, $to]);
$cancel = (int)val('SELECT COUNT(*) FROM ' . tbl('pk_orders') . " WHERE status = 'iptal' AND order_date BETWEEN ? AND ?", [$from, $to]);
panel_header('Kurye raporu', 'paket');
echo '<div class="page-head"><h1>Kurye raporu</h1><form class="btns" method="get"><input type="date" name="bas" value="' . e($from) . '"><input type="date" name="bit" value="' . e($to) . '"><button class="btn ghost">Göster</button><button type="button" class="btn ghost" onclick="print()">' . icon('print', 16) . '</button></form></div>';
echo '<div class="stats">' . stat_box('Teslim edilen', (int)$sum['n'], $cancel . ' iptal', 'bike') . stat_box('Ciro', money($sum['t']), 'teslimat ücreti ' . money($sum['f']), 'cash') . '</div>';
echo '<div class="card table-wrap"><table class="tbl"><thead><tr><th>Kurye</th><th class="r">Paket</th><th class="r">Tutar</th><th class="r">Kuryedeki nakit</th><th class="r">Kapıda kart</th><th class="r">Ort. yol (dk)</th><th class="r">Hakediş</th></tr></thead><tbody>';
foreach ($rows as $r) echo '<tr><td><b>' . e($r['name']) . '</b></td><td class="r">' . (int)$r['n'] . '</td><td class="r">' . money($r['t']) . '</td><td class="r"><b>' . money($r['cash']) . '</b></td><td class="r">' . money($r['card']) . '</td><td class="r">' . ($r['road'] !== null ? round($r['road']) : '—') . '</td><td class="r">' . money($r['n'] * $r['per_delivery']) . '</td></tr>';
if (!$rows) echo '<tr><td colspan="7" class="empty">Kurye yok.</td></tr>';
echo '</tbody></table></div><p class="muted">"Kuryedeki nakit": gün sonunda kuryeden teslim alınması gereken kapıda nakit tahsilat.</p>';
panel_footer();
