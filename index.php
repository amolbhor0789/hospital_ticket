
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /hospital-support/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit("Access denied.");
    }
}

function requireUser() {
    requireLogin();

    if ($_SESSION['role'] !== 'user') {
        http_response_code(403);
        exit("Access denied.");
    }
}
