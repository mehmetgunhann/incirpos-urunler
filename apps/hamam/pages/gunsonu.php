<?php
$date = get('tarih', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$s = row('SELECT COUNT(*) n, COALESCE(SUM(people),0) p, COALESCE(SUM(total),0) t FROM ' . tbl('hm_sessions') . " WHERE session_date = ? AND status = 'bitti'", [$date]);
$pay = rows('SELECT payment, COUNT(*) n, SUM(total) t FROM ' . tbl('hm_sessions') . " WHERE session_date = ? AND status = 'bitti' GROUP BY payment", [$date]);
$st = rows('SELECT st.name, st.commission_pct, COUNT(s.id) n, COALESCE(SUM(s.total),0) t FROM ' . tbl('hm_staff') . ' st JOIN ' . tbl('hm_sessions') . " s ON s.staff_id = st.id AND s.session_date = ? AND s.status = 'bitti' GROUP BY st.id, st.name, st.commission_pct", [$date]);
$svc = [];
foreach (rows('SELECT services, people FROM ' . tbl('hm_sessions') . " WHERE session_date = ? AND status = 'bitti'", [$date]) as $r) foreach (explode(', ', (string)$r['services']) as $n) $svc[$n] = ($svc[$n] ?? 0) + $r['people'];
arsort($svc);
$PL = app_def('hamam')['entities']['sessions']['fields']['payment']['options'];
$html = '<table width="100%" cellpadding="6" style="border-collapse:collapse;font-size:14px"><tr><td>Seans</td><td align="right"><b>' . (int)$s['n'] . ' (' . (int)$s['p'] . ' kişi)</b></td></tr>';
foreach ($pay as $p) $html .= '<tr><td>' . e($PL[$p['payment']] ?? $p['payment']) . '</td><td align="right">' . money($p['t']) . '</td></tr>';
$html .= '<tr style="background:#fbf5ec"><td><b>TOPLAM</b></td><td align="right"><b>' . money($s['t']) . '</b></td></tr></table>';
if (is_post()) {
    csrf_check();
    $to = setting('report_email', setting('firm_email'));
    $ok = $to && send_mail($to, 'Hamam gün sonu - ' . tr_date($date), mail_template('Hamam & Sauna gün sonu · ' . tr_date($date), $html), $err);
    flash($ok ? 'ok' : 'err', $ok ? 'Rapor gönderildi.' : 'Gönderilemedi: ' . ($to ? $err : 'rapor e-postası tanımlı değil'));
    redirect('panel/hamam/p/gunsonu?tarih=' . $date);
}
panel_header('Hamam gün sonu', 'hamam');
echo '<div class="page-head"><h1>Gün sonu</h1><form class="btns" method="get"><input type="date" name="tarih" value="' . e($date) . '" onchange="this.form.submit()"></form></div>';
echo '<div class="stats">' . stat_box('Ciro', money($s['t']), (int)$s['n'] . ' seans · ' . (int)$s['p'] . ' kişi', 'cash');
foreach ($pay as $p) echo stat_box($PL[$p['payment']] ?? $p['payment'], money($p['t']), (int)$p['n'] . ' seans', 'cash');
echo '</div><div class="grid2"><div class="card"><h2>Hizmet dağılımı</h2><table class="tbl compact">';
foreach ($svc as $n => $c) echo '<tr><td>' . e($n) . '</td><td class="r"><b>' . (int)$c . '</b> kişi</td></tr>';
if (!$svc) echo '<tr><td class="muted">Veri yok.</td></tr>';
echo '</table></div><div class="card"><h2>Personel primleri</h2><table class="tbl compact"><thead><tr><th>Personel</th><th class="r">Seans</th><th class="r">Ciro</th><th class="r">Prim</th></tr></thead>';
foreach ($st as $r) echo '<tr><td>' . e($r['name']) . '</td><td class="r">' . (int)$r['n'] . '</td><td class="r">' . money($r['t']) . '</td><td class="r"><b>' . money($r['t'] * $r['commission_pct'] / 100) . '</b></td></tr>';
if (!$st) echo '<tr><td colspan="4" class="muted">Veri yok.</td></tr>';
echo '</table><form method="post" style="margin-top:14px" class="btns">' . csrf_field() . '<button class="btn">' . icon('mail', 16) . ' E-posta gönder</button><button type="button" class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></form></div></div>';
panel_footer();
