<?php
$services = rows('SELECT * FROM ' . tbl('hm_services') . ' WHERE active = 1 ORDER BY sort, name');
$staff = rows('SELECT * FROM ' . tbl('hm_staff') . ' WHERE active = 1 ORDER BY name');
$busy = array_map('intval', array_column(rows('SELECT locker_id FROM ' . tbl('hm_sessions') . " WHERE status = 'aktif' AND locker_id IS NOT NULL"), 'locker_id'));
$lockers = rows('SELECT * FROM ' . tbl('hm_lockers') . ' ORDER BY section, CAST(locker_no AS UNSIGNED), locker_no');
if (is_post()) {
    csrf_check();
    $act = post('act');
    if ($act === 'start') {
        $ids = array_map('intval', (array)post('svc', []));
        $people = max(1, (int)post('people'));
        $sel = $ids ? rows('SELECT * FROM ' . tbl('hm_services') . ' WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) : [];
        if (!$sel) { flash('err', 'En az bir hizmet seçin.'); redirect('panel/hamam/p/salon'); }
        $lk = (int)post('locker_id') ?: null;
        if ($lk && in_array($lk, $busy, true)) { flash('err', 'Seçilen dolap dolu.'); redirect('panel/hamam/p/salon'); }
        $total = 0; $mins = 0; $names = [];
        foreach ($sel as $s) { $total += $s['price']; $mins = max($mins, 0) + $s['duration_min']; $names[] = $s['name']; }
        $disc = max(0, to_decimal(post('discount')));
        db_insert('hm_sessions', ['session_date' => date('Y-m-d'), 'customer_name' => mb_substr(trim((string)post('customer_name')) ?: 'Misafir', 0, 120), 'phone' => mb_substr(trim((string)post('phone')), 0, 30), 'gender' => in_array(post('gender'), ['erkek', 'kadin', 'karma'], true) ? post('gender') : 'erkek', 'people' => $people, 'services' => implode(', ', $names), 'service_ids' => implode(',', array_column($sel, 'id')), 'locker_id' => $lk, 'staff_id' => (int)post('staff_id') ?: null, 'planned_min' => $mins, 'started_at' => date('Y-m-d H:i:s'), 'total' => max(0, round($total * $people - $disc, 2)), 'status' => 'aktif', 'note' => mb_substr((string)post('note'), 0, 250)]);
        flash('ok', 'Seans başladı.');
    }
    if ($act === 'end' || $act === 'cancel') {
        $s = db_find('hm_sessions', (int)post('id'));
        if ($s && $s['status'] === 'aktif') {
            $u = ['status' => $act === 'end' ? 'bitti' : 'iptal', 'ended_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')];
            if ($act === 'end') { $u['payment'] = in_array(post('payment'), ['nakit', 'kart', 'havale', 'acik'], true) ? post('payment') : 'nakit'; $extra = to_decimal(post('extra')); if ($extra > 0) $u['total'] = $s['total'] + $extra; }
            db_update('hm_sessions', $u, $s['id']);
            flash('ok', $s['customer_name'] . ': seans ' . ($act === 'end' ? 'kapandı' : 'iptal edildi') . '.');
        }
    }
    redirect('panel/hamam/p/salon');
}
$active = rows('SELECT * FROM ' . tbl('hm_sessions') . " WHERE status = 'aktif' ORDER BY started_at");
$LF = app_def('hamam')['entities']['sessions']['fields'];
panel_header('Hamam salonu', 'hamam');
echo '<div class="page-head"><h1>Salon · ' . array_sum(array_column($active, 'people')) . ' kişi içeride</h1><button class="btn" onclick="document.getElementById(\'mStart\').classList.add(\'open\')">' . icon('plus', 16) . ' Yeni seans</button></div>';
echo '<div class="sessions">';
foreach ($active as $s) {
    echo '<div class="sess" data-start="' . strtotime($s['started_at']) . '" data-planned="' . (int)$s['planned_min'] . '"><div style="display:flex;justify-content:space-between"><b>' . e($s['customer_name']) . ($s['people'] > 1 ? ' ×' . (int)$s['people'] : '') . '</b>' . ($s['locker_id'] ? badge('Dolap ' . field_display($LF['locker_id'], $s['locker_id']), 'dark') : '') . '</div>';
    echo '<div class="timer">--:--</div><div class="muted" style="font-size:12.5px">' . e($s['services']) . '<br>' . hm(date('H:i', strtotime($s['started_at']))) . ' başladı · ' . (int)$s['planned_min'] . ' dk' . ($s['staff_id'] ? ' · ' . field_display($LF['staff_id'], $s['staff_id']) : '') . '</div>';
    echo '<div style="font-size:18px;font-weight:800;margin:8px 0">' . money($s['total']) . '</div>';
    echo '<form method="post" class="row" style="gap:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$s['id'] . '"><select name="payment" style="padding:6px"><option value="nakit">Nakit</option><option value="kart">Kart</option><option value="havale">Havale</option><option value="acik">Açık hesap</option></select><input type="text" name="extra" placeholder="Ek tutar" inputmode="decimal" style="padding:6px;width:90px;flex:0 0 90px"><button class="btn ok sm" name="act" value="end">Bitir & tahsil et</button><button class="ibtn danger" name="act" value="cancel" title="İptal" onclick="return confirm(\'Seans iptal edilsin mi?\')">' . icon('x', 15) . '</button></form></div>';
}
if (!$active) echo '<div class="card"><p class="muted" style="margin:0">Aktif seans yok.</p></div>';
echo '</div>';
$sections = ['erkek' => 'Erkek', 'kadin' => 'Kadın', 'karma' => 'Karma'];
echo '<div class="card" style="margin-top:18px"><h2>Dolaplar</h2>';
foreach ($sections as $sk => $sl) {
    $ls = array_filter($lockers, function ($l) use ($sk) { return $l['section'] === $sk; });
    if (!$ls) continue;
    echo '<h3 style="margin-top:10px">' . $sl . '</h3><div class="lockers">';
    foreach ($ls as $l) echo '<span class="' . ($l['broken'] ? 'broken' : (in_array((int)$l['id'], $busy, true) ? 'full' : '')) . '">' . e($l['locker_no']) . '</span>';
    echo '</div>';
}
if (!$lockers) echo '<p class="muted">Dolap tanımlı değil.</p>';
echo '</div>';
?>
<div class="modal" id="mStart"><form class="modal-box" method="post" style="max-width:560px"><?= csrf_field() ?><input type="hidden" name="act" value="start">
  <h2>Yeni seans</h2>
  <div class="form-grid" style="gap:12px">
    <div class="fg"><label>Müşteri</label><input type="text" name="customer_name" placeholder="Misafir"></div>
    <div class="fg"><label>Telefon</label><input type="tel" name="phone"></div>
    <div class="fg"><label>Bölüm</label><select name="gender" id="hmG"><option value="erkek">Erkek</option><option value="kadin">Kadın</option><option value="karma">Karma / aile</option></select></div>
    <div class="fg"><label>Kişi sayısı</label><input type="number" name="people" value="1" min="1" max="20"></div>
    <div class="fg wide"><label>Hizmetler</label><div class="chips"><?php foreach ($services as $s): ?><label><input type="checkbox" name="svc[]" value="<?= (int)$s['id'] ?>"><span><?= e($s['name']) ?> · <?= money($s['price']) ?></span></label><?php endforeach; ?></div></div>
    <div class="fg"><label>Dolap</label><select name="locker_id" id="hmL"><option value="">—</option><?php foreach ($lockers as $l): if ($l['broken'] || in_array((int)$l['id'], $busy, true)) continue; ?><option value="<?= (int)$l['id'] ?>" data-s="<?= e($l['section']) ?>"><?= e($sections[$l['section']] . ' · ' . $l['locker_no']) ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label>Tellak / natır / masör</label><select name="staff_id"><option value="">—</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label>İndirim (TL)</label><input type="text" name="discount" inputmode="decimal"></div>
    <div class="fg"><label>Not</label><input type="text" name="note"></div>
  </div>
  <div class="row" style="margin-top:14px"><button type="button" class="btn ghost" data-close>Vazgeç</button><button class="btn">Seansı başlat</button></div>
</form></div>
<script>(function(){var g=document.getElementById('hmG'),l=document.getElementById('hmL');function f(){[].forEach.call(l.options,function(o){if(!o.value)return;o.hidden=o.getAttribute('data-s')!==g.value&&o.getAttribute('data-s')!=='karma';});if(l.selectedOptions[0]&&l.selectedOptions[0].hidden)l.value='';}g.addEventListener('change',f);f();})();</script>
<?php panel_footer();
