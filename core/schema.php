<?php
/**
 * İncirPos Ürünleri - Şema motoru
 * Uygulama tanımlarındaki alanlardan MySQL tablolarını üretir; eksik sütunları sonradan ekler (onarım/güncelleme).
 */

function field_sql($f) {
    $t = $f['type'] ?? 'text';
    switch ($t) {
        case 'textarea': case 'json': return 'TEXT NULL';
        case 'int': return 'INT NOT NULL DEFAULT ' . (int)($f['default'] ?? 0);
        case 'money': case 'decimal': return 'DECIMAL(12,2) NOT NULL DEFAULT ' . (float)($f['default'] ?? 0);
        case 'qty': return 'DECIMAL(12,3) NOT NULL DEFAULT ' . (float)($f['default'] ?? 0);
        case 'date': return 'DATE NULL';
        case 'time': return 'TIME NULL';
        case 'datetime': return 'DATETIME NULL';
        case 'ref': return 'INT NULL';
        case 'bool': return 'TINYINT(1) NOT NULL DEFAULT ' . (!empty($f['default']) ? 1 : 0);
        case 'select': return 'VARCHAR(40) NULL';
        case 'code': return 'VARCHAR(24) NULL';
        default: return 'VARCHAR(255) NULL';
    }
}

/** Bir varlık (entity) tablosunu oluşturur ya da eksik sütunlarını ekler */
function sync_entity($table, array $fields) {
    $raw = tbl_raw($table);
    $exists = val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$raw]);
    if (!$exists) {
        $cols = ['`id` INT UNSIGNED NOT NULL AUTO_INCREMENT'];
        $idx = [];
        foreach ($fields as $name => $f) {
            if (($f['type'] ?? '') === 'computed') continue;
            $cols[] = '`' . $name . '` ' . field_sql($f);
            if (in_array($f['type'] ?? '', ['ref', 'date', 'code'], true) || !empty($f['index'])) $idx[] = 'KEY `ix_' . $name . '` (`' . $name . '`)';
        }
        $cols[] = '`created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP';
        $cols[] = '`updated_at` DATETIME NULL';
        $cols[] = 'PRIMARY KEY (`id`)';
        $sql = 'CREATE TABLE ' . tbl($table) . " (\n  " . implode(",\n  ", array_merge($cols, $idx)) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        db()->exec($sql);
        return 'created';
    }
    $have = [];
    foreach (rows('SHOW COLUMNS FROM ' . tbl($table)) as $c) $have[$c['Field']] = true;
    $added = 0;
    foreach ($fields as $name => $f) {
        if (($f['type'] ?? '') === 'computed' || isset($have[$name])) continue;
        db()->exec('ALTER TABLE ' . tbl($table) . ' ADD `' . $name . '` ' . field_sql($f));
        $added++;
    }
    return $added ? 'updated' : 'ok';
}

/** Çekirdek tablolar */
function core_install() {
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('settings') . ' (`k` VARCHAR(100) NOT NULL PRIMARY KEY, `v` TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('apps') . ' (`slug` VARCHAR(40) NOT NULL PRIMARY KEY, `version` VARCHAR(20) NULL, `installed_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    sync_entity('users', core_user_fields());
    sync_entity('mail_log', [
        'to_email' => ['type' => 'text'], 'subject' => ['type' => 'text'],
        'ok' => ['type' => 'bool'], 'error' => ['type' => 'textarea'],
    ]);
}

function core_user_fields() {
    return [
        'name' => ['type' => 'text', 'label' => 'Ad Soyad'],
        'username' => ['type' => 'text', 'label' => 'Kullanıcı adı', 'index' => true],
        'email' => ['type' => 'email', 'label' => 'E-posta'],
        'password' => ['type' => 'text'],
        'role' => ['type' => 'select'],
        'apps' => ['type' => 'textarea'],
        'active' => ['type' => 'bool', 'default' => 1],
        'last_login' => ['type' => 'datetime'],
    ];
}

/** Bir uygulamanın tüm tablolarını kurar, kaydeder; istenirse örnek veri ekler */
function install_app($slug, $seed = false) {
    $def = app_def($slug);
    if (!$def) return false;
    foreach (($def['entities'] ?? []) as $ent) sync_entity($ent['table'], $ent['fields']);
    $isNew = !val('SELECT COUNT(*) FROM ' . tbl('apps') . ' WHERE slug = ?', [$slug]);
    q('REPLACE INTO ' . tbl('apps') . ' (slug, version, installed_at) VALUES (?, ?, NOW())', [$slug, $def['version'] ?? '1.0']);
    foreach (($def['settings'] ?? []) as $k => $s) {
        if (val('SELECT COUNT(*) FROM ' . tbl('settings') . ' WHERE k = ?', [$k]) == 0) set_setting($k, $s['default'] ?? '');
    }
    if ($seed && $isNew && isset($def['seed']) && is_callable($def['seed'])) {
        try { call_user_func($def['seed']); } catch (Exception $ex) { /* örnek veri hatası kurulumu durdurmasın */ }
    }
    return true;
}

function repair_all() {
    core_install();
    $out = [];
    foreach (installed_apps() as $slug => $def) {
        foreach (($def['entities'] ?? []) as $ent) $out[] = $ent['table'] . ': ' . sync_entity($ent['table'], $ent['fields']);
    }
    return $out;
}
