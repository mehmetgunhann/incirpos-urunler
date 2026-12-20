<?php
/* Müşteri Sadakat ve Puan Sistemi */
require_once __DIR__ . '/lib.php';
return [
    'slug' => 'sadakat', 'name' => 'Sadakat & Puan', 'order' => 8, 'icon' => 'gift', 'color' => '#9E1B32', 'version' => '1.0',
    'desc' => 'Telefon numarasıyla müşteri kartı, harcamaya göre puan, Bronz/Gümüş/Altın seviyeleri, ödül kataloğu ve puan sorgulama.',
    'menu' => [
        ['label' => 'Puan işlemi', 'page' => 'islem'],
        ['label' => 'Müşteriler', 'entity' => 'customers'],
        ['label' => 'Hareketler', 'entity' => 'transactions'],
        ['label' => 'Ödüller', 'entity' => 'rewards'],
        ['label' => 'Rapor', 'page' => 'rapor'],
    ],
    'public' => ['puan' => ['label' => 'Puan sorgula / üye ol', 'file' => 'public/puan.php', 'desc' => 'Sadakat puanınızı görün, kart edinin.']],
    'settings' => [
        'sd_rate' => ['label' => 'Her 100 TL harcamaya puan', 'type' => 'decimal', 'default' => '5'],
        'sd_point_value' => ['label' => '1 puanın TL karşılığı (bilgi amaçlı)', 'type' => 'decimal', 'default' => '0,5'],
        'sd_welcome' => ['label' => 'Hoş geldin puanı', 'type' => 'int', 'default' => '50'],
        'sd_silver' => ['label' => 'Gümüş seviye: toplam harcama ≥', 'type' => 'money', 'default' => '5000'],
        'sd_silver_x' => ['label' => 'Gümüş puan çarpanı', 'type' => 'decimal', 'default' => '1,25'],
        'sd_gold' => ['label' => 'Altın seviye: toplam harcama ≥', 'type' => 'money', 'default' => '20000'],
        'sd_gold_x' => ['label' => 'Altın puan çarpanı', 'type' => 'decimal', 'default' => '1,5'],
        'sd_self_register' => ['label' => 'Müşteri kendisi üye olabilsin', 'type' => 'bool', 'default' => '1'],
    ],
    'entities' => [
        'customers' => [
            'table' => 'sd_customers', 'title' => 'Müşteriler', 'single' => 'Müşteri', 'order' => 'id DESC', 'search' => ['name', 'phone', 'card_no', 'email'],
            'row_actions' => function ($r) { return '<a class="ibtn" title="Puan işlemi" href="' . e(url('panel/sadakat/p/islem?c=' . $r['id'])) . '">' . icon('gift', 16) . '</a> '; },
            'fields' => [
                'card_no' => ['label' => 'Kart no', 'type' => 'text', 'list' => true, 'unique' => true, 'help' => 'Boş bırakılırsa otomatik oluşturulur.'],
                'name' => ['label' => 'Ad Soyad', 'type' => 'text', 'required' => true, 'list' => true],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'required' => true, 'list' => true, 'unique' => true],
                'email' => ['label' => 'E-posta', 'type' => 'email'],
                'birthday' => ['label' => 'Doğum günü', 'type' => 'date'],
                'balance' => ['label' => 'Puan', 'type' => 'computed', 'list' => true, 'fmt' => function ($v, $r) { return '<b>' . sd_balance($r['id']) . '</b>'; }],
                'tier' => ['label' => 'Seviye', 'type' => 'computed', 'list' => true, 'fmt' => function ($v, $r) { $t = sd_tier(sd_spent($r['id'])); return badge($t[1], ['bronz' => 'warn', 'gumus' => 'muted', 'altin' => 'fig'][$t[0]]); }],
                'kvkk' => ['label' => 'KVKK / ileti izni', 'type' => 'bool'],
                'note' => ['label' => 'Not', 'type' => 'text'],
            ],
            'after_save' => function ($id, $d, $isNew) {
                $c = db_find('sd_customers', $id);
                $u = ['phone' => sd_norm_phone($c['phone'])];
                if (!$c['card_no']) $u['card_no'] = sd_new_card();
                db_update('sd_customers', $u, $id);
                if ($isNew) sd_welcome($id);
            },
            'validate' => function ($d, $old) {
                $ph = sd_norm_phone($d['phone']);
                if (strlen($ph) < 10) return ['Geçerli bir telefon girin.'];
                return val('SELECT COUNT(*) FROM ' . tbl('sd_customers') . ' WHERE phone = ? AND id <> ?', [$ph, (int)($old['id'] ?? 0)]) ? ['Bu telefonla kayıtlı üye var.'] : [];
            },
            'before_delete' => function ($id) { q('DELETE FROM ' . tbl('sd_transactions') . ' WHERE customer_id = ?', [$id]); },
        ],
        'transactions' => [
            'table' => 'sd_transactions', 'title' => 'Puan hareketleri', 'single' => 'Hareket', 'order' => 'id DESC', 'no_create' => true, 'no_edit' => true, 'search' => ['description'],
            'fields' => [
                'customer_id' => ['label' => 'Müşteri', 'type' => 'ref', 'ref' => ['table' => 'sd_customers'], 'list' => true, 'filter' => true],
                'type' => ['label' => 'Tür', 'type' => 'select', 'options' => ['kazan' => 'Kazanım', 'harca' => 'Harcama', 'duzelt' => 'Düzeltme / bonus'], 'badges' => ['kazan' => 'ok', 'harca' => 'fig', 'duzelt' => 'info'], 'list' => true, 'filter' => true],
                'amount' => ['label' => 'Alışveriş tutarı', 'type' => 'money', 'list' => true],
                'points' => ['label' => 'Puan', 'type' => 'int', 'list' => true],
                'reward_id' => ['label' => 'Ödül', 'type' => 'ref', 'ref' => ['table' => 'sd_rewards']],
                'description' => ['label' => 'Açıklama', 'type' => 'text', 'list' => true],
                'user_id' => ['label' => 'İşlemi yapan', 'type' => 'ref', 'ref' => ['table' => 'users'], 'list' => true],
            ],
        ],
        'rewards' => [
            'table' => 'sd_rewards', 'title' => 'Ödül kataloğu', 'single' => 'Ödül', 'order' => 'points_cost',
            'fields' => [
                'name' => ['label' => 'Ödül', 'type' => 'text', 'required' => true, 'list' => true],
                'points_cost' => ['label' => 'Gereken puan', 'type' => 'int', 'required' => true, 'list' => true],
                'description' => ['label' => 'Açıklama', 'type' => 'text', 'list' => true],
                'image' => ['label' => 'Görsel', 'type' => 'image'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true],
            ],
        ],
    ],
    'dashboard' => function () {
        $n = (int)val('SELECT COUNT(*) FROM ' . tbl('sd_customers'));
        $m = (int)val('SELECT COUNT(*) FROM ' . tbl('sd_customers') . ' WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)');
        return [stat_box('Sadakat üyesi', $n, '+' . $m . ' son 30 gün', 'gift')];
    },
    'seed' => function () {
        foreach ([['Ücretsiz Türk kahvesi', 60], ['Ücretsiz tatlı', 150], ['%20 indirim çeki', 400], ['2 kişilik kahvaltı', 1500]] as $r) db_insert('sd_rewards', ['name' => $r[0], 'points_cost' => $r[1], 'active' => 1]);
        foreach ([['Gizem Tunç', '5321112233', 6400], ['Okan Bilgin', '5334445566', 1800], ['Melis Aydın', '5357778899', 24000]] as $c) {
            $id = db_insert('sd_customers', ['name' => $c[0], 'phone' => $c[1], 'card_no' => sd_new_card(), 'kvkk' => 1]);
            sd_welcome($id);
            db_insert('sd_transactions', ['customer_id' => $id, 'type' => 'kazan', 'amount' => $c[2], 'points' => (int)floor($c[2] / 100 * 5), 'description' => 'Geçmiş alışverişler']);
        }
    },
];
