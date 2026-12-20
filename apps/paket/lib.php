<?php
if (!function_exists('pk_after_save')) {
    function pk_after_save($id, $isNew) {
        $o = db_find('pk_orders', $id);
        $u = [];
        if (!$o['code']) $u['code'] = gen_code(6);
        if (!$o['order_date']) $u['order_date'] = date('Y-m-d', strtotime($o['created_at'] ?: 'now'));
        $fee = (float)$o['delivery_fee'];
        if ($isNew && $fee == 0 && $o['zone_id']) { $z = db_find('pk_zones', $o['zone_id']); if ($z) { $fee = (float)$z['fee']; $u['delivery_fee'] = $fee; } }
        $u['total'] = round($o['subtotal'] + $fee, 2);
        if ($o['status'] === 'yolda' && !$o['picked_at']) $u['picked_at'] = date('Y-m-d H:i:s');
        if ($o['status'] === 'teslim' && !$o['delivered_at']) $u['delivered_at'] = date('Y-m-d H:i:s');
        db_update('pk_orders', $u, $id);
    }
    function pk_set_status($id, $s) {
        $u = ['status' => $s, 'updated_at' => date('Y-m-d H:i:s')];
        if ($s === 'yolda') $u['picked_at'] = date('Y-m-d H:i:s');
        if ($s === 'teslim') $u['delivered_at'] = date('Y-m-d H:i:s');
        db_update('pk_orders', $u, $id);
    }
}
