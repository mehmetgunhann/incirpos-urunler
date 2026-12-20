<?php
/* Manav Hızlı Satış & Maliyet (alış + fire + gider payı) */
$ents = pos_entities('mn', [
    'units' => ['kg' => 'Kg', 'adet' => 'Adet', 'demet' => 'Demet', 'kasa' => 'Kasa', 'paket' => 'Paket'], 'default_unit' => 'kg', 'default_vat' => '1', 'show_barcode' => true,
    'product_fields' => [
        'purchase_price' => ['label' => 'Son alış fiyatı (birim)', 'type' => 'money', 'list' => true, 'help' => 'Alım kaydı girdikçe otomatik güncellenir.'],
        'waste_pct' => ['label' => 'Fire %', 'type' => 'decimal', 'list' => true, 'help' => 'Çürüme, ayıklama, tartı kaybı. Ör. domates 8, muz 12.'],
        'origin' => ['label' => 'Menşei', 'type' => 'text'],
    ],
]);
$ents['sales']['row_actions'] = pos_cancel_action('manav');
$ents['purchases'] = [
    'table' => 'mn_purchases', 'title' => 'Alımlar (hal / tedarikçi)', 'single' => 'Alım', 'order' => 'purchase_date DESC, id DESC', 'search' => ['supplier', 'note'],
    'intro' => 'Halden veya tedarikçiden yapılan alımlar. Son 30 günün ağırlıklı ortalama alış fiyatı maliyet hesabında kullanılır.',
    'fields' => [
        'purchase_date' => ['label' => 'Tarih', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true, 'default' => function () { return date('Y-m-d'); }],
        'product_id' => ['label' => 'Ürün', 'type' => 'ref', 'ref' => ['table' => 'mn_products'], 'required' => true, 'list' => true, 'filter' => true],
        'qty' => ['label' => 'Miktar', 'type' => 'qty', 'required' => true, 'list' => true],
        'unit_price' => ['label' => 'Birim alış fiyatı', 'type' => 'money', 'required' => true, 'list' => true],
        'total' => ['label' => 'Tutar', 'type' => 'computed', 'list' => true, 'fmt' => function ($v, $r) { return money($r['qty'] * $r['unit_price']); }],
        'supplier' => ['label' => 'Tedarikçi / komisyoncu', 'type' => 'text', 'list' => true],
        'note' => ['label' => 'Not', 'type' => 'text'],
    ],
    'after_save' => function ($id, $d, $isNew) {
        $last = row('SELECT unit_price FROM ' . tbl('mn_purchases') . ' WHERE product_id = ? ORDER BY purchase_date DESC, id DESC LIMIT 1', [$d['product_id']]);
        if ($last) db_update('mn_products', ['purchase_price' => $last['unit_price']], $d['product_id']);
    },
];
return [
    'slug' => 'manav', 'name' => 'Manav Hızlı Satış & Maliyet', 'order' => 12, 'icon' => 'apple', 'color' => '#5b7f3a', 'version' => '1.0',
    'desc' => 'Tartılı (kg) hızlı satış, hal alımları, fire oranı ve gider payıyla gerçek kg maliyeti ve önerilen satış fiyatı.',
    'menu' => [
        ['label' => 'Satış ekranı', 'page' => 'satis'],
        ['label' => 'Maliyet & fiyat', 'page' => 'maliyet'],
        ['label' => 'Alımlar', 'entity' => 'purchases'],
        ['label' => 'Satışlar', 'entity' => 'sales'],
        ['label' => 'Gün sonu', 'page' => 'gunsonu'],
        ['label' => 'Ürünler', 'entity' => 'products'],
        ['label' => 'Kategoriler', 'entity' => 'categories'],
    ],
    'settings' => [
        'mn_monthly_expense' => ['label' => 'Aylık sabit gider (kira, personel, enerji, poşet)', 'type' => 'money', 'default' => '60000'],
        'mn_monthly_volume' => ['label' => 'Aylık tahmini satış miktarı (kg)', 'type' => 'qty', 'default' => '6000', 'help' => 'Gider payı = aylık gider ÷ aylık miktar'],
        'mn_target_margin' => ['label' => 'Hedef kâr marjı %', 'type' => 'decimal', 'default' => '20'],
    ],
    'entities' => $ents,
    'dashboard' => function () {
        $t = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl('mn_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
        return [stat_box('Manav satışı (bugün)', money($t), '', 'apple')];
    },
    'seed' => function () {
        pos_seed('mn', [
            'Meyve' => [['Elma (Amasya)', 45, 'kg', '1', 'extra' => ['purchase_price' => 28, 'waste_pct' => 6, 'barcode' => '101']], ['Muz', 75, 'kg', '1', 'extra' => ['purchase_price' => 52, 'waste_pct' => 12, 'barcode' => '102']], ['Portakal', 35, 'kg', '1', 'extra' => ['purchase_price' => 20, 'waste_pct' => 7, 'barcode' => '103']], ['Ananas', 120, 'adet', '1', 'extra' => ['purchase_price' => 75, 'waste_pct' => 5]]],
            'Sebze' => [['Domates', 40, 'kg', '1', 'extra' => ['purchase_price' => 22, 'waste_pct' => 10, 'barcode' => '201']], ['Salatalık', 35, 'kg', '1', 'extra' => ['purchase_price' => 18, 'waste_pct' => 8, 'barcode' => '202']], ['Patates', 25, 'kg', '1', 'extra' => ['purchase_price' => 14, 'waste_pct' => 4, 'barcode' => '203']], ['Soğan', 20, 'kg', '1', 'extra' => ['purchase_price' => 10, 'waste_pct' => 5]]],
            'Yeşillik' => [['Maydanoz', 15, 'demet', '1', 'extra' => ['purchase_price' => 6, 'waste_pct' => 15]], ['Marul', 30, 'adet', '1', 'extra' => ['purchase_price' => 14, 'waste_pct' => 12]]],
        ], 'kg');
        foreach (rows('SELECT id, purchase_price FROM ' . tbl('mn_products') . ' LIMIT 6') as $i => $p) db_insert('mn_purchases', ['purchase_date' => date('Y-m-d', strtotime('-' . $i . ' day')), 'product_id' => $p['id'], 'qty' => 100, 'unit_price' => $p['purchase_price'], 'supplier' => 'Hal - Örnek Komisyon']);
    },
];
