<?php
/**
 * Saylani Madad-AI — Flow 2 Backend
 * api/submit_rescue.php
 *
 * Steps:
 *  1. Validate (need_type, description, lat, lng, live photo)
 *  2. 100-meter duplicate check → priority boost instead of new pin
 *  3. Gemini Vision verify (real street scene? not meme/wall?)
 *  4. Save photo (hidden from public), save pin
 *  5. Return JSON
 */

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'POST required'], 405);
}

// --------------------------------------------
// 1. VALIDATE
// --------------------------------------------
$reporterName = trim($_POST['reporter_name'] ?? 'Anonymous') ?: 'Anonymous';
$reporterPhone= trim($_POST['reporter_phone']?? '');
$needType     = trim($_POST['need_type']     ?? 'Food');
$description  = trim($_POST['description']   ?? '');
$lat          = isset($_POST['latitude'])  ? (float)$_POST['latitude']  : null;
$lng          = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
$address      = trim($_POST['address'] ?? '');
if ($address === '') $address = null;

$allowedNeeds = ['Food','Blanket','Medical','Other'];
if (!in_array($needType, $allowedNeeds, true)) $needType = 'Other';

$errors = [];
if ($description === '' || strlen($description) < 5) $errors[] = 'Description required (min 5 chars)';
if ($lat === null || $lng === null || $lat == 0 || $lng == 0) $errors[] = 'GPS location required';
if (empty($_FILES['photo']['tmp_name'])) $errors[] = 'Live camera photo required';
if ($errors) jsonOut(['success' => false, 'errors' => $errors], 422);

// --------------------------------------------
// 2. SAVE PHOTO (must be image, max 6MB)
// --------------------------------------------
$file = $_FILES['photo'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    jsonOut(['success' => false, 'error' => 'Photo upload error'], 400);
}
if ($file['size'] > 6 * 1024 * 1024) {
    jsonOut(['success' => false, 'error' => 'Photo too large (max 6MB)'], 400);
}
$mime = mime_content_type($file['tmp_name']);
$allowedMimes = ['image/jpeg','image/png','image/webp'];
if (!in_array($mime, $allowedMimes, true)) {
    jsonOut(['success' => false, 'error' => 'Only JPG/PNG/WEBP allowed'], 400);
}
$ext = match($mime) {
    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg'
};
$fname = 'rescue_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest  = UPLOAD_DIR . '/' . $fname;
if (!move_uploaded_file($file['tmp_name'], $dest)) {
    jsonOut(['success' => false, 'error' => 'Failed to save photo'], 500);
}
$photoPath = UPLOAD_URL . '/' . $fname;

// --------------------------------------------
// 3. GEMINI VISION VERIFY (is real street scene?)
// --------------------------------------------
$aiVerified = 0;
$aiNote     = 'Not verified (Gemini disabled)';
$aiData     = null;

if (GEMINI_API_KEY !== 'YOUR_GEMINI_API_KEY_HERE') {
    $gemini = callGeminiRescue($dest, $mime, $needType, $description);
    $aiData = $gemini;
    if ($gemini['ok']) {
        $aiVerified = !empty($gemini['is_real_scene']) ? 1 : 0;
        $aiNote     = $gemini['note'] ?? 'AI checked';

        // 1. Reject screen spoof (phone/monitor photo)
        if (!empty($gemini['is_screen_or_spoof'])) {
            @unlink($dest);
            jsonOut([
                'success' => false,
                'error'   => 'AI ne detect kiya ke yeh kisi screen/phone ki photo hai. Direct live camera se street scene lein.',
                'ai'      => $gemini,
            ], 422);
        }
        // 2. Reject prank/meme/selfie
        if (!$aiVerified && !empty($gemini['is_prank'])) {
            @unlink($dest);
            jsonOut([
                'success' => false,
                'error'   => 'AI ne tasveer ko fake/irrelevant samjha: ' . $aiNote,
                'ai'      => $gemini,
            ], 422);
        }
    } else {
        $aiNote     = 'AI unavailable: ' . ($gemini['error'] ?? 'unknown');
        $aiVerified = 0; // FIXED: Fake verified on fail band!
    }
}
// --------------------------------------------
// 4. 100-METER DUPLICATE CHECK (bounding box)
// --------------------------------------------
$pdo = getDB();
// 1 degree lat ≈ 111,320 m; 100m ≈ 0.000898 degrees
$delta = DUPLICATE_RADIUS_METERS / 111320;

