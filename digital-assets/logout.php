<?php
require_once __DIR__ . '/_account.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit('Invalid request.');
}
unset($_SESSION['digital_asset_account_id'], $_SESSION['member_id'], $_SESSION['member_seen']);
session_regenerate_id(true);
csrf_rotate();
header('Location: ' . asset_account_url('login.php'));
exit;
