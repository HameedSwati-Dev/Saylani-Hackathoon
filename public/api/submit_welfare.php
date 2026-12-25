<?php
set_time_limit(90);
/**
 * Saylani Madad-AI — Flow 1 Backend (FULL & FINAL)
 * api/submit_welfare.php
 *
 * Fixes:
 *  - "Other" category validation (no fatal str_starts        CURLOPT_TIMEOUT        => 45,_with on PHP 7.x)
 *  - set_time_limit(90) + CURLOPT_TIMEOUT=60 (long Gemini responses)
 *  - Safe try/catch around DB insert + error logging
 *  - Always returns valid JSON (never HTML error page)
 *  - HTTP status check on Gemini call
 */

// --------------------------------------------
// 0. SAFETY: Always JSON, no HTML errors, longer timeout
// --------------------------------------------
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
@error_reporting(E_ALL);
@set_time_limit(90);

// Fatal error ko bhi JSON mein convert karein (agar possible ho)
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
        }
        echo json_encode([
            'success' => false,
            'error'   => 'Server fatal error: ' . $err['message'] . ' (line ' . $err['line'] . ')',
        ]);
    }
});

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['success' => false, 'error' => 'POST method required'], 405);
}

// --------------------------------------------
// 1. INPUT VALIDATION
// --------------------------------------------
$fullName = trim($_POST['full_name']    ?? '');
$cnic     = trim($_POST['cnic']         ?? '');
$phone    = trim($_POST['phone']        ?? '');
$category = trim($_POST['category']     ?? '');
$problem  = trim($_POST['problem_text'] ?? '');

$errors = [];
if ($fullName === '' || strlen($fullName) < 3) $errors[] = 'Full name required (min 3 chars).';
if (!preg_match('/^\d{5}-\d{7}-\d$/', $cnic))  $errors[] = 'CNIC format must be 42101-XXXXXXX-X.';
if (!preg_match('/^03\d{9}$/', preg_replace('/\D/', '', $phone))) $errors[] = 'Phone must be 03XXXXXXXXX.';

// "Other: ..." bhi allow karein — bina str_starts_with ke (PHP 7.x compatible)
$allowedCats = ['Medical Operation', 'Rozgar Business', 'Monthly Rashan'];
$isOtherCat = (strpos($category, 'Other') === 0);
if (!$isOtherCat && !in_array($category, $allowedCats, true)) {
    $errors[] = 'Invalid category.';
}

if ($problem === '' || strlen($problem) < 10) $errors[] = 'Problem description required (min 10 chars).';
if ($errors) jsonOut(['success' => false, 'errors' => $errors], 422);

// --------------------------------------------
// 2. FILE UPLOAD
// --------------------------------------------
$documentPath = null;
$mime = 'image/jpeg';
if (!empty($_FILES['document']['tmp_name'])) {
    $file = $_FILES['document'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonOut(['success' => false, 'error' => 'File upload error (code ' . $file['error'] . ')'], 400);
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        jsonOut(['success' => false, 'error' => 'File too large (max 8MB)'], 400);
    }
    $mime = mime_content_type($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    if (!in_array($mime, $allowedMimes, true)) {
        jsonOut(['success' => false, 'error' => 'Only JPG/PNG/WEBP/PDF allowed'], 400);
    }
    $ext = 'bin';
    if ($mime === 'image/jpeg')      $ext = 'jpg';
    elseif ($mime === 'image/png')   $ext = 'png';
    elseif ($mime === 'image/webp')  $ext = 'webp';
    elseif ($mime === 'application/pdf') $ext = 'pdf';

    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
    $fname = 'welfare_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest  = UPLOAD_DIR . '/' . $fname;

    // Ensure upload dir exists + writable
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0775, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonOut(['success' => false, 'error' => 'Failed to save file (check uploads/ permissions)'], 500);
    }
    $documentPath = UPLOAD_URL . '/' . $fname;
}

// --------------------------------------------
// 3. NADRA / eCIB SIMULATED CHECK
// --------------------------------------------
try {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM nadra_records WHERE cnic = ? LIMIT 1');
    $stmt->execute([$cnic]);
    $nadra = $stmt->fetch();
} catch (Exception $e) {
    jsonOut(['success' => false, 'error' => 'DB error (NADRA): ' . $e->getMessage()], 500);
}

