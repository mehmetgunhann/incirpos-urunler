<?php
/* Kasa Uygulaması: hızlı satış + kasa giriş/çıkış + gün sonu */
$ents = pos_entities('ks', ['units' => ['adet' => 'Adet', 'porsiyon' => 'Porsiyon', 'kg' => 'Kg', 'lt' => 'Litre'], 'default_vat' => '10']);
$ents['sales']['row_actions'] = pos_cancel_action('kasa');
$ents['movements'] = [
    'table' => 'ks_movements', 'title' => 'Kasa hareketleri', 'single' => 'Hareket', 'order' => 'move_date DESC, id DESC', 'search' => ['description'],
    'intro' => 'Satış dışı nakit giriş ve çıkışları: gider, avans, tedarikçi ödemesi, bankaya yatan vb. Gün sonunda kasadaki nakit hesabına dahil edilir.',
    'fields' => [
        'move_date' => ['label' => 'Tarih', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true, 'default' => function () { return date('Y-m-d'); }],
        'direction' => ['label' => 'Yön', 'type' => 'select', 'options' => ['giris' => 'Giriş (+)', 'cikis' => 'Çıkış (−)'], 'badges' => ['giris' => 'ok', 'cikis' => 'err'], 'required' => true, 'list' => true, 'filter' => true, 'default' => 'cikis'],
        'kind' => ['label' => 'Tür', 'type' => 'select', 'options' => ['acilis' => 'Açılış nakiti', 'gider' => 'Gider', 'tedarikci' => 'Tedarikçi ödemesi', 'avans' => 'Personel avansı', 'banka' => 'Bankaya yatan', 'diger' => 'Diğer'], 'required' => true, 'list' => true, 'filter' => true, 'default' => 'gider'],
        'amount' => ['label' => 'Tutar', 'type' => 'money', 'required' => true, 'list' => true],
        'description' => ['label' => 'Açıklama', 'type' => 'text', 'list' => true],
        'user_id' => ['label' => 'Kaydeden', 'type' => 'ref', 'ref' => ['table' => 'users'], 'list' => true, 'form' => false],
    ],
    'after_save' => function ($id, $data, $isNew) { if ($isNew) db_update('ks_movements', ['user_id' => current_user()['id']], $id); },
];
return [
    'slug' => 'kasa', 'name' => 'Kasa', 'order' => 3, 'icon' => 'cash', 'color' => '#2B1A1D', 'version' => '1.0',
    'desc' => 'Dokunmatik hızlı satış ekranı, nakit/kart/karma ödeme, fiş, kasa giriş-çıkış ve e-postalı gün sonu raporu.',
    'menu' => [
        ['label' => 'Satış ekranı', 'page' => 'satis'],
        ['label' => 'Satışlar', 'entity' => 'sales'],
        ['label' => 'Kasa hareketleri', 'entity' => 'movements'],
        ['label' => 'Gün sonu', 'page' => 'gunsonu'],
        ['label' => 'Ürünler', 'entity' => 'products'],
        ['label' => 'Kategoriler', 'entity' => 'categories'],
    ],
    'entities' => $ents,
    'dashboard' => function () {
        $t = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl('ks_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
        $n = (int)val('SELECT COUNT(*) FROM ' . tbl('ks_sales') . " WHERE sale_date = CURDATE() AND status='tamam'");
        return [stat_box('Kasa satışı (bugün)', money($t), $n . ' fiş', 'cash')];
    },
    'seed' => function () {
        pos_seed('ks', [
            'Ana Yemek' => [['Kuzu Döner Porsiyon', 420, 'porsiyon'], ['Izgara Köfte', 380, 'porsiyon'], ['Tavuk Şiş', 340, 'porsiyon'], ['Lahmacun', 120, 'adet']],
            'Başlangıç' => [['Mercimek Çorbası', 120, 'adet'], ['Humus', 140, 'adet'], ['Çoban Salata', 130, 'adet']],
            'Tatlı' => [['Künefe', 220, 'adet'], ['Sütlaç', 140, 'adet']],
            'İçecek' => [['Ayran', 50, 'adet', '20'], ['Kola', 70, 'adet', '20'], ['Su', 25, 'adet', '20'], ['Çay', 30, 'adet']],
        ]);
        db_insert('ks_movements', ['move_date' => date('Y-m-d'), 'direction' => 'giris', 'kind' => 'acilis', 'amount' => 1000, 'description' => 'Gün başı açılış nakiti']);
    },
];
