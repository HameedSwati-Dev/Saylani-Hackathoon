<?php
/**
 * Saylani Madad-AI - Database & API Config
 * PDO connection + Gemini API key
 */

// --------------------------------------------
// 1. DATABASE CREDENTIALS (Laragon default)
// --------------------------------------------
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', '#');
define('DB_USER', '#');
define('DB_PASS', '@');   

// --------------------------------------------
// 2. GEMINI API CONFIG
// --------------------------------------------
// Apni API key https://aistudio.google.com/app/apikey se lein
define('GEMINI_API_KEY', '#');
define('GEMINI_MODEL',   'gemini-3.5-flash-lite'); // ya gemini-2.5-flash-lite / gemini-1.5-flash
define('GEMINI_ENDPOINT','https://generativelanguage.googleapis.com/v1beta/models/');

// --------------------------------------------
// 3. UPLOAD PATHS
// --------------------------------------------
define('BASE_DIR', dirname(__DIR__));
define('UPLOAD_DIR', BASE_DIR . '/uploads');
define('UPLOAD_URL', 'uploads');

// --------------------------------------------
// 4. GLOBAL SETTINGS
// --------------------------------------------
define('APP_NAME', 'Saylani Madad-AI');
define('SCORE_AUTO_APPROVE', 75);   // 75+ = auto approved
define('BILL_RED_FLAG_LIMIT', 15000); // >15,000 = red flag
define('LOAN_RED_FLAG_LIMIT', 100000); // >1 lakh = red flag
define('DUPLICATE_RADIUS_METERS', 100); // 100m duplicate block

// Asia/Karachi timezone
date_default_timezone_set('Asia/Karachi');

// --------------------------------------------
// 5. PDO CONNECTION (singleton)
// --------------------------------------------
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error'   => 'DB connection failed: ' . $e->getMessage(),
        ]);
        exit;
    }
    return $pdo;
}

// --------------------------------------------
// 6. JSON RESPONSE HELPER
// --------------------------------------------
function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// --------------------------------------------
// 7. CORS / SECURITY HEADERS (dev-friendly)
// --------------------------------------------
if (php_sapi_name() !== 'cli') {
    header('X-Content-Type-Options: nosniff');
}

// --------------------------------------------
// 8. ENSURE UPLOAD DIR EXISTS
// --------------------------------------------
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0775, true);
}
