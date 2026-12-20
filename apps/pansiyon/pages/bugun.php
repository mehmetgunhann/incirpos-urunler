<?php
$F = app_def('pansiyon')['entities']['bookings']['fields'];
if (is_post()) {
    csrf_check();
    if (post('act') === 'hk') { $r = db_find('pn_rooms', (int)post('id')); if ($r && in_array(post('hk'), ['temiz', 'kirli', 'kontrol', 'ariza'], true)) db_update('pn_rooms', ['hk' => post('hk')], $r['id']); }
    else {
        $b = db_find('pn_bookings', (int)post('id')); $s = (string)post('status');
        if ($b && isset($F['status']['options'][$s])) {
            if ($s === 'giris' && !$b['room_id']) { flash('err', 'Giriş için önce oda atayın.'); redirect('panel/pansiyon/e/bookings/duzenle/' . $b['id'] . '?back=' . urlencode(url('panel/pansiyon/p/bugun'))); }
            db_update('pn_bookings', ['status' => $s, 'updated_at' => date('Y-m-d H:i:s')], $b['id']);
            if ($s === 'cikis' && $b['room_id']) db_update('pn_rooms', ['hk' => 'kirli'], $b['room_id']);
            if ($s === 'onayli' && $b['status'] === 'talep') pn_mail($b, 'Rezervasyonunuz onaylandı', 'Rezervasyonunuz onaylanmıştır. Giriş saati ' . setting('pn_checkin', '14:00') . ', çıkış saati ' . setting('pn_checkout', '12:00') . '.');
            flash('ok', $b['guest_name'] . ': ' . $F['status']['options'][$s]);
        }
    }
    redirect('panel/pansiyon/p/bugun');
}
$t = date('Y-m-d');
$arr = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE check_in = ? AND status IN ('talep','onayli') ORDER BY guest_name", [$t]);
$dep = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE check_out = ? AND status = 'giris' ORDER BY guest_name", [$t]);
$inh = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE status = 'giris' ORDER BY check_out");
$req = rows('SELECT * FROM ' . tbl('pn_bookings') . " WHERE status = 'talep' AND check_out > CURDATE() ORDER BY check_in");
$rooms = rows('SELECT r.*, t.name tname FROM ' . tbl('pn_rooms') . ' r LEFT JOIN ' . tbl('pn_room_types') . ' t ON t.id = r.type_id WHERE r.active = 1 ORDER BY r.room_no');
$RF = app_def('pansiyon')['entities']['rooms']['fields'];
panel_header('Pansiyon · bugün', 'pansiyon');
echo '<div class="page-head"><h1>Bugün</h1><a class="btn" href="' . e(url('panel/pansiyon/e/bookings/yeni?check_in=' . $t . '&check_out=' . date('Y-m-d', strtotime('+1 day')) . '&back=' . urlencode(url('panel/pansiyon/p/bugun')))) . '">' . icon('plus', 16) . ' Rezervasyon</a></div>';
$tbl = function ($title, $list, $btns) use ($F) {
    echo '<div class="card table-wrap"><h2 style="padding:16px 16px 0">' . e($title) . ' <small class="muted">' . count($list) . '</small></h2><table class="tbl"><tbody>';
    foreach ($list as $b) {
        $bal = $b['total'] - $b['paid'];
        echo '<tr><td><b>' . e($b['guest_name']) . '</b><br><small class="muted">' . e($b['phone']) . ' · ' . e($b['code']) . '</small></td><td>' . field_display($F['room_id'], $b['room_id']) . '<br><small class="muted">' . field_display($F['type_id'], $b['type_id']) . '</small></td><td>' . tr_date($b['check_in']) . ' → ' . tr_date($b['check_out']) . '</td><td class="r">' . money($b['total']) . ($bal > 0 ? '<br><small style="color:var(--err)">Kalan ' . money($bal) . '</small>' : '') . '</td><td class="r nowrap"><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '">';
        foreach ($btns as $s => $l) echo '<button class="btn sm ' . ($s === 'iptal' ? 'ghost' : '') . '" name="status" value="' . $s . '">' . $l . '</button> ';
        echo '</form><a class="ibtn" href="' . e(url('panel/pansiyon/e/bookings/duzenle/' . $b['id'] . '?back=' . urlencode(url('panel/pansiyon/p/bugun')))) . '">' . icon('edit', 16) . '</a></td></tr>';
    }
    if (!$list) echo '<tr><td class="empty">Kayıt yok.</td></tr>';
    echo '</tbody></table></div>';
};
if ($req) $tbl('Onay bekleyen talepler', $req, ['onayli' => 'Onayla', 'iptal' => 'Reddet']);
echo '<div class="grid2"><div>';
$tbl('Bugün girişler', $arr, ['giris' => 'Giriş yap']);
$tbl('Bugün çıkışlar', $dep, ['cikis' => 'Çıkış yap']);
echo '</div><div>';
$tbl('Konaklayanlar', $inh, ['cikis' => 'Çıkış']);
echo '<div class="card"><h2>Kat hizmetleri</h2><table class="tbl compact">';
foreach ($rooms as $r) {
    echo '<tr><td><b>' . e($r['room_no']) . '</b> <small class="muted">' . e($r['tname']) . '</small></td><td>' . field_display($RF['hk'], $r['hk']) . '</td><td class="r"><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="hk"><input type="hidden" name="id" value="' . (int)$r['id'] . '">';
    foreach (['temiz' => 'Temiz', 'kirli' => 'Kirli'] as $k => $l) if ($r['hk'] !== $k) echo '<button class="btn ghost sm" name="hk" value="' . $k . '">' . $l . '</button> ';
    echo '</form></td></tr>';
}
echo '</table></div></div></div>';
panel_footer();
