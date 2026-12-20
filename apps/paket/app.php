<?php
/* Paket Servis & Kurye Takibi */
require_once __DIR__ . '/lib.php';
$st = ['alindi' => 'Alındı', 'hazirlaniyor' => 'Hazırlanıyor', 'hazir' => 'Hazır', 'yolda' => 'Yolda', 'teslim' => 'Teslim edildi', 'iptal' => 'İptal'];
$stb = ['alindi' => 'fig', 'hazirlaniyor' => 'warn', 'hazir' => 'info', 'yolda' => 'dark', 'teslim' => 'ok', 'iptal' => 'muted'];
return [
    'slug' => 'paket', 'name' => 'Paket Servis & Kurye', 'order' => 7, 'icon' => 'bike', 'color' => '#c2410c', 'version' => '1.0',
    'desc' => 'Telefon/web paket siparişleri, bölge ve teslimat ücreti, kurye atama, kurye mobil ekranı ve müşteri sipariş takibi.',
    'menu' => [
        ['label' => 'Canlı ekran', 'page' => 'canli'],
        ['label' => 'Siparişler', 'entity' => 'orders'],
        ['label' => 'Kurye raporu', 'page' => 'rapor'],
        ['label' => 'Kuryeler', 'entity' => 'couriers'],
        ['label' => 'Teslimat bölgeleri', 'entity' => 'zones'],
    ],
    'public' => [
        'siparis-takip' => ['label' => 'Sipariş takip', 'file' => 'public/track.php', 'desc' => 'Siparişinizin durumunu sorgulayın.'],
        'kurye' => ['label' => 'Kurye ekranı', 'file' => 'public/courier.php', 'desc' => 'Kurye PIN ile giriş yapar.', 'no_portal' => true],
    ],
    'entities' => [
        'couriers' => [
            'table' => 'pk_couriers', 'title' => 'Kuryeler', 'single' => 'Kurye', 'order' => 'active DESC, name',
            'fields' => [
                'name' => ['label' => 'Ad Soyad', 'type' => 'text', 'required' => true, 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'required' => true, 'list' => true],
                'vehicle' => ['label' => 'Araç', 'type' => 'select', 'options' => ['motor' => 'Motosiklet', 'bisiklet' => 'Bisiklet', 'araba' => 'Otomobil', 'yaya' => 'Yaya'], 'default' => 'motor', 'list' => true],
                'plate' => ['label' => 'Plaka', 'type' => 'text', 'list' => true],
                'pin' => ['label' => 'Kurye ekranı PIN', 'type' => 'text', 'required' => true, 'unique' => true, 'help' => '4-6 haneli; kurye /kurye adresinde bu PIN ile giriş yapar.'],
                'per_delivery' => ['label' => 'Paket başı ücret', 'type' => 'money', 'help' => 'Kurye hakediş raporu için'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
            'validate' => function ($d) { return preg_match('/^\d{4,6}$/', (string)$d['pin']) ? [] : ['PIN 4-6 haneli rakam olmalı.']; },
        ],
        'zones' => [
            'table' => 'pk_zones', 'title' => 'Teslimat bölgeleri', 'single' => 'Bölge', 'order' => 'name',
            'fields' => [
                'name' => ['label' => 'Bölge / mahalle', 'type' => 'text', 'required' => true, 'list' => true],
                'fee' => ['label' => 'Teslimat ücreti', 'type' => 'money', 'list' => true],
                'min_order' => ['label' => 'Min. sipariş', 'type' => 'money', 'list' => true],
                'eta_min' => ['label' => 'Tahmini süre (dk)', 'type' => 'int', 'list' => true, 'default' => 30],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'orders' => [
            'table' => 'pk_orders', 'title' => 'Siparişler', 'single' => 'Sipariş', 'order' => 'id DESC', 'search' => ['code', 'customer_name', 'phone', 'address'],
            'fields' => [
                'code' => ['label' => 'Takip kodu', 'type' => 'code', 'list' => true],
                'customer_name' => ['label' => 'Müşteri', 'type' => 'text', 'required' => true, 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'required' => true, 'list' => true],
                'zone_id' => ['label' => 'Bölge', 'type' => 'ref', 'ref' => ['table' => 'pk_zones'], 'list' => true, 'filter' => true],
                'address' => ['label' => 'Adres', 'type' => 'textarea', 'rows' => 2, 'required' => true],
                'items' => ['label' => 'Sipariş içeriği', 'type' => 'textarea', 'rows' => 4, 'required' => true, 'placeholder' => "2x Kuzu Döner\n1x Ayran"],
                'subtotal' => ['label' => 'Sipariş tutarı', 'type' => 'money', 'required' => true],
                'delivery_fee' => ['label' => 'Teslimat ücreti', 'type' => 'money', 'help' => 'Boş bırakılırsa bölge ücreti eklenir.'],
                'total' => ['label' => 'Toplam', 'type' => 'money', 'list' => true, 'form' => false],
                'payment' => ['label' => 'Ödeme', 'type' => 'select', 'options' => ['nakit' => 'Kapıda nakit', 'kart' => 'Kapıda kart', 'online' => 'Online ödendi', 'yemeksepeti' => 'Yemeksepeti', 'getir' => 'Getir', 'trendyol' => 'Trendyol Go'], 'default' => 'nakit', 'required' => true, 'list' => true, 'filter' => true],
                'channel' => ['label' => 'Kanal', 'type' => 'select', 'options' => ['telefon' => 'Telefon', 'whatsapp' => 'WhatsApp', 'web' => 'Web', 'pazaryeri' => 'Pazaryeri'], 'default' => 'telefon'],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => $st, 'badges' => $stb, 'default' => 'alindi', 'required' => true, 'list' => true, 'filter' => true],
                'courier_id' => ['label' => 'Kurye', 'type' => 'ref', 'ref' => ['table' => 'pk_couriers'], 'list' => true, 'filter' => true],
                'note' => ['label' => 'Not', 'type' => 'text'],
                'order_date' => ['label' => 'Tarih', 'type' => 'date', 'filter' => true, 'form' => false],
                'picked_at' => ['label' => 'Yola çıkış', 'type' => 'datetime', 'form' => false],
                'delivered_at' => ['label' => 'Teslim', 'type' => 'datetime', 'form' => false],
            ],
            'after_save' => function ($id, $d, $isNew) { pk_after_save($id, $isNew); },
        ],
    ],
    'dashboard' => function () {
        $a = (int)val('SELECT COUNT(*) FROM ' . tbl('pk_orders') . " WHERE status IN ('alindi','hazirlaniyor','hazir','yolda')");
        $t = (float)val('SELECT COALESCE(SUM(total),0) FROM ' . tbl('pk_orders') . " WHERE order_date = CURDATE() AND status <> 'iptal'");
        return [stat_box('Açık paket sipariş', $a, 'bugün ' . money($t), 'bike')];
    },
    'seed' => function () {
        $z1 = db_insert('pk_zones', ['name' => 'Merkez', 'fee' => 0, 'min_order' => 250, 'eta_min' => 25, 'active' => 1]);
        $z2 = db_insert('pk_zones', ['name' => 'Sanayi Mahallesi', 'fee' => 40, 'min_order' => 350, 'eta_min' => 40, 'active' => 1]);
        $c1 = db_insert('pk_couriers', ['name' => 'Emre Kurye', 'phone' => '0533 000 00 01', 'vehicle' => 'motor', 'plate' => '34 ABC 123', 'pin' => '5555', 'per_delivery' => 35, 'active' => 1]);
        db_insert('pk_couriers', ['name' => 'Serkan Kurye', 'phone' => '0533 000 00 02', 'vehicle' => 'motor', 'pin' => '6666', 'per_delivery' => 35, 'active' => 1]);
        $o = [['Deniz Aksoy', 'Merkez Mah. 12. Sok. No:4 D:3', "2x Kuzu Döner Dürüm\n2x Ayran", 520, $z1, 'alindi', null], ['Kerem Uçar', 'Sanayi Mah. Fabrika Cad. No:22', "1x Karışık Izgara\n1x Kola", 640, $z2, 'yolda', $c1], ['Selin Er', 'Merkez Mah. Çiçek Sok. 7', "3x Lahmacun\n1x Künefe", 580, $z1, 'teslim', $c1]];
        foreach ($o as $x) { $id = db_insert('pk_orders', ['customer_name' => $x[0], 'phone' => '0555 000 00 00', 'address' => $x[1], 'items' => $x[2], 'subtotal' => $x[3], 'zone_id' => $x[4], 'status' => $x[5], 'courier_id' => $x[6], 'payment' => 'nakit', 'channel' => 'telefon']); pk_after_save($id, true); }
    },
];
