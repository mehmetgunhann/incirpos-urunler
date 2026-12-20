<?php
require_once __DIR__ . '/../lib.php';
$deps = rows('SELECT * FROM ' . tbl('tl_departments') . ' ORDER BY name');
$done = null; $errors = [];
$cats = app_def('talep')['entities']['tasks']['fields']['category']['options'];
if (setting('tl_public', '1') && is_post()) {
    csrf_check();
    $pin = setting('tl_pin', '');
    if (!honeypot_ok()) $errors[] = 'Gönderim reddedildi.';
    if ($pin !== '' && !hash_equals($pin, (string)post('pin'))) $errors[] = 'Erişim kodu hatalı.';
    $d = ['title' => mb_substr(trim((string)post('title')), 0, 200), 'description' => mb_substr(trim((string)post('description')), 0, 4000), 'requester' => mb_substr(trim((string)post('requester')), 0, 120), 'location' => mb_substr(trim((string)post('location')), 0, 120), 'department_id' => (int)post('department_id') ?: null, 'category' => isset($cats[post('category')]) ? post('category') : 'diger', 'priority' => in_array(post('priority'), ['normal', 'yuksek', 'acil'], true) ? post('priority') : 'normal', 'status' => 'yeni'];
    if (mb_strlen($d['title']) < 3) $errors[] = 'Kısa bir başlık yazın.';
    if (mb_strlen($d['requester']) < 2) $errors[] = 'Adınızı yazın.';
    if (!$errors && !rate_limit('tl', 6)) $errors[] = 'Çok fazla gönderim yaptınız.';
    if (!$errors) {
        $img = upload_image('image'); if ($img) $d['image'] = $img;
        $id = db_insert('tl_tasks', $d);
        $ent = app_def('talep')['entities']['tasks'];
        call_user_func($ent['after_save'], $id, $d, true);
        $t = db_find('tl_tasks', $id);
        $dep = $t['department_id'] ? db_find('tl_departments', $t['department_id']) : null;
        $html = '<p><b>' . e($t['title']) . '</b> (' . e($t['code']) . ')</p><p>' . nl2br(e($t['description'])) . '</p><p>Talep eden: ' . e($t['requester']) . ' · ' . e($t['location']) . ' · Öncelik: ' . e($t['priority']) . '</p><p><a href="' . e(abs_url('panel/talep/p/detay?id=' . $id)) . '">Panelde aç →</a></p>';
        if ($dep && $dep['email']) send_mail($dep['email'], 'Yeni talep: ' . $t['title'], mail_template('Yeni talep', $html));
        else notify_admin('Yeni talep: ' . $t['title'], 'Yeni talep', $html);
        $done = $t;
    }
}
public_header('Talep bildir');
if (!setting('tl_public', '1')): ?>
  <div class="card success"><h2>Form kapalı</h2><p class="muted">Talepler yalnızca panelden girilebilir.</p></div>
<?php elseif ($done): ?>
  <div class="card success"><div class="tick">✓</div><h2>Talebiniz alındı</h2><p>Takip numaranız: <b style="color:var(--fig);font-size:20px"><?= e($done['code']) ?></b></p><a class="btn ghost" href="<?= e(url('talep')) ?>">Yeni talep</a></div>
<?php else: ?>
  <div class="hero"><h1>Talep / arıza bildir</h1><p>Arıza, bakım, malzeme ihtiyacı veya görev taleplerinizi iletin.</p></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="card form-grid"><?= csrf_field() . honeypot_field() ?>
    <div class="fg wide"><label>Konu *</label><input type="text" name="title" value="<?= e(post('title')) ?>" required placeholder="Ör. Soğuk oda kapısı kapanmıyor"></div>
    <div class="fg"><label>Tür</label><select name="category"><?php foreach ($cats as $k => $v): ?><option value="<?= $k ?>"<?= post('category') === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label>Departman</label><select name="department_id"><option value="">Bilmiyorum</option><?php foreach ($deps as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="fg"><label>Aciliyet</label><div class="chips"><label><input type="radio" name="priority" value="normal" checked><span>Normal</span></label><label><input type="radio" name="priority" value="yuksek"><span>Yüksek</span></label><label><input type="radio" name="priority" value="acil"><span>Acil</span></label></div></div>
    <div class="fg"><label>Yer / şube</label><input type="text" name="location" value="<?= e(post('location')) ?>"></div>
    <div class="fg wide"><label>Açıklama</label><textarea name="description" rows="4"><?= e(post('description')) ?></textarea></div>
    <div class="fg"><label>Fotoğraf</label><input type="file" name="image" accept="image/*" capture="environment"></div>
    <div class="fg"><label>Adınız *</label><input type="text" name="requester" value="<?= e(post('requester')) ?>" required></div>
    <?php if (setting('tl_pin', '') !== ''): ?><div class="fg"><label>Erişim kodu *</label><input type="password" name="pin" inputmode="numeric" required></div><?php endif; ?>
    <div class="fg wide"><button class="btn lg block">Gönder</button></div>
  </form>
<?php endif;
public_footer();
