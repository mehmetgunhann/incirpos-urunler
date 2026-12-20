<?php
require_once __DIR__ . '/../lib.php';
$date = get('tarih', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
if (is_post()) {
    csrf_check();
    $st = (string)post('status');
    $r = db_find('rz_reservations', (int)post('id'));
    if ($r && in_array($st, ['bekliyor', 'onaylandi', 'geldi', 'gelmedi', 'iptal'], true)) {
        db_update('rz_reservations', ['status' => $st, 'updated_at' => date('Y-m-d H:i:s')], $r['id']);
        if ($st === 'onaylandi' && $r['status'] === 'bekliyor') rz_mail_customer($r, 'Rezervasyonunuz onaylandı', 'Rezervasyonunuz onaylanmıştır. Sizi ağırlamayı sabırsızlıkla bekliyoruz.');
        if ($st === 'iptal' && $r['status'] !== 'iptal' && post('mail')) rz_mail_customer($r, 'Rezervasyonunuz iptal edildi', 'Üzgünüz, rezervasyonunuz iptal edilmiştir. Detaylı bilgi için bizi arayabilirsiniz.');
        flash('ok', $r['name'] . ': durum güncellendi.');
    }
    redirect('panel/rezervasyon/p/bugun?tarih=' . $date . '&sube=' . (int)get('sube'));
}
$locs = rows('SELECT * FROM ' . tbl('rz_locations') . ' ORDER BY sort, name');
$sube = (int)get('sube');
$params = [$date]; $w = '';
if ($sube) { $w = ' AND location_id = ?'; $params[] = $sube; }
$list = rows('SELECT * FROM ' . tbl('rz_reservations') . ' WHERE res_date = ?' . $w . ' ORDER BY res_time, name', $params);
$app = app_def('rezervasyon');
$F = $app['entities']['reservations']['fields'];
panel_header('Rezervasyonlar · ' . tr_date($date), 'rezervasyon');
$act = array_filter($list, function ($r) { return in_array($r['status'], ['bekliyor', 'onaylandi', 'geldi'], true); });
$guests = array_sum(array_column($act, 'guests'));
$came = count(array_filter($list, function ($r) { return $r['status'] === 'geldi'; }));
$wait = count(array_filter($list, function ($r) { return $r['status'] === 'bekliyor'; }));
?>
<div class="page-head"><h1><?= $date === date('Y-m-d') ? 'Bugün' : tr_date($date) ?> <small><?= tr_days()[date('N', strtotime($date))] ?></small></h1>
<div class="btns"><a class="btn ghost" href="?tarih=<?= date('Y-m-d', strtotime($date . ' -1 day')) ?>&sube=<?= $sube ?>">←</a>
<form method="get" style="display:flex;gap:8px"><input type="hidden" name="sube" value="<?= $sube ?>"><input type="date" name="tarih" value="<?= e($date) ?>" onchange="this.form.submit()"></form>
<a class="btn ghost" href="?tarih=<?= date('Y-m-d', strtotime($date . ' +1 day')) ?>&sube=<?= $sube ?>">→</a>
<a class="btn" href="<?= e(url('panel/rezervasyon/e/reservations/yeni?res_date=' . $date . '&back=' . urlencode($_SERVER['REQUEST_URI']))) ?>"><?= icon('plus', 16) ?> Rezervasyon ekle</a></div></div>
<div class="stats">
<?= stat_box('Rezervasyon', count($act), 'iptal/gelmeyen hariç', 'calendar') ?>
<?= stat_box('Beklenen kişi', $guests, '', 'users') ?>
<?= stat_box('Gelen', $came, '', 'task') ?>
<?= stat_box('Onay bekleyen', $wait, '', 'clock') ?>
</div>
<?php if (count($locs) > 1): ?><div class="tabs"><a class="<?= !$sube ? 'on' : '' ?>" href="?tarih=<?= $date ?>">Tüm şubeler</a><?php foreach ($locs as $l): ?><a class="<?= $sube == $l['id'] ? 'on' : '' ?>" href="?tarih=<?= $date ?>&sube=<?= $l['id'] ?>"><?= e($l['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="card table-wrap"><table class="tbl"><thead><tr><th>Saat</th><th>Misafir</th><th>Kişi</th><th>Şube / Alan</th><th>Not</th><th>Durum</th><th class="r">İşlem</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7" class="empty">Bu tarihte rezervasyon yok.</td></tr><?php endif; ?>
<?php foreach ($list as $r): ?>
<tr><td><b style="font-size:16px"><?= hm($r['res_time']) ?></b></td>
<td><b><?= e($r['name']) ?></b><br><a href="tel:<?= e(preg_replace('/\s+/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a> <small class="muted"><?= e($r['code']) ?></small></td>
<td><b><?= (int)$r['guests'] ?></b></td>
<td><?= field_display($F['location_id'], $r['location_id']) ?><br><small class="muted"><?= field_display($F['area_id'], $r['area_id']) ?> <?= $r['table_no'] ? '· Masa ' . e($r['table_no']) : '' ?></small></td>
<td><small><?= $r['occasion'] ? badge($F['occasion']['options'][$r['occasion']] ?? '', 'fig') . ' ' : '' ?><?= e($r['note']) ?></small></td>
<td><?= field_display($F['status'], $r['status']) ?></td>
<td class="r nowrap"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<?php if ($r['status'] === 'bekliyor'): ?><button class="btn sm" name="status" value="onaylandi">Onayla</button> <?php endif; ?>
<?php if (in_array($r['status'], ['bekliyor', 'onaylandi'], true)): ?><button class="btn ok sm" name="status" value="geldi">Geldi</button> <button class="btn ghost sm" name="status" value="gelmedi">Gelmedi</button> <?php endif; ?>
<?php if ($r['status'] !== 'iptal'): ?><input type="hidden" name="mail" value="1"><button class="ibtn danger" name="status" value="iptal" title="İptal" onclick="return confirm('İptal edilsin mi? Müşteriye e-posta gider.')"><?= icon('x', 16) ?></button><?php endif; ?>
</form> <a class="ibtn" href="<?= e(url('panel/rezervasyon/e/reservations/duzenle/' . $r['id'] . '?back=' . urlencode($_SERVER['REQUEST_URI']))) ?>"><?= icon('edit', 16) ?></a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php panel_footer();
