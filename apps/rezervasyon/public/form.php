<?php
require_once __DIR__ . '/../lib.php';
$locs = rows('SELECT * FROM ' . tbl('rz_locations') . ' WHERE active = 1 ORDER BY sort, name');
$done = null; $errors = [];
if (is_post() && setting('rz_open', '1')) {
    csrf_check();
    $d = [
        'location_id' => (int)post('location_id') ?: null, 'res_date' => (string)post('res_date'), 'res_time' => (string)post('res_time'),
        'guests' => (int)post('guests'), 'area_id' => (int)post('area_id') ?: null, 'name' => mb_substr(trim((string)post('name')), 0, 120),
        'phone' => mb_substr(trim((string)post('phone')), 0, 30), 'email' => mb_substr(trim((string)post('email')), 0, 150),
        'occasion' => in_array(post('occasion'), ['dogum', 'yildonumu', 'is', 'evlilik', 'diger'], true) ? post('occasion') : null,
        'note' => mb_substr(trim((string)post('note')), 0, 1000),
    ];
    $maxDay = date('Y-m-d', strtotime('+' . (int)setting('rz_days_ahead', '60') . ' days'));
    if (!honeypot_ok()) $errors[] = 'Gönderim reddedildi.';
    if ($locs && !$d['location_id']) $errors[] = 'Şube seçin.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['res_date']) || $d['res_date'] < date('Y-m-d') || $d['res_date'] > $maxDay) $errors[] = 'Geçerli bir tarih seçin.';
    if (!in_array($d['res_time'], rz_slots(), true)) $errors[] = 'Geçerli bir saat seçin.';
    if ($d['res_date'] === date('Y-m-d') && $d['res_time'] <= date('H:i')) $errors[] = 'Geçmiş bir saat seçilemez.';
    if ($d['guests'] < 1 || $d['guests'] > (int)setting('rz_max_guests', '20')) $errors[] = 'Kişi sayısı 1 ile ' . (int)setting('rz_max_guests', '20') . ' arasında olmalı. Daha kalabalık gruplar için lütfen arayın.';
    if (mb_strlen($d['name']) < 3) $errors[] = 'Ad soyad girin.';
    if (strlen(preg_replace('/\D/', '', $d['phone'])) < 10) $errors[] = 'Geçerli bir telefon girin.';
    if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-posta geçersiz.';
    if (!post('kvkk')) $errors[] = 'Kişisel verilerin işlenmesine onay vermelisiniz.';
    if (!$errors && $d['location_id']) {
        $loc = db_find('rz_locations', $d['location_id']);
        if (!$loc || !$loc['active']) $errors[] = 'Şube bulunamadı.';
        elseif ($loc['capacity'] > 0) {
            $used = (int)val('SELECT COALESCE(SUM(guests),0) FROM ' . tbl('rz_reservations') . " WHERE location_id = ? AND res_date = ? AND res_time = ? AND status IN ('bekliyor','onaylandi')", [$d['location_id'], $d['res_date'], $d['res_time'] . ':00']);
            if ($used + $d['guests'] > $loc['capacity']) $errors[] = 'Seçtiğiniz saat dolu. Lütfen başka bir saat seçin.';
        }
    }
    if (!$errors && !rate_limit('rz', 4)) $errors[] = 'Çok fazla deneme yaptınız. Lütfen daha sonra tekrar deneyin.';
    if (!$errors) {
        $d['code'] = gen_code(6); $d['source'] = 'web';
        $d['status'] = setting('rz_auto_confirm', '0') ? 'onaylandi' : 'bekliyor';
        $id = db_insert('rz_reservations', $d);
        $r = db_find('rz_reservations', $id);
        rz_mail_customer($r, $r['status'] === 'onaylandi' ? 'Rezervasyonunuz onaylandı' : 'Rezervasyon talebiniz alındı', $r['status'] === 'onaylandi' ? 'Rezervasyonunuz onaylanmıştır. Sizi ağırlamayı sabırsızlıkla bekliyoruz.' : 'Talebiniz bize ulaştı; onaylandığında size ayrıca bilgi vereceğiz.');
        $locName = $d['location_id'] ? db_find('rz_locations', $d['location_id'])['name'] : '';
        notify_admin('Yeni rezervasyon: ' . $d['name'] . ' (' . $d['guests'] . ' kişi)', 'Yeni online rezervasyon', '<p><b>' . e($d['name']) . '</b> · ' . e($d['phone']) . '<br>' . e($locName) . ' · ' . tr_date($d['res_date']) . ' ' . e($d['res_time']) . ' · ' . (int)$d['guests'] . ' kişi</p><p>' . nl2br(e($d['note'])) . '</p><p><a href="' . e(abs_url('panel/rezervasyon/p/bugun?tarih=' . $d['res_date'])) . '">Panelde aç →</a></p>');
        $done = $r;
    }
}
public_header('Rezervasyon');
if ($done): ?>
  <div class="card success"><div class="tick">✓</div><h2><?= $done['status'] === 'onaylandi' ? 'Rezervasyonunuz onaylandı' : 'Talebiniz alındı' ?></h2>
  <p>Rezervasyon kodunuz: <b style="font-size:20px;color:var(--fig)"><?= e($done['code']) ?></b></p>
  <p class="muted"><?= tr_date($done['res_date']) ?> · <?= hm($done['res_time']) ?> · <?= (int)$done['guests'] ?> kişi</p>
  <a class="btn ghost" href="<?= e(url('rezervasyon')) ?>">Yeni rezervasyon</a></div>
