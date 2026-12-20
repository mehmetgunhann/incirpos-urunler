<?php
$locs = rows('SELECT * FROM ' . tbl('gb_locations') . ' WHERE active = 1 ORDER BY name');
$qs = rows('SELECT * FROM ' . tbl('gb_questions') . ' WHERE active = 1 ORDER BY sort, id');
$lid = (int)get('l', count($locs) === 1 ? $locs[0]['id'] : 0);
$done = null; $errors = [];
if (is_post()) {
    csrf_check();
    $lid = (int)post('location_id', $lid);
    $ans = [];
    foreach ($qs as $q) { $v = (int)($_POST['q'][$q['id']] ?? 0); if ($v >= 1 && $v <= 5) $ans[$q['id']] = $v; }
    if (!honeypot_ok()) $errors[] = 'Gönderim reddedildi.';
    if ($locs && !$lid) $errors[] = 'Şube seçin.';
    if (count($ans) < count($qs)) $errors[] = 'Lütfen tüm soruları puanlayın.';
    $email = trim((string)post('email'));
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-posta geçersiz.';
    if (!$errors && !rate_limit('gb', 3)) $errors[] = 'Kısa sürede çok fazla gönderim yaptınız.';
    if (!$errors) {
        $avg = $ans ? array_sum($ans) / count($ans) : 0;
        $d = ['location_id' => $lid ?: null, 'avg_score' => round($avg, 2), 'answers' => json_encode($ans), 'comment' => mb_substr(trim((string)post('comment')), 0, 2000), 'name' => mb_substr(trim((string)post('name')), 0, 120), 'phone' => mb_substr(trim((string)post('phone')), 0, 30), 'email' => $email, 'contact_ok' => post('contact_ok') ? 1 : 0, 'status' => 'yeni'];
        db_insert('gb_responses', $d);
        if ($avg <= to_decimal(setting('gb_alarm', '2,5'))) {
            $loc = $lid ? db_find('gb_locations', $lid) : null;
            $h = '<p><b>Ortalama: ★ ' . num($avg, 1) . '</b> · ' . e($loc['name'] ?? '') . '</p><ul>';
            foreach ($qs as $q) $h .= '<li>' . e($q['question']) . ': <b>' . (int)($ans[$q['id']] ?? 0) . '</b></li>';
            $h .= '</ul><p>' . nl2br(e($d['comment'])) . '</p><p>' . e($d['name'] . ' ' . $d['phone'] . ' ' . $d['email']) . ($d['contact_ok'] ? ' — <b>dönüş bekliyor</b>' : '') . '</p>';
            notify_admin('⚠ Düşük puanlı geri bildirim (★' . num($avg, 1) . ')', 'Düşük puanlı geri bildirim', $h);
        }
        $done = ['avg' => $avg, 'google' => ($lid && $avg >= to_decimal(setting('gb_google_min', '4,5'))) ? (db_find('gb_locations', $lid)['google_url'] ?? '') : ''];
    }
}
public_header(setting('gb_title', 'Bizi değerlendirin'));
if ($done): ?>
  <div class="card success"><div class="tick">♥</div><h2>Teşekkür ederiz!</h2><p class="muted">Görüşleriniz bize ulaştı.</p>
  <?php if ($done['google']): ?><p>Deneyiminizi Google'da da paylaşır mısınız? Diğer misafirlerimize çok yardımcı olur.</p><a class="btn lg" href="<?= e($done['google']) ?>" target="_blank" rel="noopener">★ Google'da değerlendir</a><?php endif; ?></div>
<?php else: ?>
  <div class="hero"><h1><?= e(setting('gb_title', 'Bizi değerlendirin')) ?></h1><p><?= e(setting('gb_intro')) ?></p></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="card"><?= csrf_field() . honeypot_field() ?>
    <?php if (count($locs) > 1): ?><div class="q-block"><label>Hangi şubemizdeydiniz?</label><div class="chips"><?php foreach ($locs as $l): ?><label><input type="radio" name="location_id" value="<?= (int)$l['id'] ?>"<?= $lid == $l['id'] ? ' checked' : '' ?> required><span><?= e($l['name']) ?></span></label><?php endforeach; ?></div></div>
    <?php else: ?><input type="hidden" name="location_id" value="<?= (int)$lid ?>"><?php endif; ?>
    <?php foreach ($qs as $q): $cur = (int)($_POST['q'][$q['id']] ?? 0); ?>
      <div class="q-block"><label><?= e($q['question']) ?></label><div class="stars">
      <?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" id="q<?= $q['id'] ?>_<?= $s ?>" name="q[<?= (int)$q['id'] ?>]" value="<?= $s ?>"<?= $cur === $s ? ' checked' : '' ?>><label for="q<?= $q['id'] ?>_<?= $s ?>" title="<?= $s ?>">★</label><?php endfor; ?>
      </div></div>
    <?php endforeach; ?>
    <div class="q-block"><label>Eklemek istedikleriniz</label><textarea name="comment" rows="3"><?= e(post('comment')) ?></textarea></div>
    <div class="q-block form-grid" style="gap:12px">
      <div class="fg"><label>Adınız (isteğe bağlı)</label><input type="text" name="name" value="<?= e(post('name')) ?>"></div>
      <div class="fg"><label>Telefon (isteğe bağlı)</label><input type="tel" name="phone" value="<?= e(post('phone')) ?>"></div>
      <div class="fg wide"><label>E-posta (isteğe bağlı)</label><input type="email" name="email" value="<?= e(post('email')) ?>"></div>
      <div class="fg wide"><label style="font-weight:500"><input type="checkbox" name="contact_ok" value="1"> Benimle iletişime geçebilirsiniz (iletişim bilgilerim yalnızca bu amaçla kullanılır).</label></div>
    </div>
    <button class="btn lg block">Gönder</button>
  </form>
<?php endif;
public_footer();
