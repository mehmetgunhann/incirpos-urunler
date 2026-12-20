<?php
/* Rezervasyon Uygulaması */
$status = ['bekliyor' => 'Bekliyor', 'onaylandi' => 'Onaylandı', 'geldi' => 'Geldi', 'gelmedi' => 'Gelmedi', 'iptal' => 'İptal'];
$badges = ['bekliyor' => 'warn', 'onaylandi' => 'info', 'geldi' => 'ok', 'gelmedi' => 'err', 'iptal' => 'muted'];
return [
    'slug' => 'rezervasyon', 'name' => 'Rezervasyon', 'order' => 1, 'icon' => 'calendar', 'color' => '#9E1B32', 'version' => '1.0',
    'desc' => 'Online masa rezervasyonu, çoklu şube, onay e-postaları ve günlük rezervasyon listesi.',
    'menu' => [
        ['label' => 'Bugün', 'page' => 'bugun'],
        ['label' => 'Tüm rezervasyonlar', 'entity' => 'reservations'],
        ['label' => 'Şubeler', 'entity' => 'locations'],
        ['label' => 'Alanlar', 'entity' => 'areas'],
    ],
    'public' => ['rezervasyon' => ['label' => 'Rezervasyon formu', 'file' => 'public/form.php', 'desc' => 'Masanızı online ayırın.']],
    'settings' => [
        'rz_open' => ['label' => 'Online rezervasyon açık', 'type' => 'bool', 'default' => '1'],
        'rz_time_start' => ['label' => 'İlk rezervasyon saati', 'type' => 'time', 'default' => '10:00'],
        'rz_time_end' => ['label' => 'Son rezervasyon saati', 'type' => 'time', 'default' => '22:00'],
        'rz_interval' => ['label' => 'Saat aralığı (dakika)', 'type' => 'int', 'default' => '30'],
        'rz_max_guests' => ['label' => 'Online en fazla kişi', 'type' => 'int', 'default' => '20'],
        'rz_days_ahead' => ['label' => 'Kaç gün sonrasına kadar', 'type' => 'int', 'default' => '60'],
        'rz_auto_confirm' => ['label' => 'Gelen rezervasyonu otomatik onayla', 'type' => 'bool', 'default' => '0'],
        'rz_note' => ['label' => 'Form üstü bilgi notu', 'type' => 'textarea', 'default' => 'Rezervasyonunuz ekibimiz tarafından onaylandığında size bilgi verilecektir.'],
    ],
    'entities' => [
        'locations' => [
            'table' => 'rz_locations', 'title' => 'Şubeler', 'single' => 'Şube', 'order' => 'sort, name',
            'fields' => [
                'name' => ['label' => 'Şube adı', 'type' => 'text', 'required' => true, 'list' => true],
                'address' => ['label' => 'Adres', 'type' => 'textarea', 'rows' => 2],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'list' => true],
                'capacity' => ['label' => 'Saatlik kişi kapasitesi', 'type' => 'int', 'list' => true, 'help' => '0 = sınırsız. Aynı saat için toplam kişi bu sayıyı aşarsa online form o saati kapatır.'],
                'image' => ['label' => 'Görsel', 'type' => 'image'],
                'sort' => ['label' => 'Sıra', 'type' => 'int'],
                'active' => ['label' => 'Online formda göster', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'areas' => [
            'table' => 'rz_areas', 'title' => 'Alanlar', 'single' => 'Alan', 'order' => 'name',
            'intro' => 'Salon, bahçe, teras, loca gibi oturma alanları. Boş bırakılırsa formda alan sorulmaz.',
            'fields' => [
                'name' => ['label' => 'Alan adı', 'type' => 'text', 'required' => true, 'list' => true],
                'location_id' => ['label' => 'Şube', 'type' => 'ref', 'ref' => ['table' => 'rz_locations'], 'list' => true, 'help' => 'Boş = tüm şubeler'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'reservations' => [
            'table' => 'rz_reservations', 'title' => 'Rezervasyonlar', 'single' => 'Rezervasyon', 'order' => 'res_date DESC, res_time DESC', 'search' => ['name', 'phone', 'email', 'code'],
            'fields' => [
                'code' => ['label' => 'Kod', 'type' => 'code', 'list' => true],
                'res_date' => ['label' => 'Tarih', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true, 'default' => function () { return date('Y-m-d'); }],
                'res_time' => ['label' => 'Saat', 'type' => 'time', 'required' => true, 'list' => true],
                'name' => ['label' => 'Ad Soyad', 'type' => 'text', 'required' => true, 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'required' => true, 'list' => true],
                'email' => ['label' => 'E-posta', 'type' => 'email'],
                'guests' => ['label' => 'Kişi', 'type' => 'int', 'required' => true, 'list' => true, 'default' => 2],
                'location_id' => ['label' => 'Şube', 'type' => 'ref', 'ref' => ['table' => 'rz_locations'], 'list' => true, 'filter' => true],
                'area_id' => ['label' => 'Alan', 'type' => 'ref', 'ref' => ['table' => 'rz_areas']],
                'occasion' => ['label' => 'Özel gün', 'type' => 'select', 'options' => ['dogum' => 'Doğum günü', 'yildonumu' => 'Yıl dönümü', 'is' => 'İş yemeği', 'evlilik' => 'Evlilik teklifi', 'diger' => 'Diğer']],
                'table_no' => ['label' => 'Masa no', 'type' => 'text'],
                'note' => ['label' => 'Not', 'type' => 'textarea'],
                'source' => ['label' => 'Kaynak', 'type' => 'select', 'options' => ['web' => 'Web', 'telefon' => 'Telefon', 'walkin' => 'Kapıdan', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram'], 'default' => 'telefon', 'filter' => true],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => $status, 'badges' => $badges, 'default' => 'onaylandi', 'required' => true, 'list' => true, 'filter' => true],
            ],
        ],
    ],
    'dashboard' => function () {
        $n = (int)val('SELECT COUNT(*) FROM ' . tbl('rz_reservations') . " WHERE res_date = CURDATE() AND status IN ('bekliyor','onaylandi','geldi')");
        $g = (int)val('SELECT COALESCE(SUM(guests),0) FROM ' . tbl('rz_reservations') . " WHERE res_date = CURDATE() AND status IN ('bekliyor','onaylandi','geldi')");
        $w = (int)val('SELECT COUNT(*) FROM ' . tbl('rz_reservations') . " WHERE status = 'bekliyor' AND res_date >= CURDATE()");
        return [stat_box('Bugünkü rezervasyon', $n, $g . ' kişi' . ($w ? ' · <b style="color:var(--warn)">' . $w . ' onay bekliyor</b>' : ''), 'calendar')];
    },
    'seed' => function () {
        $l1 = db_insert('rz_locations', ['name' => 'Merkez Şube', 'address' => 'Örnek Mah. Lezzet Cad. No:1', 'phone' => '0212 000 00 00', 'capacity' => 80, 'sort' => 1, 'active' => 1]);
        $l2 = db_insert('rz_locations', ['name' => 'Bahçe Şube', 'address' => 'Orman Yolu No:7', 'phone' => '0212 000 00 01', 'capacity' => 150, 'sort' => 2, 'active' => 1]);
        foreach (['Salon', 'Bahçe', 'Teras', 'Özel Loca'] as $a) db_insert('rz_areas', ['name' => $a, 'active' => 1]);
        $names = ['Ayşe Yılmaz', 'Mehmet Demir', 'Elif Kaya', 'Can Öztürk', 'Zeynep Arslan', 'Burak Şahin'];
        foreach ($names as $i => $n) db_insert('rz_reservations', ['code' => gen_code(), 'res_date' => date('Y-m-d', strtotime('+' . ($i % 3) . ' day')), 'res_time' => sprintf('%02d:%02d:00', 12 + $i, $i % 2 ? 30 : 0), 'name' => $n, 'phone' => '0532 000 00 0' . $i, 'guests' => 2 + $i, 'location_id' => $i % 2 ? $l2 : $l1, 'source' => $i % 2 ? 'web' : 'telefon', 'status' => $i == 0 ? 'bekliyor' : 'onaylandi']);
    },
];
