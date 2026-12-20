<?php
$key = setting('pt_kiosk_key', '');
$msg = null;
if ($key !== '' && !hash_equals($key, (string)get('k', ''))) {
    public_header('Puantaj'); echo '<div class="card success"><h2>Erişim yok</h2><p class="muted">Lütfen işletmedeki QR kodu okutun.</p></div>'; public_footer(); exit;
}
if (is_post()) {
    csrf_check();
    $pin = preg_replace('/\D/', '', (string)post('pin'));
    if (!rate_limit('pt', 20, 300)) $msg = ['err', 'Çok fazla deneme. Birkaç dakika bekleyin.'];
    elseif ($pin === '' || !($p = row('SELECT * FROM ' . tbl('pt_personnel') . ' WHERE pin = ? AND active = 1', [$pin]))) $msg = ['err', 'PIN bulunamadı.'];
    else {
        $today = date('Y-m-d'); $now = date('H:i:s');
        $r = row('SELECT * FROM ' . tbl('pt_records') . ' WHERE personnel_id = ? AND work_date = ?', [$p['id'], $today]);
        // Gece vardiyası: dünkü açık kaydı kapat
        $y = row('SELECT * FROM ' . tbl('pt_records') . ' WHERE personnel_id = ? AND work_date = ? AND check_in IS NOT NULL AND check_out IS NULL', [$p['id'], date('Y-m-d', strtotime('-1 day'))]);
        if (!$r && $y && date('H') < 8) { db_update('pt_records', ['check_out' => $now, 'updated_at' => date('Y-m-d H:i:s')], $y['id']); $msg = ['ok', 'Güle güle ' . $p['name'] . '! Çıkış: ' . substr($now, 0, 5)]; }
        elseif (!$r) { db_insert('pt_records', ['personnel_id' => $p['id'], 'work_date' => $today, 'status' => 'calisti', 'check_in' => $now]); $msg = ['ok', 'Hoş geldin ' . $p['name'] . '! Giriş: ' . substr($now, 0, 5)]; }
        elseif ($r['check_in'] && !$r['check_out']) {
            if (strtotime($now) - strtotime($r['check_in']) < 120) $msg = ['warn', $p['name'] . ', girişin az önce alındı.'];
            else { db_update('pt_records', ['check_out' => $now, 'updated_at' => date('Y-m-d H:i:s')], $r['id']); $msg = ['ok', 'Güle güle ' . $p['name'] . '! Çıkış: ' . substr($now, 0, 5) . ' · ' . num(pt_hours(['check_in' => $r['check_in'], 'check_out' => $now]), 1) . ' saat']; }
        }
        elseif (!$r['check_in']) { db_update('pt_records', ['check_in' => $now, 'status' => 'calisti', 'updated_at' => date('Y-m-d H:i:s')], $r['id']); $msg = ['ok', 'Hoş geldin ' . $p['name'] . '! Giriş: ' . substr($now, 0, 5)]; }
        else $msg = ['warn', $p['name'] . ', bugün giriş ve çıkışın tamamlanmış. Düzeltme için yöneticine başvur.'];
    }
}
public_header('Giriş - Çıkış');
?>
<div class="card" style="text-align:center" data-pin>
  <div class="clock" id="liveClock"><?= date('H:i:s') ?></div>
  <p class="muted" style="margin:0"><?= tr_date(date('Y-m-d')) ?> · <?= tr_days()[date('N')] ?></p>
  <?php if ($msg): ?><div class="alert alert-<?= $msg[0] ?>" style="margin-top:14px;font-size:17px" data-refresh="6"><?= e($msg[1]) ?></div><?php endif; ?>
  <form method="post" style="max-width:320px;margin:0 auto"><?= csrf_field() ?>
    <div class="pin-dots"><i></i><i></i><i></i><i></i><i></i><i></i></div>
    <input type="hidden" name="pin" id="pinv">
    <div class="numpad" data-int data-target="pinv"></div>
    <button class="btn lg block">Giriş / Çıkış</button>
  </form>
</div>
<?php public_footer();
