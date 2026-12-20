<?php
$app = app_def('talep');
$F = $app['entities']['tasks']['fields'];
$t = db_find('tl_tasks', (int)get('id'));
if (!$t) redirect('panel/talep/p/pano');
if (is_post()) {
    csrf_check();
    $body = trim((string)post('body'));
    $s = (string)post('status');
    if ($s && $s !== $t['status'] && isset($F['status']['options'][$s])) {
        db_update('tl_tasks', ['status' => $s, 'done_at' => $s === 'tamamlandi' ? date('Y-m-d H:i:s') : null, 'updated_at' => date('Y-m-d H:i:s')], $t['id']);
        db_insert('tl_comments', ['task_id' => $t['id'], 'user_id' => current_user()['id'], 'body' => 'Durum: ' . $F['status']['options'][$t['status']] . ' → ' . $F['status']['options'][$s], 'kind' => 'log']);
    }
    if ($body !== '') {
        db_insert('tl_comments', ['task_id' => $t['id'], 'user_id' => current_user()['id'], 'body' => mb_substr($body, 0, 3000), 'kind' => 'yorum']);
        if ($t['assigned_to'] && $t['assigned_to'] != current_user()['id']) {
            $u = db_find('users', $t['assigned_to']);
            if ($u && $u['email']) send_mail($u['email'], 'Talebe yorum: ' . $t['title'], mail_template('Yeni yorum', '<p><b>' . e(current_user()['name']) . ':</b> ' . nl2br(e($body)) . '</p><p><a href="' . e(abs_url('panel/talep/p/detay?id=' . $t['id'])) . '">Talebi aç →</a></p>'));
        }
    }
    redirect('panel/talep/p/detay?id=' . $t['id']);
}
$com = rows('SELECT c.*, u.name uname FROM ' . tbl('tl_comments') . ' c LEFT JOIN ' . tbl('users') . ' u ON u.id = c.user_id WHERE c.task_id = ? ORDER BY c.id', [$t['id']]);
panel_header($t['title'], 'talep');
echo '<div class="page-head"><h1>' . e($t['title']) . ' <small>' . e($t['code']) . '</small></h1><div class="btns"><a class="btn ghost" href="' . e(url('panel/talep/p/pano')) . '">← Pano</a><a class="btn ghost" href="' . e(url('panel/talep/e/tasks/duzenle/' . $t['id'] . '?back=' . urlencode($_SERVER['REQUEST_URI']))) . '">' . icon('edit', 16) . ' Düzenle</a></div></div>';
echo '<div class="grid2" style="grid-template-columns:2fr 1fr"><div><div class="card"><h2>Açıklama</h2><p style="white-space:pre-wrap">' . e($t['description'] ?: '—') . '</p>' . ($t['image'] ? '<img src="' . e(img_url($t['image'])) . '" style="max-width:100%;border-radius:12px">' : '') . '</div>';
echo '<div class="card"><h2>Hareketler ve yorumlar</h2>';
foreach ($com as $c) echo $c['kind'] === 'log' ? '<p class="muted" style="font-size:12.5px;margin:6px 0">• ' . e($c['body']) . ' — ' . e($c['uname']) . ', ' . tr_datetime($c['created_at']) . '</p>' : '<div style="background:var(--cream);border-radius:10px;padding:10px 12px;margin:8px 0"><b>' . e($c['uname'] ?: 'Sistem') . '</b> <small class="muted">' . tr_datetime($c['created_at']) . '</small><p style="margin:4px 0 0;white-space:pre-wrap">' . e($c['body']) . '</p></div>';
if (!$com) echo '<p class="muted">Henüz yorum yok.</p>';
echo '<form method="post" style="margin-top:12px">' . csrf_field() . '<textarea name="body" rows="3" placeholder="Yorum yazın…"></textarea><div class="row" style="margin-top:10px;align-items:center"><select name="status"><option value="">Durumu değiştirme</option>';
foreach ($F['status']['options'] as $k => $v) echo '<option value="' . $k . '">' . e($v) . '</option>';
echo '</select><button class="btn" style="flex:0">Gönder</button></div></form></div></div>';
echo '<div class="card"><dl class="kv">';
foreach (['status', 'priority', 'category', 'department_id', 'assigned_to', 'due_date', 'requester', 'location', 'cost'] as $k) echo '<dt>' . e($F[$k]['label']) . '</dt><dd>' . (field_display($F[$k], $t[$k]) ?: '—') . '</dd>';
echo '<dt>Oluşturma</dt><dd>' . tr_datetime($t['created_at']) . '</dd>' . ($t['done_at'] ? '<dt>Tamamlanma</dt><dd>' . tr_datetime($t['done_at']) . '</dd>' : '') . '</dl></div></div>';
panel_footer();
