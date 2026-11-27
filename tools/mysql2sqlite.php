<?php
// Kopiuje bazę MySQL do SQLite: schemat (kolumny, klucze, indeksy) + dane.
// Użycie: php mysql2sqlite.php HOST DB USER PASS plik.sqlite
[$_, $host, $db, $user, $pass, $out] = $argv;
$my = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
@unlink($out);
$lite = new PDO("sqlite:$out", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$q = function ($n) { return '"' . str_replace('"', '""', $n) . '"'; };

$tables = $my->query("SELECT table_name FROM information_schema.tables WHERE table_schema=" . $my->quote($db) . " AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    $cols = $my->query("SELECT * FROM information_schema.columns WHERE table_schema=" . $my->quote($db) . " AND table_name=" . $my->quote($t) . " ORDER BY ordinal_position")->fetchAll(PDO::FETCH_ASSOC);
    $cols = array_map(function ($c) { return array_change_key_case($c, CASE_LOWER); }, $cols);
    $pk = array_values(array_map(function ($c) { return $c['column_name']; }, array_filter($cols, function ($c) { return $c['column_key'] === 'PRI'; })));
    $defs = [];
    foreach ($cols as $c) {
        $dt = $c['data_type']; $ct = $c['column_type'];
        if (strpos($c['extra'], 'auto_increment') !== false && count($pk) === 1 && $pk[0] === $c['column_name']) {
            $defs[] = $q($c['column_name']) . ' integer not null primary key autoincrement';
            continue;
        }
        if (in_array($dt, ['int', 'bigint', 'smallint', 'mediumint'])) $type = 'integer';
        elseif ($dt === 'tinyint') $type = 'tinyint(1)';
        elseif (in_array($dt, ['decimal', 'float', 'double'])) $type = 'numeric';
        elseif (in_array($dt, ['datetime', 'timestamp'])) $type = 'datetime';
        elseif ($dt === 'date') $type = 'date';
        elseif ($dt === 'time') $type = 'time';
        elseif (in_array($dt, ['varchar', 'char'])) $type = 'varchar';
        elseif (strpos($dt, 'blob') !== false || $dt === 'binary' || $dt === 'varbinary') $type = 'blob';
        else $type = 'text'; // text, longtext, enum, set, json...
        $d = $q($c['column_name']) . " $type";
        if ($c['is_nullable'] === 'NO') $d .= ' not null';
        if ($c['column_default'] !== null && stripos($c['column_default'], 'CURRENT_TIMESTAMP') === false) {
            $d .= ' default ' . $lite->quote($c['column_default']);
        } elseif ($c['column_default'] !== null) {
            $d .= ' default CURRENT_TIMESTAMP';
        }
        if ($dt === 'enum') $d .= ' check (' . $q($c['column_name']) . ' in ' . substr($ct, 4) . ')';
        $defs[] = $d;
    }
    $hasAuto = (bool) array_filter($defs, function ($d) { return strpos($d, 'autoincrement') !== false; });
    if ($pk && !$hasAuto) $defs[] = 'primary key (' . implode(', ', array_map($q, $pk)) . ')';
    $lite->exec('CREATE TABLE ' . $q($t) . " (\n  " . implode(",\n  ", $defs) . "\n)");

    $idx = $my->query("SELECT index_name, non_unique, column_name FROM information_schema.statistics WHERE table_schema=" . $my->quote($db) . " AND table_name=" . $my->quote($t) . " AND index_name<>'PRIMARY' ORDER BY index_name, seq_in_index")->fetchAll(PDO::FETCH_ASSOC);
    $groups = [];
    foreach ($idx as $i) { $i = array_change_key_case($i, CASE_LOWER); $groups[$i['index_name']]['u'] = !$i['non_unique']; $groups[$i['index_name']]['c'][] = $i['column_name']; }
    foreach ($groups as $name => $g) {
        $lite->exec('CREATE ' . ($g['u'] ? 'UNIQUE ' : '') . 'INDEX ' . $q($t . '_' . $name) . ' ON ' . $q($t) . ' (' . implode(', ', array_map($q, $g['c'])) . ')');
    }

    $names = array_map(function ($c) { return $c['column_name']; }, $cols);
    $ins = $lite->prepare('INSERT INTO ' . $q($t) . ' (' . implode(', ', array_map($q, $names)) . ') VALUES (' . implode(', ', array_fill(0, count($names), '?')) . ')');
    $lite->beginTransaction();
    $n = 0;
    foreach ($my->query('SELECT * FROM `' . str_replace('`', '``', $t) . '`', PDO::FETCH_NUM) as $row) { $ins->execute($row); $n++; }
    $lite->commit();
    $cnt = $my->query('SELECT COUNT(*) FROM `' . $t . '`')->fetchColumn();
    printf("%-40s %6d / %6d %s\n", $t, $n, $cnt, $n == $cnt ? 'OK' : 'RÓŻNICA!');
}
