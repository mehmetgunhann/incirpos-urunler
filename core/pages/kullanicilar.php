<?php
require_admin();
$act = $seg[2] ?? '';
$id = (int)($seg[3] ?? 0);
$me = current_user();
if ($act === 'sil' && is_post()) {
    csrf_check();
    if ($id !== (int)$me['id']) { db_delete('users', $id); flash('ok', 'Kullanıcı silindi.'); }
    else flash('err', 'Kendi hesabınızı silemezsiniz.');
    redirect('panel/kullanicilar');
}
if ($act === 'yeni' || $act === 'duzenle') {
    $u = $act === 'duzenle' ? db_find('users', $id) : ['name' => '', 'username' => '', 'email' => '', 'role' => 'personel', 'apps' => '', 'active' => 1];
    if (!$u) redirect('panel/kullanicilar');
    $err = [];
    if (is_post()) {
        csrf_check();
        $d = [
            'name' => trim((string)post('name')), 'username' => strtolower(trim((string)post('username'))), 'email' => trim((string)post('email')),
            'role' => post('role') === 'admin' ? 'admin' : 'personel', 'apps' => implode(',', array_intersect((array)post('apps', []), array_keys(installed_apps()))),
            'active' => post('active') ? 1 : 0,
        ];
        if ($act === 'duzenle' && $id === (int)$me['id']) { $d['role'] = 'admin'; $d['active'] = 1; }
        if ($d['name'] === '' || $d['username'] === '') $err[] = 'Ad ve kullanıcı adı zorunlu.';
        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $d['username'])) $err[] = 'Kullanıcı adı 3-40 karakter; harf, rakam, nokta, tire içerebilir.';
        if (val('SELECT COUNT(*) FROM ' . tbl('users') . ' WHERE username = ? AND id <> ?', [$d['username'], $id])) $err[] = 'Bu kullanıcı adı kullanılıyor.';
        $pw = (string)post('password');
        if ($act === 'yeni' && strlen($pw) < 8) $err[] = 'Şifre en az 8 karakter olmalı.';
        if ($act === 'duzenle' && $pw !== '' && strlen($pw) < 8) $err[] = 'Şifre en az 8 karakter olmalı.';
        if ($pw !== '') $d['password'] = password_hash($pw, PASSWORD_DEFAULT);
        if (!$err) {
            if ($act === 'yeni') db_insert('users', $d); else { $d['updated_at'] = date('Y-m-d H:i:s'); db_update('users', $d, $id); }
            flash('ok', 'Kullanıcı kaydedildi.');
            redirect('panel/kullanicilar');
        }
        $u = array_merge($u, $d);
    }
    panel_header($act === 'yeni' ? 'Yeni kullanıcı' : 'Kullanıcı düzenle');
    echo '<div class="page-head"><h1>' . ($act === 'yeni' ? 'Yeni kullanıcı' : e($u['name'])) . '</h1><a class="btn ghost" href="' . e(url('panel/kullanicilar')) . '">← Kullanıcılar</a></div>';
    foreach ($err as $x) echo '<div class="alert alert-err">' . e($x) . '</div>';
    $ua = explode(',', (string)$u['apps']);
    ?>
    <form method="post" class="card form-grid"><?= csrf_field() ?>
    <div class="fg"><label>Ad Soyad *</label><input type="text" name="name" value="<?= e($u['name']) ?>" required></div>
    <div class="fg"><label>Kullanıcı adı *</label><input type="text" name="username" value="<?= e($u['username']) ?>" required autocomplete="off"></div>
    <div class="fg"><label>E-posta</label><input type="email" name="email" value="<?= e($u['email']) ?>"></div>
    <div class="fg"><label>Şifre <?= $act === 'yeni' ? '*' : '' ?></label><input type="password" name="password" autocomplete="new-password"><small><?= $act === 'yeni' ? 'En az 8 karakter.' : 'Değiştirmeyecekseniz boş bırakın.' ?></small></div>
    <div class="fg"><label>Rol</label><select name="role"><option value="personel">Personel (seçili uygulamalar)</option><option value="admin"<?= $u['role'] === 'admin' ? ' selected' : '' ?>>Yönetici (tüm yetkiler)</option></select></div>
    <div class="fg"><label>Aktif</label><label class="switch"><input type="checkbox" name="active" value="1"<?= $u['active'] ? ' checked' : '' ?>><span></span></label></div>
    <div class="fg wide"><label>Erişebileceği uygulamalar (personel rolü için)</label><div class="chips">
    <?php foreach (installed_apps() as $s => $a): ?><label><input type="checkbox" name="apps[]" value="<?= e($s) ?>"<?= in_array($s, $ua, true) ? ' checked' : '' ?>><span><?= e($a['name']) ?></span></label><?php endforeach; ?>
    </div></div>
    <div class="fg wide actions"><button class="btn">Kaydet</button></div></form>
    <?php
    panel_footer(); exit;
}
panel_header('Kullanıcılar');
$list = rows('SELECT * FROM ' . tbl('users') . ' ORDER BY role, name');
$reg = installed_apps();
echo '<div class="page-head"><h1>Kullanıcılar <small>' . count($list) . '</small></h1><a class="btn" href="' . e(url('panel/kullanicilar/yeni')) . '">' . icon('plus', 16) . ' Yeni kullanıcı</a></div>';
echo '<div class="card table-wrap"><table class="tbl"><thead><tr><th>Ad Soyad</th><th>Kullanıcı adı</th><th>Rol</th><th>Uygulamalar</th><th>Son giriş</th><th>Durum</th><th class="r">İşlem</th></tr></thead><tbody>';
foreach ($list as $u) {
    $names = [];
    foreach (array_filter(explode(',', (string)$u['apps'])) as $s) if (isset($reg[$s])) $names[] = $reg[$s]['name'];
    echo '<tr><td><b>' . e($u['name']) . '</b><br><small class="muted">' . e($u['email']) . '</small></td><td>' . e($u['username']) . '</td><td>' . ($u['role'] === 'admin' ? badge('Yönetici', 'fig') : badge('Personel', '')) . '</td><td><small>' . ($u['role'] === 'admin' ? 'Tümü' : e(implode(', ', $names) ?: '—')) . '</small></td><td class="nowrap">' . tr_datetime($u['last_login']) . '</td><td>' . ($u['active'] ? badge('Aktif', 'ok') : badge('Pasif', 'muted')) . '</td><td class="r nowrap">';
    echo '<a class="ibtn" href="' . e(url('panel/kullanicilar/duzenle/' . $u['id'])) . '">' . icon('edit', 16) . '</a> ';
    if ($u['id'] != $me['id']) echo '<form method="post" class="inline" action="' . e(url('panel/kullanicilar/sil/' . $u['id'])) . '" onsubmit="return confirm(\'Kullanıcı silinsin mi?\')">' . csrf_field() . '<button class="ibtn danger">' . icon('trash', 16) . '</button></form>';
    echo '</td></tr>';
}
echo '</tbody></table></div>';
panel_footer();
