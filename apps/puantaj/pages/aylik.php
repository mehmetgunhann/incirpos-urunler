<?php
$ym = get('ay', date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) $ym = date('Y-m');
$first = $ym . '-01'; $days = (int)date('t', strtotime($first));
$lastCounted = $ym === date('Y-m') ? (int)date('j') - 1 : ($ym > date('Y-m') ? 0 : $days);
$dailyH = to_decimal(setting('pt_daily_hours', '9')) ?: 9;
$monthDays = max(1, (int)setting('pt_month_days', '30'));
$ppl = rows('SELECT * FROM ' . tbl('pt_personnel') . ' WHERE active = 1 OR id IN (SELECT personnel_id FROM ' . tbl('pt_records') . ' WHERE work_date BETWEEN ? AND ?) ORDER BY department, name', [$first, $ym . '-' . $days]);
$rec = [];
foreach (rows('SELECT * FROM ' . tbl('pt_records') . ' WHERE work_date BETWEEN ? AND ?', [$first, $ym . '-' . $days]) as $r) $rec[$r['personnel_id']][(int)substr($r['work_date'], 8, 2)] = $r;
$abbr = ['calisti' => '✓', 'haftalik_izin' => 'H', 'yillik_izin' => 'Yİ', 'rapor' => 'R', 'mazeret' => 'M', 'gelmedi' => '✗'];
$out = [];
foreach ($ppl as $p) {
    $w = 0; $hrs = 0; $ot = 0; $leave = 0; $absent = 0; $cells = [];
    for ($d = 1; $d <= $days; $d++) {
        $r = $rec[$p['id']][$d] ?? null;
        $dow = (int)date('N', strtotime($ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT)));
        if ($r) {
            $cells[$d] = $r['status'];
            if ($r['status'] === 'calisti') { $w++; $h = pt_hours($r); $hrs += $h; $ot += max(0, $h - $dailyH); }
            elseif ($r['status'] === 'gelmedi') $absent++;
            else $leave++;
        } elseif ($d <= $lastCounted && (string)$dow !== (string)$p['weekly_off'] && (!$p['start_date'] || $ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT) >= $p['start_date'])) { $cells[$d] = 'bos'; $absent++; }
        else $cells[$d] = (string)$dow === (string)$p['weekly_off'] ? 'h' : '';
    }
    $ded = $p['net_salary'] / $monthDays * $absent;
    $out[] = ['p' => $p, 'cells' => $cells, 'w' => $w, 'hrs' => $hrs, 'ot' => $ot, 'leave' => $leave, 'absent' => $absent, 'ded' => $ded, 'pay' => max(0, $p['net_salary'] - $ded)];
}
if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="puantaj-' . $ym . '.csv"');
    $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
    $h = ['Personel', 'Görev', 'Departman']; for ($d = 1; $d <= $days; $d++) $h[] = $d; $h = array_merge($h, ['Çalışılan gün', 'Toplam saat', 'Fazla çalışma (saat)', 'İzin/rapor', 'Devamsız', 'Net maaş', 'Kesinti', 'Ödenecek', 'IBAN']);
    fputcsv($f, $h, ';');
    foreach ($out as $o) {
        $l = [$o['p']['name'], $o['p']['position'], $o['p']['department']];
        for ($d = 1; $d <= $days; $d++) { $c = $o['cells'][$d]; $l[] = $abbr[$c] ?? ($c === 'bos' ? '?' : ($c === 'h' ? 'H' : '')); }
        foreach ([$o['w'], $o['hrs'], $o['ot'], $o['leave'], $o['absent'], $o['p']['net_salary'], round($o['ded'], 2), round($o['pay'], 2)] as $v) $l[] = str_replace('.', ',', (string)$v);
        $l[] = $o['p']['iban'];
        fputcsv($f, $l, ';');
    }
    exit;
}
panel_header('Aylık puantaj', 'puantaj');
$m = tr_months();
echo '<div class="page-head"><h1>Aylık puantaj · ' . $m[(int)substr($ym, 5)] . ' ' . substr($ym, 0, 4) . '</h1><div class="btns"><form method="get"><input type="month" name="ay" value="' . e($ym) . '" onchange="this.form.submit()" style="width:auto"></form><a class="btn ghost" href="?ay=' . e($ym) . '&export=csv">' . icon('download', 16) . ' Excel (bordro)</a><button class="btn ghost" onclick="print()">' . icon('print', 16) . '</button></div></div>';
echo '<p class="muted intro">✓ çalıştı · H haftalık izin · Yİ yıllık izin · R rapor · M mazeret · ✗ gelmedi · <b style="color:var(--err)">?</b> kayıt yok (devamsız sayılır). Kesinti = net maaş ÷ ' . $monthDays . ' × devamsız gün. Fazla çalışma: günlük ' . num($dailyH) . ' saatin üzeri.</p>';
echo '<div class="card table-wrap"><table class="tbl compact" style="font-size:12.5px"><thead><tr><th>Personel</th>';
for ($d = 1; $d <= $days; $d++) echo '<th style="padding:6px 3px;text-align:center">' . $d . '</th>';
echo '<th class="r">Gün</th><th class="r">Saat</th><th class="r">F.Ç.</th><th class="r">İzin</th><th class="r">Dev.</th><th class="r">Net maaş</th><th class="r">Kesinti</th><th class="r">Ödenecek</th></tr></thead><tbody>';
$col = ['calisti' => 'var(--ok)', 'gelmedi' => 'var(--err)', 'bos' => 'var(--err)', 'h' => 'var(--info)', 'haftalik_izin' => 'var(--info)'];
$tot = ['pay' => 0, 'ded' => 0];
foreach ($out as $o) {
    echo '<tr><td class="nowrap"><b>' . e($o['p']['name']) . '</b><br><small class="muted">' . e($o['p']['position']) . '</small></td>';
    for ($d = 1; $d <= $days; $d++) { $c = $o['cells'][$d]; $t = $abbr[$c] ?? ($c === 'bos' ? '?' : ($c === 'h' ? 'H' : '')); echo '<td style="padding:6px 3px;text-align:center;font-weight:700;color:' . ($col[$c] ?? 'var(--warn)') . '">' . $t . '</td>'; }
    echo '<td class="r">' . $o['w'] . '</td><td class="r">' . num($o['hrs'], 1) . '</td><td class="r">' . num($o['ot'], 1) . '</td><td class="r">' . $o['leave'] . '</td><td class="r">' . $o['absent'] . '</td><td class="r">' . money($o['p']['net_salary']) . '</td><td class="r">' . money($o['ded']) . '</td><td class="r"><b>' . money($o['pay']) . '</b></td></tr>';
    $tot['pay'] += $o['pay']; $tot['ded'] += $o['ded'];
}
if (!$out) echo '<tr><td colspan="' . ($days + 9) . '" class="empty">Personel yok.</td></tr>';
echo '</tbody><tfoot><tr><td colspan="' . ($days + 7) . '">Toplam</td><td class="r">' . money($tot['ded']) . '</td><td class="r">' . money($tot['pay']) . '</td></tr></tfoot></table></div>';
panel_footer();
