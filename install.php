<?php
/**
 * İncirPos Ürünleri - Kurulum Sihirbazı
 * Adımlar: Gereksinimler → İşletme & alan adı → MySQL → SMTP → Uygulama seçimi → Yönetici → Kurulum
 */
require __DIR__ . '/core/bootstrap.php';
session_name('incirpos_setup');
session_start();
date_default_timezone_set('Europe/Istanbul');

if (incir_is_installed() && empty($_SESSION['wiz']['done'])) {
    echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/app.css"><div class="auth"><div class="auth-box"><h2>Kurulum tamamlanmış</h2><p class="muted">İncirPos Ürünleri zaten kurulu. Yeniden kurmak için <code>config/installed.lock</code> dosyasını silin.</p><a class="btn block" href="./">Siteye git</a></div></div>';
    exit;
}

$W = &$_SESSION['wiz'];
if (!is_array($W)) $W = ['step' => 1];
$SETTINGS = ['firm_name' => $W['site']['firm_name'] ?? 'İncirPos'];
$step = (int)($_GET['adim'] ?? $W['step']);
if ($step > $W['step']) $step = $W['step'];
$errors = []; $notice = '';

function wiz_go($n) { global $W; $W['step'] = max($W['step'], $n); header('Location: install.php?adim=' . $n); exit; }
function wv($group, $k, $d = '') { global $W; return e($W[$group][$k] ?? $d); }

