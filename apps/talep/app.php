<?php
/* Talep (İş Takibi) */
require_once __DIR__ . '/lib.php';
$st = ['yeni' => 'Yeni', 'islemde' => 'İşlemde', 'beklemede' => 'Beklemede', 'tamamlandi' => 'Tamamlandı', 'iptal' => 'İptal'];
$stb = ['yeni' => 'fig', 'islemde' => 'info', 'beklemede' => 'warn', 'tamamlandi' => 'ok', 'iptal' => 'muted'];
$pr = ['dusuk' => 'Düşük', 'normal' => 'Normal', 'yuksek' => 'Yüksek', 'acil' => 'Acil'];
$prb = ['dusuk' => 'muted', 'normal' => '', 'yuksek' => 'warn', 'acil' => 'err'];
return [
    'slug' => 'talep', 'name' => 'Talep (İş Takibi)', 'order' => 5, 'icon' => 'task', 'color' => '#2d6a8a', 'version' => '1.0',
    'desc' => 'Arıza, bakım, satın alma ve görev talepleri; departman, sorumlu, öncelik, termin, yorumlar ve pano görünümü.',
    'menu' => [
        ['label' => 'Pano', 'page' => 'pano'],
        ['label' => 'Tüm talepler', 'entity' => 'tasks'],
        ['label' => 'Departmanlar', 'entity' => 'departments'],
    ],
    'public' => ['talep' => ['label' => 'Talep bildirim formu', 'file' => 'public/form.php', 'desc' => 'Personel arıza/bakım/ihtiyaç bildirimi.', 'no_portal' => true]],
    'settings' => [
        'tl_public' => ['label' => 'Giriş yapmadan talep formu açık', 'type' => 'bool', 'default' => '1', 'help' => 'Personel /talep adresinden şifresiz bildirim gönderebilir.'],
        'tl_pin' => ['label' => 'Talep formu erişim kodu', 'type' => 'text', 'default' => '', 'help' => 'Doluysa formu göndermek için bu kod istenir (ör. 4 haneli).'],
    ],
    'entities' => [
        'departments' => [
            'table' => 'tl_departments', 'title' => 'Departmanlar', 'single' => 'Departman', 'order' => 'name',
            'fields' => [
                'name' => ['label' => 'Departman', 'type' => 'text', 'required' => true, 'list' => true],
                'manager_id' => ['label' => 'Sorumlu', 'type' => 'ref', 'ref' => ['table' => 'users'], 'list' => true, 'help' => 'Bu departmana gelen talepler varsayılan olarak bu kişiye atanır.'],
                'email' => ['label' => 'Bildirim e-postası', 'type' => 'email', 'list' => true],
            ],
        ],
        'tasks' => [
            'table' => 'tl_tasks', 'title' => 'Talepler', 'single' => 'Talep', 'order' => "FIELD(status,'yeni','islemde','beklemede','tamamlandi','iptal'), FIELD(priority,'acil','yuksek','normal','dusuk'), due_date", 'search' => ['title', 'description', 'requester', 'code'],
            'row_actions' => function ($r) { return '<a class="ibtn" title="Detay" href="' . e(url('panel/talep/p/detay?id=' . $r['id'])) . '">' . icon('list', 16) . '</a> '; },
            'fields' => [
                'code' => ['label' => 'No', 'type' => 'code', 'list' => true, 'form' => false],
                'title' => ['label' => 'Başlık', 'type' => 'text', 'required' => true, 'list' => true],
                'department_id' => ['label' => 'Departman', 'type' => 'ref', 'ref' => ['table' => 'tl_departments'], 'list' => true, 'filter' => true],
                'category' => ['label' => 'Tür', 'type' => 'select', 'options' => ['ariza' => 'Arıza', 'bakim' => 'Bakım / onarım', 'satinalma' => 'Satın alma', 'gorev' => 'Görev', 'ik' => 'İK / personel', 'diger' => 'Diğer'], 'list' => true, 'filter' => true, 'default' => 'gorev'],
                'priority' => ['label' => 'Öncelik', 'type' => 'select', 'options' => $pr, 'badges' => $prb, 'required' => true, 'default' => 'normal', 'list' => true, 'filter' => true],
                'status' => ['label' => 'Durum', 'type' => 'select', 'options' => $st, 'badges' => $stb, 'required' => true, 'default' => 'yeni', 'list' => true, 'filter' => true],
                'assigned_to' => ['label' => 'Sorumlu', 'type' => 'ref', 'ref' => ['table' => 'users'], 'list' => true, 'filter' => true],
                'due_date' => ['label' => 'Termin', 'type' => 'date', 'list' => true],
                'requester' => ['label' => 'Talep eden', 'type' => 'text', 'list' => true],
                'location' => ['label' => 'Yer / şube', 'type' => 'text'],
                'cost' => ['label' => 'Maliyet', 'type' => 'money'],
                'description' => ['label' => 'Açıklama', 'type' => 'textarea', 'rows' => 4],
                'image' => ['label' => 'Fotoğraf', 'type' => 'image'],
                'done_at' => ['label' => 'Tamamlanma', 'type' => 'datetime', 'form' => false],
            ],
            'after_save' => function ($id, $d, $isNew) {
                $t = db_find('tl_tasks', $id);
                $upd = [];
                if (!$t['code']) $upd['code'] = 'T' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
                if ($t['status'] === 'tamamlandi' && !$t['done_at']) $upd['done_at'] = date('Y-m-d H:i:s');
                if ($t['status'] !== 'tamamlandi' && $t['done_at']) $upd['done_at'] = null;
                if (!$t['assigned_to'] && $t['department_id']) { $dep = db_find('tl_departments', $t['department_id']); if ($dep && $dep['manager_id']) $upd['assigned_to'] = $dep['manager_id']; }
                if ($upd) db_update('tl_tasks', $upd, $id);
                $t = db_find('tl_tasks', $id);
                if ($t['assigned_to'] && ($isNew || !empty($upd['assigned_to']))) tl_notify_assignee($t);
            },
        ],
        'comments' => [
            'table' => 'tl_comments', 'title' => 'Yorumlar', 'hidden' => true, 'no_create' => true,
            'fields' => ['task_id' => ['type' => 'ref', 'ref' => ['table' => 'tl_tasks', 'label' => 'title']], 'user_id' => ['type' => 'ref', 'ref' => ['table' => 'users']], 'body' => ['type' => 'textarea'], 'kind' => ['type' => 'text']],
        ],
    ],
    'dashboard' => function () {
        $o = (int)val('SELECT COUNT(*) FROM ' . tbl('tl_tasks') . " WHERE status IN ('yeni','islemde','beklemede')");
        $l = (int)val('SELECT COUNT(*) FROM ' . tbl('tl_tasks') . " WHERE status IN ('yeni','islemde','beklemede') AND due_date < CURDATE()");
        return [stat_box('Açık talep', $o, $l ? '<b style="color:var(--err)">' . $l . ' gecikmiş</b>' : 'gecikme yok', 'task')];
    },
    'seed' => function () {
        $d = [];
        foreach (['Mutfak', 'Servis', 'Teknik', 'Satın alma', 'Finans'] as $n) $d[$n] = db_insert('tl_departments', ['name' => $n]);
        $items = [['Bulaşık makinesi su kaçırıyor', 'Teknik', 'ariza', 'acil', 'yeni'], ['Haftalık et siparişi', 'Satın alma', 'satinalma', 'normal', 'islemde'], ['Bahçe aydınlatma bakımı', 'Teknik', 'bakim', 'dusuk', 'beklemede'], ['Yeni garson oryantasyonu', 'Servis', 'ik', 'yuksek', 'yeni'], ['Ay sonu tedarikçi mutabakatı', 'Finans', 'gorev', 'normal', 'tamamlandi']];
        foreach ($items as $i => $it) { $id = db_insert('tl_tasks', ['title' => $it[0], 'department_id' => $d[$it[1]], 'category' => $it[2], 'priority' => $it[3], 'status' => $it[4], 'due_date' => date('Y-m-d', strtotime(($i - 1) . ' day')), 'requester' => 'İşletme Müdürü']); db_update('tl_tasks', ['code' => 'T' . str_pad((string)$id, 5, '0', STR_PAD_LEFT)], $id); }
    },
];
