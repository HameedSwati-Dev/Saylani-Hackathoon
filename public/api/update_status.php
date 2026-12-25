<?php
require_once __DIR__ . '/../config/db.php';

// ---- SESSION CHECK (admin only) ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['admin_logged_in'])) {
    jsonOut(['success' => false, 'error' => 'Unauthorized — admin login required'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'POST required'], 405);
}

$type   = trim($_POST['type']   ?? '');
$id     = (int)($_POST['id']    ?? 0);
$status = trim($_POST['status'] ?? '');

if (!$id || !$type || !$status) {
    jsonOut(['success' => false, 'error' => 'type, id, status required'], 422);
}

$pdo = getDB();

if ($type === 'welfare') {
    $allowed = ['Pending','Auto-Approved','Rejected','Field Visit','Disbursed'];
    if (!in_array($status, $allowed, true)) jsonOut(['success'=>false,'error'=>'Invalid welfare status'], 422);
    $stmt = $pdo->prepare("UPDATE welfare_applications SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    if ($stmt->rowCount() === 0) jsonOut(['success'=>false,'error'=>'Row not found'], 404);
    $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
        ->execute(['welfare_status', 'welfare_applications', $id, $status]);
    jsonOut(['success'=>true, 'id'=>$id, 'status'=>$status]);
}

if ($type === 'pin') {
    $allowed = ['Active','Delivered','Rejected'];
    if (!in_array($status, $allowed, true)) jsonOut(['success'=>false,'error'=>'Invalid pin status'], 422);
    $stmt = $pdo->prepare("UPDATE rescue_pins SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    if ($stmt->rowCount() === 0) jsonOut(['success'=>false,'error'=>'Row not found'], 404);
    $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
        ->execute(['pin_status', 'rescue_pins', $id, $status]);
    jsonOut(['success'=>true, 'id'=>$id, 'status'=>$status]);
}

if ($type === 'donor') {
    $allowed = ['Available','Picked Up'];
    if (!in_array($status, $allowed, true)) jsonOut(['success'=>false,'error'=>'Invalid donor status'], 422);
    $stmt = $pdo->prepare("UPDATE donor_items SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    if ($stmt->rowCount() === 0) jsonOut(['success'=>false,'error'=>'Row not found'], 404);
    $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
        ->execute(['donor_status', 'donor_items', $id, $status]);
    jsonOut(['success'=>true, 'id'=>$id, 'status'=>$status]);
}

jsonOut(['success'=>false, 'error'=>'Unknown type'], 400);
