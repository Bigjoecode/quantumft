<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
require_admin($u);
require_once __DIR__ . '/../digital-assets/_payments.php';
if (!digital_payments_ready()) { http_response_code(503); exit('Payment proof is unavailable.'); }
$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT proof_file, proof_mime FROM digital_deposit_requests WHERE id = ?');
$st->execute([$id]);
$proof = $st->fetch();
if (!$proof || !preg_match('/^proof-[a-f0-9]{32}\.(?:jpg|png|webp|pdf)$/', $proof['proof_file'])) { http_response_code(404); exit('Payment proof not found.'); }
$path = dirname(__DIR__) . '/data/deposit-proofs/' . $proof['proof_file'];
$root = realpath(dirname(__DIR__) . '/data/deposit-proofs');
$resolved = realpath($path);
if (!$root || !$resolved || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR) || !is_file($resolved)) { http_response_code(404); exit('Payment proof not found.'); }
header('Content-Type: ' . $proof['proof_mime']);
header('Content-Length: ' . filesize($resolved));
header('Content-Disposition: inline; filename="' . basename($proof['proof_file']) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($resolved);
