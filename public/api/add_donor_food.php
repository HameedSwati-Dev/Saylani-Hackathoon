<?php
/**
 * Saylani Madad-AI — Surplus Food / Kambal Donor
 * api/add_donor_food.php
 */

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'POST required'], 405);
}

$donorName    = trim($_POST['donor_name']    ?? '');
$donorType    = trim($_POST['donor_type']    ?? 'Individual');
$itemType     = trim($_POST['item_type']     ?? 'Other');
$quantity     = trim($_POST['quantity']      ?? '');
$contactPhone = trim($_POST['contact_phone'] ?? '');
$lat          = isset($_POST['latitude'])  ? (float)$_POST['latitude']  : null;
$lng          = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
$address      = trim($_POST['address'] ?? '');
if ($address === '') $address = null;

$errors = [];
if ($donorName === '')                             $errors[] = 'Donor name required';
if ($quantity   === '')                             $errors[] = 'Quantity required';
if ($lat === null || $lng === null || $lat == 0 || $lng == 0) $errors[] = 'Location required';

$validTypes = ['Restaurant','Shadi Hall','Individual','Other'];
if (!in_array($donorType, $validTypes, true)) $donorType = 'Other';

$validItems = ['Biryani','Roti','Kambal','Rashan','Other'];
if (!in_array($itemType, $validItems, true)) $itemType = 'Other';

if ($errors) jsonOut(['success' => false, 'errors' => $errors], 422);

$pdo = getDB();
$insert = $pdo->prepare("
    INSERT INTO donor_items
    (donor_name, donor_type, item_type, quantity, contact_phone,
     latitude, longitude, address, status)
    VALUES (?,?,?,?,?,?,?,?,?)
");
$insert->execute([
    $donorName, $donorType, $itemType, $quantity,
    $contactPhone ?: null, $lat, $lng, $address, 'Available'
]);
$newId = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
    ->execute(['donor_added', 'donor_items', $newId, "$itemType $quantity"]);

jsonOut([
    'success' => true,
'donor' => [
    'id'          => $newId,
    'donor_name'  => $donorName,
    'item_type'   => $itemType,
    'quantity'    => $quantity,
    'lat'         => $lat,
    'lng'         => $lng,
    'address'     => $address,
],
]);
