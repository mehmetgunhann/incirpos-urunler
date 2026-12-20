<?php
$ci = (string)(post('check_in') ?: get('giris', date('Y-m-d')));
$co = (string)(post('check_out') ?: get('cikis', date('Y-m-d', strtotime('+1 day'))));
$valid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $ci) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $co) && $ci >= date('Y-m-d') && $co > $ci && pn_nights($ci, $co) <= 60;
$minN = max(1, (int)setting('pn_min_nights', '1'));
$types = rows('SELECT * FROM ' . tbl('pn_room_types') . ' WHERE online = 1 ORDER BY price');
$errors = []; $done = null;
if (is_post() && post('act') === 'book') {
    csrf_check();
    $tid = (int)post('type_id');
    $d = ['guest_name' => mb_substr(trim((string)post('guest_name')), 0, 120), 'phone' => mb_substr(trim((string)post('phone')), 0, 30), 'email' => mb_substr(trim((string)post('email')), 0, 150), 'adults' => max(1, (int)post('adults')), 'children' => max(0, (int)post('children')), 'note' => mb_substr(trim((string)post('note')), 0, 1000)];
    $type = db_find('pn_room_types', $tid);
    if (!honeypot_ok()) $errors[] = 'Gönderim reddedildi.';
    if (!$valid) $errors[] = 'Geçerli tarih seçin.';
    if (!$type || !$type['online']) $errors[] = 'Oda tipi seçin.';
    elseif ($d['adults'] + $d['children'] > $type['capacity']) $errors[] = 'Bu oda en fazla ' . (int)$type['capacity'] . ' kişiliktir.';
    if (mb_strlen($d['guest_name']) < 3) $errors[] = 'Ad soyad girin.';
    if (strlen(preg_replace('/\D/', '', $d['phone'])) < 10) $errors[] = 'Geçerli telefon girin.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Geçerli e-posta girin.';
    if (!post('kvkk')) $errors[] = 'Koşulları onaylayın.';
    if (!$errors && !pn_free_rooms($ci, $co, $tid)) $errors[] = 'Üzgünüz, bu oda tipi seçilen tarihlerde dolu.';
    if (!$errors && !rate_limit('pn', 4)) $errors[] = 'Çok fazla deneme.';
    if (!$errors) {
        $d += ['code' => gen_code(), 'check_in' => $ci, 'check_out' => $co, 'type_id' => $tid, 'total' => pn_price($tid, $ci, $co), 'paid' => 0, 'source' => 'web', 'status' => 'talep'];
        $id = db_insert('pn_bookings', $d);
        $done = db_find('pn_bookings', $id);
        pn_mail($done, 'Rezervasyon talebiniz alındı', 'Talebiniz bize ulaştı; müsaitlik onaylandığında size e-posta ile bilgi vereceğiz.');
        notify_admin('Yeni pansiyon talebi: ' . $d['guest_name'], 'Yeni rezervasyon talebi', '<p><b>' . e($d['guest_name']) . '</b> · ' . e($d['phone']) . '<br>' . e($type['name']) . ' · ' . tr_date($ci) . ' → ' . tr_date($co) . ' (' . pn_nights($ci, $co) . ' gece) · ' . money($d['total']) . '</p><p><a href="' . e(abs_url('panel/pansiyon/p/bugun')) . '">Panelde onayla →</a></p>');
    }
}
public_header('Oda rezervasyonu', ['wide' => true]);
?>
<div class="hero"><h1>Konaklama</h1><p>Giriş <?= e(setting('pn_checkin', '14:00')) ?> · Çıkış <?= e(setting('pn_checkout', '12:00')) ?></p></div>
<?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
<?php if ($done): ?>
  <div class="card success"><div class="tick">✓</div><h2>Talebiniz alındı</h2><p>Rezervasyon no: <b style="color:var(--fig);font-size:20px"><?= e($done['code']) ?></b></p><p class="muted"><?= tr_date($done['check_in']) ?> → <?= tr_date($done['check_out']) ?> · <?= money($done['total']) ?></p><p class="muted">Onay e-postası <?= e($done['email']) ?> adresine gönderilecek.</p></div>
