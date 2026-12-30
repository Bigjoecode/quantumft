<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();

[$docSql, $docArgs] = documents_visible_sql($m);
$st = db()->prepare("SELECT d.* FROM documents d WHERE d.id = ? AND $docSql");
$st->execute(array_merge([(int) ($_GET['id'] ?? 0)], $docArgs));
$doc = $st->fetch();
if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}
send_document($doc);
