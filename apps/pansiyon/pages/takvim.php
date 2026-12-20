<?php
$start = get('bas', date('Y-m-d', strtotime('-1 day')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-d');
$n = (int)get('gun', 21); if (!in_array($n, [14, 21, 31], true)) $n = 21;
$end = date('Y-m-d', strtotime($start . ' +' . $n . ' day'));
$rooms = rows('SELECT r.*, t.name tname FROM ' . tbl('pn_rooms') . ' r LEFT JOIN ' . tbl('pn_room_types') . ' t ON t.id = r.type_id WHERE r.active = 1 ORDER BY r.room_no');
$bk = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE status IN ('talep','onayli','giris','cikis') AND room_id IS NOT NULL AND check_in < ? AND check_out > ?", [$end, $start]);
$by = []; foreach ($bk as $b) $by[$b['room_id']][] = $b;
$unassigned = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE status IN ('talep','onayli') AND room_id IS NULL AND check_out > CURDATE() ORDER BY check_in");
panel_header('Doluluk takvimi', 'pansiyon');
echo '<div class="page-head"><h1>Doluluk takvimi</h1><div class="btns"><a class="btn ghost" href="?bas=' . date('Y-m-d', strtotime($start . ' -7 day')) . '&gun=' . $n . '">← 7 gün</a><form method="get" style="display:flex;gap:6px"><input type="date" name="bas" value="' . e($start) . '" onchange="this.form.submit()"><select name="gun" onchange="this.form.submit()">';
foreach ([14, 21, 31] as $g) echo '<option' . ($g === $n ? ' selected' : '') . '>' . $g . '</option>';
echo '</select></form><a class="btn ghost" href="?bas=' . date('Y-m-d', strtotime($start . ' +7 day')) . '&gun=' . $n . '">7 gün →</a><a class="btn" href="' . e(url('panel/pansiyon/e/bookings/yeni?back=' . urlencode($_SERVER['REQUEST_URI']))) . '">' . icon('plus', 16) . ' Rezervasyon</a></div></div>';
if ($unassigned) { echo '<div class="alert alert-warn"><b>' . count($unassigned) . ' rezervasyona oda atanmamış:</b> '; foreach ($unassigned as $u) echo '<a href="' . e(url('panel/pansiyon/e/bookings/duzenle/' . $u['id'] . '?back=' . urlencode($_SERVER['REQUEST_URI']))) . '">' . e($u['guest_name']) . ' (' . tr_date($u['check_in']) . ')</a> · '; echo '</div>'; }
echo '<div class="card table-wrap"><table class="cal"><thead><tr><th class="room">Oda</th>';
for ($i = 0; $i < $n; $i++) { $d = strtotime($start . " +$i day"); echo '<th class="' . (date('Y-m-d', $d) === date('Y-m-d') ? 'today' : '') . '">' . date('d', $d) . '<br><small>' . ['', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'][date('N', $d)] . '</small></th>'; }
echo '</tr></thead><tbody>';
foreach ($rooms as $r) {
    echo '<tr><th class="room"><b>' . e($r['room_no']) . '</b> <small class="muted">' . e(mb_strimwidth((string)$r['tname'], 0, 16, '…')) . '</small></th>';
    $i = 0;
    while ($i < $n) {
        $day = date('Y-m-d', strtotime($start . " +$i day"));
        $hit = null;
        foreach ($by[$r['id']] ?? [] as $b) if ($b['check_in'] <= $day && $b['check_out'] > $day) { $hit = $b; break; }
        if ($hit) {
            $span = min($n - $i, pn_nights($day, $hit['check_out']));
            echo '<td colspan="' . $span . '"><a class="bk s-' . e($hit['status']) . '" style="border-radius:' . ($hit['check_in'] >= $day ? '8px' : '0') . ' 8px 8px ' . ($hit['check_in'] >= $day ? '8px' : '0') . '" href="' . e(url('panel/pansiyon/e/bookings/duzenle/' . $hit['id'] . '?back=' . urlencode($_SERVER['REQUEST_URI']))) . '" title="' . e($hit['guest_name'] . ' · ' . tr_date($hit['check_in']) . '-' . tr_date($hit['check_out'])) . '">' . e($hit['guest_name']) . '</a></td>';
            $i += $span;
        } else {
            $we = in_array((int)date('N', strtotime($day)), [6, 7], true);
            echo '<td class="' . ($we ? 'we' : '') . '"><a href="' . e(url('panel/pansiyon/e/bookings/yeni?room_id=' . $r['id'] . '&type_id=' . $r['type_id'] . '&check_in=' . $day . '&check_out=' . date('Y-m-d', strtotime($day . ' +1 day')) . '&back=' . urlencode($_SERVER['REQUEST_URI']))) . '" style="display:block;height:38px" title="Rezervasyon ekle"></a></td>';
            $i++;
        }
    }
    echo '</tr>';
}
if (!$rooms) echo '<tr><td colspan="' . ($n + 1) . '" class="empty" style="padding:30px">Önce oda tipleri ve odaları ekleyin.</td></tr>';
echo '</tbody></table></div><p class="muted">' . badge('Talep', 'warn') . ' ' . badge('Onaylı', 'fig') . ' ' . badge('Konaklıyor', 'ok') . ' ' . badge('Çıkış yaptı', 'muted') . ' · Boş hücreye tıklayarak rezervasyon ekleyin.</p>';
panel_footer();
