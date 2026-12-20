<?php
function rz_slots() {
    $s = strtotime(setting('rz_time_start', '10:00')); $e = strtotime(setting('rz_time_end', '22:00'));
    $iv = max(10, (int)setting('rz_interval', '30')) * 60; $out = [];
    for ($t = $s; $t <= $e; $t += $iv) $out[] = date('H:i', $t);
    return $out;
}
function rz_mail_customer($r, $title, $intro) {
    if (!$r['email']) return;
    $loc = $r['location_id'] ? db_find('rz_locations', $r['location_id']) : null;
    $h = '<p>' . e($intro) . '</p><table cellpadding="6" style="font-size:14px">'
        . '<tr><td>Rezervasyon kodu</td><td><b>' . e($r['code']) . '</b></td></tr>'
        . ($loc ? '<tr><td>Şube</td><td><b>' . e($loc['name']) . '</b><br><small>' . e($loc['address']) . '</small></td></tr>' : '')
        . '<tr><td>Tarih / saat</td><td><b>' . tr_date($r['res_date']) . ' ' . hm($r['res_time']) . '</b></td></tr>'
        . '<tr><td>Kişi</td><td><b>' . (int)$r['guests'] . '</b></td></tr></table>';
    send_mail($r['email'], $title . ' · ' . setting('firm_name'), mail_template($title, $h));
}
