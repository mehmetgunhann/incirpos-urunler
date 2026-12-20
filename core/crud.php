<?php
/**
 * İncirPos Ürünleri - Genel CRUD motoru
 * Uygulama tanımındaki "entities" bölümünden liste, filtre, arama, form, silme ve Excel (CSV) çıktısı üretir.
 */

function crud_base($slug, $ent) { return 'panel/' . $slug . '/e/' . $ent; }

function ref_options($ref) {
    static $cache = [];
    $key = $ref['table'] . '|' . ($ref['label'] ?? 'name');
    if (!isset($cache[$key])) {
        $lab = $ref['label'] ?? 'name';
        $where = isset($ref['where']) ? ' WHERE ' . $ref['where'] : '';
        $cache[$key] = [];
        foreach (rows('SELECT id, `' . $lab . '` AS l FROM ' . tbl($ref['table']) . $where . ' ORDER BY `' . $lab . '`') as $r) $cache[$key][$r['id']] = $r['l'];
    }
    return $cache[$key];
}

function field_display($f, $v, $row = []) {
    $t = $f['type'] ?? 'text';
    if (isset($f['fmt']) && is_callable($f['fmt'])) return call_user_func($f['fmt'], $v, $row);
    switch ($t) {
        case 'money': return money($v);
        case 'decimal': return num($v, 2);
        case 'qty': return num($v, 3);
        case 'int': return (int)$v;
        case 'date': return tr_date($v);
        case 'time': return hm($v);
        case 'datetime': return tr_datetime($v);
        case 'bool': return $v ? badge('Evet', 'ok') : badge('Hayır', 'muted');
        case 'select':
            $lab = $f['options'][$v] ?? $v;
            return $v === null || $v === '' ? '' : badge($lab, $f['badges'][$v] ?? '');
        case 'ref':
            $o = ref_options($f['ref']);
            return e($o[$v] ?? '');
        case 'image': return $v ? '<img class="thumb" src="' . e(img_url($v)) . '" alt="">' : '';
        case 'color': return '<span class="swatch" style="background:' . e($v) . '"></span>';
        case 'textarea': return e(mb_strimwidth((string)$v, 0, 80, '…'));
        case 'code': return '<code>' . e($v) . '</code>';
        default: return e($v);
    }
}