$nadraStatus = 'Not Found';
$nadraFlags  = [];
$nadraScore  = 0;

if ($nadra) {
    $nadraStatus = 'Eligible';
    if ((int)$nadra['has_government_job'] === 1) $nadraFlags[] = 'Government job on record';
    if ((int)$nadra['has_property'] === 1)       $nadraFlags[] = 'Property owned on record';
    if ((int)$nadra['bank_loan_amount'] > LOAN_RED_FLAG_LIMIT) {
        $nadraFlags[] = 'Bank loan > 1 lakh (Rs ' . number_format((int)$nadra['bank_loan_amount']) . ')';
    }
    if ($nadraFlags) {
        $nadraStatus = 'Ineligible';
        $nadraScore  = 0;
    } else {
        $income = (int)$nadra['monthly_income'];
        if ($income <= 15000)     $nadraScore = 40;
        elseif ($income <= 30000) $nadraScore = 30;
        elseif ($income <= 50000) $nadraScore = 20;
        else                      $nadraScore = 10;
    }
}

// --------------------------------------------
// 4. GEMINI VISION — STRUCTURED EVIDENCE + SMART SCORING
// --------------------------------------------
$geminiSummary   = null;
$geminiFlags     = [];
$geminiScore     = 0;
$billAmount      = null;
$evidence        = [
    'document_type' => 'Unknown',
    'medical_need'  => 'N/A',
    'readability'   => 'Unknown',
    'missing_info'  => 'None',
    'is_suspicious' => false,
];

if ($documentPath && GEMINI_API_KEY !== 'YOUR_GEMINI_API_KEY_HERE') {
    $absPath = BASE_DIR . '/' . $documentPath;
    $gemini  = callGeminiVision($absPath, $mime, $category, $problem);

    if ($gemini['ok']) {
        $geminiSummary = $gemini['summary'] ?? null;
        $billAmount    = $gemini['amount']  ?? null;
        $isValidDoc    = $gemini['is_valid_document'] ?? true;
        $ev            = $gemini['evidence'] ?? [];

        $evidence['document_type'] = $ev['document_type'] ?? 'Unknown';
        $evidence['medical_need']  = $ev['medical_need']  ?? 'N/A';
        $evidence['readability']   = $ev['readability']   ?? 'Unknown';
        $evidence['missing_info']  = $ev['missing_info']  ?? 'None';
        $evidence['is_suspicious'] = (bool)($ev['is_suspicious'] ?? false);

        if (!$isValidDoc || $evidence['is_suspicious']) {
            $geminiFlags[] = 'Document suspicious or invalid — Needs manual review';
            $geminiScore   = 0;
        } else {
            $readability  = $evidence['readability'];
            $missingInfo  = trim($evidence['missing_info']);
            $hasMissing   = $missingInfo !== ''
                         && strtolower($missingInfo) !== 'none'
                         && strtolower($missingInfo) !== 'n/a';

            // Bijli bill > 15,000 = red flag
            if ($billAmount !== null && $billAmount > BILL_RED_FLAG_LIMIT) {
                $geminiFlags[] = 'Bill amount > 15,000 (Rs ' . number_format($billAmount) . ')';
                $geminiScore   = 0;
            } elseif ($readability === 'Clear' && !$hasMissing) {
                $geminiScore   = 40;
            } else {
                $geminiFlags[] = 'Document partially blurred or missing cost — Officer review required';
                if ($hasMissing) $geminiFlags[] = 'Missing: ' . $missingInfo;
                $geminiScore   = 20;
            }
        }
    } else {
        $geminiSummary = 'AI audit unavailable: ' . ($gemini['error'] ?? 'unknown');
        $geminiScore   = 20;
        $evidence['readability']  = 'Unknown';
        $evidence['missing_info'] = 'AI could not process document';
    }
} else {
    $geminiSummary = $documentPath
        ? 'Gemini API key not configured — manual review needed'
        : 'No document uploaded — manual review needed';
    $geminiScore = 20;
    $evidence['missing_info'] = $documentPath ? 'AI not configured' : 'No document uploaded';
}

