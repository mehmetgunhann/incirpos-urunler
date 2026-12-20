<?php
$F = app_def('paket')['entities']['orders']['fields'];
$cid = (int)($_SESSION['courier_id'] ?? 0);
$me = $cid ? db_find('pk_couriers', $cid) : null;
if ($me && !$me['active']) { $me = null; unset($_SESSION['courier_id']); }
$err = '';
if (is_post()) {
    csrf_check();
    if (post('act') === 'login') {
        $pin = preg_replace('/\D/', '', (string)post('pin'));
        if (!rate_limit('pkc', 10, 300)) $err = 'Çok fazla deneme.';
        elseif ($pin && ($c = row('SELECT * FROM ' . tbl('pk_couriers') . ' WHERE pin = ? AND active = 1', [$pin]))) { session_regenerate_id(true); $_SESSION['courier_id'] = (int)$c['id']; redirect('kurye'); }
        else $err = 'PIN hatalı.';
    } elseif (post('act') === 'logout') { unset($_SESSION['courier_id']); redirect('kurye'); }
    elseif ($me) {
        $o = db_find('pk_orders', (int)post('id'));
        $s = (string)post('status');
        if ($o && in_array($s, ['yolda', 'teslim'], true) && ($o['courier_id'] == $me['id'] || (!$o['courier_id'] && $o['status'] === 'hazir'))) {
            if (!$o['courier_id']) db_update('pk_orders', ['courier_id' => $me['id']], $o['id']);
            pk_set_status($o['id'], $s);
        }
        redirect('kurye');
    }
}
public_header('Kurye', ['right' => $me ? '<form method="post">' . csrf_field() . '<input type="hidden" name="act" value="logout"><button class="btn ghost sm">Çıkış</button></form>' : '']);
if (!$me): ?>
  <div class="card" style="text-align:center" data-pin><h2>Kurye girişi</h2><?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" style="max-width:320px;margin:0 auto"><?= csrf_field() ?><input type="hidden" name="act" value="login">
  <div class="pin-dots"><i></i><i></i><i></i><i></i><i></i><i></i></div><input type="hidden" name="pin" id="pinv"><div class="numpad" data-int data-target="pinv"></div><button class="btn lg block">Giriş</button></form></div>
<?php else:
  $mine = rows('SELECT * FROM ' . tbl('pk_orders') . " WHERE courier_id = ? AND status IN ('alindi','hazirlaniyor','hazir','yolda') ORDER BY FIELD(status,'yolda','hazir','hazirlaniyor','alindi'), id", [$me['id']]);
  $pool = rows('SELECT * FROM ' . tbl('pk_orders') . " WHERE courier_id IS NULL AND status = 'hazir' ORDER BY id");
  $today = row('SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN payment="nakit" THEN total ELSE 0 END),0) cash FROM ' . tbl('pk_orders') . " WHERE courier_id = ? AND status = 'teslim' AND order_date = CURDATE()", [$me['id']]); ?>
  <div class="hero" data-refresh="40"><h1>Merhaba <?= e(explode(' ', $me['name'])[0]) ?></h1><p>Bugün <?= (int)$today['n'] ?> teslimat · üzerindeki nakit <?= money($today['cash']) ?></p></div>
  <?php $render = function ($o, $pool) use ($F) { ?>
    <div class="card"><div style="display:flex;justify-content:space-between;gap:10px"><b style="font-size:17px"><?= e($o['customer_name']) ?></b><?= field_display($F['status'], $o['status']) ?></div>
    <p style="margin:8px 0;white-space:pre-line"><?= e($o['items']) ?></p>
    <p style="margin:0 0 8px"><b><?= money($o['total']) ?></b> · <?= e($F['payment']['options'][$o['payment']] ?? '') ?></p>
    <p class="muted" style="margin:0 0 12px"><?= e($o['address']) ?><?= $o['note'] ? '<br>📝 ' . e($o['note']) : '' ?></p>
    <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
      <a class="btn ghost" href="tel:<?= e(preg_replace('/\s+/', '', $o['phone'])) ?>">Ara</a>
      <a class="btn ghost" target="_blank" href="https://www.google.com/maps/search/?api=1&query=<?= e(urlencode($o['address'])) ?>">Harita</a>
      <?php if ($o['status'] !== 'yolda'): ?><button class="btn" name="status" value="yolda"><?= $pool ? 'Üstlen ve yola çık' : 'Yola çıktım' ?></button><?php else: ?><button class="btn ok" name="status" value="teslim" onclick="return confirm('Teslim edildi mi?')">Teslim ettim</button><?php endif; ?>
    </form></div>
  <?php }; ?>
  <h2>Siparişlerim (<?= count($mine) ?>)</h2>
  <?php foreach ($mine as $o) $render($o, false); if (!$mine): ?><p class="muted">Size atanmış sipariş yok.</p><?php endif; ?>
  <?php if ($pool): ?><h2 style="margin-top:20px">Kurye bekleyen (<?= count($pool) ?>)</h2><?php foreach ($pool as $o) $render($o, true); endif; ?>
<?php endif;
public_footer();
