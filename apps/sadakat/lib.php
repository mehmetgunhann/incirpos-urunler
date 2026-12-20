<?php
if (!function_exists('sd_balance')) {
    function sd_balance($cid) { return (int)val('SELECT COALESCE(SUM(points),0) FROM ' . tbl('sd_transactions') . ' WHERE customer_id = ?', [$cid]); }
    function sd_spent($cid) { return (float)val('SELECT COALESCE(SUM(amount),0) FROM ' . tbl('sd_transactions') . " WHERE customer_id = ? AND type = 'kazan'", [$cid]); }
    function sd_tier($spent) {
        if ($spent >= to_decimal(setting('sd_gold', '20000'))) return ['altin', 'Altın', (float)to_decimal(setting('sd_gold_x', '1,5'))];
        if ($spent >= to_decimal(setting('sd_silver', '5000'))) return ['gumus', 'Gümüş', (float)to_decimal(setting('sd_silver_x', '1,25'))];
        return ['bronz', 'Bronz', 1.0];
    }
    function sd_points_for($amount, $spent) { $t = sd_tier($spent); return (int)floor($amount / 100 * to_decimal(setting('sd_rate', '5')) * $t[2]); }
    function sd_new_card() { do { $c = (string)random_int(10000000, 99999999); } while (val('SELECT COUNT(*) FROM ' . tbl('sd_customers') . ' WHERE card_no = ?', [$c])); return $c; }
    function sd_norm_phone($p) { $d = preg_replace('/\D/', '', (string)$p); if (strlen($d) > 10) $d = substr($d, -10); return $d; }
    function sd_welcome($cid) { $w = (int)setting('sd_welcome', '50'); if ($w > 0) db_insert('sd_transactions', ['customer_id' => $cid, 'type' => 'duzelt', 'points' => $w, 'description' => 'Hoş geldin puanı']); }
}
