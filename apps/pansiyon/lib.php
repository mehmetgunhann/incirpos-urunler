<?php
if (!function_exists('pn_free_rooms')) {
    function pn_free_rooms($ci, $co, $typeId = null, $exclude = 0) {
        $sql = 'SELECT r.* FROM ' . tbl('pn_rooms') . ' r WHERE r.active = 1' . ($typeId ? ' AND r.type_id = ' . (int)$typeId : '')
            . ' AND r.id NOT IN (SELECT room_id FROM ' . tbl('pn_bookings') . " WHERE room_id IS NOT NULL AND status IN ('talep','onayli','giris') AND check_in < ? AND check_out > ? AND id <> ?) ORDER BY r.room_no";
        return rows($sql, [$co, $ci, (int)$exclude]);
    }
    function pn_nights($ci, $co) { return max(0, (int)round((strtotime($co) - strtotime($ci)) / 86400)); }
    function pn_mail($b, $title, $intro) {
        if (!$b['email']) return;
        $t = $b['type_id'] ? db_find('pn_room_types', $b['type_id']) : null;
        send_mail($b['email'], $title . ' · ' . setting('firm_name'), mail_template($title, '<p>' . e($intro) . '</p><table cellpadding="6" style="font-size:14px"><tr><td>Rezervasyon no</td><td><b>' . e($b['code']) . '</b></td></tr><tr><td>Giriş</td><td><b>' . tr_date($b['check_in']) . '</b></td></tr><tr><td>Çıkış</td><td><b>' . tr_date($b['check_out']) . '</b></td></tr>' . ($t ? '<tr><td>Oda tipi</td><td><b>' . e($t['name']) . '</b></td></tr>' : '') . '<tr><td>Kişi</td><td>' . (int)$b['adults'] . ' yetişkin' . ($b['children'] ? ', ' . (int)$b['children'] . ' çocuk' : '') . '</td></tr><tr><td>Tutar</td><td><b>' . money($b['total']) . '</b></td></tr></table>'));
    }
}
if (!function_exists('pn_price')) {
    function pn_price($typeId, $ci, $co) {
        $t = db_find('pn_room_types', $typeId); if (!$t) return 0;
        $sum = 0;
        for ($d = strtotime($ci); $d < strtotime($co); $d += 86400) { $dow = (int)date('N', $d); $sum += ($dow === 5 || $dow === 6) && $t['weekend_price'] > 0 ? $t['weekend_price'] : $t['price']; }
        return round($sum, 2);
    }
}
