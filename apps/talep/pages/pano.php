<?php
$app = app_def('talep');
$F = $app['entities']['tasks']['fields'];
if (is_post()) {
    csrf_check();
    $t = db_find('tl_tasks', (int)post('id'));
    $s = (string)post('status');
    if ($t && isset($F['status']['options'][$s])) {
        db_update('tl_tasks', ['status' => $s, 'done_at' => $s === 'tamamlandi' ? date('Y-m-d H:i:s') : null, 'updated_at' => date('Y-m-d H:i:s')], $t['id']);
        db_insert('tl_comments', ['task_id' => $t['id'], 'user_id' => current_user()['id'], 'body' => 'Durum: ' . $F['status']['options'][$t['status']] . ' → ' . $F['status']['options'][$s], 'kind' => 'log']);
    }
    redirect('panel/talep/p/pano' . (get('ben') ? '?ben=1' : ''));
}
$mine = (bool)get('ben');
$w = $mine ? ' AND assigned_to = ' . (int)current_user()['id'] : '';
$cols = ['yeni' => 'Yeni', 'islemde' => 'İşlemde', 'beklemede' => 'Beklemede', 'tamamlandi' => 'Tamamlandı (7 gün)'];
panel_header('Talep panosu', 'talep');
echo '<div class="page-head"><h1>Talep panosu</h1><div class="btns"><div class="tabs" style="margin:0"><a class="' . (!$mine ? 'on' : '') . '" href="?">Tümü</a><a class="' . ($mine ? 'on' : '') . '" href="?ben=1">Bana atananlar</a></div><a class="btn" href="' . e(url('panel/talep/e/tasks/yeni?back=' . urlencode(url('panel/talep/p/pano')))) . '">' . icon('plus', 16) . ' Yeni talep</a></div></div>';
echo '<div class="kanban">';
$next = ['yeni' => ['islemde' => 'Başla'], 'islemde' => ['beklemede' => 'Beklet', 'tamamlandi' => 'Tamamla'], 'beklemede' => ['islemde' => 'Devam'], 'tamamlandi' => ['islemde' => 'Yeniden aç']];
foreach ($cols as $s => $label) {
    $extra = $s === 'tamamlandi' ? ' AND done_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)' : '';
    $list = rows('SELECT * FROM ' . tbl('tl_tasks') . ' WHERE status = ?' . $w . $extra . " ORDER BY FIELD(priority,'acil','yuksek','normal','dusuk'), due_date IS NULL, due_date", [$s]);
    echo '<div class="kcol"><h3><span>' . e($label) . '</span>' . badge(count($list), $F['status']['badges'][$s]) . '</h3>';
    foreach ($list as $t) {
        $late = $t['due_date'] && $t['due_date'] < date('Y-m-d') && $s !== 'tamamlandi';
        echo '<div class="kcard"><a href="' . e(url('panel/talep/p/detay?id=' . $t['id'])) . '"><b>' . e($t['title']) . '</b></a>';
        echo '<div class="meta">' . field_display($F['priority'], $t['priority']) . ' <span>' . e($t['code']) . '</span>' . ($t['department_id'] ? '<span>' . field_display($F['department_id'], $t['department_id']) . '</span>' : '') . ($t['assigned_to'] ? '<span>👤 ' . field_display($F['assigned_to'], $t['assigned_to']) . '</span>' : '') . ($t['due_date'] ? '<span style="' . ($late ? 'color:var(--err);font-weight:700' : '') . '">⏱ ' . tr_date($t['due_date']) . '</span>' : '') . '</div>';
        echo '<form method="post" class="acts">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$t['id'] . '">';
        foreach ($next[$s] as $ns => $nl) echo '<button class="btn ' . ($ns === 'tamamlandi' ? 'ok' : 'ghost') . ' sm" name="status" value="' . $ns . '">' . $nl . '</button>';
        echo '</form></div>';
    }
    if (!$list) echo '<p class="muted" style="font-size:13px">Talep yok.</p>';
    echo '</div>';
}
echo '</div>';
panel_footer();
