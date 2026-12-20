<?php
if (!function_exists('pt_hours')) {
    function pt_hours($r) {
        if (empty($r['check_in']) || empty($r['check_out'])) return 0;
        $a = strtotime('2000-01-01 ' . $r['check_in']); $b = strtotime('2000-01-01 ' . $r['check_out']);
        if ($b < $a) $b += 86400; // gece yarısını geçen vardiya
        return round(($b - $a) / 3600, 2);
    }
}
