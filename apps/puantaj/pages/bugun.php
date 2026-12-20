<?php
$date = get('tarih', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$F = app_def('puantaj')['entities']['records']['fields'];
$ppl = rows('SELECT p.*, r.id rid, r.status, r.check_in, r.check_out, r.note FROM ' . tbl('pt_personnel') . ' p LEFT JOIN ' . tbl('pt_records') . ' r ON r.personnel_id = p.id AND r.work_date = ? WHERE p.active = 1 ORDER BY p.department, p.name', [$date]);
panel_header('Puantaj · ' . tr_date($date), 'puantaj');
$in = $out = $off = $none = 0;
foreach ($ppl as $p) { if ($p['check_in'] && !$p['check_out']) $in++; elseif ($p['check_out']) $out++; elseif ($p['status'] && $p['status'] !== 'calisti') $off++; elseif ($p['weekly_off'] != date('N', strtotime($date))) $none++; }
echo '<div class="page-head"><h1>' . ($date === date('Y-m-d') ? 'Bugün' : tr_date($date)) . '</h1><form class="btns" method="get"><input type="date" name="tarih" value="' . e($date) . '" onchange="this.form.submit()"></form></div>';
echo '<div class="stats" data-refresh="60">' . stat_box('İçeride', $in, '', 'clock') . stat_box('Çıkış yaptı', $out, '', 'logout') . stat_box('İzinli / raporlu', $off, '', 'calendar') . stat_box('Kayıt yok', $none, 'haftalık izin hariç', 'x') . '</div>';
echo '<div class="card table-wrap"><table class="tbl"><thead><tr><th>Personel</th><th>Departman</th><th>Giriş</th><th>Çıkış</th><th>Süre</th><th>Durum</th><th class="r"></th></tr></thead><tbody>';
foreach ($ppl as $p) {
    $isOff = $p['weekly_off'] == date('N', strtotime($date));
    $st = $p['status'] ? field_display($F['status'], $p['status']) : ($isOff ? badge('Haftalık izin günü', 'info') : badge('Kayıt yok', 'muted'));
    if ($p['check_in'] && !$p['check_out']) $st = badge('İçeride', 'ok');
    $link = $p['rid'] ? url('panel/puantaj/e/records/duzenle/' . $p['rid'] . '?back=' . urlencode($_SERVER['REQUEST_URI'])) : url('panel/puantaj/e/records/yeni?personnel_id=' . $p['id'] . '&work_date=' . $date . '&back=' . urlencode($_SERVER['REQUEST_URI']));
    echo '<tr><td><b>' . e($p['name']) . '</b><br><small class="muted">' . e($p['position']) . '</small></td><td>' . e($p['department']) . '</td><td>' . hm($p['check_in']) . '</td><td>' . hm($p['check_out']) . '</td><td>' . (pt_hours($p) ? num(pt_hours($p), 2) . ' sa' : '') . '</td><td>' . $st . '</td><td class="r"><a class="ibtn" href="' . e($link) . '">' . icon($p['rid'] ? 'edit' : 'plus', 16) . '</a></td></tr>';
}
if (!$ppl) echo '<tr><td colspan="7" class="empty">Önce personel ekleyin.</td></tr>';
echo '</tbody></table></div>';
panel_footer();
