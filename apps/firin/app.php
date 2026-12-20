<?php
/* Fırın Hızlı Satış & Maliyet (reçete bazlı) */
$ents = pos_entities('fr', [
    'units' => ['adet' => 'Adet', 'kg' => 'Kg', 'paket' => 'Paket', 'tepsi' => 'Tepsi'], 'default_vat' => '1', 'show_barcode' => true,
    'product_fields' => [
        'batch_yield' => ['label' => 'Bir partiden çıkan miktar', 'type' => 'qty', 'default' => 1, 'help' => 'Reçetedeki hammaddelerle kaç adet/kg ürün çıkıyor? (ör. 1 hamurdan 40 simit)'],
        'labor_cost' => ['label' => 'Parti başı işçilik maliyeti', 'type' => 'money', 'help' => 'Bir partiyi üretmenin işçilik payı (TL)'],
        'overhead_pct' => ['label' => 'Genel gider payı %', 'type' => 'decimal', 'help' => 'Enerji, kira, ambalaj vb. için hammadde+işçiliğe eklenecek oran. Boşsa ayarlardaki varsayılan kullanılır.'],
    ],
]);
$ents['sales']['row_actions'] = pos_cancel_action('firin');
$ents['ingredients'] = [
    'table' => 'fr_ingredients', 'title' => 'Hammaddeler', 'single' => 'Hammadde', 'order' => 'name', 'search' => ['name', 'supplier'],
    'intro' => 'Un, maya, yağ, şeker gibi hammaddeler ve son alış fiyatları. Fiyat değiştiğinde ürün maliyetleri otomatik yeniden hesaplanır.',
    'fields' => [
        'name' => ['label' => 'Hammadde', 'type' => 'text', 'required' => true, 'list' => true],
        'unit' => ['label' => 'Birim', 'type' => 'select', 'options' => ['kg' => 'Kg', 'gr' => 'Gram', 'lt' => 'Litre', 'ml' => 'Ml', 'adet' => 'Adet'], 'required' => true, 'default' => 'kg', 'list' => true],
        'unit_price' => ['label' => 'Birim alış fiyatı', 'type' => 'money', 'required' => true, 'list' => true],
        'supplier' => ['label' => 'Tedarikçi', 'type' => 'text', 'list' => true],
        'stock' => ['label' => 'Stok miktarı', 'type' => 'qty', 'list' => true],
    ],
];
$ents['recipes'] = [
    'table' => 'fr_recipes', 'title' => 'Reçeteler', 'single' => 'Reçete satırı', 'order' => 'product_id, id',
    'intro' => 'Her ürün için bir partide kullanılan hammadde miktarlarını girin. Miktar, hammaddenin biriminde yazılır.',
    'fields' => [
        'product_id' => ['label' => 'Ürün', 'type' => 'ref', 'ref' => ['table' => 'fr_products'], 'required' => true, 'list' => true, 'filter' => true],
        'ingredient_id' => ['label' => 'Hammadde', 'type' => 'ref', 'ref' => ['table' => 'fr_ingredients'], 'required' => true, 'list' => true],
        'qty' => ['label' => 'Miktar (hammadde biriminde)', 'type' => 'qty', 'required' => true, 'list' => true],
        'line_cost' => ['label' => 'Satır maliyeti', 'type' => 'computed', 'list' => true, 'fmt' => function ($v, $r) { $i = db_find('fr_ingredients', $r['ingredient_id']); return $i ? money($i['unit_price'] * $r['qty']) : ''; }],
    ],
];
return [
    'slug' => 'firin', 'name' => 'Fırın Hızlı Satış & Maliyet', 'order' => 11, 'icon' => 'bread', 'color' => '#b7791f', 'version' => '1.0',
    'desc' => 'Fırın ve pastaneler için barkodlu hızlı satış; hammadde ve reçeteden ürün maliyeti, kâr marjı ve önerilen fiyat.',
    'menu' => [
        ['label' => 'Satış ekranı', 'page' => 'satis'],
        ['label' => 'Maliyet & fiyat', 'page' => 'maliyet'],
        ['label' => 'Satışlar', 'entity' => 'sales'],
        ['label' => 'Gün sonu', 'page' => 'gunsonu'],
        ['label' => 'Ürünler', 'entity' => 'products'],
        ['label' => 'Reçeteler', 'entity' => 'recipes'],
        ['label' => 'Hammaddeler', 'entity' => 'ingredients'],
        ['label' => 'Kategoriler', 'entity' => 'categories'],
    ],
    'settings' => [
        'fr_overhead' => ['label' => 'Varsayılan genel gider payı %', 'type' => 'decimal', 'default' => '25'],
        'fr_target_margin' => ['label' => 'Hedef kâr marjı % (önerilen fiyat için)', 'type' => 'decimal', 'default' => '35'],
    ],
    'entities' => $ents,
    'dashboard' => function () {
        $t = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl('fr_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
        return [stat_box('Fırın satışı (bugün)', money($t), '', 'bread')];
    },
    'seed' => function () {
        $ing = [];
        foreach ([['Un (Tip 550)', 'kg', 22], ['Maya', 'kg', 90], ['Tuz', 'kg', 12], ['Şeker', 'kg', 38], ['Tereyağı', 'kg', 420], ['Süt', 'lt', 32], ['Yumurta', 'adet', 4.5], ['Susam', 'kg', 180], ['Pekmez', 'kg', 110]] as $x) $ing[$x[0]] = db_insert('fr_ingredients', ['name' => $x[0], 'unit' => $x[1], 'unit_price' => $x[2], 'stock' => 0]);
        pos_seed('fr', [
            'Ekmek' => [['Somun Ekmek', 15, 'adet', '1', 'extra' => ['batch_yield' => 60, 'labor_cost' => 250, 'barcode' => '1001']], ['Tam Buğday Ekmeği', 30, 'adet', '1', 'extra' => ['batch_yield' => 40, 'labor_cost' => 250, 'barcode' => '1002']]],
            'Simit & Poğaça' => [['Simit', 20, 'adet', '1', 'extra' => ['batch_yield' => 80, 'labor_cost' => 400, 'barcode' => '2001']], ['Peynirli Poğaça', 25, 'adet', '1', 'extra' => ['batch_yield' => 50, 'labor_cost' => 300, 'barcode' => '2002']]],
            'Pasta' => [['Kuru Pasta', 480, 'kg', '1', 'extra' => ['batch_yield' => 5, 'labor_cost' => 600]]],
        ]);
        $p = function ($n) { return (int)val('SELECT id FROM ' . tbl('fr_products') . ' WHERE name = ?', [$n]); };
        $r = function ($prod, $i, $q) use ($p, $ing) { db_insert('fr_recipes', ['product_id' => $p($prod), 'ingredient_id' => $ing[$i], 'qty' => $q]); };
        $r('Somun Ekmek', 'Un (Tip 550)', 15); $r('Somun Ekmek', 'Maya', 0.3); $r('Somun Ekmek', 'Tuz', 0.3);
        $r('Simit', 'Un (Tip 550)', 10); $r('Simit', 'Susam', 1.5); $r('Simit', 'Pekmez', 1); $r('Simit', 'Maya', 0.2);
        $r('Peynirli Poğaça', 'Un (Tip 550)', 4); $r('Peynirli Poğaça', 'Tereyağı', 1); $r('Peynirli Poğaça', 'Süt', 1); $r('Peynirli Poğaça', 'Yumurta', 6);
        $r('Kuru Pasta', 'Un (Tip 550)', 2.5); $r('Kuru Pasta', 'Tereyağı', 1.2); $r('Kuru Pasta', 'Şeker', 1); $r('Kuru Pasta', 'Yumurta', 10);
    },
];
