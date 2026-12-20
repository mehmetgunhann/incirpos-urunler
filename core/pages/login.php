<?php
if (current_user()) redirect('panel');
$err = '';
if (is_post()) {
    csrf_check();
    $r = attempt_login((string)post('username'), (string)post('password'));
    if ($r === true) { $b = $_SESSION['_back'] ?? ''; unset($_SESSION['_back']); redirect(safe_back($b, 'panel')); }
    $err = $r;
}
$firm = setting('firm_name', 'İncirPos');
$logo = setting('firm_logo');
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Giriş · <?= e($firm) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>"><link rel="icon" href="<?= e(asset('logo.svg')) ?>"></head>
<body><div class="auth"><form class="auth-box" method="post">
<div class="brand"><?= $logo ? '<img src="' . e(img_url($logo)) . '" alt="">' : fig_logo(40) ?><span><b><?= e($firm) ?></b><small>Yönetim paneli</small></span></div>
<?= csrf_field() ?>
<?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
<div class="fg"><label>Kullanıcı adı veya e-posta</label><input type="text" name="username" value="<?= e(post('username')) ?>" required autofocus autocomplete="username"></div>
<div class="fg"><label>Şifre</label><input type="password" name="password" required autocomplete="current-password"></div>
<button class="btn block lg">Giriş yap</button>
<p class="muted" style="text-align:center;margin:16px 0 0;font-size:12.5px"><a href="<?= e(url('')) ?>">← Ana sayfa</a></p>
</form></div></body></html>