<?php elseif (!setting('rz_open', '1')): ?>
  <div class="card success"><h2>Online rezervasyon şu an kapalı</h2><p class="muted">Lütfen bizi arayın<?= setting('firm_phone') ? ': <a href="tel:' . e(setting('firm_phone')) . '">' . e(setting('firm_phone')) . '</a>' : '' ?>.</p></div>
<?php else:
  $areas = rows('SELECT * FROM ' . tbl('rz_areas') . ' WHERE active = 1 ORDER BY name');
  $selLoc = (int)post('location_id', count($locs) === 1 ? $locs[0]['id'] : 0); ?>
  <div class="hero"><h1>Masanızı ayırın</h1><p><?= e(setting('rz_note')) ?></p></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="card form-grid"><?= csrf_field() . honeypot_field() ?>
    <?php if ($locs): ?><div class="fg wide"><label>Şube *</label><div class="chips">
      <?php foreach ($locs as $l): ?><label><input type="radio" name="location_id" value="<?= (int)$l['id'] ?>"<?= $selLoc == $l['id'] ? ' checked' : '' ?> required><span><?= e($l['name']) ?></span></label><?php endforeach; ?>
    </div></div><?php endif; ?>
    <div class="fg"><label>Tarih *</label><input type="date" name="res_date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . (int)setting('rz_days_ahead', '60') . ' days')) ?>" value="<?= e(post('res_date', date('Y-m-d'))) ?>" required></div>
    <div class="fg"><label>Saat *</label><select name="res_time" required><option value="">Seçin</option><?php foreach (rz_slots() as $s): ?><option<?= post('res_time') === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label>Kişi sayısı *</label><select name="guests"><?php for ($i = 1; $i <= (int)setting('rz_max_guests', '20'); $i++): ?><option<?= (int)post('guests', 2) === $i ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
    <?php if ($areas): ?><div class="fg"><label>Oturma alanı</label><select name="area_id"><option value="">Fark etmez</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>"<?= (int)post('area_id') === (int)$a['id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div><?php else: ?><div class="fg"></div><?php endif; ?>
    <div class="fg"><label>Ad Soyad *</label><input type="text" name="name" value="<?= e(post('name')) ?>" required autocomplete="name"></div>
    <div class="fg"><label>Telefon *</label><input type="tel" name="phone" value="<?= e(post('phone')) ?>" required autocomplete="tel" placeholder="05xx xxx xx xx"></div>
    <div class="fg"><label>E-posta</label><input type="email" name="email" value="<?= e(post('email')) ?>" autocomplete="email"><small>Onay bilgisi için.</small></div>
    <div class="fg"><label>Özel gün</label><select name="occasion"><option value="">Yok</option><option value="dogum">Doğum günü</option><option value="yildonumu">Yıl dönümü</option><option value="is">İş yemeği</option><option value="evlilik">Evlilik teklifi</option><option value="diger">Diğer</option></select></div>
    <div class="fg wide"><label>Notunuz</label><textarea name="note" rows="2" placeholder="Bebek sandalyesi, alerji, masa tercihi…"><?= e(post('note')) ?></textarea></div>
    <div class="fg wide"><label style="font-weight:500"><input type="checkbox" name="kvkk" value="1" required> Rezervasyonumun yönetilmesi amacıyla kişisel verilerimin işlenmesini kabul ediyorum (KVKK).</label></div>
    <div class="fg wide"><button class="btn lg block">Rezervasyon yap</button></div>
  </form>
<?php endif;
public_footer();
