<?php
$u = current_user();
if (is_post()) {
    csrf_check();
    $name = trim((string)post('name')); $email = trim((string)post('email'));
    $data = ['name' => $name ?: $u['name'], 'email' => $email, 'updated_at' => date('Y-m-d H:i:s')];
    $p1 = (string)post('password'); $p2 = (string)post('password2');
    if ($p1 !== '') {
        if (strlen($p1) < 8) { flash('err', 'Şifre en az 8 karakter olmalı.'); redirect('panel/profil'); }
        if ($p1 !== $p2) { flash('err', 'Şifreler eşleşmiyor.'); redirect('panel/profil'); }
        if (!password_verify((string)post('current'), $u['password'])) { flash('err', 'Mevcut şifre hatalı.'); redirect('panel/profil'); }
        $data['password'] = password_hash($p1, PASSWORD_DEFAULT);
    }
    db_update('users', $data, $u['id']);
    flash('ok', 'Profil güncellendi.');
    redirect('panel/profil');
}
panel_header('Profilim');
?>
<div class="page-head"><h1>Profilim</h1></div>
<form method="post" class="card form-grid"><?= csrf_field() ?>
<div class="fg"><label>Ad Soyad</label><input type="text" name="name" value="<?= e($u['name']) ?>" required></div>
<div class="fg"><label>E-posta</label><input type="email" name="email" value="<?= e($u['email']) ?>"></div>
<div class="fg"><label>Mevcut şifre</label><input type="password" name="current" autocomplete="current-password"></div>
<div class="fg"></div>
<div class="fg"><label>Yeni şifre</label><input type="password" name="password" autocomplete="new-password"><small>Değiştirmeyecekseniz boş bırakın.</small></div>
<div class="fg"><label>Yeni şifre (tekrar)</label><input type="password" name="password2" autocomplete="new-password"></div>
<div class="fg wide actions"><button class="btn">Kaydet</button></div></form>
<?php panel_footer();