$dupStmt = $pdo->prepare("
    SELECT id, priority, created_at
    FROM rescue_pins
    WHERE status = 'Active'
      AND latitude  BETWEEN ? AND ?
      AND longitude BETWEEN ? AND ?
    ORDER BY created_at DESC
    LIMIT 1
");
$dupStmt->execute([
    $lat - $delta, $lat + $delta,
    $lng - $delta * 1.05, $lng + $delta * 1.05, // lng slightly wider at Karachi latitude
]);
$existing = $dupStmt->fetch();

if ($existing) {
    // Duplicate → boost priority of existing pin, don't create new
    $newPriority = min(10, (int)$existing['priority'] + 1);
    $pdo->prepare("UPDATE rescue_pins SET priority = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$newPriority, $existing['id']]);
    @unlink($dest); // delete duplicate photo

    $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
        ->execute(['rescue_duplicate', 'rescue_pins', $existing['id'], "Priority boosted to $newPriority"]);

    jsonOut([
        'success'   => true,
        'duplicate' => true,
        'message'   => '100m ke andar pehle se pin hai — priority barha di gayi hai',
        'pin'       => ['id' => (int)$existing['id'], 'priority' => $newPriority],
    ]);
}

// --------------------------------------------
// 5. INSERT NEW PIN
// --------------------------------------------
$priority = 1;
// Cold wave / blanket auto-priority
if ($needType === 'Blanket') $priority = 3;
if ($needType === 'Medical') $priority = 2;
if ($aiVerified)             $priority += 1;

$insert = $pdo->prepare("
    INSERT INTO rescue_pins
    (reporter_name, reporter_phone, need_type, description, photo_path,
     latitude, longitude, address, priority, status, ai_verified, ai_note)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
");
$insert->execute([
    $reporterName, $reporterPhone ?: null, $needType, $description, $photoPath,
    $lat, $lng, $address, $priority, 'Active', $aiVerified, $aiNote
]);
$newId = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
    ->execute(['rescue_created', 'rescue_pins', $newId, "$needType priority $priority"]);

jsonOut([
    'success'   => true,
    'duplicate' => false,
    'pin' => [
    'id'         => $newId,
    'need_type'  => $needType,
    'priority'   => $priority,
    'ai_verified'=> (bool)$aiVerified,
    'ai_note'    => $aiNote,
    'lat'        => $lat,
    'lng'        => $lng,
    'address'    => $address,
],
]);

// ============================================
// HELPER: Gemini Vision — street scene check
// ============================================
function callGeminiRescue(string $filePath, string $mime, string $needType, string $desc): array
{
    if (!is_file($filePath)) return ['ok' => false, 'error' => 'File missing'];
    $b64 = base64_encode(file_get_contents($filePath));

    $prompt = "You are a verification AI for Saylani Welfare's Street Rescue team (Pakistan).
A citizen says they photographed a needy person on the street.
Need type: {$needType}
Description: \"{$desc}\"

Carefully verify the image. Return ONLY valid JSON:
{
  \"is_real_scene\": true|false,
  \"is_prank\": true|false,
  \"is_screen_or_spoof\": true|false,
  \"contains_person_or_street\": true|false,
  \"detected_need\": \"Food|Blanket|Medical|Other\",
  \"note\": \"<short Roman Urdu explanation>\" 
}

Rules:
- is_screen_or_spoof = true if photo is taken of a phone/computer screen (visible bezels, glare, moiré pixels, Google images).
- is_prank = true if image is a meme, screenshot, fake, blank wall, reporter selfie, or indoor room.
- is_real_scene = true if outdoor street / footpath / public place with a person visible (even partially).
- Night/pose fairness: Person may be sitting, sleeping, standing, or in dim street lighting — do NOT reject valid outdoor needy scenes just because lighting is dark.
- note MUST be in Roman Urdu (e.g. 'Street par aik shakhs footpath par baitha nazar aa raha hai. Lighting kam hai lekin real scene hai.').
- Be strict but fair. If unsure, prefer false and explain why in Roman Urdu.";

    $url = GEMINI_ENDPOINT . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;
    $payload = [
        'contents' => [[
            'parts' => [
                ['text' => $prompt],
                ['inline_data' => ['mime_type' => $mime, 'data' => $b64]],
            ],
        ]],
        'generationConfig' => [
            'temperature'      => 0.1,
            'maxOutputTokens'  => 1024,
            'responseMimeType' => 'application/json',
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 30,
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false) return ['ok' => false, 'error' => 'cURL: ' . $err];

    $data = json_decode($resp, true);
    if ($httpCode >= 400) {
        $apiErr = $data['error']['message'] ?? "HTTP $httpCode";
        return ['ok' => false, 'error' => $apiErr];
    }

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text) return ['ok' => false, 'error' => 'No text from Gemini'];

    $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
    $parsed = json_decode($text, true);
    if (!is_array($parsed)) return ['ok' => false, 'error' => 'Bad JSON from Gemini'];

    return [
        'ok'                          => true,
        'is_real_scene'               => (bool)($parsed['is_real_scene'] ?? false),
        'is_prank'                    => (bool)($parsed['is_prank'] ?? false),
        'is_screen_or_spoof'          => (bool)($parsed['is_screen_or_spoof'] ?? false),
        'contains_person_or_street'   => (bool)($parsed['contains_person_or_street'] ?? false),
        'detected_need'               => $parsed['detected_need'] ?? null,
        'note'                        => $parsed['note'] ?? null,
    ];
}
