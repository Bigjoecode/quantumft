<?php
require_once __DIR__ . '/_boot.php';
require_login();
$st = db()->prepare('SELECT * FROM documents WHERE id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$doc = $st->fetch();
if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}
send_document($doc);