// --------------------------------------------
// 5. MUSTAHIQ SCORE
// --------------------------------------------
$baseScore = 20;
$mustahiq  = max(0, min(100, $baseScore + $nadraScore + $geminiScore));

if ($nadraStatus === 'Ineligible') $mustahiq = min($mustahiq, 25);
if ($geminiFlags && $geminiScore === 0) $mustahiq = min($mustahiq, 40);

// --------------------------------------------
// 6. STATUS DECISION
// --------------------------------------------
if ($nadraStatus === 'Ineligible' || $mustahiq < 40) {
    $status = 'Rejected';
} elseif ($mustahiq >= SCORE_AUTO_APPROVE) {
    $status = 'Auto-Approved';
} elseif ($mustahiq >= 40) {
    $status = 'Needs Manual Review';
} else {
    $status = 'Pending';
}

$statusDisplayMap = [
    'Auto-Approved'       => 'Recommended for Field Visit',
    'Needs Manual Review' => 'Needs Manual Review',
    'Pending'             => 'Pending',
    'Rejected'            => 'Rejected',
    'Field Visit'         => 'Field Visit',
    'Disbursed'           => 'Disbursed',
];
$statusDisplay = $statusDisplayMap[$status] ?? $status;

// --------------------------------------------
// 7. SAVE TO DB (safe — try evidence_data first, fallback without)
// --------------------------------------------
try {
    $insert = $pdo->prepare("
        INSERT INTO welfare_applications
        (full_name, cnic, phone, category, problem_text, document_path,
         nadra_status, nadra_flags, gemini_summary, gemini_flags,
         evidence_data, mustahiq_score, status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    $insert->execute([
        $fullName, $cnic, $phone, $category, $problem, $documentPath,
        $nadraStatus,
        $nadraFlags ? implode('; ', $nadraFlags) : null,
        $geminiSummary,
        $geminiFlags ? implode('; ', $geminiFlags) : null,
        json_encode($evidence),
        $mustahiq,
        $status,
    ]);
    $newId = (int)$pdo->lastInsertId();
} catch (Exception $e) {
    // Fallback: agar evidence_data column DB mein nahi hai to uske bina insert karein
    try {
        $insert = $pdo->prepare("
            INSERT INTO welfare_applications
            (full_name, cnic, phone, category, problem_text, document_path,
             nadra_status, nadra_flags, gemini_summary, gemini_flags,
             mustahiq_score, status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $insert->execute([
            $fullName, $cnic, $phone, $category, $problem, $documentPath,
            $nadraStatus,
            $nadraFlags ? implode('; ', $nadraFlags) : null,
            $geminiSummary,
            $geminiFlags ? implode('; ', $geminiFlags) : null,
            $mustahiq,
            $status,
        ]);
        $newId = (int)$pdo->lastInsertId();
    } catch (Exception $e2) {
        jsonOut([
            'success' => false,
            'error'   => 'DB insert failed: ' . $e2->getMessage(),
        ], 500);
    }
}

try {
    $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
        ->execute(['welfare_submitted', 'welfare_applications', $newId, "Score $mustahiq | $status"]);
} catch (Exception $e) { /* silent */ }

// --------------------------------------------
// 8. RESPONSE
// --------------------------------------------
jsonOut([
    'success' => true,
    'application' => [
        'id'             => $newId,
        'full_name'      => $fullName,
        'cnic'           => $cnic,
        'category'       => $category,
        'mustahiq_score' => $mustahiq,
        'status'         => $status,
        'status_display' => $statusDisplay,
        'nadra' => [
            'status' => $nadraStatus,
            'flags'  => $nadraFlags,
        ],
        'gemini' => [
            'summary'  => $geminiSummary,
            'flags'    => $geminiFlags,
            'bill_amt' => $billAmount,
            'evidence' => $evidence,
        ],
        'document_url' => $documentPath,
        'breakdown' => [
            'base'   => $baseScore,
            'nadra'  => $nadraScore,
            'gemini' => $geminiScore,
        ],
    ],
]);

// ============================================
// HELPER: Gemini Vision — Structured Evidence
// ============================================
function callGeminiVision(string $filePath, string $mime, string $category, string $problem): array
{
    if (!is_file($filePath)) return ['ok' => false, 'error' => 'File not found'];
    $imageData = base64_encode(file_get_contents($filePath));

    $prompt = "You are an AI welfare verification assistant for Saylani Welfare (Pakistan).
Analyze this uploaded document (hospital parchi / prescription / utility bill) for a '{$category}' application.
Applicant's stated problem: \"{$problem}\".

Return ONLY valid JSON (no markdown fences) with EXACT schema:
{
  \"is_valid_document\": true|false,
  \"is_suspicious\": true|false,
  \"document_type\": \"Medical Prescription\"|\"Hospital Parchi\"|\"Electricity Bill\"|\"Water Bill\"|\"Other\"|\"Unknown\",
  \"medical_need\": \"<e.g. Cardiac Surgery / Operation / Delivery / Dialysis — or N/A if not medical>\",
  \"readability\": \"Clear\"|\"Partially Blurred\"|\"Unreadable\",
  \"missing_info\": \"<e.g. Estimated treatment cost missing | Official doctor stamp missing | NONE if complete>\",
  \"amount\": <integer PKR or null>,
  \"summary\": \"<2 short lines in Roman Urdu — what the document shows>\"
}

RULES (STRICT):
1. If image is meme, selfie, blank, wall, or irrelevant — set is_valid_document=false AND is_suspicious=true.
2. If utility bill amount > 15000 PKR — set is_suspicious=true.
3. Readability:
   - 'Clear' if text, cost, stamps, dates are readable.
   - 'Partially Blurred' if some parts readable but cost/stamp/signature unclear.
   - 'Unreadable' if document is too blurry to extract anything useful.
4. missing_info: list ANY important missing item (cost, stamp, signature, patient name). If everything present → \"None\".
5. summary MUST be in Roman Urdu (e.g. 'Medical prescription hai jisme cardiac surgery recommend ki gayi hai. Cost mention nahi hai.')
6. amount: integer PKR only — null if not found/unreadable.
7. Be strict but fair.";

    $url = GEMINI_ENDPOINT . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;
    $payload = [
        'contents' => [[
            'parts' => [
                ['text' => $prompt],
                ['inline_data' => ['mime_type' => $mime, 'data' => $imageData]],
            ],
        ]],
        'generationConfig' => [
            'temperature'      => 0.15,
            'maxOutputTokens'  => 1200,
            'responseMimeType' => 'application/json',
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 60,   // 60s — Gemini slow but safe
        CURLOPT_CONNECTTIMEOUT => 15,
    ]);
    $resp     = curl_exec($ch);
    $err      = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false) return ['ok' => false, 'error' => 'cURL: ' . $err];

    $data = json_decode($resp, true);
    if ($httpCode >= 400) {
        $apiErr = $data['error']['message'] ?? "HTTP $httpCode";
        return ['ok' => false, 'error' => $apiErr];
    }

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$text) return ['ok' => false, 'error' => 'No text in Gemini response'];

    $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
    $parsed = json_decode($text, true);
    if (!is_array($parsed)) return ['ok' => false, 'error' => 'Invalid JSON from Gemini: ' . substr($text, 0, 120)];

    return [
        'ok'                => true,
        'is_valid_document' => (bool)($parsed['is_valid_document'] ?? true),
        'amount'            => isset($parsed['amount']) && $parsed['amount'] !== null ? (int)$parsed['amount'] : null,
        'summary'           => $parsed['summary'] ?? null,
        'evidence'          => [
            'document_type' => $parsed['document_type'] ?? 'Unknown',
            'medical_need'  => $parsed['medical_need']  ?? 'N/A',
            'readability'   => $parsed['readability']   ?? 'Unknown',
            'missing_info'  => $parsed['missing_info']  ?? 'None',
            'is_suspicious' => (bool)($parsed['is_suspicious'] ?? false),
        ],
    ];
}
