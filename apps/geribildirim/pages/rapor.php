<?php
$days = (int)get('gun', 30); if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;
$lid = (int)get('sube');
$w = ' WHERE created_at >= DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)' . ($lid ? ' AND location_id = ' . $lid : '');
$resp = rows('SELECT * FROM ' . tbl('gb_responses') . $w);
$qs = rows('SELECT * FROM ' . tbl('gb_questions') . ' ORDER BY sort, id');
$locs = rows('SELECT * FROM ' . tbl('gb_locations') . ' ORDER BY name');
$sum = []; $cnt = []; $dist = [1 => 0, 0, 0, 0, 0];
foreach ($resp as $r) {
    foreach ((array)json_decode((string)$r['answers'], true) as $qid => $v) { $sum[$qid] = ($sum[$qid] ?? 0) + $v; $cnt[$qid] = ($cnt[$qid] ?? 0) + 1; }
    $dist[max(1, min(5, (int)round($r['avg_score'])))]++;
}
$n = count($resp);
$avg = $n ? array_sum(array_column($resp, 'avg_score')) / $n : 0;
$prom = count(array_filter($resp, function ($r) { return $r['avg_score'] >= 4.5; }));
$det = count(array_filter($resp, function ($r) { return $r['avg_score'] < 3; }));
panel_header('Memnuniyet raporu', 'geribildirim');
echo '<div class="page-head"><h1>Memnuniyet raporu</h1><form method="get" class="btns"><select name="sube" onchange="this.form.submit()"><option value="">Tüm şubeler</option>';
foreach ($locs as $l) echo '<option value="' . $l['id'] . '"' . ($lid == $l['id'] ? ' selected' : '') . '>' . e($l['name']) . '</option>';
echo '</select><select name="gun" onchange="this.form.submit()">';
foreach ([7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün', 365 => 'Son 1 yıl'] as $k => $v) echo '<option value="' . $k . '"' . ($k === $days ? ' selected' : '') . '>' . $v . '</option>';
echo '</select></form></div>';
echo '<div class="stats">' . stat_box('Yanıt', $n, '', 'list') . stat_box('Ortalama puan', $n ? '★ ' . num($avg, 2) : '—', '', 'star') . stat_box('Memnun (4,5+)', $n ? '%' . round($prom / $n * 100) : '—', $prom . ' kişi', 'task') . stat_box('Memnuniyetsiz (<3)', $n ? '%' . round($det / $n * 100) : '—', $det . ' kişi', 'x') . '</div>';
echo '<div class="grid2"><div class="card"><h2>Sorulara göre</h2>';
foreach ($qs as $q) { $a = !empty($cnt[$q['id']]) ? $sum[$q['id']] / $cnt[$q['id']] : 0; echo '<div style="margin:12px 0"><div style="display:flex;justify-content:space-between"><span>' . e($q['question']) . '</span><b>' . ($a ? num($a, 2) : '—') . '</b></div><div class="bar"><i style="width:' . round($a / 5 * 100) . '%;background:' . ($a >= 4 ? 'var(--ok)' : ($a >= 3 ? 'var(--warn)' : 'var(--err)')) . '"></i></div></div>'; }
echo '</div><div class="card"><h2>Puan dağılımı</h2>';
for ($s = 5; $s >= 1; $s--) echo '<div style="display:grid;grid-template-columns:50px 1fr 40px;gap:10px;align-items:center;margin:8px 0"><span>' . str_repeat('★', $s) . '</span><div class="bar"><i style="width:' . ($n ? round($dist[$s] / $n * 100) : 0) . '%"></i></div><b class="r">' . $dist[$s] . '</b></div>';
echo '</div></div>';
$last = rows('SELECT * FROM ' . tbl('gb_responses') . $w . " AND comment <> '' ORDER BY id DESC LIMIT 10");
echo '<div class="card"><h2>Son yorumlar</h2>';
foreach ($last as $r) echo '<div style="padding:10px 0;border-bottom:1px dashed var(--line)">' . badge('★ ' . num($r['avg_score'], 1), $r['avg_score'] >= 4 ? 'ok' : ($r['avg_score'] >= 3 ? 'warn' : 'err')) . ' <small class="muted">' . tr_datetime($r['created_at']) . ' ' . e($r['name']) . '</small><p style="margin:6px 0 0">' . e($r['comment']) . '</p></div>';
if (!$last) echo '<p class="muted">Yorum yok.</p>';
echo '</div>';
panel_footer();
