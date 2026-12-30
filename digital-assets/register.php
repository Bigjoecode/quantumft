<?php
require_once __DIR__ . '/_account.php';
if (asset_account_current()) {
    header('Location: ' . asset_account_url('dashboard.php'));
} else {
    header('Location: ' . asset_account_url('login.php'));
}
exit;
