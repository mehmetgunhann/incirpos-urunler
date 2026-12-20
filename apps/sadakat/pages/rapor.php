<?php
panel_header('Sadakat raporu', 'sadakat');
$s = row('SELECT COALESCE(SUM(CASE WHEN points>0 THEN points END),0) earned, COALESCE(-SUM(CASE WHEN points<0 THEN points END),0) used, COALESCE(SUM(amount),0) amt FROM ' . tbl('sd_transactions') . ' WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
$top = rows('SELECT c.id, c.name, c.phone, SUM(t.amount) spent, SUM(t.points) pts, COUNT(CASE WHEN t.type="kazan" THEN 1 END) visits FROM ' . tbl('sd_customers') . ' c JOIN ' . tbl('sd_transactions') . ' t ON t.customer_id = c.id GROUP BY c.id, c.name, c.phone ORDER BY spent DESC LIMIT 15');
$bd = rows('SELECT * FROM ' . tbl('sd_customers') . ' WHERE MONTH(birthday) = MONTH(CURDATE()) ORDER BY DAY(birthday)');
echo '<div class="page-head"><h1>Sadakat raporu</h1></div><div class="stats">' . stat_box('Dağıtılan puan (30 gün)', (int)$s['earned'], '', 'gift') . stat_box('Kullanılan puan (30 gün)', (int)$s['used'], '', 'star') . stat_box('Üye alışverişi (30 gün)', money($s['amt']), '', 'cash') . '</div>';
echo '<div class="grid2"><div class="card table-wrap"><h2 style="padding:16px 16px 0">En değerli müşteriler</h2><table class="tbl"><thead><tr><th>Müşteri</th><th class="r">Ziyaret</th><th class="r">Harcama</th><th class="r">Puan</th></tr></thead><tbody>';
foreach ($top as $t) echo '<tr><td><a href="' . e(url('panel/sadakat/p/islem?c=' . $t['id'])) . '"><b>' . e($t['name']) . '</b></a><br><small class="muted">' . e($t['phone']) . '</small></td><td class="r">' . (int)$t['visits'] . '</td><td class="r">' . money($t['spent']) . '</td><td class="r">' . (int)$t['pts'] . '</td></tr>';
echo '</tbody></table></div><div class="card"><h2>Bu ay doğum günü olanlar</h2>';
foreach ($bd as $b) echo '<p style="margin:8px 0">🎂 <b>' . e($b['name']) . '</b> · ' . date('d.m', strtotime($b['birthday'])) . ' · ' . e($b['phone']) . '</p>';
if (!$bd) echo '<p class="muted">Bu ay doğum günü yok.</p>';
echo '</div></div>';
panel_footer();
