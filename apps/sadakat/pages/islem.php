<?php
$q = trim((string)get('q', ''));
$c = get('c') ? db_find('sd_customers', (int)get('c')) : null;
if (!$c && $q !== '') {
    $ph = sd_norm_phone($q);
    $c = row('SELECT * FROM ' . tbl('sd_customers') . ' WHERE card_no = ? OR (phone = ? AND ? <> "") LIMIT 1', [$q, $ph, $ph]);
    if (!$c) { $list = rows('SELECT * FROM ' . tbl('sd_customers') . ' WHERE name LIKE ? ORDER BY name LIMIT 20', ['%' . $q . '%']); if (count($list) === 1) $c = $list[0]; }
}
if (is_post() && $c) {
    csrf_check();
    $uid = current_user()['id'];
    if (post('act') === 'earn') {
        $amt = round(to_decimal(post('amount')), 2);
        if ($amt > 0) { $pts = sd_points_for($amt, sd_spent($c['id'])); db_insert('sd_transactions', ['customer_id' => $c['id'], 'type' => 'kazan', 'amount' => $amt, 'points' => $pts, 'description' => mb_substr((string)post('desc') ?: 'Alışveriş', 0, 200), 'user_id' => $uid]); flash('ok', money($amt) . ' alışveriş için ' . $pts . ' puan eklendi.'); }
    }
    if (post('act') === 'redeem') {
        $r = db_find('sd_rewards', (int)post('reward_id'));
        if ($r && $r['active'] && sd_balance($c['id']) >= $r['points_cost']) { db_insert('sd_transactions', ['customer_id' => $c['id'], 'type' => 'harca', 'points' => -$r['points_cost'], 'reward_id' => $r['id'], 'description' => 'Ödül: ' . $r['name'], 'user_id' => $uid]); flash('ok', $r['name'] . ' verildi (−' . $r['points_cost'] . ' puan).'); }
        else flash('err', 'Puan yetersiz.');
    }
    if (post('act') === 'adjust' && is_admin()) {
        $p = (int)post('points');
        if ($p !== 0) { db_insert('sd_transactions', ['customer_id' => $c['id'], 'type' => 'duzelt', 'points' => $p, 'description' => mb_substr((string)post('desc') ?: 'Manuel düzeltme', 0, 200), 'user_id' => $uid]); flash('ok', 'Puan düzeltildi.'); }
    }
    redirect('panel/sadakat/p/islem?c=' . $c['id']);
}
panel_header('Puan işlemi', 'sadakat');
echo '<div class="page-head"><h1>Puan işlemi</h1><a class="btn ghost" href="' . e(url('panel/sadakat/e/customers/yeni?back=' . urlencode(url('panel/sadakat/p/islem')))) . '">' . icon('plus', 16) . ' Yeni üye</a></div>';
echo '<form method="get" class="card row"><div><input type="search" name="q" value="' . e($q) . '" placeholder="Telefon, kart no veya ad" autofocus></div><div style="flex:0"><button class="btn">' . icon('search', 16) . ' Bul</button></div></form>';
if (!$c && $q !== '') {
    if (!empty($list)) { echo '<div class="card table-wrap"><table class="tbl">'; foreach ($list as $x) echo '<tr><td><a href="?c=' . $x['id'] . '"><b>' . e($x['name']) . '</b></a></td><td>' . e($x['phone']) . '</td><td>' . e($x['card_no']) . '</td></tr>'; echo '</table></div>'; }
    else echo '<div class="alert alert-warn">Müşteri bulunamadı. <a href="' . e(url('panel/sadakat/e/customers/yeni?phone=' . urlencode($q))) . '">Yeni üye olarak ekleyin →</a></div>';
}
if ($c) {
    $bal = sd_balance($c['id']); $spent = sd_spent($c['id']); $t = sd_tier($spent);
    $pv = to_decimal(setting('sd_point_value', '0,5'));
    echo '<div class="stats">' . stat_box($c['name'], $bal . ' puan', 'Kart ' . e($c['card_no']) . ' · ' . e($c['phone']) . ($pv ? ' · ≈ ' . money($bal * $pv) : ''), 'gift') . stat_box('Seviye: ' . $t[1], money($spent), 'toplam harcama · puan çarpanı ×' . num($t[2]), 'star') . '</div>';
    echo '<div class="grid2"><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="act" value="earn"><h2>Alışveriş ekle (puan kazan)</h2><div class="row"><div><label>Tutar (TL)</label><input type="text" inputmode="decimal" name="amount" required class="big-input" id="sdAmt"></div></div><p class="muted" id="sdPts">Her 100 TL = ' . num(to_decimal(setting('sd_rate', '5')) * $t[2]) . ' puan</p><input type="text" name="desc" placeholder="Açıklama (fiş no vb.)" style="margin-bottom:10px"><button class="btn block">Puanı ekle</button></form>';
    echo '<div class="card"><h2>Ödül ver (puan harca)</h2>';
    foreach (rows('SELECT * FROM ' . tbl('sd_rewards') . ' WHERE active = 1 ORDER BY points_cost') as $r) {
        $ok = $bal >= $r['points_cost'];
        echo '<form method="post" style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px dashed var(--line)">' . csrf_field() . '<input type="hidden" name="act" value="redeem"><input type="hidden" name="reward_id" value="' . $r['id'] . '"><span><b>' . e($r['name']) . '</b><br><small class="muted">' . (int)$r['points_cost'] . ' puan</small></span><button class="btn sm ' . ($ok ? '' : 'ghost') . '"' . ($ok ? ' onclick="return confirm(\'Ödül verilsin mi?\')"' : ' disabled') . '>Ver</button></form>';
    }
    echo '</div></div>';
    if (is_admin()) echo '<form method="post" class="card row">' . csrf_field() . '<input type="hidden" name="act" value="adjust"><div><label>Manuel puan düzeltme (+/−)</label><input type="number" name="points"></div><div><label>Açıklama</label><input type="text" name="desc"></div><div style="flex:0"><button class="btn ghost">Uygula</button></div></form>';
    $tx = rows('SELECT * FROM ' . tbl('sd_transactions') . ' WHERE customer_id = ? ORDER BY id DESC LIMIT 20', [$c['id']]);
    echo '<div class="card table-wrap"><table class="tbl compact"><thead><tr><th>Tarih</th><th>Açıklama</th><th class="r">Tutar</th><th class="r">Puan</th></tr></thead><tbody>';
    foreach ($tx as $x) echo '<tr><td>' . tr_datetime($x['created_at']) . '</td><td>' . e($x['description']) . '</td><td class="r">' . ($x['amount'] > 0 ? money($x['amount']) : '') . '</td><td class="r"><b style="color:' . ($x['points'] < 0 ? 'var(--err)' : 'var(--ok)') . '">' . ($x['points'] > 0 ? '+' : '') . (int)$x['points'] . '</b></td></tr>';
    echo '</tbody></table></div>';
    echo '<script>(function(){var a=document.getElementById("sdAmt"),p=document.getElementById("sdPts"),r=' . json_encode((float)to_decimal(setting('sd_rate', '5')) * $t[2]) . ';a.addEventListener("input",function(){var v=IncirDec(a.value);p.textContent=v>0?("Kazanılacak: "+Math.floor(v/100*r)+" puan"):"";});})();</script>';
}
panel_footer();
