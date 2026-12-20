<?php
/* Pansiyon / Butik Otel */
require_once __DIR__ . '/lib.php';
$st = ['talep' => 'Talep', 'onayli' => 'Onaylı', 'giris' => 'Konaklıyor', 'cikis' => 'Çıkış yaptı', 'iptal' => 'İptal'];
$stb = ['talep' => 'warn', 'onayli' => 'fig', 'giris' => 'ok', 'cikis' => 'muted', 'iptal' => 'err'];
return [
    'slug' => 'pansiyon', 'name' => 'Pansiyon', 'order' => 9, 'icon' => 'bed', 'color' => '#2d6a8a', 'version' => '1.0',
    'desc' => 'Oda ve oda tipleri, doluluk takvimi, online rezervasyon talebi, giriş-çıkış, kat hizmetleri ve tahsilat takibi.',
    'menu' => [
        ['label' => 'Bugün', 'page' => 'bugun'],
        ['label' => 'Doluluk takvimi', 'page' => 'takvim'],
        ['label' => 'Rezervasyonlar', 'entity' => 'bookings'],
        ['label' => 'Odalar', 'entity' => 'rooms'],
        ['label' => 'Oda tipleri', 'entity' => 'room_types'],
    ],
    'public' => ['pansiyon' => ['label' => 'Oda rezervasyonu', 'file' => 'public/booking.php', 'desc' => 'Müsaitlik sorgulayın, oda ayırtın.']],
    'settings' => [
        'pn_checkin' => ['label' => 'Giriş saati', 'type' => 'time', 'default' => '14:00'],
        'pn_checkout' => ['label' => 'Çıkış saati', 'type' => 'time', 'default' => '12:00'],
        'pn_min_nights' => ['label' => 'En az konaklama (gece)', 'type' => 'int', 'default' => '1'],
        'pn_policy' => ['label' => 'Rezervasyon koşulları', 'type' => 'textarea', 'default' => 'Rezervasyon talebiniz onaylandığında size e-posta ile bilgi verilir. Girişte kimlik ibrazı zorunludur. Ücretsiz iptal: girişten 3 gün öncesine kadar.'],
    ],
    'entities' => [
        'room_types' => [
            'table' => 'pn_room_types', 'title' => 'Oda tipleri', 'single' => 'Oda tipi', 'order' => 'price',
            'fields' => [
                'name' => ['label' => 'Oda tipi', 'type' => 'text', 'required' => true, 'list' => true],
                'capacity' => ['label' => 'Kapasite (kişi)', 'type' => 'int', 'required' => true, 'list' => true, 'default' => 2],
                'price' => ['label' => 'Gecelik fiyat', 'type' => 'money', 'required' => true, 'list' => true],
                'weekend_price' => ['label' => 'Hafta sonu gecelik (Cuma-Cumartesi)', 'type' => 'money', 'help' => 'Boşsa normal fiyat uygulanır.'],
                'features' => ['label' => 'Özellikler', 'type' => 'text', 'placeholder' => 'Deniz manzarası, klima, minibar'],
                'description' => ['label' => 'Açıklama', 'type' => 'textarea'],
                'image' => ['label' => 'Görsel', 'type' => 'image', 'list' => true],
                'online' => ['label' => 'Online satışta', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'rooms' => [
            'table' => 'pn_rooms', 'title' => 'Odalar', 'single' => 'Oda', 'order' => 'room_no',
            'fields' => [
                'room_no' => ['label' => 'Oda no', 'type' => 'text', 'required' => true, 'list' => true, 'unique' => true],
                'type_id' => ['label' => 'Oda tipi', 'type' => 'ref', 'ref' => ['table' => 'pn_room_types'], 'required' => true, 'list' => true, 'filter' => true],
                'floor' => ['label' => 'Kat', 'type' => 'text', 'list' => true],
                'hk' => ['label' => 'Kat hizmetleri', 'type' => 'select', 'options' => ['temiz' => 'Temiz', 'kirli' => 'Kirli', 'kontrol' => 'Kontrol', 'ariza' => 'Arızalı'], 'badges' => ['temiz' => 'ok', 'kirli' => 'err', 'kontrol' => 'warn', 'ariza' => 'dark'], 'default' => 'temiz', 'list' => true, 'filter' => true],
                'active' => ['label' => 'Satışta', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'bookings' => [
            'table' => 'pn_bookings', 'title' => 'Rezervasyonlar', 'single' => 'Rezervasyon', 'order' => 'check_in DESC', 'search' => ['guest_name', 'phone', 'email', 'code'],
            'fields' => [
                'code' => ['label' => 'No', 'type' => 'code', 'list' => true],
                'guest_name' => ['label' => 'Misafir', 'type' => 'text', 'required' => true, 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'required' => true, 'list' => true],
                'email' => ['label' => 'E-posta', 'type' => 'email'],
                'id_no' => ['label' => 'Kimlik / pasaport no', 'type' => 'text', 'help' => 'Girişte doldurun (KBS bildirimi için).', 'export' => false],
                'check_in' => ['label' => 'Giriş', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true],
                'check_out' => ['label' => 'Çıkış', 'type' => 'date', 'required' => true, 'list' => true],
                'type_id' => ['label' => 'Oda tipi', 'type' => 'ref', 'ref' => ['table' => 'pn_room_types'], 'required' => true, 'list' => true],
                'room_id' => ['label' => 'Oda', 'type' => 'ref', 'ref' => ['table' => 'pn_rooms', 'label' => 'room_no'], 'list' => true],
                'adults' => ['label' => 'Yetişkin', 'type' => 'int', 'default' => 2],
                'children' => ['label' => 'Çocuk', 'type' => 'int'],
                'total' => ['label' => 'Toplam tutar', 'type' => 'money', 'list' => true, 'help' => 'Boş bırakılırsa gece × oda fiyatından hesaplanır.'],
                'paid' => ['label' => 'Tahsil edilen', 'type' => 'money', 'list' => true],
                'source' => ['label' => 'Kanal', 'type' => 'select', 'options' => ['web' => 'Web sitesi', 'telefon' => 'Telefon', 'whatsapp' => 'WhatsApp', 'booking' => 'Booking.com', 'airbnb' => 'Airbnb', 'acente' => 'Acente', 'walkin' => 'Kapıdan'], 'default' => 'telefon', 'filter' => true],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => $st, 'badges' => $stb, 'required' => true, 'default' => 'onayli', 'list' => true, 'filter' => true],
                'note' => ['label' => 'Not', 'type' => 'textarea', 'rows' => 2],
            ],
            'validate' => function ($d, $old) {
                $e = [];
                if ($d['check_in'] && $d['check_out'] && $d['check_out'] <= $d['check_in']) $e[] = 'Çıkış tarihi girişten sonra olmalı.';
                if (!$e && $d['room_id'] && in_array($d['status'], ['talep', 'onayli', 'giris'], true)) {
                    $free = array_column(pn_free_rooms($d['check_in'], $d['check_out'], null, $old['id'] ?? 0), 'id');
                    if (!in_array($d['room_id'], $free)) $e[] = 'Seçilen oda bu tarihlerde dolu.';
                }
                return $e;
            },
            'after_save' => function ($id, $d, $isNew) {
                $b = db_find('pn_bookings', $id); $u = [];
                if ($b['total'] <= 0 && $b['type_id']) $u['total'] = pn_price($b['type_id'], $b['check_in'], $b['check_out']);
                if ($b['room_id'] && $b['status'] === 'cikis') db_update('pn_rooms', ['hk' => 'kirli'], $b['room_id']);
                if ($u) db_update('pn_bookings', $u, $id);
            },
        ],
    ],
    'dashboard' => function () {
        $rooms = (int)val('SELECT COUNT(*) FROM ' . tbl('pn_rooms') . ' WHERE active = 1');
        $occ = (int)val('SELECT COUNT(DISTINCT room_id) FROM ' . tbl('pn_bookings') . " WHERE status IN ('onayli','giris') AND check_in <= CURDATE() AND check_out > CURDATE() AND room_id IS NOT NULL");
        $arr = (int)val('SELECT COUNT(*) FROM ' . tbl('pn_bookings') . " WHERE status IN ('onayli','talep') AND check_in = CURDATE()");
        return [stat_box('Doluluk (bu gece)', $rooms ? '%' . round($occ / $rooms * 100) : '—', $occ . '/' . $rooms . ' oda · ' . $arr . ' giriş bekleniyor', 'bed')];
    },
    'seed' => function () {
        $t1 = db_insert('pn_room_types', ['name' => 'Standart Çift Kişilik', 'capacity' => 2, 'price' => 2200, 'weekend_price' => 2600, 'features' => 'Klima, TV, duş', 'online' => 1]);
        $t2 = db_insert('pn_room_types', ['name' => 'Aile Odası', 'capacity' => 4, 'price' => 3400, 'weekend_price' => 3900, 'features' => 'Bahçe manzarası, 2 yatak odası', 'online' => 1]);
        $t3 = db_insert('pn_room_types', ['name' => 'Deniz Manzaralı Suit', 'capacity' => 2, 'price' => 4500, 'features' => 'Jakuzi, balkon, deniz manzarası', 'online' => 1]);
        $r = [];
        foreach ([['101', $t1, '1'], ['102', $t1, '1'], ['103', $t1, '1'], ['201', $t2, '2'], ['202', $t2, '2'], ['301', $t3, '3']] as $x) $r[$x[0]] = db_insert('pn_rooms', ['room_no' => $x[0], 'type_id' => $x[1], 'floor' => $x[2], 'hk' => 'temiz', 'active' => 1]);
        $bk = [['Ahmet Koç', '101', $t1, -1, 2, 'giris'], ['Lena Müller', '301', $t3, 0, 3, 'onayli'], ['Yılmaz Ailesi', '201', $t2, 2, 4, 'onayli'], ['Ece Tan', null, $t1, 5, 2, 'talep']];
        foreach ($bk as $b) { $ci = date('Y-m-d', strtotime($b[3] . ' day')); $co = date('Y-m-d', strtotime(($b[3] + $b[4]) . ' day')); db_insert('pn_bookings', ['code' => gen_code(), 'guest_name' => $b[0], 'phone' => '0532 000 00 00', 'check_in' => $ci, 'check_out' => $co, 'type_id' => $b[2], 'room_id' => $b[1] ? $r[$b[1]] : null, 'adults' => 2, 'total' => pn_price($b[2], $ci, $co), 'paid' => 0, 'source' => 'telefon', 'status' => $b[5]]); }
    },
];