/* ---------- Gereksinimler ---------- */
$req = [
    'PHP 7.4 veya üzeri' => version_compare(PHP_VERSION, '7.4.0', '>='),
    'PDO MySQL eklentisi' => extension_loaded('pdo_mysql'),
    'mbstring eklentisi' => extension_loaded('mbstring'),
    'OpenSSL eklentisi (SMTP için)' => extension_loaded('openssl'),
    'JSON eklentisi' => function_exists('json_encode'),
    'config/ klasörü yazılabilir' => is_writable(ROOT . '/config'),
    'uploads/ klasörü yazılabilir' => is_writable(ROOT . '/uploads'),
];
$reqOk = !in_array(false, $req, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['wiz_csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) { $errors[] = 'Oturum süresi doldu, tekrar deneyin.'; }
    elseif ($step === 1) { if ($reqOk) wiz_go(2); $errors[] = 'Lütfen eksik gereksinimleri giderin.'; }
    elseif ($step === 2) {
        $s = [
            'firm_name' => trim((string)post('firm_name')), 'site_url' => rtrim(trim((string)post('site_url')), '/'),
            'firm_phone' => trim((string)post('firm_phone')), 'firm_email' => trim((string)post('firm_email')),
            'timezone' => in_array(post('timezone'), timezone_identifiers_list(), true) ? post('timezone') : 'Europe/Istanbul',
        ];
        $W['site'] = $s;
        if ($s['firm_name'] === '') $errors[] = 'İşletme adı zorunlu.';
        if (!preg_match('~^https?://[^\s/$.?#].[^\s]*$~i', $s['site_url'])) $errors[] = 'Alan adını http:// veya https:// ile birlikte yazın (ör. https://restoranim.com).';
        if ($s['firm_email'] && !filter_var($s['firm_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-posta geçersiz.';
        if (!$errors) wiz_go(3);
    }
    elseif ($step === 3) {
        $d = ['host' => trim((string)post('db_host')) ?: 'localhost', 'port' => (int)post('db_port') ?: 3306, 'name' => trim((string)post('db_name')), 'user' => trim((string)post('db_user')), 'pass' => (string)post('db_pass'), 'prefix' => preg_replace('/[^a-z0-9_]/i', '', (string)post('db_prefix'))];
        $W['db'] = $d;
        if (!$d['name'] || !$d['user']) $errors[] = 'Veritabanı adı ve kullanıcı adı zorunlu.';
        else {
            try {
                $pdo = db_connect($d);
                $ver = $pdo->query('SELECT VERSION()')->fetchColumn();
                $pdo->exec('CREATE TABLE IF NOT EXISTS `' . $d['prefix'] . '__incir_test` (id INT)');
                $pdo->exec('DROP TABLE `' . $d['prefix'] . '__incir_test`');
                $existing = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . $d['prefix'] . "users'")->fetchColumn();
                $W['db_info'] = 'Bağlantı başarılı (MySQL ' . $ver . ').' . ($existing ? ' Uyarı: bu önekle daha önce kurulum yapılmış; mevcut tablolar korunur.' : '');
                wiz_go(4);
            } catch (Exception $ex) {
                $errors[] = 'Veritabanına bağlanılamadı: ' . $ex->getMessage();
            }
        }
    }
    elseif ($step === 4) {
        $m = ['mode' => in_array(post('mail_mode'), ['smtp', 'php', 'off'], true) ? post('mail_mode') : 'smtp', 'host' => trim((string)post('smtp_host')), 'port' => trim((string)post('smtp_port')) ?: '465', 'enc' => in_array(post('smtp_enc'), ['ssl', 'tls', 'none'], true) ? post('smtp_enc') : 'ssl', 'user' => trim((string)post('smtp_user')), 'pass' => (string)post('smtp_pass') !== '' ? (string)post('smtp_pass') : ($W['mail']['pass'] ?? ''), 'from' => trim((string)post('smtp_from')), 'from_name' => trim((string)post('smtp_from_name')) ?: ($W['site']['firm_name'] ?? 'İncirPos'), 'verify' => post('smtp_verify') ? '1' : '0'];
        $W['mail'] = $m;
        if ($m['mode'] === 'smtp' && (!$m['host'] || !filter_var($m['from'], FILTER_VALIDATE_EMAIL))) $errors[] = 'SMTP için sunucu ve geçerli gönderen adresi zorunlu (ya da "Şimdilik kapalı" seçin).';
        if (!$errors && post('act') === 'test' && $m['mode'] === 'smtp') {
            $to = trim((string)post('test_to'));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) $errors[] = 'Test için geçerli bir alıcı adresi girin.';
            elseif (smtp_send($m, $to, 'İncirPos kurulum testi', mail_template('SMTP ayarları çalışıyor', '<p>Kurulum sihirbazından gönderilen test e-postasıdır.</p>'), $err)) $notice = 'Test e-postası ' . $to . ' adresine gönderildi. Kutunuzu kontrol edip devam edin.';
            else $errors[] = $err;
        } elseif (!$errors) wiz_go(5);
    }
    elseif ($step === 5) {
        $sel = array_values(array_intersect((array)($_POST['apps'] ?? []), array_keys(app_registry())));
        $W['apps'] = $sel; $W['seed'] = !empty($_POST['seed']);
        if (!$sel) $errors[] = 'En az bir uygulama seçin.';
        else wiz_go(6);
    }
    elseif ($step === 6) {
        $a = ['name' => trim((string)post('name')), 'username' => strtolower(trim((string)post('username'))), 'email' => trim((string)post('email'))];
        $W['admin'] = $a;
        $pw = (string)post('password');
        if (!$a['name'] || !preg_match('/^[a-z0-9._-]{3,40}$/', $a['username'])) $errors[] = 'Ad ve geçerli bir kullanıcı adı girin (3-40 karakter: harf, rakam, . _ -).';
        if (strlen($pw) < 8) $errors[] = 'Şifre en az 8 karakter olmalı.';
        if ($pw !== (string)post('password2')) $errors[] = 'Şifreler eşleşmiyor.';
        if ($a['email'] && !filter_var($a['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-posta geçersiz.';
        if (!$errors) {
            /* ----- KURULUM ----- */
            try {
                $CONFIG = ['site_url' => $W['site']['site_url'], 'timezone' => $W['site']['timezone'], 'db' => $W['db'], 'debug' => false, 'key' => bin2hex(random_bytes(16))];
                date_default_timezone_set($CONFIG['timezone']);
                $SETTINGS = null;
                core_install();
                $st = [
                    'firm_name' => $W['site']['firm_name'], 'firm_phone' => $W['site']['firm_phone'], 'firm_email' => $W['site']['firm_email'],
                    'report_email' => $W['site']['firm_email'] ?: $a['email'],
                    'mail_mode' => $W['mail']['mode'], 'smtp_host' => $W['mail']['host'], 'smtp_port' => $W['mail']['port'], 'smtp_enc' => $W['mail']['enc'],
                    'smtp_user' => $W['mail']['user'], 'smtp_pass' => $W['mail']['pass'], 'smtp_from' => $W['mail']['from'], 'smtp_from_name' => $W['mail']['from_name'], 'smtp_verify' => $W['mail']['verify'],
                ];
                foreach ($st as $k => $v) set_setting($k, $v);
                foreach ($W['apps'] as $slug) install_app($slug, $W['seed']);
                $exists = row('SELECT id FROM ' . tbl('users') . ' WHERE username = ?', [$a['username']]);
                $ud = ['name' => $a['name'], 'username' => $a['username'], 'email' => $a['email'], 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'apps' => '', 'active' => 1];
                if ($exists) db_update('users', $ud, $exists['id']); else db_insert('users', $ud);
                $php = "<?php\n/* İncirPos Ürünleri yapılandırması — " . date('d.m.Y H:i') . " tarihinde kurulum sihirbazı tarafından oluşturuldu. */\nreturn " . var_export($CONFIG, true) . ";\n";
                if (file_put_contents(ROOT . '/config/config.php', $php) === false) throw new Exception('config/config.php yazılamadı. Klasör izinlerini (755) kontrol edin.');
                @chmod(ROOT . '/config/config.php', 0640);
                file_put_contents(ROOT . '/config/installed.lock', date('c'));
                $W['done'] = true;
                if ($a['email'] && $W['mail']['mode'] !== 'off') {
                    @send_mail($a['email'], 'İncirPos kurulumu tamamlandı', mail_template('Kurulum tamamlandı', '<p>Merhaba ' . e($a['name']) . ',</p><p>' . e($W['site']['firm_name']) . ' için İncirPos Ürünleri kuruldu.</p><p><b>Panel:</b> <a href="' . e($CONFIG['site_url']) . '/giris">' . e($CONFIG['site_url']) . '/giris</a><br><b>Kullanıcı adı:</b> ' . e($a['username']) . '</p>'));
                }
                $W['step'] = 7;
                header('Location: install.php?adim=7'); exit;
            } catch (Exception $ex) {
                $errors[] = 'Kurulum hatası: ' . $ex->getMessage();
            }
        }
    }
}
$_SESSION['wiz_csrf'] = $_SESSION['wiz_csrf'] ?? bin2hex(random_bytes(16));
$tok = '<input type="hidden" name="_csrf" value="' . e($_SESSION['wiz_csrf']) . '">';
$guessUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
$names = ['Gereksinimler', 'İşletme', 'MySQL', 'E-posta', 'Uygulamalar', 'Yönetici', 'Tamam'];
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>İncirPos Ürünleri · Kurulum</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= INCIR_VERSION ?>"><link rel="icon" href="assets/logo.svg">
</head><body class="auth" style="display:block">
<div class="wiz">
  <div class="wiz-head"><?= fig_logo(46) ?><div><h1>İncirPos Ürünleri · Kurulum</h1><span class="muted">Ücretsiz ve açık kaynak işletme uygulamaları · v<?= INCIR_VERSION ?></span></div></div>
  <div class="steps"><?php foreach ($names as $i => $n): $k = $i + 1; ?><span class="<?= $k === $step ? 'on' : ($k < $W['step'] || ($k < $step) ? 'done' : '') ?>"><?= $k ?>. <?= $n ?></span><?php endforeach; ?></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <?php if ($notice): ?><div class="alert alert-ok"><?= e($notice) ?></div><?php endif; ?>

<?php if ($step === 1): ?>
  <form method="post" class="card"><?= $tok ?>
    <h2>Hoş geldiniz</h2>
    <p class="muted">Bu sihirbaz birkaç adımda alan adınızı, MySQL veritabanınızı ve e-posta (SMTP) ayarlarınızı alır; ardından seçtiğiniz uygulamaları kurar. Başlamadan önce cPanel &gt; <b>MySQL Veritabanları</b> bölümünden bir veritabanı ve kullanıcı oluşturup kullanıcıya <b>TÜM YETKİLER</b>i verin.</p>
    <?php foreach ($req as $n => $ok): ?><div class="check"><span><?= e($n) ?></span><?= $ok ? badge('Uygun', 'ok') : badge('Eksik', 'err') ?></div><?php endforeach; ?>
    <div style="margin-top:18px"><button class="btn lg"<?= $reqOk ? '' : ' disabled' ?>>Başla →</button></div>
  </form>

<?php elseif ($step === 2): ?>
  <form method="post" class="card form-grid"><?= $tok ?>
    <div class="fg wide"><h2>İşletme ve alan adı</h2></div>
    <div class="fg"><label>İşletme adı *</label><input type="text" name="firm_name" value="<?= wv('site', 'firm_name') ?>" required placeholder="Örn. Kuzubeyi Restoran"></div>
    <div class="fg"><label>Alan adı (site adresi) *</label><input type="text" name="site_url" value="<?= wv('site', 'site_url', $guessUrl) ?>" required><small>Uygulamanın açılacağı tam adres. Alt klasöre kurduysanız klasörü de yazın: https://alanadi.com/uygulama</small></div>
    <div class="fg"><label>Telefon</label><input type="tel" name="firm_phone" value="<?= wv('site', 'firm_phone') ?>"></div>
    <div class="fg"><label>İşletme e-postası</label><input type="email" name="firm_email" value="<?= wv('site', 'firm_email') ?>"><small>Raporlar ve bildirimler bu adrese gönderilir.</small></div>
    <div class="fg"><label>Saat dilimi</label><select name="timezone"><?php foreach (['Europe/Istanbul', 'Europe/London', 'Europe/Berlin', 'Asia/Dubai', 'Asia/Riyadh', 'Asia/Baku', 'Asia/Tashkent', 'America/New_York'] as $tz): ?><option<?= ($W['site']['timezone'] ?? 'Europe/Istanbul') === $tz ? ' selected' : '' ?>><?= $tz ?></option><?php endforeach; ?></select></div>
    <div class="fg wide actions"><a class="btn ghost" href="?adim=1">← Geri</a><button class="btn">Devam →</button></div>
  </form>

<?php elseif ($step === 3): ?>
  <form method="post" class="card form-grid"><?= $tok ?>
    <div class="fg wide"><h2>MySQL veritabanı</h2><p class="muted" style="margin:0">cPanel'de oluşturduğunuz veritabanı bilgilerini girin. cPanel genelde adların başına hesap adını ekler (ör. <code>hesap_incir</code>).</p></div>
    <div class="fg"><label>Sunucu</label><input type="text" name="db_host" value="<?= wv('db', 'host', 'localhost') ?>"></div>
    <div class="fg"><label>Port</label><input type="number" name="db_port" value="<?= wv('db', 'port', '3306') ?>"></div>
    <div class="fg"><label>Veritabanı adı *</label><input type="text" name="db_name" value="<?= wv('db', 'name') ?>" required></div>
    <div class="fg"><label>Kullanıcı adı *</label><input type="text" name="db_user" value="<?= wv('db', 'user') ?>" required autocomplete="off"></div>
    <div class="fg"><label>Şifre</label><input type="password" name="db_pass" value="<?= wv('db', 'pass') ?>" autocomplete="new-password"></div>
    <div class="fg"><label>Tablo öneki</label><input type="text" name="db_prefix" value="<?= wv('db', 'prefix', 'incir_') ?>"><small>Aynı veritabanında başka sistem varsa çakışmayı önler.</small></div>
    <div class="fg wide actions"><a class="btn ghost" href="?adim=2">← Geri</a><button class="btn">Bağlantıyı test et ve devam et →</button></div>
  </form>

<?php elseif ($step === 4): $m = $W['mail'] ?? []; ?>
  <?php if (!empty($W['db_info'])): ?><div class="alert alert-ok"><?= e($W['db_info']) ?></div><?php endif; ?>
  <form method="post" class="card form-grid"><?= $tok ?>
    <div class="fg wide"><h2>E-posta (SMTP)</h2><p class="muted" style="margin:0">Rezervasyon onayları, bildirimler ve gün sonu raporları bu hesapla gönderilir. cPanel &gt; E-posta Hesapları &gt; "Posta İstemcisini Yapılandır" ekranındaki bilgileri kullanın.</p></div>
    <div class="fg"><label>Gönderim yöntemi</label><select name="mail_mode"><option value="smtp">SMTP (önerilir)</option><option value="php"<?= ($m['mode'] ?? '') === 'php' ? ' selected' : '' ?>>PHP mail()</option><option value="off"<?= ($m['mode'] ?? '') === 'off' ? ' selected' : '' ?>>Şimdilik kapalı</option></select></div>
    <div class="fg"><label>SMTP sunucusu</label><input type="text" name="smtp_host" value="<?= e($m['host'] ?? '') ?>" placeholder="mail.alanadiniz.com"></div>
    <div class="fg"><label>Port</label><input type="text" name="smtp_port" value="<?= e($m['port'] ?? '465') ?>"></div>
    <div class="fg"><label>Şifreleme</label><select name="smtp_enc"><option value="ssl">SSL (465)</option><option value="tls"<?= ($m['enc'] ?? '') === 'tls' ? ' selected' : '' ?>>STARTTLS (587)</option><option value="none"<?= ($m['enc'] ?? '') === 'none' ? ' selected' : '' ?>>Yok (25)</option></select></div>
    <div class="fg"><label>Kullanıcı adı</label><input type="text" name="smtp_user" value="<?= e($m['user'] ?? '') ?>" placeholder="bildirim@alanadiniz.com" autocomplete="off"></div>
    <div class="fg"><label>Şifre</label><input type="password" name="smtp_pass" placeholder="<?= !empty($m['pass']) ? '•••••• (kayıtlı)' : '' ?>" autocomplete="new-password"></div>
    <div class="fg"><label>Gönderen adresi</label><input type="email" name="smtp_from" value="<?= e($m['from'] ?? '') ?>"></div>
    <div class="fg"><label>Gönderen adı</label><input type="text" name="smtp_from_name" value="<?= e($m['from_name'] ?? ($W['site']['firm_name'] ?? '')) ?>"></div>
    <div class="fg"><label>SSL sertifikasını doğrula</label><label class="switch"><input type="checkbox" name="smtp_verify" value="1"<?= ($m['verify'] ?? '1') === '1' ? ' checked' : '' ?>><span></span></label><small>Sertifika hatası alırsanız kapatın.</small></div>
    <div class="fg"><label>Test alıcısı (isteğe bağlı)</label><input type="email" name="test_to" placeholder="sizin@adresiniz.com"></div>
    <div class="fg wide actions"><a class="btn ghost" href="?adim=3">← Geri</a><button class="btn ghost" name="act" value="test"><?= icon('mail', 16) ?> Test e-postası gönder</button><button class="btn" name="act" value="next">Devam →</button></div>
  </form>

<?php elseif ($step === 5): $sel = $W['apps'] ?? []; ?>
  <form method="post"><?= $tok ?>
    <div class="card"><h2>Hangi uygulamaları kuralım?</h2><p class="muted" style="margin:0">Bir veya birden fazla uygulama seçin. Seçmedikleriniz kurulmaz; daha sonra panelde <b>Uygulamalar</b> sayfasından ekleyebilirsiniz.</p>
      <div class="row" style="margin-top:12px;align-items:center"><div style="flex:0 0 auto"><button type="button" class="btn ghost sm" onclick="document.querySelectorAll('.app-card .chk').forEach(function(c){c.checked=true;c.closest('.app-card').classList.add('sel')})">Tümünü seç</button></div>
      <label style="margin:0;font-weight:600"><input type="checkbox" name="seed" value="1"<?= !isset($W['seed']) || $W['seed'] ? ' checked' : '' ?>> Örnek verilerle doldur (denemek için önerilir; sonra silebilirsiniz)</label></div></div>
    <div class="app-cards">
    <?php foreach (app_registry() as $slug => $a): $on = in_array($slug, $sel, true); ?>
      <label class="app-card<?= $on ? ' sel' : '' ?>" style="cursor:pointer;margin:0;font-weight:400">
        <input class="chk" type="checkbox" name="apps[]" value="<?= e($slug) ?>"<?= $on ? ' checked' : '' ?> onchange="this.closest('.app-card').classList.toggle('sel',this.checked)">
        <div class="ai" style="background:<?= e($a['color']) ?>"><?= icon($a['icon'], 22) ?></div><b><?= e($a['name']) ?></b><p><?= e($a['desc']) ?></p>
      </label>
    <?php endforeach; ?>
    </div>
    <div class="actions" style="margin-top:18px;display:flex;gap:10px"><a class="btn ghost" href="?adim=4">← Geri</a><button class="btn">Devam →</button></div>
  </form>

<?php elseif ($step === 6): ?>
  <form method="post" class="card form-grid"><?= $tok ?>
    <div class="fg wide"><h2>Yönetici hesabı</h2><p class="muted" style="margin:0">Kurulacak: <b><?= e(implode(', ', array_map(function ($s) { return app_def($s)['name']; }, $W['apps'] ?? []))) ?></b></p></div>
    <div class="fg"><label>Ad Soyad *</label><input type="text" name="name" value="<?= wv('admin', 'name') ?>" required></div>
    <div class="fg"><label>E-posta</label><input type="email" name="email" value="<?= wv('admin', 'email', $W['site']['firm_email'] ?? '') ?>"></div>
    <div class="fg"><label>Kullanıcı adı *</label><input type="text" name="username" value="<?= wv('admin', 'username', 'admin') ?>" required autocomplete="off"></div>
    <div class="fg"></div>
    <div class="fg"><label>Şifre * (en az 8 karakter)</label><input type="password" name="password" required autocomplete="new-password"></div>
    <div class="fg"><label>Şifre tekrar *</label><input type="password" name="password2" required autocomplete="new-password"></div>
    <div class="fg wide actions"><a class="btn ghost" href="?adim=5">← Geri</a><button class="btn lg">Kurulumu başlat</button></div>
  </form>

<?php elseif ($step === 7 && !empty($W['done'])):
  $url = $W['site']['site_url']; $apps = $W['apps']; ?>
  <div class="card success"><div class="tick">✓</div><h2>Kurulum tamamlandı</h2>
    <p class="muted"><?= e($W['site']['firm_name']) ?> için <?= count($apps) ?> uygulama kuruldu.</p>
    <p><a class="btn lg" href="giris">Panele giriş yap →</a></p></div>
  <div class="card"><h2>Müşterilerinize açık sayfalar</h2><table class="tbl compact"><tbody>
  <?php foreach ($apps as $s): foreach ((app_def($s)['public'] ?? []) as $p => $pd): if (!empty($pd['hidden'])) continue; ?>
    <tr><td><b><?= e($pd['label']) ?></b></td><td><a target="_blank" href="<?= e($url . '/' . $p) ?>"><?= e($url . '/' . $p) ?></a></td></tr>
  <?php endforeach; endforeach; ?></tbody></table>
  <div class="alert alert-warn" style="margin-top:14px">Güvenlik için cPanel Dosya Yöneticisi'nden <b>install.php</b> dosyasını silebilirsiniz (kurulum kilidi zaten etkin).</div></div>
  <?php $_SESSION['wiz'] = null; ?>
<?php else: ?>
  <div class="card"><p>Adım bulunamadı. <a href="install.php?adim=1">Baştan başlayın</a>.</p></div>
<?php endif; ?>
</div></body></html>
