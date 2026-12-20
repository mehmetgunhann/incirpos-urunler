<?php
/* Personel Puantaj */
require_once __DIR__ . '/lib.php';
$rs = ['calisti' => 'Çalıştı', 'haftalik_izin' => 'Haftalık izin', 'yillik_izin' => 'Yıllık izin', 'rapor' => 'Raporlu', 'mazeret' => 'Mazeret izni', 'gelmedi' => 'Gelmedi'];
$rsb = ['calisti' => 'ok', 'haftalik_izin' => 'info', 'yillik_izin' => 'info', 'rapor' => 'warn', 'mazeret' => 'warn', 'gelmedi' => 'err'];
return [
    'slug' => 'puantaj', 'name' => 'Personel Puantaj', 'order' => 6, 'icon' => 'clock', 'color' => '#7a4b9e', 'version' => '1.0',
    'desc' => 'PIN ile giriş-çıkış (QR kiosk), izin/rapor takibi, aylık puantaj, fazla çalışma ve gün kesintili maaş hesabı.',
    'menu' => [
        ['label' => 'Bugün', 'page' => 'bugun'],
        ['label' => 'Aylık puantaj', 'page' => 'aylik'],
        ['label' => 'Kayıtlar', 'entity' => 'records'],
        ['label' => 'Personel', 'entity' => 'personnel'],
        ['label' => 'Kiosk QR', 'page' => 'qr'],
    ],
    'public' => ['puantaj' => ['label' => 'Giriş-çıkış kiosku', 'file' => 'public/kiosk.php', 'desc' => 'Personel PIN ile giriş-çıkış yapar.', 'no_portal' => true]],
    'settings' => [
        'pt_daily_hours' => ['label' => 'Günlük çalışma süresi (saat)', 'type' => 'decimal', 'default' => '9', 'help' => 'Bunun üzerindeki süre "fazla çalışma" olarak raporlanır.'],
        'pt_kiosk_key' => ['label' => 'Kiosk anahtarı', 'type' => 'text', 'default' => '', 'help' => 'Doluysa kiosk yalnızca QR koddaki anahtarla açılır (dışarıdan erişimi engeller).'],
        'pt_month_days' => ['label' => 'Maaş hesabında ay günü', 'type' => 'int', 'default' => '30', 'help' => 'Gelinmeyen gün kesintisi = net maaş ÷ bu sayı'],
    ],
    'entities' => [
        'personnel' => [
            'table' => 'pt_personnel', 'title' => 'Personel', 'single' => 'Personel', 'order' => 'active DESC, name', 'search' => ['name', 'phone', 'position'],
            'fields' => [
                'name' => ['label' => 'Ad Soyad', 'type' => 'text', 'required' => true, 'list' => true],
                'position' => ['label' => 'Görev', 'type' => 'text', 'list' => true],
                'department' => ['label' => 'Departman / şube', 'type' => 'text', 'list' => true, 'filter' => false],
                'phone' => ['label' => 'Telefon', 'type' => 'tel', 'list' => true],
                'pin' => ['label' => 'Kiosk PIN (4-6 hane)', 'type' => 'text', 'required' => true, 'unique' => true, 'help' => 'Giriş-çıkış için kullanılır; personele özel olmalı.'],
                'net_salary' => ['label' => 'Net maaş', 'type' => 'money', 'list' => true],
                'weekly_off' => ['label' => 'Haftalık izin günü', 'type' => 'select', 'options' => tr_days()],
                'start_date' => ['label' => 'İşe giriş', 'type' => 'date'],
                'iban' => ['label' => 'IBAN', 'type' => 'text'],
                'active' => ['label' => 'Aktif', 'type' => 'bool', 'default' => 1, 'list' => true, 'filter' => true],
            ],
            'validate' => function ($d) { return preg_match('/^\d{4,6}$/', (string)$d['pin']) ? [] : ['PIN 4-6 haneli rakam olmalı.']; },
        ],
        'records' => [
            'table' => 'pt_records', 'title' => 'Puantaj kayıtları', 'single' => 'Kayıt', 'order' => 'work_date DESC, check_in DESC',
            'intro' => 'Kiosktan gelen giriş-çıkışlar burada görünür. İzin, rapor ve devamsızlıkları buradan elle ekleyin.',
            'fields' => [
                'personnel_id' => ['label' => 'Personel', 'type' => 'ref', 'ref' => ['table' => 'pt_personnel'], 'required' => true, 'list' => true, 'filter' => true],
                'work_date' => ['label' => 'Tarih', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true, 'default' => function () { return date('Y-m-d'); }],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => $rs, 'badges' => $rsb, 'required' => true, 'default' => 'calisti', 'list' => true, 'filter' => true],
                'check_in' => ['label' => 'Giriş', 'type' => 'time', 'list' => true],
                'check_out' => ['label' => 'Çıkış', 'type' => 'time', 'list' => true],
                'hours' => ['label' => 'Süre', 'type' => 'computed', 'list' => true, 'fmt' => function ($v, $r) { $h = pt_hours($r); return $h ? num($h, 2) . ' sa' : ''; }],
                'note' => ['label' => 'Not', 'type' => 'text', 'list' => true],
            ],
            'validate' => function ($d, $old) {
                $dup = val('SELECT COUNT(*) FROM ' . tbl('pt_records') . ' WHERE personnel_id = ? AND work_date = ? AND id <> ?', [$d['personnel_id'], $d['work_date'], (int)($old['id'] ?? 0)]);
                return $dup ? ['Bu personelin o güne ait kaydı zaten var; mevcut kaydı düzenleyin.'] : [];
            },
        ],
    ],
    'dashboard' => function () {
        $in = (int)val('SELECT COUNT(*) FROM ' . tbl('pt_records') . " WHERE work_date = CURDATE() AND check_in IS NOT NULL AND check_out IS NULL");
        $tot = (int)val('SELECT COUNT(*) FROM ' . tbl('pt_personnel') . ' WHERE active = 1');
        return [stat_box('Şu an içeride', $in . ' / ' . $tot, 'personel', 'clock')];
    },
    'seed' => function () {
        $ppl = [['Ali Kaya', 'Aşçı', 'Mutfak', 1, 42000], ['Ayşe Demir', 'Garson', 'Servis', 2, 32000], ['Hasan Yıldız', 'Komi', 'Servis', 3, 28000], ['Fatma Çelik', 'Kasiyer', 'Kasa', 4, 34000]];
        foreach ($ppl as $i => $p) {
            $id = db_insert('pt_personnel', ['name' => $p[0], 'position' => $p[1], 'department' => $p[2], 'weekly_off' => (string)$p[3], 'net_salary' => $p[4], 'pin' => (string)(1111 * ($i + 1)), 'start_date' => date('Y-01-01'), 'active' => 1]);
            for ($d = 1; $d < (int)date('j'); $d++) {
                $date = date('Y-m-') . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                if ((int)date('N', strtotime($date)) === $p[3]) { db_insert('pt_records', ['personnel_id' => $id, 'work_date' => $date, 'status' => 'haftalik_izin']); continue; }
                if ($d % 11 === $i) continue;
                db_insert('pt_records', ['personnel_id' => $id, 'work_date' => $date, 'status' => 'calisti', 'check_in' => sprintf('%02d:%02d:00', 9 + ($i % 2), ($d * 7) % 30), 'check_out' => sprintf('%02d:%02d:00', 19 + ($d % 3 === 0 ? 1 : 0), ($d * 11) % 60)]);
            }
        }
    },
];
