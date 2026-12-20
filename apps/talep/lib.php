<?php
if (!function_exists('tl_notify_assignee')) {
    function tl_notify_assignee($t) {
        $u = db_find('users', $t['assigned_to']);
        if (!$u || !$u['email']) return;
        send_mail($u['email'], 'Size yeni talep atandı: ' . $t['title'], mail_template('Yeni talep: ' . $t['title'], '<p>' . nl2br(e($t['description'])) . '</p><p>Öncelik: <b>' . e($t['priority']) . '</b>' . ($t['due_date'] ? ' · Termin: <b>' . tr_date($t['due_date']) . '</b>' : '') . '</p><p><a href="' . e(abs_url('panel/talep/p/detay?id=' . $t['id'])) . '">Talebi aç →</a></p>'));
    }
}