function field_input($name, $f, $v) {
    $t = $f['type'] ?? 'text';
    $req = !empty($f['required']) ? ' required' : '';
    $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
    $n = e($name);
    switch ($t) {
        case 'textarea': return '<textarea name="' . $n . '" rows="' . ($f['rows'] ?? 3) . '"' . $req . $ph . '>' . e($v) . '</textarea>';
        case 'int': return '<input type="number" step="1" name="' . $n . '" value="' . e($v) . '"' . $req . $ph . '>';
        case 'money': case 'decimal': return '<input type="text" inputmode="decimal" name="' . $n . '" value="' . e($v === null || $v === '' ? '' : str_replace('.', ',', rtrim(rtrim((string)$v, '0'), '.'))) . '"' . $req . $ph . '>';
        case 'qty': return '<input type="text" inputmode="decimal" name="' . $n . '" value="' . e($v === null || $v === '' ? '' : str_replace('.', ',', rtrim(rtrim((string)$v, '0'), '.'))) . '"' . $req . $ph . '>';
        case 'date': return '<input type="date" name="' . $n . '" value="' . e($v) . '"' . $req . '>';
        case 'time': return '<input type="time" name="' . $n . '" value="' . e(hm($v)) . '"' . $req . '>';
        case 'datetime': return '<input type="datetime-local" name="' . $n . '" value="' . e($v ? date('Y-m-d\TH:i', strtotime($v)) : '') . '"' . $req . '>';
        case 'bool': return '<label class="switch"><input type="checkbox" name="' . $n . '" value="1"' . ($v ? ' checked' : '') . '><span></span></label>';
        case 'select':
            $h = '<select name="' . $n . '"' . $req . '>' . (empty($f['required']) ? '<option value="">—</option>' : '');
            foreach ($f['options'] as $k => $l) $h .= '<option value="' . e($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($l) . '</option>';
            return $h . '</select>';
        case 'ref':
            $h = '<select name="' . $n . '"' . $req . '><option value="">—</option>';
            foreach (ref_options($f['ref']) as $k => $l) $h .= '<option value="' . e($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . e($l) . '</option>';
            return $h . '</select>';
        case 'image':
            return ($v ? '<div class="img-prev"><img src="' . e(img_url($v)) . '" alt=""><label><input type="checkbox" name="' . $n . '__del" value="1"> Kaldır</label></div>' : '')
                . '<input type="file" name="' . $n . '" accept="image/*">';
        case 'color': return '<input type="color" name="' . $n . '" value="' . e($v ?: '#9E1B32') . '">';
        case 'email': return '<input type="email" name="' . $n . '" value="' . e($v) . '"' . $req . $ph . '>';
        case 'tel': return '<input type="tel" name="' . $n . '" value="' . e($v) . '"' . $req . $ph . '>';
        case 'code': return '<input type="text" name="' . $n . '" value="' . e($v) . '" placeholder="Boş bırakılırsa otomatik">';
        default: return '<input type="text" name="' . $n . '" value="' . e($v) . '"' . $req . $ph . '>';
    }
}

function field_parse($name, $f, $old = null) {
    $t = $f['type'] ?? 'text';
    $v = $_POST[$name] ?? null;
    switch ($t) {
        case 'int': return (int)$v;
        case 'money': case 'decimal': case 'qty': return to_decimal($v);
        case 'bool': return !empty($v) ? 1 : 0;
        case 'date': case 'time': return ($v === '' || $v === null) ? null : $v;
        case 'datetime': return ($v === '' || $v === null) ? null : date('Y-m-d H:i:s', strtotime($v));
        case 'ref': return ($v === '' || $v === null) ? null : (int)$v;
        case 'select': return ($v === '' || $v === null) ? null : (array_key_exists($v, $f['options']) ? $v : null);
        case 'image':
            if (!empty($_POST[$name . '__del'])) return '';
            $u = upload_image($name);
            return $u !== null ? $u : $old;
        default: return $v === null ? null : trim((string)$v);
    }
}

/** Varlık sayfasını işler */
function crud_page($slug, $entKey, $action = '', $id = 0) {
    $app = app_def($slug);
    $ent = $app['entities'][$entKey] ?? null;
    if (!$ent) { http_response_code(404); panel_header('Bulunamadı', $slug); echo '<div class="card">Sayfa bulunamadı.</div>'; panel_footer(); return; }
    $base = crud_base($slug, $entKey);
    $fields = $ent['fields'];
    $table = $ent['table'];
    $single = $ent['single'] ?? 'Kayıt';

    if ($action === 'sil' && is_post()) {
        csrf_check();
        if (empty($ent['no_delete'])) {
            if (isset($ent['before_delete']) && is_callable($ent['before_delete'])) call_user_func($ent['before_delete'], (int)$id);
            db_delete($table, $id);
            flash('ok', $single . ' silindi.');
        }
        redirect(safe_back(post('_back'), $base));
    }

    if ($action === 'yeni' || $action === 'duzenle') {
        $rec = $action === 'duzenle' ? db_find($table, $id) : null;
        if ($action === 'duzenle' && !$rec) redirect($base);
        if (($action === 'yeni' && !empty($ent['no_create'])) || ($action === 'duzenle' && !empty($ent['no_edit']))) redirect($base);
        $errors = [];
        if (is_post()) {
            csrf_check();
            $data = [];
            foreach ($fields as $name => $f) {
                if (($f['form'] ?? true) === false || ($f['type'] ?? '') === 'computed') continue;
                $data[$name] = field_parse($name, $f, $rec[$name] ?? null);
                if (!empty($f['required']) && ($data[$name] === null || $data[$name] === '')) $errors[] = ($f['label'] ?? $name) . ' zorunludur.';
                if (($f['type'] ?? '') === 'email' && $data[$name] && !filter_var($data[$name], FILTER_VALIDATE_EMAIL)) $errors[] = ($f['label'] ?? $name) . ' geçerli bir e-posta olmalı.';
                if (($f['type'] ?? '') === 'code' && !$data[$name] && !$rec) $data[$name] = gen_code($f['len'] ?? 6);
                if (!empty($f['unique']) && $data[$name] !== null && $data[$name] !== '') {
                    $dup = val('SELECT COUNT(*) FROM ' . tbl($table) . ' WHERE `' . $name . '` = ? AND id <> ?', [$data[$name], (int)$id]);
                    if ($dup) $errors[] = ($f['label'] ?? $name) . ' zaten kayıtlı.';
                }
            }
            if (isset($ent['validate']) && is_callable($ent['validate'])) $errors = array_merge($errors, (array)call_user_func($ent['validate'], $data, $rec));
            if (!$errors) {
                if ($rec) { $data['updated_at'] = date('Y-m-d H:i:s'); db_update($table, $data, $id); $nid = (int)$id; }
                else { $nid = db_insert($table, $data); }
                if (isset($ent['after_save']) && is_callable($ent['after_save'])) call_user_func($ent['after_save'], $nid, $data, !$rec);
                flash('ok', $single . ' kaydedildi.');
                redirect(safe_back(post('_back'), $base));
            }
            $rec = array_merge((array)$rec, $data);
        }
        if (!$rec) {
            $rec = [];
            foreach ($fields as $name => $f) {
                $rec[$name] = get($name, isset($f['default']) ? (($f['default'] instanceof Closure) ? call_user_func($f['default']) : $f['default']) : null);
            }
        }
        panel_header(($action === 'yeni' ? 'Yeni ' : 'Düzenle: ') . $single, $slug);
        echo '<div class="page-head"><h1>' . ($action === 'yeni' ? 'Yeni ' . e($single) : e($single) . ' düzenle') . '</h1><a class="btn ghost" href="' . e(url($base)) . '">← Listeye dön</a></div>';
        foreach ($errors as $er) echo '<div class="alert alert-err">' . e($er) . '</div>';
        echo '<form method="post" enctype="multipart/form-data" class="card form-grid">' . csrf_field();
        echo '<input type="hidden" name="_back" value="' . e(get('back', '')) . '">';
        foreach ($fields as $name => $f) {
            if (($f['form'] ?? true) === false || ($f['type'] ?? '') === 'computed') continue;
            $wide = in_array($f['type'] ?? 'text', ['textarea', 'image'], true) || !empty($f['wide']);
            echo '<div class="fg' . ($wide ? ' wide' : '') . '"><label>' . e($f['label'] ?? $name) . (!empty($f['required']) ? ' <b class="req">*</b>' : '') . '</label>' . field_input($name, $f, $rec[$name] ?? null);
            if (!empty($f['help'])) echo '<small>' . e($f['help']) . '</small>';
            echo '</div>';
        }
        echo '<div class="fg wide actions"><button class="btn">Kaydet</button></div></form>';
        panel_footer();
        return;
    }

    /* -------- Liste -------- */
    $where = []; $params = [];
    $qstr = get('q', '');
    if ($qstr !== '' && !empty($ent['search'])) {
        $or = [];
        foreach ($ent['search'] as $sf) { $or[] = '`' . $sf . '` LIKE ?'; $params[] = '%' . $qstr . '%'; }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    foreach ($fields as $name => $f) {
        if (empty($f['filter'])) continue;
        $fv = get('f_' . $name, '');
        if ($fv === '') continue;
        if (($f['type'] ?? '') === 'date') {
            if ($fv) { $where[] = '`' . $name . '` = ?'; $params[] = $fv; }
        } else { $where[] = '`' . $name . '` = ?'; $params[] = $fv; }
    }
    if (!empty($ent['where'])) $where[] = $ent['where'];
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $order = $ent['order'] ?? 'id DESC';

    if (get('export') === 'csv') {
        $all = rows('SELECT * FROM ' . tbl($table) . $wsql . ' ORDER BY ' . $order, $params);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $slug . '-' . $entKey . '-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $head = ['No'];
        foreach ($fields as $name => $f) if (!in_array($f['type'] ?? '', ['image'], true) && ($f['export'] ?? true)) $head[] = $f['label'] ?? $name;
        $head[] = 'Oluşturma';
        fputcsv($out, $head, ';');
        foreach ($all as $r) {
            $line = [$r['id']];
            foreach ($fields as $name => $f) {
                if (in_array($f['type'] ?? '', ['image'], true) || !($f['export'] ?? true)) continue;
                $v = $r[$name] ?? '';
                $t = $f['type'] ?? 'text';
                if ($t === 'computed') $v = strip_tags(call_user_func($f['fmt'], null, $r));
                elseif ($t === 'select') $v = $f['options'][$v] ?? $v;
                elseif ($t === 'ref') { $o = ref_options($f['ref']); $v = $o[$v] ?? ''; }
                elseif (in_array($t, ['money', 'decimal', 'qty'], true)) $v = str_replace('.', ',', (string)(float)$v);
                elseif ($t === 'bool') $v = $v ? 'Evet' : 'Hayır';
                elseif ($t === 'date') $v = tr_date($v);
                $line[] = $v;
            }
            $line[] = tr_datetime($r['created_at']);
            fputcsv($out, $line, ';');
        }
        exit;
    }

    $per = $ent['per'] ?? 25;
    $page = max(1, (int)get('s', 1));
    $total = (int)val('SELECT COUNT(*) FROM ' . tbl($table) . $wsql, $params);
    $list = rows('SELECT * FROM ' . tbl($table) . $wsql . ' ORDER BY ' . $order . ' LIMIT ' . (int)$per . ' OFFSET ' . (($page - 1) * $per), $params);

    panel_header($ent['title'], $slug);
    echo '<div class="page-head"><h1>' . e($ent['title']) . ' <small>' . $total . '</small></h1><div class="btns">';
    $qs = $_GET; unset($qs['route'], $qs['s']); $qs['export'] = 'csv';
    echo '<a class="btn ghost" href="?' . e(http_build_query($qs)) . '">' . icon('download', 16) . ' Excel</a>';
    if (empty($ent['no_create'])) echo '<a class="btn" href="' . e(url($base . '/yeni')) . '">' . icon('plus', 16) . ' Yeni ' . e($single) . '</a>';
    echo '</div></div>';
    if (!empty($ent['intro'])) echo '<p class="muted intro">' . e($ent['intro']) . '</p>';

    $hasFilter = !empty($ent['search']);
    foreach ($fields as $f) if (!empty($f['filter'])) $hasFilter = true;
    if ($hasFilter) {
        echo '<form class="filters card" method="get">';
        if (!empty($ent['search'])) echo '<input type="search" name="q" value="' . e($qstr) . '" placeholder="Ara…">';
        foreach ($fields as $name => $f) {
            if (empty($f['filter'])) continue;
            $fv = get('f_' . $name, '');
            $t = $f['type'] ?? 'text';
            if ($t === 'date') { echo '<input type="date" name="f_' . e($name) . '" value="' . e($fv) . '" title="' . e($f['label']) . '">'; continue; }
            $opts = $t === 'ref' ? ref_options($f['ref']) : ($t === 'bool' ? ['1' => 'Evet', '0' => 'Hayır'] : ($f['options'] ?? []));
            echo '<select name="f_' . e($name) . '"><option value="">' . e($f['label']) . ': Tümü</option>';
            foreach ($opts as $k => $l) echo '<option value="' . e($k) . '"' . ((string)$fv === (string)$k ? ' selected' : '') . '>' . e($l) . '</option>';
            echo '</select>';
        }
        echo '<button class="btn ghost">' . icon('search', 16) . ' Filtrele</button></form>';
    }

    echo '<div class="card table-wrap"><table class="tbl"><thead><tr>';
    $cols = [];
    foreach ($fields as $name => $f) if (!empty($f['list'])) { $cols[$name] = $f; echo '<th>' . e($f['label'] ?? $name) . '</th>'; }
    echo '<th class="r">İşlem</th></tr></thead><tbody>';
    if (!$list) echo '<tr><td colspan="' . (count($cols) + 1) . '" class="empty">Henüz kayıt yok.</td></tr>';
    $back = $_SERVER['REQUEST_URI'] ?? '';
    foreach ($list as $r) {
        echo '<tr>';
        foreach ($cols as $name => $f) {
            $cls = in_array($f['type'] ?? '', ['money', 'decimal', 'qty', 'int'], true) ? ' class="r"' : '';
            echo '<td' . $cls . '>' . field_display($f, $r[$name] ?? null, $r) . '</td>';
        }
        echo '<td class="r nowrap">';
        if (isset($ent['row_actions']) && is_callable($ent['row_actions'])) echo call_user_func($ent['row_actions'], $r);
        if (empty($ent['no_edit'])) echo '<a class="ibtn" title="Düzenle" href="' . e(url($base . '/duzenle/' . $r['id'])) . '">' . icon('edit', 16) . '</a>';
        if (empty($ent['no_delete'])) echo '<form method="post" action="' . e(url($base . '/sil/' . $r['id'])) . '" class="inline" onsubmit="return confirm(\'Bu kayıt silinsin mi?\')">' . csrf_field() . '<input type="hidden" name="_back" value="' . e($back) . '"><button class="ibtn danger" title="Sil">' . icon('trash', 16) . '</button></form>';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo paginate($total, $per, $page);
    panel_footer();
}
