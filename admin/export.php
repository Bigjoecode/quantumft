<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$where = [];
$args  = [];
if (in_array($_GET['status'] ?? '', ['new', 'contacted', 'closed', 'spam'], true)) { $where[] = 'status = ?'; $args[] = $_GET['status']; }
if (($_GET['dept'] ?? '') !== '') { $where[] = 'department = ?'; $args[] = (string) $_GET['dept']; }
if (($q = trim((string) ($_GET['q'] ?? ''))) !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR message LIKE ? OR topic LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($args, $like, $like, $like, $like);
}
$st = $pdo->prepare('SELECT id, created_at, department, name, email, phone, country, topic, message, status, notes FROM inquiries '
    . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC');
$st->execute($args);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inquiries-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
fputcsv($out, ['ID', 'Received', 'Department', 'Name', 'Email', 'Phone', 'Country', 'Topic', 'Message', 'Status', 'Notes']);
$safe = static fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
while ($row = $st->fetch()) {
    fputcsv($out, array_map($safe, array_values($row)));
}
fclose($out);
