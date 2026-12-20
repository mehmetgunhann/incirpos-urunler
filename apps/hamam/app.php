<?php
/* Hamam & Sauna Sistemi */
return [
    'slug' => 'hamam', 'name' => 'Hamam & Sauna', 'order' => 10, 'icon' => 'steam', 'color' => '#0f766e', 'version' => '1.0',
    'desc' => 'Hamam, sauna, buhar, kese-köpük ve masaj seansları; süre sayaçlı canlı salon ekranı, dolap takibi, tellak/natır ve gün sonu.',
    'menu' => [
        ['label' => 'Salon (canlı)', 'page' => 'salon'],
        ['label' => 'Seanslar', 'entity' => 'sessions'],
        ['label' => 'Gün sonu', 'page' => 'gunsonu'],
        ['label' => 'Hizmetler', 'entity' => 'services'],
        ['label' => 'Dolaplar', 'entity' => 'lockers'],
        ['label' => 'Personel', 'entity' => 'staff'],
    ],
    'entities' => [
        'services' => [
            'table' => 'hm_services', 'title' => 'Hizmetler', 'single' => 'Hizmet', 'order' => 'sort, name',
            'fields' => [
                'name' => ['label' => 'Hizmet', 'type' => 'text', 'required' => true, 'list' => true],
                'category' => ['label' => 'Tür', 'type' => 'select', 'options' => ['hamam' => 'Hamam', 'sauna' => 'Sauna', 'buhar' => 'Buhar odası', 'kese' => 'Kese-köpük', 'masaj' => 'Masaj', 'paket' => 'Paket', 'urun' => 'Ürün (peştamal, sabun…)'], 'required' => true, 'list' => true, 'filter' => true, 'default' => 'hamam'],
                'duration_min' => ['label' => 'Süre (dk)', 'type' => 'int', 'list' => true, 'default' => 60],
                'price' => ['label' => 'Fiyat', 'type' => 'money', 'required' => true, 'list' => true],
                'gender' => ['label' => 'Bölüm', 'type' => 'select', 'options' => ['karma' => 'Herkes', 'erkek' => 'Erkek', 'kadin' => 'Kadın'], 'default' => 'karma', 'list' => true],
                'sort' => ['label' => 'Sıra', 'type' => 'int'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'lockers' => [
            'table' => 'hm_lockers', 'title' => 'Dolaplar', 'single' => 'Dolap', 'order' => 'section, CAST(locker_no AS UNSIGNED), locker_no', 'per' => 100,
            'fields' => [
                'locker_no' => ['label' => 'Dolap no', 'type' => 'text', 'required' => true, 'list' => true],
                'section' => ['label' => 'Bölüm', 'type' => 'select', 'options' => ['erkek' => 'Erkek', 'kadin' => 'Kadın', 'karma' => 'Karma / aile'], 'required' => true, 'default' => 'erkek', 'list' => true, 'filter' => true],
                'broken' => ['label' => 'Arızalı', 'type' => 'bool', 'list' => true],
            ],
        ],
        'staff' => [
            'table' => 'hm_staff', 'title' => 'Personel', 'single' => 'Personel', 'order' => 'name',
            'fields' => [
                'name' => ['label' => 'Ad Soyad', 'type' => 'text', 'required' => true, 'list' => true],
                'role' => ['label' => 'Görev', 'type' => 'select', 'options' => ['tellak' => 'Tellak', 'natir' => 'Natır', 'masor' => 'Masör / masöz', 'gorevli' => 'Görevli'], 'required' => true, 'list' => true],
                'commission_pct' => ['label' => 'Prim %', 'type' => 'decimal', 'list' => true, 'help' => 'Yaptığı hizmetlerden prim oranı (gün sonu raporunda hesaplanır).'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'sessions' => [
            'table' => 'hm_sessions', 'title' => 'Seanslar', 'single' => 'Seans', 'order' => 'id DESC', 'search' => ['customer_name', 'phone'], 'no_create' => true,
            'fields' => [
                'session_date' => ['label' => 'Tarih', 'type' => 'date', 'list' => true, 'filter' => true, 'form' => false],
                'customer_name' => ['label' => 'Müşteri', 'type' => 'text', 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel'],
                'gender' => ['label' => 'Bölüm', 'type' => 'select', 'options' => ['erkek' => 'Erkek', 'kadin' => 'Kadın', 'karma' => 'Karma'], 'list' => true],
                'people' => ['label' => 'Kişi', 'type' => 'int', 'list' => true, 'default' => 1],
                'services' => ['label' => 'Hizmetler', 'type' => 'textarea', 'list' => true, 'form' => false],
                'service_ids' => ['label' => 'Hizmet ID', 'type' => 'text', 'form' => false, 'export' => false],
                'locker_id' => ['label' => 'Dolap', 'type' => 'ref', 'ref' => ['table' => 'hm_lockers', 'label' => 'locker_no'], 'list' => true],
                'staff_id' => ['label' => 'Personel', 'type' => 'ref', 'ref' => ['table' => 'hm_staff'], 'list' => true, 'filter' => true],
                'planned_min' => ['label' => 'Süre (dk)', 'type' => 'int'],
                'started_at' => ['label' => 'Başlangıç', 'type' => 'datetime', 'list' => true, 'form' => false],
                'ended_at' => ['label' => 'Bitiş', 'type' => 'datetime', 'form' => false],
                'total' => ['label' => 'Tutar', 'type' => 'money', 'list' => true],
                'payment' => ['label' => 'Ödeme', 'type' => 'select', 'options' => ['nakit' => 'Nakit', 'kart' => 'Kart', 'havale' => 'Havale', 'acik' => 'Açık hesap'], 'list' => true, 'filter' => true],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => ['aktif' => 'Aktif', 'bitti' => 'Bitti', 'iptal' => 'İptal'], 'badges' => ['aktif' => 'ok', 'bitti' => 'muted', 'iptal' => 'err'], 'list' => true, 'filter' => true, 'required' => true],
                'note' => ['label' => 'Not', 'type' => 'text'],
            ],
        ],
    ],
    'dashboard' => function () {
        $a = (int)val('SELECT COALESCE(SUM(people),0) FROM ' . tbl('hm_sessions') . " WHERE status = 'aktif'");
        $t = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl('hm_sessions') . " WHERE session_date = CURDATE() AND status <> 'iptal'");
        return [stat_box('Hamamda şu an', $a . ' kişi', 'bugün ' . money($t), 'steam')];
    },
    'seed' => function () {
        $s = [['Hamam girişi', 'hamam', 90, 450], ['Kese-köpük', 'kese', 30, 400], ['Sauna', 'sauna', 30, 250], ['Buhar odası', 'buhar', 30, 200], ['Klasik masaj (50 dk)', 'masaj', 50, 1200], ['Osmanlı paketi (hamam+kese+masaj)', 'paket', 150, 1800], ['Peştamal', 'urun', 0, 150]];
        foreach ($s as $i => $x) db_insert('hm_services', ['name' => $x[0], 'category' => $x[1], 'duration_min' => $x[2], 'price' => $x[3], 'gender' => 'karma', 'sort' => $i, 'active' => 1]);
        for ($i = 1; $i <= 20; $i++) db_insert('hm_lockers', ['locker_no' => (string)$i, 'section' => 'erkek']);
        for ($i = 1; $i <= 12; $i++) db_insert('hm_lockers', ['locker_no' => 'K' . $i, 'section' => 'kadin']);
        db_insert('hm_staff', ['name' => 'Ramazan Usta', 'role' => 'tellak', 'commission_pct' => 20, 'active' => 1]);
        db_insert('hm_staff', ['name' => 'Gülsüm Hanım', 'role' => 'natir', 'commission_pct' => 20, 'active' => 1]);
        db_insert('hm_staff', ['name' => 'Selin', 'role' => 'masor', 'commission_pct' => 25, 'active' => 1]);
    },
];
