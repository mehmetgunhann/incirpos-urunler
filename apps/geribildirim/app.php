<?php
/* Geri Bildirim / Memnuniyet Anketi */
return [
    'slug' => 'geribildirim', 'name' => 'Geri Bildirim', 'order' => 4, 'icon' => 'star', 'color' => '#b7791f', 'version' => '1.0',
    'desc' => 'QR ile açılan memnuniyet anketi; yıldızlı sorular, düşük puan alarmı, Google yorum yönlendirmesi ve raporlar.',
    'menu' => [
        ['label' => 'Rapor', 'page' => 'rapor'],
        ['label' => 'Yanıtlar', 'entity' => 'responses'],
        ['label' => 'Sorular', 'entity' => 'questions'],
        ['label' => 'Şubeler', 'entity' => 'locations'],
        ['label' => 'QR kodlar', 'page' => 'qr'],
    ],
    'public' => ['geri-bildirim' => ['label' => 'Geri bildirim formu', 'file' => 'public/form.php', 'desc' => 'Deneyiminizi bizimle paylaşın.']],
    'settings' => [
        'gb_title' => ['label' => 'Form başlığı', 'type' => 'text', 'default' => 'Bizi değerlendirin'],
        'gb_intro' => ['label' => 'Form açıklaması', 'type' => 'textarea', 'default' => 'Görüşleriniz hizmetimizi geliştirmemize yardımcı olur. Teşekkür ederiz!'],
        'gb_alarm' => ['label' => 'Alarm eşiği (bu ortalama ve altı anında e-posta)', 'type' => 'decimal', 'default' => '2,5'],
        'gb_google_min' => ['label' => 'Google yorum yönlendirme eşiği', 'type' => 'decimal', 'default' => '4,5', 'help' => 'Ortalama bu değer ve üstündeyse teşekkür ekranında şubenin Google yorum bağlantısı gösterilir.'],
    ],
    'entities' => [
        'locations' => [
            'table' => 'gb_locations', 'title' => 'Şubeler', 'single' => 'Şube', 'order' => 'name',
            'fields' => [
                'name' => ['label' => 'Şube adı', 'type' => 'text', 'required' => true, 'list' => true],
                'google_url' => ['label' => 'Google yorum bağlantısı', 'type' => 'text', 'list' => true, 'help' => 'Google İşletme Profili > "Yorum iste" bağlantısı'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'questions' => [
            'table' => 'gb_questions', 'title' => 'Sorular', 'single' => 'Soru', 'order' => 'sort, id',
            'fields' => [
                'question' => ['label' => 'Soru', 'type' => 'text', 'required' => true, 'list' => true],
                'sort' => ['label' => 'Sıra', 'type' => 'int', 'list' => true],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
        'responses' => [
            'table' => 'gb_responses', 'title' => 'Yanıtlar', 'single' => 'Yanıt', 'no_create' => true, 'order' => 'id DESC', 'search' => ['name', 'phone', 'comment'],
            'fields' => [
                'location_id' => ['label' => 'Şube', 'type' => 'ref', 'ref' => ['table' => 'gb_locations'], 'list' => true, 'filter' => true, 'form' => false],
                'avg_score' => ['label' => 'Ortalama', 'type' => 'decimal', 'list' => true, 'form' => false, 'fmt' => function ($v) { $c = $v >= 4 ? 'ok' : ($v >= 3 ? 'warn' : 'err'); return badge('★ ' . num($v, 1), $c); }],
                'answers' => ['label' => 'Puanlar', 'type' => 'json', 'form' => false, 'export' => false],
                'comment' => ['label' => 'Yorum', 'type' => 'textarea', 'list' => true, 'form' => false],
                'name' => ['label' => 'Ad', 'type' => 'text', 'list' => true, 'form' => false],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'list' => true, 'form' => false],
                'email' => ['label' => 'E-posta', 'type' => 'email', 'form' => false],
                'contact_ok' => ['label' => 'Dönüş istiyor', 'type' => 'bool', 'list' => true, 'form' => false],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => ['yeni' => 'Yeni', 'incelendi' => 'İncelendi', 'donuldu' => 'Dönüş yapıldı'], 'badges' => ['yeni' => 'fig', 'incelendi' => 'info', 'donuldu' => 'ok'], 'list' => true, 'filter' => true, 'default' => 'yeni', 'required' => true],
                'admin_note' => ['label' => 'İç not', 'type' => 'textarea'],
            ],
        ],
    ],
    'dashboard' => function () {
        $a = val('SELECT AVG(avg_score) FROM ' . tbl('gb_responses') . ' WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $n = (int)val('SELECT COUNT(*) FROM ' . tbl('gb_responses') . " WHERE status = 'yeni'");
        return [stat_box('Memnuniyet (30 gün)', $a ? '★ ' . num($a, 2) : '—', $n ? $n . ' yeni yanıt' : '', 'star')];
    },
    'seed' => function () {
        $l = db_insert('gb_locations', ['name' => 'Merkez Şube', 'active' => 1]);
        $qs = ['Yemeklerin lezzeti', 'Servis hızı', 'Personelin ilgisi', 'Temizlik ve hijyen', 'Fiyat / performans'];
        $ids = [];
        foreach ($qs as $i => $q) $ids[] = db_insert('gb_questions', ['question' => $q, 'sort' => $i, 'active' => 1]);
        $samples = [[5, 5, 5, 4, 4, 'Kuzu tandır harikaydı, teşekkürler!'], [4, 3, 4, 5, 3, 'Servis biraz yavaştı.'], [2, 2, 3, 3, 2, 'Siparişimiz 40 dakika gecikti.']];
        foreach ($samples as $s) {
            $ans = []; foreach ($ids as $k => $id) $ans[$id] = $s[$k];
            db_insert('gb_responses', ['location_id' => $l, 'avg_score' => array_sum(array_slice($s, 0, 5)) / 5, 'answers' => json_encode($ans), 'comment' => $s[5], 'status' => 'yeni', 'contact_ok' => 0]);
        }
    },
];