<?php else: ?>
  <form method="get" class="card row"><div><label>Giriş</label><input type="date" name="giris" min="<?= date('Y-m-d') ?>" value="<?= e($ci) ?>" required></div><div><label>Çıkış</label><input type="date" name="cikis" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($co) ?>" required></div><div style="flex:0"><button class="btn">Müsaitlik</button></div></form>
  <?php if (!$valid): ?><div class="alert alert-warn">Lütfen geçerli giriş ve çıkış tarihleri seçin.</div>
  <?php elseif (pn_nights($ci, $co) < $minN): ?><div class="alert alert-warn">En az <?= $minN ?> gece konaklama gerekir.</div>
  <?php else: $nights = pn_nights($ci, $co); ?>
  <div class="app-cards" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))">
  <?php foreach ($types as $t): $free = count(pn_free_rooms($ci, $co, $t['id'])); $price = pn_price($t['id'], $ci, $co); $sel = (int)post('type_id') === (int)$t['id']; ?>
    <div class="app-card" style="padding:0;overflow:hidden">
      <?php if ($t['image']): ?><img src="<?= e(img_url($t['image'])) ?>" alt="" style="width:100%;height:180px;object-fit:cover"><?php endif; ?>
      <div style="padding:18px;display:flex;flex-direction:column;gap:6px">
      <b style="font-size:17px"><?= e($t['name']) ?></b><p><?= e($t['features']) ?> · <?= (int)$t['capacity'] ?> kişi</p>
      <?php if ($t['description']): ?><p><?= e($t['description']) ?></p><?php endif; ?>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px"><span><b style="font-size:20px;color:var(--fig)"><?= money($price) ?></b><br><small class="muted"><?= $nights ?> gece</small></span>
      <?= $free ? '<button type="button" class="btn" onclick="document.getElementById(\'bkType\').value=' . (int)$t['id'] . ';document.getElementById(\'bkName\').textContent=' . e(json_encode($t['name'])) . ';document.getElementById(\'bkForm\').style.display=\'grid\';document.getElementById(\'bkForm\').scrollIntoView({behavior:\'smooth\'})">Seç</button>' : badge('Dolu', 'err') ?></div>
      <?php if ($free && $free <= 2): ?><small style="color:var(--warn);font-weight:700">Son <?= $free ?> oda!</small><?php endif; ?>
    </div></div>
  <?php endforeach; ?>
  </div>
  <form method="post" id="bkForm" class="card form-grid" style="margin-top:18px;display:<?= $errors ? 'grid' : 'none' ?>"><?= csrf_field() . honeypot_field() ?>
    <input type="hidden" name="act" value="book"><input type="hidden" name="type_id" id="bkType" value="<?= (int)post('type_id') ?>"><input type="hidden" name="check_in" value="<?= e($ci) ?>"><input type="hidden" name="check_out" value="<?= e($co) ?>">
    <div class="fg wide"><h2>Bilgileriniz · <span id="bkName"></span></h2><p class="muted" style="margin:0"><?= tr_date($ci) ?> → <?= tr_date($co) ?> (<?= $nights ?> gece)</p></div>
    <div class="fg"><label>Ad Soyad *</label><input type="text" name="guest_name" required value="<?= e(post('guest_name')) ?>"></div>
    <div class="fg"><label>Telefon *</label><input type="tel" name="phone" required value="<?= e(post('phone')) ?>"></div>
    <div class="fg"><label>E-posta *</label><input type="email" name="email" required value="<?= e(post('email')) ?>"></div>
    <div class="fg row" style="gap:10px"><div><label>Yetişkin</label><select name="adults"><?php for ($i = 1; $i <= 6; $i++): ?><option<?= (int)post('adults', 2) === $i ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div><div><label>Çocuk</label><select name="children"><?php for ($i = 0; $i <= 4; $i++): ?><option><?= $i ?></option><?php endfor; ?></select></div></div>
    <div class="fg wide"><label>Not</label><textarea name="note" rows="2"><?= e(post('note')) ?></textarea></div>
    <div class="fg wide"><p class="muted" style="margin:0 0 8px"><?= nl2br(e(setting('pn_policy'))) ?></p><label style="font-weight:500"><input type="checkbox" name="kvkk" value="1" required> Rezervasyon koşullarını ve kişisel verilerimin işlenmesini kabul ediyorum.</label></div>
    <div class="fg wide"><button class="btn lg block">Rezervasyon talebi gönder</button></div>
  </form>
  <?php endif; ?>
<?php endif;
public_footer();
