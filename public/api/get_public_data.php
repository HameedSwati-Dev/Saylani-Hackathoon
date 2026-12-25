<?php
/**
 * Public read-only endpoint for Tab 2 map
 * Returns pins + donors (NO photos — privacy)
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

$pins = $pdo->query("
    SELECT id, need_type, description, latitude, longitude, address, status, priority, ai_verified
    FROM rescue_pins
    WHERE status = 'Active'
    ORDER BY priority DESC, created_at DESC
    LIMIT 200
")->fetchAll();

$donors = $pdo->query("
    SELECT id, donor_name, donor_type, item_type, quantity, latitude, longitude, address, status
    FROM donor_items
    WHERE status = 'Available'
    ORDER BY created_at DESC
    LIMIT 200
")->fetchAll();

jsonOut(['success' => true, 'pins' => $pins, 'donors' => $donors]);
