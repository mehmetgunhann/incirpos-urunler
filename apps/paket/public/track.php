<?php
$code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)get('k', '')));
$o = $code ? row('SELECT * FROM ' . tbl('pk_orders') . ' WHERE code = ?', [$code]) : null;
public_header('Sipariş takip');
$steps = ['alindi' => 'Sipariş alındı', 'hazirlaniyor' => 'Hazırlanıyor', 'hazir' => 'Hazır', 'yolda' => 'Yolda', 'teslim' => 'Teslim edildi'];
?>
<div class="hero"><h1>Siparişim nerede?</h1><p>Size iletilen takip kodunu girin.</p></div>
<form method="get" class="card row"><div><input type="text" name="k" value="<?= e($code) ?>" placeholder="Takip kodu (ör. AB12CD)" required style="text-transform:uppercase"></div><div style="flex:0"><button class="btn">Sorgula</button></div></form>
<?php if ($code && !$o): ?><div class="alert alert-err">Bu koda ait sipariş bulunamadı.</div>
<?php elseif ($o): $keys = array_keys($steps); $cur = array_search($o['status'], $keys, true); ?>
<div class="card" data-refresh="60">
  <h2>#<?= e($o['code']) ?> · <?= e(mb_substr($o['customer_name'], 0, 1)) ?>***</h2>
  <?php if ($o['status'] === 'iptal'): ?><div class="alert alert-err">Bu sipariş iptal edildi.</div>
  <?php else: foreach ($steps as $k => $l): $i = array_search($k, $keys, true); $on = $cur !== false && $i <= $cur; ?>
    <div style="display:flex;gap:12px;align-items:center;padding:10px 0;<?= $on ? '' : 'opacity:.4' ?>"><span style="width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:<?= $on ? 'var(--fig)' : 'var(--sand)' ?>;color:#fff;font-weight:700"><?= $on ? '✓' : $i + 1 ?></span><b><?= e($l) ?></b>
    <?php if ($k === 'yolda' && $o['status'] === 'yolda' && $o['courier_id'] && ($c = db_find('pk_couriers', $o['courier_id']))): ?><small class="muted"> · Kurye: <?= e($c['name']) ?></small><?php endif; ?></div>
  <?php endforeach; endif; ?>
  <p class="muted" style="margin-bottom:0">Sipariş: <?= tr_datetime($o['created_at']) ?> · Toplam <?= money($o['total']) ?></p>
</div>
<?php endif;
public_footer();
