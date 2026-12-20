<?php
/**
 * İncirPos Ürünleri - Veritabanı katmanı (PDO / MySQL)
 */

function db_connect(array $c) {
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . (int)($c['port'] ?: 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

function db() {
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) $pdo = db_connect($CONFIG['db']);
    return $pdo;
}

function q($sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows($sql, array $p = []) { return q($sql, $p)->fetchAll(); }
function row($sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val($sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

function db_insert($table, array $data) {
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . tbl($table) . ' (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}
function db_update($table, array $data, $id) {
    if (!$data) return;
    $set = [];
    foreach ($data as $k => $v) $set[] = '`' . $k . '` = ?';
    $vals = array_values($data); $vals[] = (int)$id;
    q('UPDATE ' . tbl($table) . ' SET ' . implode(', ', $set) . ' WHERE id = ?', $vals);
}
function db_delete($table, $id) { q('DELETE FROM ' . tbl($table) . ' WHERE id = ?', [(int)$id]); }
function db_find($table, $id) { return row('SELECT * FROM ' . tbl($table) . ' WHERE id = ?', [(int)$id]); }
