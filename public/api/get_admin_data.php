<?php
require_once __DIR__ . '/../config/db.php';

$type = $_GET['type'] ?? 'welfare';
$pdo  = getDB();

if ($type === 'welfare') {
    $rows = $pdo->query("
        SELECT id, full_name, cnic, phone, category, problem_text,
               document_path, nadra_status, nadra_flags,
               gemini_summary, gemini_flags, evidence_data,
               mustahiq_score, status, created_at
        FROM welfare_applications
        ORDER BY created_at DESC
        LIMIT 100
    ")->fetchAll();

    // JSON decode evidence_data for frontend
    foreach ($rows as &$row) {
        if (!empty($row['evidence_data']) && is_string($row['evidence_data'])) {
            $decoded = json_decode($row['evidence_data'], true);
            $row['evidence_data'] = is_array($decoded) ? $decoded : null;
        } else {
            $row['evidence_data'] = null;
        }
    }
    unset($row);

    jsonOut(['success' => true, 'rows' => $rows]);
}

if ($type === 'map') {
    $pins = $pdo->query("
        SELECT id, reporter_name, need_type, description, photo_path,
               latitude, longitude, address, priority, status, ai_verified, ai_note, created_at
        FROM rescue_pins
        WHERE status = 'Active'
        ORDER BY priority DESC, created_at DESC
        LIMIT 200
    ")->fetchAll();
    $donors = $pdo->query("
        SELECT id, donor_name, donor_type, item_type, quantity, contact_phone,
               latitude, longitude, address, status, created_at
        FROM donor_items
        WHERE status = 'Available'
        ORDER BY created_at DESC
        LIMIT 200
    ")->fetchAll();
    jsonOut(['success' => true, 'pins' => $pins, 'donors' => $donors]);
}

jsonOut(['success' => false, 'error' => 'Unknown type'], 400);
