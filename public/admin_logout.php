<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log activity (optional)
if (!empty($_SESSION['admin_username'])) {
    try {
        $pdo = getDB();
        $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
            ->execute(['admin_logout', 'admin', 0, "User: " . $_SESSION['admin_username']]);
    } catch (Exception $e) { /* ignore */ }
}

// Session destroy
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Redirect to login
header('Location: admin_login.php');
exit;
