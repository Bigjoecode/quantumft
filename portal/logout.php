<?php
require_once __DIR__ . '/_boot.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    unset($_SESSION['member_id'], $_SESSION['member_seen']);
    session_regenerate_id(true);
    csrf_rotate();
    pflash('You have been signed out.');
}
portal_redirect('login.php');
