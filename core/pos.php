<?php
/**
 * İncirPos Ürünleri - Ortak hızlı satış (POS) motoru
 * Kasa, Fırın ve Manav uygulamaları bu motoru kendi tablo önekleriyle kullanır.
 */

function pos_entities($p, $opts = []) {
    $unitOpts = $opts['units'] ?? ['adet' => 'Adet', 'kg' => 'Kg', 'porsiyon' => 'Porsiyon', 'lt' => 'Litre'];
    $prodFields = [
        'name' => ['label' => 'Ürün adı', 'type' => 'text', 'required' => true, 'list' => true],
        'category_id' => ['label' => 'Kategori', 'type' => 'ref', 'ref' => ['table' => $p . '_categories'], 'list' => true, 'filter' => true],
        'price' => ['label' => 'Satış fiyatı (KDV dahil)', 'type' => 'money', 'list' => true],
        'unit' => ['label' => 'Birim', 'type' => 'select', 'options' => $unitOpts, 'default' => $opts['default_unit'] ?? 'adet', 'list' => true, 'required' => true],
        'vat' => ['label' => 'KDV %', 'type' => 'select', 'options' => ['0' => '%0', '1' => '%1', '10' => '%10', '20' => '%20'], 'default' => $opts['default_vat'] ?? '10', 'required' => true],
        'barcode' => ['label' => 'Barkod / PLU', 'type' => 'text', 'list' => !empty($opts['show_barcode'])],
        'sort' => ['label' => 'Sıra', 'type' => 'int'],
        'active' => ['label' => 'Satışta', 'type' => 'bool', 'default' => 1, 'list' => true, 'filter' => true],
    ];
    $prodFields = array_merge($prodFields, $opts['product_fields'] ?? []);
    return [
        'categories' => [
            'table' => $p . '_categories', 'title' => 'Kategoriler', 'single' => 'Kategori', 'order' => 'sort, name', 'search' => ['name'],
            'fields' => [
                'name' => ['label' => 'Kategori adı', 'type' => 'text', 'required' => true, 'list' => true],
                'color' => ['label' => 'Renk', 'type' => 'color', 'list' => true, 'default' => '#9E1B32'],
                'sort' => ['label' => 'Sıra', 'type' => 'int', 'list' => true],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'products' => [
            'table' => $p . '_products', 'title' => 'Ürünler', 'single' => 'Ürün', 'order' => 'sort, name', 'search' => ['name', 'barcode'], 'per' => 50,
            'fields' => $prodFields,
        ],
        'sales' => [
            'table' => $p . '_sales', 'title' => 'Satışlar', 'single' => 'Satış', 'no_create' => true, 'no_edit' => true, 'order' => 'id DESC', 'search' => ['receipt_no', 'note'],
            'fields' => [
                'receipt_no' => ['label' => 'Fiş No', 'type' => 'text', 'list' => true],
                'sale_date' => ['label' => 'Tarih', 'type' => 'date', 'list' => true, 'filter' => true],
                'total' => ['label' => 'Toplam', 'type' => 'money', 'list' => true],
                'discount' => ['label' => 'İndirim', 'type' => 'money'],
                'vat_total' => ['label' => 'KDV', 'type' => 'money'],
                'payment' => ['label' => 'Ödeme', 'type' => 'select', 'options' => ['nakit' => 'Nakit', 'kart' => 'Kredi Kartı', 'karma' => 'Karma'], 'badges' => ['nakit' => 'ok', 'kart' => 'info', 'karma' => 'warn'], 'list' => true, 'filter' => true],
                'cash' => ['label' => 'Nakit tutar', 'type' => 'money'],
                'card' => ['label' => 'Kart tutar', 'type' => 'money'],
                'user_id' => ['label' => 'Kasiyer', 'type' => 'ref', 'ref' => ['table' => 'users'], 'list' => true],
                'note' => ['label' => 'Not', 'type' => 'text'],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => ['tamam' => 'Tamamlandı', 'iptal' => 'İptal'], 'badges' => ['tamam' => 'ok', 'iptal' => 'err'], 'list' => true, 'filter' => true],
            ],
            'before_delete' => function ($id) use ($p) { q('DELETE FROM ' . tbl($p . '_sale_items') . ' WHERE sale_id = ?', [$id]); },
        ],
        'sale_items' => [
            'table' => $p . '_sale_items', 'title' => 'Satış kalemleri', 'hidden' => true, 'no_create' => true,
            'fields' => [
                'sale_id' => ['type' => 'ref', 'ref' => ['table' => $p . '_sales', 'label' => 'receipt_no']],
                'product_id' => ['type' => 'int'], 'name' => ['type' => 'text'], 'qty' => ['type' => 'qty'],
                'unit' => ['type' => 'text'], 'price' => ['type' => 'money'], 'vat' => ['type' => 'int'], 'total' => ['type' => 'money'],
            ],
        ],
    ];
}

/** Satış ekranı + AJAX kayıt */
function pos_screen($slug, $p, $opts = []) {
    if (is_post()) {
        csrf_check();
        $act = post('act');
        if ($act === 'save') {
            $items = json_decode((string)post('items'), true);
            if (!is_array($items) || !$items) json_out(['ok' => false, 'msg' => 'Sepet boş.'], 400);
            $lines = []; $sub = 0; $vatSum = 0;
            foreach ($items as $it) {
                $pr = db_find($p . '_products', (int)($it['id'] ?? 0));
                $qty = round((float)($it['qty'] ?? 0), 3);
                if (!$pr || $qty <= 0) continue;
                $lt = round($pr['price'] * $qty, 2);
                $sub += $lt;
                $vatSum += $lt - $lt / (1 + $pr['vat'] / 100);
                $lines[] = ['product_id' => $pr['id'], 'name' => $pr['name'], 'qty' => $qty, 'unit' => $pr['unit'], 'price' => $pr['price'], 'vat' => (int)$pr['vat'], 'total' => $lt];
            }
            if (!$lines) json_out(['ok' => false, 'msg' => 'Geçerli ürün yok.'], 400);
            $disc = min(max(0, to_decimal(post('discount'))), $sub);
            $total = round($sub - $disc, 2);
            $ratio = $sub > 0 ? $total / $sub : 1;
            $pay = in_array(post('payment'), ['nakit', 'kart', 'karma'], true) ? post('payment') : 'nakit';
            $cash = $pay === 'nakit' ? $total : ($pay === 'kart' ? 0 : min($total, max(0, to_decimal(post('cash')))));
            $card = round($total - $cash, 2);
            $today = date('Y-m-d');
            $n = (int)val('SELECT COUNT(*) FROM ' . tbl($p . '_sales') . ' WHERE sale_date = ?', [$today]) + 1;
            $rno = strtoupper(substr($p, 0, 2)) . date('ymd') . '-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
            db()->beginTransaction();
            $sid = db_insert($p . '_sales', [
                'receipt_no' => $rno, 'sale_date' => $today, 'total' => $total, 'discount' => $disc, 'vat_total' => round($vatSum * $ratio, 2),
                'payment' => $pay, 'cash' => $cash, 'card' => $card, 'user_id' => current_user()['id'], 'note' => mb_substr((string)post('note'), 0, 250), 'status' => 'tamam',
            ]);
            foreach ($lines as $l) { $l['sale_id'] = $sid; db_insert($p . '_sale_items', $l); }
            db()->commit();
            json_out(['ok' => true, 'id' => $sid, 'no' => $rno, 'total' => $total, 'receipt' => url('panel/' . $slug . '/p/fis?id=' . $sid)]);
        }
        if ($act === 'cancel') {
            q('UPDATE ' . tbl($p . '_sales') . " SET status = 'iptal', updated_at = NOW() WHERE id = ?", [(int)post('id')]);
            flash('ok', 'Satış iptal edildi.');
            redirect(safe_back(post('_back'), 'panel/' . $slug . '/e/sales'));
        }
        json_out(['ok' => false], 400);
    }
    $cats = rows('SELECT id, name, color FROM ' . tbl($p . '_categories') . ' WHERE active = 1 ORDER BY sort, name');
    $prods = rows('SELECT id, name, price, unit, category_id AS c, barcode AS b FROM ' . tbl($p . '_products') . ' WHERE active = 1 ORDER BY sort, name');
    $colors = [];
    foreach ($cats as $c) $colors[$c['id']] = $c['color'];
    foreach ($prods as &$pr) { $pr['price'] = (float)$pr['price']; $pr['col'] = $colors[$pr['c']] ?? '#9E1B32'; }
    unset($pr);
    panel_header($opts['title'] ?? 'Satış Ekranı', $slug);
    $todayTotal = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl($p . '_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
    $todayCount = (int)val('SELECT COUNT(*) FROM ' . tbl($p . '_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
    ?>
    <div class="pos" id="pos" data-weigh="<?= !empty($opts['weigh']) ? 1 : 0 ?>">
      <div class="pos-left">
        <input class="pos-search" id="posSearch" type="search" placeholder="Ürün ara veya barkod okutun (Enter)…" autocomplete="off">
        <div class="pos-cats" id="posCats"><button class="on" data-c="">Tümü</button><?php foreach ($cats as $c): ?><button data-c="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></button><?php endforeach; ?></div>
        <div class="pos-grid" id="posGrid"></div>
      </div>
      <div class="pos-cart">
        <div class="pos-cart-h"><b>Sepet</b><span class="muted">Bugün: <?= $todayCount ?> fiş · <?= money($todayTotal) ?></span><button class="btn ghost sm" id="posClear">Temizle</button></div>
        <div class="pos-lines" id="posLines"></div>
        <div class="pos-sum">
          <div class="l"><span>Ara toplam</span><b id="posSub">0,00 ₺</b></div>
          <div class="l"><span>İndirim</span><input id="posDisc" type="text" inputmode="decimal" style="width:110px;text-align:right;padding:4px 8px" placeholder="0"></div>
          <div class="l"><span>TOPLAM</span><span class="tot" id="posTot">0,00 ₺</span></div>
        </div>
        <div class="pos-pay">
          <button class="btn ok lg" data-pay="nakit">Nakit</button>
          <button class="btn lg" data-pay="kart">Kredi Kartı</button>
          <button class="btn ghost" data-pay="karma" style="grid-column:1/-1">Karma ödeme (nakit + kart)</button>
        </div>
      </div>
    </div>
    <div class="modal" id="mQty"><div class="modal-box"><h2 id="mQtyT">Miktar</h2><p class="muted" id="mQtyS"></p>
      <input class="big-input" id="mQtyV" inputmode="decimal"><div class="numpad" data-target="mQtyV"></div>
      <div class="row"><button class="btn ghost" data-close>Vazgeç</button><button class="btn" id="mQtyOk">Ekle</button></div></div></div>
    <div class="modal" id="mPay"><div class="modal-box"><h2 id="mPayT">Ödeme</h2>
      <div class="kv" style="margin-bottom:10px"><dt>Toplam</dt><dd id="mPayTot"></dd></div>
      <label id="mPayL">Alınan nakit</label><input class="big-input" id="mPayV" inputmode="decimal"><div class="numpad" data-target="mPayV"></div>
      <div class="kv"><dt id="mPayRL">Para üstü</dt><dd id="mPayR">0,00 ₺</dd></div>
      <div class="row" style="margin-top:14px"><button class="btn ghost" data-close>Vazgeç</button><button class="btn ok" id="mPayOk">Satışı tamamla</button></div></div></div>
    <div class="modal" id="mDone"><div class="modal-box success"><div class="tick">✓</div><h2>Satış kaydedildi</h2><p id="mDoneT" class="muted"></p>
      <div class="row"><a class="btn ghost" id="mDoneP" target="_blank"><?= icon('print', 16) ?> Fiş yazdır</a><button class="btn" data-close>Yeni satış</button></div></div></div>
    <script>window.POS_DATA = <?= json_encode(['products' => $prods, 'csrf' => csrf_token(), 'url' => url('panel/' . $slug . '/p/satis')], JSON_UNESCAPED_UNICODE) ?>;</script>
    <?php
    panel_footer();
}

/** 80 mm fiş */
function pos_receipt($slug, $p) {
    $s = db_find($p . '_sales', (int)get('id'));
    if (!$s) { echo 'Fiş bulunamadı'; return; }
    $items = rows('SELECT * FROM ' . tbl($p . '_sale_items') . ' WHERE sale_id = ?', [$s['id']]);
    $u = $s['user_id'] ? db_find('users', $s['user_id']) : null;
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><title>Fiş <?= e($s['receipt_no']) ?></title>
    <style>body{font:13px/1.4 "Courier New",monospace;width:72mm;margin:0 auto;padding:6mm 0;color:#000}h1{font-size:16px;text-align:center;margin:0}.c{text-align:center}hr{border:0;border-top:1px dashed #000;margin:6px 0}table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:1px 0}.r{text-align:right}.big{font-size:17px;font-weight:bold}@media print{button{display:none}}</style></head>
    <body onload="window.print()"><h1><?= e(setting('firm_name', 'İncirPos')) ?></h1>
    <div class="c"><?= e(setting('firm_address')) ?><br><?= e(setting('firm_phone')) ?></div><hr>
    <div>Fiş: <?= e($s['receipt_no']) ?><br>Tarih: <?= e(tr_datetime($s['created_at'])) ?><?= $u ? '<br>Kasiyer: ' . e($u['name']) : '' ?><?= $s['status'] === 'iptal' ? '<br><b>*** İPTAL ***</b>' : '' ?></div><hr>
    <table><?php foreach ($items as $it): ?><tr><td colspan="2"><?= e($it['name']) ?></td></tr><tr><td><?= num($it['qty'], 3) ?> <?= e($it['unit']) ?> x <?= money($it['price'], false) ?></td><td class="r"><?= money($it['total'], false) ?></td></tr><?php endforeach; ?></table><hr>
    <table><?php if ($s['discount'] > 0): ?><tr><td>İndirim</td><td class="r">-<?= money($s['discount'], false) ?></td></tr><?php endif; ?>
    <tr><td>KDV</td><td class="r"><?= money($s['vat_total'], false) ?></td></tr>
    <tr class="big"><td>TOPLAM</td><td class="r"><?= money($s['total']) ?></td></tr>
    <tr><td>Ödeme</td><td class="r"><?= e(['nakit' => 'Nakit', 'kart' => 'Kredi Kartı', 'karma' => 'Karma'][$s['payment']] ?? '') ?></td></tr>
    <?php if ($s['payment'] === 'karma'): ?><tr><td>Nakit / Kart</td><td class="r"><?= money($s['cash'], false) ?> / <?= money($s['card'], false) ?></td></tr><?php endif; ?></table><hr>
    <div class="c">Bilgi fişidir. Mali değeri yoktur.<br>Teşekkür ederiz.</div><p class="c"><button onclick="window.print()">Yazdır</button></p></body></html><?php
}

/** Gün sonu verisi */
function pos_day_data($p, $date) {
    $s = row('SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(cash),0) cash, COALESCE(SUM(card),0) card, COALESCE(SUM(discount),0) disc, COALESCE(SUM(vat_total),0) vat FROM ' . tbl($p . '_sales') . " WHERE sale_date = ? AND status = 'tamam'", [$date]);
    $cancel = row('SELECT COUNT(*) n, COALESCE(SUM(total),0) total FROM ' . tbl($p . '_sales') . " WHERE sale_date = ? AND status = 'iptal'", [$date]);
    $items = rows('SELECT i.name, i.unit, SUM(i.qty) qty, SUM(i.total) total FROM ' . tbl($p . '_sale_items') . ' i JOIN ' . tbl($p . '_sales') . " s ON s.id = i.sale_id WHERE s.sale_date = ? AND s.status = 'tamam' GROUP BY i.name, i.unit ORDER BY total DESC", [$date]);
    $hours = rows('SELECT HOUR(created_at) h, COUNT(*) n, SUM(total) t FROM ' . tbl($p . '_sales') . " WHERE sale_date = ? AND status = 'tamam' GROUP BY HOUR(created_at) ORDER BY h", [$date]);
    return compact('s', 'cancel', 'items', 'hours');
}

function pos_day_html($title, $d, $date, $extraHtml = '') {
    $s = $d['s'];
    $h = '<table width="100%" cellpadding="6" style="border-collapse:collapse;font-size:14px">';
    $h .= '<tr><td>Tarih</td><td align="right"><b>' . tr_date($date) . '</b></td></tr>';
    $h .= '<tr><td>Fiş adedi</td><td align="right"><b>' . (int)$s['n'] . '</b></td></tr>';
    $h .= '<tr><td>Nakit</td><td align="right"><b>' . money($s['cash']) . '</b></td></tr>';
    $h .= '<tr><td>Kredi kartı</td><td align="right"><b>' . money($s['card']) . '</b></td></tr>';
    $h .= '<tr><td>İndirim</td><td align="right">' . money($s['disc']) . '</td></tr>';
    $h .= '<tr><td>KDV</td><td align="right">' . money($s['vat']) . '</td></tr>';
    $h .= '<tr><td>İptal (' . (int)$d['cancel']['n'] . ')</td><td align="right">' . money($d['cancel']['total']) . '</td></tr>';
    $h .= '<tr style="background:#fbf5ec"><td><b>GENEL TOPLAM</b></td><td align="right"><b style="color:#9E1B32;font-size:18px">' . money($s['total']) . '</b></td></tr></table>';
    $h .= $extraHtml;
    $h .= '<h3 style="margin-top:18px">Ürün bazında satış</h3><table width="100%" cellpadding="5" style="border-collapse:collapse;font-size:13px">';
    foreach ($d['items'] as $it) $h .= '<tr style="border-bottom:1px solid #eee"><td>' . e($it['name']) . '</td><td align="right">' . num($it['qty'], 3) . ' ' . e($it['unit']) . '</td><td align="right">' . money($it['total']) . '</td></tr>';
    if (!$d['items']) $h .= '<tr><td>Satış yok</td></tr>';
    return $h . '</table>';
}

/** Gün sonu sayfası */
function pos_day_page($slug, $p, $title = 'Gün Sonu', $extra = null) {
    $date = get('tarih', date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
    $d = pos_day_data($p, $date);
    $extraHtml = $extra ? call_user_func($extra, $date) : '';
    if (is_post() && post('act') === 'mail') {
        csrf_check();
        $to = setting('report_email', setting('firm_email'));
        $app = app_def($slug);
        $ok = $to && send_mail($to, $app['name'] . ' Gün Sonu - ' . tr_date($date), mail_template($app['name'] . ' · ' . $title, pos_day_html($title, $d, $date, $extraHtml)), $err);
        flash($ok ? 'ok' : 'err', $ok ? 'Rapor ' . $to . ' adresine gönderildi.' : 'Gönderilemedi: ' . ($to ? $err : 'Ayarlar > Rapor e-postası tanımlı değil.'));
        redirect('panel/' . $slug . '/p/gunsonu?tarih=' . $date);
    }
    panel_header($title, $slug);
    $s = $d['s'];
    echo '<div class="page-head"><h1>' . e($title) . '</h1><form class="btns" method="get"><input type="date" name="tarih" value="' . e($date) . '" onchange="this.form.submit()"></form></div>';
    echo '<div class="stats">' . stat_box('Toplam satış', money($s['total']), (int)$s['n'] . ' fiş', 'cash') . stat_box('Nakit', money($s['cash']), '', 'cash') . stat_box('Kredi kartı', money($s['card']), '', 'cash') . stat_box('İptal', money($d['cancel']['total']), (int)$d['cancel']['n'] . ' fiş', 'x') . '</div>';
    echo $extraHtml ? '<div class="card">' . $extraHtml . '</div>' : '';
    echo '<div class="grid2"><div class="card table-wrap"><table class="tbl"><thead><tr><th>Ürün</th><th class="r">Miktar</th><th class="r">Tutar</th></tr></thead><tbody>';
    foreach ($d['items'] as $it) echo '<tr><td>' . e($it['name']) . '</td><td class="r">' . num($it['qty'], 3) . ' ' . e($it['unit']) . '</td><td class="r">' . money($it['total']) . '</td></tr>';
    if (!$d['items']) echo '<tr><td colspan="3" class="empty">Bu tarihte satış yok.</td></tr>';
    echo '</tbody></table></div><div class="card"><h2>Saatlik dağılım</h2>';
    $max = 0; foreach ($d['hours'] as $h) $max = max($max, (float)$h['t']);
    foreach ($d['hours'] as $h) echo '<div style="display:grid;grid-template-columns:52px 1fr 110px;gap:10px;align-items:center;margin:6px 0"><b>' . str_pad($h['h'], 2, '0', STR_PAD_LEFT) . ':00</b><div class="bar"><i style="width:' . ($max ? round($h['t'] / $max * 100) : 0) . '%"></i></div><span class="r">' . money($h['t']) . '</span></div>';
    if (!$d['hours']) echo '<p class="muted">Veri yok.</p>';
    echo '<hr style="border:0;border-top:1px solid var(--line);margin:16px 0"><form method="post" class="btns">' . csrf_field() . '<input type="hidden" name="act" value="mail"><button class="btn">' . icon('mail', 16) . ' Raporu e-posta ile gönder</button><button type="button" class="btn ghost" onclick="print()">' . icon('print', 16) . ' Yazdır</button></form></div></div>';
    panel_footer();
}

/** Satış listesinde iptal düğmesi */
function pos_cancel_action($slug) {
    return function ($r) use ($slug) {
        $h = '<a class="ibtn" title="Fiş" target="_blank" href="' . e(url('panel/' . $slug . '/p/fis?id=' . $r['id'])) . '">' . icon('print', 16) . '</a> ';
        if ($r['status'] !== 'iptal') $h .= '<form method="post" class="inline" action="' . e(url('panel/' . $slug . '/p/satis')) . '" onsubmit="return confirm(\'Satış iptal edilsin mi?\')">' . csrf_field() . '<input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="_back" value="' . e($_SERVER['REQUEST_URI'] ?? '') . '"><button class="ibtn danger" title="İptal et">' . icon('x', 16) . '</button></form> ';
        return $h;
    };
}

/** Örnek veri */
function pos_seed($p, array $catalog, $unit = 'adet') {
    $i = 0;
    foreach ($catalog as $cat => $items) {
        $colors = ['#9E1B32', '#5b7f3a', '#b7791f', '#2d6a8a', '#7a4b9e', '#c2410c'];
        $cid = db_insert($p . '_categories', ['name' => $cat, 'color' => $colors[$i % 6], 'sort' => $i, 'active' => 1]);
        $j = 0;
        foreach ($items as $it) {
            $row = ['name' => $it[0], 'price' => $it[1], 'category_id' => $cid, 'unit' => $it[2] ?? $unit, 'vat' => $it[3] ?? '10', 'sort' => $j++, 'active' => 1];
            if (isset($it['extra'])) $row = array_merge($row, $it['extra']);
            db_insert($p . '_products', $row);
        }
        $i++;
    }
}
