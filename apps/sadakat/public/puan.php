<?php
$mode = get('kayit') !== null ? 'kayit' : 'sorgu';
$res = null; $errors = []; $reg = null;
if (is_post()) {
    csrf_check();
    if (!honeypot_ok() || !rate_limit('sd', 8, 600)) $errors[] = 'Çok fazla deneme. Lütfen daha sonra tekrar deneyin.';
    elseif (post('act') === 'sorgu') {
        $ph = sd_norm_phone(post('phone'));
        $c = row('SELECT * FROM ' . tbl('sd_customers') . ' WHERE phone = ? AND card_no = ?', [$ph, trim((string)post('card'))]);
        if ($c) $res = $c; else $errors[] = 'Telefon ve kart numarası eşleşmedi.';
    } elseif (post('act') === 'kayit' && setting('sd_self_register', '1')) {
        $mode = 'kayit';
        $name = mb_substr(trim((string)post('name')), 0, 120); $ph = sd_norm_phone(post('phone')); $em = trim((string)post('email'));
        $bd = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)post('birthday')) ? post('birthday') : null;
        if (mb_strlen($name) < 3) $errors[] = 'Ad soyad girin.';
        if (strlen($ph) !== 10) $errors[] = 'Geçerli bir cep telefonu girin.';
        if ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) $errors[] = 'E-posta geçersiz.';
        if (!post('kvkk')) $errors[] = 'Aydınlatma metnini onaylamalısınız.';
        if (!$errors && val('SELECT COUNT(*) FROM ' . tbl('sd_customers') . ' WHERE phone = ?', [$ph])) $errors[] = 'Bu telefonla zaten üyeliğiniz var. Kart numaranızı kasadan öğrenebilirsiniz.';
        if (!$errors) {
            $id = db_insert('sd_customers', ['name' => $name, 'phone' => $ph, 'email' => $em, 'birthday' => $bd, 'card_no' => sd_new_card(), 'kvkk' => 1]);
            sd_welcome($id);
            $reg = db_find('sd_customers', $id);
            if ($em) send_mail($em, 'Sadakat kartınız hazır', mail_template('Hoş geldiniz!', '<p>Kart numaranız: <b style="font-size:20px">' . e($reg['card_no']) . '</b></p><p>Hoş geldin hediyesi olarak <b>' . (int)setting('sd_welcome', '50') . ' puan</b> hesabınıza eklendi. Her alışverişinizde kasada telefon numaranızı söyleyin.</p>'));
        }
    }
}
public_header('Sadakat programı');
?>
<div class="hero"><h1>Sadakat programı</h1><p>Her 100 TL'lik alışverişte <?= num(to_decimal(setting('sd_rate', '5'))) ?> puan kazanın, ödüllere dönüştürün.</p></div>
<?php if (setting('sd_self_register', '1')): ?><div class="tabs"><a class="<?= $mode === 'sorgu' ? 'on' : '' ?>" href="?">Puanımı sorgula</a><a class="<?= $mode === 'kayit' ? 'on' : '' ?>" href="?kayit">Üye ol</a></div><?php endif; ?>
<?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
<?php if ($reg): ?>
  <div class="card success"><div class="tick">✓</div><h2>Hoş geldiniz <?= e(explode(' ', $reg['name'])[0]) ?>!</h2><p>Kart numaranız</p><p style="font-size:30px;font-weight:800;letter-spacing:3px;color:var(--fig)"><?= e($reg['card_no']) ?></p><p class="muted"><?= (int)setting('sd_welcome', '50') ?> hoş geldin puanı hesabınıza eklendi. Ekran görüntüsü almayı unutmayın.</p></div>
<?php elseif ($res): $b = sd_balance($res['id']); $t = sd_tier(sd_spent($res['id'])); ?>
  <div class="card success"><h2><?= e($res['name']) ?></h2><p style="font-size:42px;font-weight:800;color:var(--fig);margin:0"><?= $b ?></p><p class="muted">puan · <?= e($t[1]) ?> üye</p></div>
  <div class="card"><h2>Ödüller</h2><?php foreach (rows('SELECT * FROM ' . tbl('sd_rewards') . ' WHERE active = 1 ORDER BY points_cost') as $r): ?>
    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed var(--line)"><span><?= e($r['name']) ?></span><?= $b >= $r['points_cost'] ? badge($r['points_cost'] . ' puan ✓', 'ok') : badge($r['points_cost'] . ' puan', 'muted') ?></div>
  <?php endforeach; ?><p class="muted" style="margin-bottom:0">Ödülünüzü kasada kart numaranızla kullanabilirsiniz.</p></div>
<?php elseif ($mode === 'kayit' && setting('sd_self_register', '1')): ?>
  <form method="post" class="card form-grid"><?= csrf_field() . honeypot_field() ?><input type="hidden" name="act" value="kayit">
    <div class="fg wide"><label>Ad Soyad *</label><input type="text" name="name" required value="<?= e(post('name')) ?>"></div>
    <div class="fg"><label>Cep telefonu *</label><input type="tel" name="phone" required placeholder="05xx xxx xx xx" value="<?= e(post('phone')) ?>"></div>
    <div class="fg"><label>Doğum günü</label><input type="date" name="birthday" value="<?= e(post('birthday')) ?>"><small>Doğum gününüze özel sürprizler için.</small></div>
    <div class="fg wide"><label>E-posta</label><input type="email" name="email" value="<?= e(post('email')) ?>"></div>
    <div class="fg wide"><label style="font-weight:500"><input type="checkbox" name="kvkk" value="1" required> Sadakat programı kapsamında kişisel verilerimin işlenmesini ve kampanya bilgilendirmesi almayı kabul ediyorum.</label></div>
    <div class="fg wide"><button class="btn lg block">Üye ol</button></div>
  </form>
<?php else: ?>
  <form method="post" class="card form-grid"><?= csrf_field() . honeypot_field() ?><input type="hidden" name="act" value="sorgu">
    <div class="fg"><label>Cep telefonu</label><input type="tel" name="phone" required></div>
    <div class="fg"><label>Kart numarası</label><input type="text" name="card" inputmode="numeric" required></div>
    <div class="fg wide"><button class="btn lg block">Sorgula</button></div>
  </form>
<?php endif;
public_footer();
