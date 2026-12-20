<?php
require_admin();
$tab = get('t', 'firma');
$firmFields = [
    'firm_name' => ['label' => 'İşletme adı', 'type' => 'text', 'required' => true],
    'firm_slogan' => ['label' => 'Slogan / karşılama yazısı', 'type' => 'text'],
    'firm_phone' => ['label' => 'Telefon', 'type' => 'tel'],
    'firm_email' => ['label' => 'İşletme e-postası', 'type' => 'email'],
    'report_email' => ['label' => 'Rapor ve bildirim e-postası', 'type' => 'text', 'help' => 'Gün sonu raporları ve yeni rezervasyon/talep bildirimleri bu adrese gider. Birden fazla adresi virgülle ayırın.'],
    'firm_address' => ['label' => 'Adres', 'type' => 'textarea', 'rows' => 2],
    'firm_logo' => ['label' => 'Logo', 'type' => 'image'],
];
$mailFields = [
    'mail_mode' => ['label' => 'Gönderim yöntemi', 'type' => 'select', 'required' => true, 'options' => ['smtp' => 'SMTP (önerilir)', 'php' => 'PHP mail()', 'off' => 'Kapalı']],
    'smtp_host' => ['label' => 'SMTP sunucusu', 'type' => 'text', 'placeholder' => 'mail.alanadiniz.com'],
    'smtp_port' => ['label' => 'Port', 'type' => 'text', 'placeholder' => '465'],
    'smtp_enc' => ['label' => 'Şifreleme', 'type' => 'select', 'required' => true, 'options' => ['ssl' => 'SSL (465)', 'tls' => 'STARTTLS (587)', 'none' => 'Yok (25)']],
    'smtp_user' => ['label' => 'Kullanıcı adı', 'type' => 'text'],
    'smtp_pass' => ['label' => 'Şifre', 'type' => 'text', 'help' => 'Değiştirmeyecekseniz boş bırakın.'],
    'smtp_from' => ['label' => 'Gönderen adresi', 'type' => 'email'],
    'smtp_from_name' => ['label' => 'Gönderen adı', 'type' => 'text'],
    'smtp_verify' => ['label' => 'SSL sertifikasını doğrula', 'type' => 'bool', 'help' => 'Paylaşımlı sunucularda sertifika uyuşmazlığı hatası alırsanız kapatın.'],
];
if (is_post()) {
    csrf_check();
    if ($tab === 'sistem' && post('act') === 'repair') {
        $out = repair_all();
        flash('ok', 'Veritabanı kontrol edildi: ' . count($out) . ' tablo güncel.');
        redirect('panel/ayarlar?t=sistem');
    }
    if ($tab === 'eposta' && post('act') === 'test') {
        $to = trim((string)post('test_to'));
        $ok = $to && send_mail($to, 'İncirPos test e-postası', mail_template('Test başarılı', '<p>SMTP ayarlarınız doğru çalışıyor.</p>'), $err);
        flash($ok ? 'ok' : 'err', $ok ? 'Test e-postası gönderildi: ' . $to : 'Gönderilemedi: ' . ($err ?: 'Alıcı adresi girin.'));
        redirect('panel/ayarlar?t=eposta');
    }
    $fields = $tab === 'firma' ? $firmFields : ($tab === 'eposta' ? $mailFields : []);
    if ($tab === 'uygulama') foreach (installed_apps() as $a) $fields = array_merge($fields, $a['settings'] ?? []);
    foreach ($fields as $k => $f) {
        if ($k === 'smtp_pass' && post('smtp_pass') === '') continue;
        $v = field_parse($k, $f, setting($k));
        set_setting($k, $v === null ? '' : $v);
    }
    flash('ok', 'Ayarlar kaydedildi.');
    redirect('panel/ayarlar?t=' . $tab);
}
panel_header('Ayarlar');
echo '<div class="page-head"><h1>Ayarlar</h1></div><div class="tabs">';
foreach (['firma' => 'İşletme', 'eposta' => 'E-posta (SMTP)', 'uygulama' => 'Uygulama ayarları', 'sistem' => 'Sistem'] as $k => $l) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="?t=' . $k . '">' . $l . '</a>';
echo '</div>';
$render = function ($fields, $group = '') {
    echo '<form method="post" enctype="multipart/form-data" class="card form-grid">' . csrf_field();
    if ($group) echo '<div class="fg wide"><h2>' . e($group) . '</h2></div>';
    foreach ($fields as $k => $f) {
        $v = $k === 'smtp_pass' ? '' : setting($k, $f['default'] ?? '');
        $wide = in_array($f['type'] ?? '', ['textarea', 'image'], true);
        echo '<div class="fg' . ($wide ? ' wide' : '') . '"><label>' . e($f['label']) . '</label>' . field_input($k, $f, $v) . (!empty($f['help']) ? '<small>' . e($f['help']) . '</small>' : '') . '</div>';
    }
    echo '<div class="fg wide actions"><button class="btn">Kaydet</button></div></form>';
};
if ($tab === 'firma') $render($firmFields);
if ($tab === 'eposta') {
    $render($mailFields);
    echo '<form method="post" class="card row">' . csrf_field() . '<input type="hidden" name="act" value="test"><div><label>Test e-postası gönder</label><input type="email" name="test_to" placeholder="ornek@alanadi.com" required></div><div style="flex:0"><button class="btn ghost">' . icon('mail', 16) . ' Gönder</button></div></form>';
    $logs = rows('SELECT * FROM ' . tbl('mail_log') . ' ORDER BY id DESC LIMIT 15');
    echo '<div class="card table-wrap"><table class="tbl compact"><thead><tr><th>Tarih</th><th>Alıcı</th><th>Konu</th><th>Durum</th></tr></thead><tbody>';
    foreach ($logs as $l) echo '<tr><td class="nowrap">' . tr_datetime($l['created_at']) . '</td><td>' . e($l['to_email']) . '</td><td>' . e($l['subject']) . '</td><td>' . ($l['ok'] ? badge('Gönderildi', 'ok') : badge('Hata', 'err') . ' <small class="muted">' . e($l['error']) . '</small>') . '</td></tr>';
    if (!$logs) echo '<tr><td colspan="4" class="empty">Henüz e-posta gönderilmedi.</td></tr>';
    echo '</tbody></table></div>';
}
if ($tab === 'uygulama') {
    $any = false;
    echo '<form method="post" class="card form-grid">' . csrf_field();
    foreach (installed_apps() as $a) {
        if (empty($a['settings'])) continue;
        $any = true;
        echo '<div class="fg wide"><h2 style="margin-top:8px">' . icon($a['icon'], 18) . ' ' . e($a['name']) . '</h2></div>';
        foreach ($a['settings'] as $k => $f) {
            $wide = in_array($f['type'] ?? '', ['textarea'], true);
            echo '<div class="fg' . ($wide ? ' wide' : '') . '"><label>' . e($f['label']) . '</label>' . field_input($k, $f, setting($k, $f['default'] ?? '')) . (!empty($f['help']) ? '<small>' . e($f['help']) . '</small>' : '') . '</div>';
        }
    }
    if (!$any) echo '<p class="muted">Kurulu uygulamaların ayarı yok.</p>';
    echo '<div class="fg wide actions"><button class="btn">Kaydet</button></div></form>';
}
if ($tab === 'sistem') {
    global $CONFIG;
    echo '<div class="card"><dl class="kv"><dt>Sürüm</dt><dd>' . e(INCIR_VERSION) . '</dd><dt>Site adresi</dt><dd>' . e($CONFIG['site_url'] ?? '') . '</dd><dt>PHP</dt><dd>' . e(PHP_VERSION) . '</dd><dt>MySQL</dt><dd>' . e(val('SELECT VERSION()')) . '</dd><dt>Veritabanı</dt><dd>' . e($CONFIG['db']['name']) . ' (önek: ' . e($CONFIG['db']['prefix'] ?: '—') . ')</dd><dt>Kurulu uygulama</dt><dd>' . count(installed_apps()) . '</dd></dl>';
    echo '<p class="muted" style="margin-top:14px">Alan adı veya veritabanı bilgilerini değiştirmek için <code>config/config.php</code> dosyasını cPanel Dosya Yöneticisi ile düzenleyin.</p>';
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="act" value="repair"><button class="btn ghost">Veritabanını kontrol et / onar</button></form></div>';
}
panel_footer();
