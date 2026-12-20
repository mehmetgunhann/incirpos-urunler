<?php
/* QR Menü */
return [
    'slug' => 'qrmenu', 'name' => 'QR Menü', 'order' => 2, 'icon' => 'menu', 'color' => '#5b7f3a', 'version' => '1.0',
    'desc' => 'Masadaki QR koddan açılan dijital menü: şube, kategori, ürün görseli, alerjen bilgisi ve ziyaret raporu.',
    'menu' => [
        ['label' => 'Ürünler', 'entity' => 'products'],
        ['label' => 'Kategoriler', 'entity' => 'categories'],
        ['label' => 'Şubeler', 'entity' => 'locations'],
        ['label' => 'QR kodlar', 'page' => 'qr'],
        ['label' => 'Ziyaret raporu', 'page' => 'rapor'],
    ],
    'public' => ['menu' => ['label' => 'QR Menü', 'file' => 'public/menu.php', 'desc' => 'Menümüzü inceleyin.']],
    'settings' => [
        'qm_theme' => ['label' => 'Menü teması', 'type' => 'select', 'options' => ['krem' => 'Krem (açık)', 'koyu' => 'Koyu (gece)'], 'default' => 'krem', 'required' => true],
        'qm_title' => ['label' => 'Menü başlığı', 'type' => 'text', 'default' => 'Menümüz'],
        'qm_footer' => ['label' => 'Menü alt notu', 'type' => 'textarea', 'default' => 'Fiyatlarımıza KDV dahildir. Alerjen bilgisi için lütfen servis ekibimize danışın.'],
    ],
    'entities' => [
        'locations' => [
            'table' => 'qm_locations', 'title' => 'Şubeler', 'single' => 'Şube', 'order' => 'sort, name',
            'intro' => 'Tek şubeniz varsa bir kayıt yeterli. Birden fazla şube varsa misafir önce şube seçer; her şubenin kendi QR kodu olur.',
            'fields' => [
                'name' => ['label' => 'Şube adı', 'type' => 'text', 'required' => true, 'list' => true],
                'wifi' => ['label' => 'Wi-Fi bilgisi', 'type' => 'text', 'list' => true],
                'sort' => ['label' => 'Sıra', 'type' => 'int'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'categories' => [
            'table' => 'qm_categories', 'title' => 'Kategoriler', 'single' => 'Kategori', 'order' => 'sort, name', 'search' => ['name'],
            'fields' => [
                'name' => ['label' => 'Kategori adı', 'type' => 'text', 'required' => true, 'list' => true],
                'name_en' => ['label' => 'Adı (İngilizce)', 'type' => 'text'],
                'location_id' => ['label' => 'Şube', 'type' => 'ref', 'ref' => ['table' => 'qm_locations'], 'list' => true, 'filter' => true, 'help' => 'Boş = tüm şubelerde görünür'],
                'image' => ['label' => 'Görsel', 'type' => 'image', 'list' => true],
                'sort' => ['label' => 'Sıra', 'type' => 'int', 'list' => true],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'products' => [
            'table' => 'qm_products', 'title' => 'Ürünler', 'single' => 'Ürün', 'order' => 'category_id, sort, name', 'search' => ['name', 'description'], 'per' => 50,
            'fields' => [
                'name' => ['label' => 'Ürün adı', 'type' => 'text', 'required' => true, 'list' => true],
                'category_id' => ['label' => 'Kategori', 'type' => 'ref', 'ref' => ['table' => 'qm_categories'], 'required' => true, 'list' => true, 'filter' => true],
                'price' => ['label' => 'Fiyat', 'type' => 'money', 'list' => true],
                'image' => ['label' => 'Görsel', 'type' => 'image', 'list' => true],
                'description' => ['label' => 'Açıklama', 'type' => 'textarea', 'rows' => 2],
                'name_en' => ['label' => 'Adı (İngilizce)', 'type' => 'text'],
                'description_en' => ['label' => 'Açıklama (İngilizce)', 'type' => 'textarea', 'rows' => 2],
                'tag' => ['label' => 'Etiket', 'type' => 'select', 'options' => ['yeni' => 'Yeni', 'sef' => 'Şefin önerisi', 'populer' => 'Popüler', 'vegan' => 'Vegan', 'vejetaryen' => 'Vejetaryen', 'aci' => 'Acılı', 'glutensiz' => 'Glutensiz'], 'badges' => ['yeni' => 'info', 'sef' => 'fig', 'populer' => 'warn', 'vegan' => 'ok', 'vejetaryen' => 'ok', 'aci' => 'err', 'glutensiz' => 'ok'], 'list' => true],
                'allergens' => ['label' => 'Alerjenler', 'type' => 'text', 'placeholder' => 'Gluten, süt, fındık…'],
                'calories' => ['label' => 'Kalori (kcal)', 'type' => 'int'],
                'portion' => ['label' => 'Porsiyon / gramaj', 'type' => 'text', 'placeholder' => '250 gr'],
                'featured' => ['label' => 'Öne çıkar', 'type' => 'bool'],
                'sort' => ['label' => 'Sıra', 'type' => 'int'],
                'active' => ['label' => 'Menüde göster', 'type' => 'bool', 'default' => 1, 'list' => true, 'filter' => true],
            ],
        ],
        'visits' => [
            'table' => 'qm_visits', 'title' => 'Ziyaretler', 'hidden' => true, 'no_create' => true, 'no_edit' => true,
            'fields' => ['location_id' => ['type' => 'ref', 'ref' => ['table' => 'qm_locations']], 'visit_date' => ['type' => 'date'], 'lang' => ['type' => 'text'], 'device' => ['type' => 'text']],
        ],
    ],
    'dashboard' => function () {
        $t = (int)val('SELECT COUNT(*) FROM ' . tbl('qm_visits') . ' WHERE visit_date = CURDATE()');
        $p = (int)val('SELECT COUNT(*) FROM ' . tbl('qm_products') . ' WHERE active = 1');
        return [stat_box('Menü ziyareti (bugün)', $t, $p . ' aktif ürün', 'qr')];
    },
    'seed' => function () {
        $l = db_insert('qm_locations', ['name' => 'Merkez Şube', 'wifi' => 'Misafir / 12345678', 'sort' => 1, 'active' => 1]);
        $data = [
            'Kahvaltı' => [['Serpme Kahvaltı (2 kişilik)', 950, 'Köy peyniri, zeytin, bal-kaymak, reçeller, sıcaklar ve sınırsız çay', 'sef'], ['Menemen', 220, 'Domates, biber ve köy yumurtası', ''], ['Sucuklu Yumurta', 260, 'Kasap sucuk, iki yumurta', '']],
            'Ana Yemekler' => [['Kuzu Tandır', 690, 'Kendi suyunda 6 saat pişmiş kuzu, iç pilav ile', 'populer'], ['Izgara Köfte', 420, 'El yapımı köfte, közlenmiş biber-domates', ''], ['Tavuk Şiş', 380, 'Marine tavuk göğsü, bulgur pilavı', '']],
            'Tatlılar' => [['Fırın Sütlaç', 160, 'Taş fırında', ''], ['Künefe', 240, 'Hatay peyniri ile', 'yeni']],
            'İçecekler' => [['Çay', 30, '', ''], ['Türk Kahvesi', 90, 'Lokum ile', ''], ['Ayran', 50, 'Yayık ayranı', ''], ['Taze Portakal Suyu', 110, '', 'vegan']],
        ];
        $i = 0;
        foreach ($data as $cat => $items) {
            $cid = db_insert('qm_categories', ['name' => $cat, 'sort' => $i++, 'active' => 1]);
            foreach ($items as $j => $it) db_insert('qm_products', ['name' => $it[0], 'price' => $it[1], 'description' => $it[2], 'tag' => $it[3] ?: null, 'category_id' => $cid, 'sort' => $j, 'active' => 1, 'featured' => $it[3] === 'sef' ? 1 : 0]);
        }
    },
];
