<?php
pos_day_page('kasa', 'ks', 'Gün sonu (Z) özeti', function ($date) {
    $mv = rows('SELECT kind, direction, SUM(amount) t FROM ' . tbl('ks_movements') . ' WHERE move_date = ? GROUP BY kind, direction', [$date]);
    $in = 0; $out = 0; $rows = '';
    $kinds = app_def('kasa')['entities']['movements']['fields']['kind']['options'];
    foreach ($mv as $m) {
        if ($m['direction'] === 'giris') $in += $m['t']; else $out += $m['t'];
        $rows .= '<tr><td>' . e($kinds[$m['kind']] ?? $m['kind']) . '</td><td align="right">' . ($m['direction'] === 'giris' ? '+' : '−') . money($m['t']) . '</td></tr>';
    }
    $cash = (float)val('SELECT COALESCE(SUM(cash),0) FROM ' . tbl('ks_sales') . " WHERE sale_date = ? AND status='tamam'", [$date]);
    return '<h3>Kasa nakit hesabı</h3><table width="100%" cellpadding="6" style="border-collapse:collapse;font-size:14px">'
        . '<tr><td>Nakit satış</td><td align="right">+' . money($cash) . '</td></tr>' . $rows
        . '<tr style="background:#fbf5ec"><td><b>Kasada olması gereken nakit</b></td><td align="right"><b style="font-size:17px">' . money($cash + $in - $out) . '</b></td></tr></table>';
});
