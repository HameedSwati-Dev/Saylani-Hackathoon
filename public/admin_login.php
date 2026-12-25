<?php
require_once __DIR__ . '/config/db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Agar already logged in hai to admin.php par bhej dein
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: admin.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Hardcoded demo credentials (production mein DB se aayega)
    $VALID_USER = 'admin';
    $VALID_PASS = 'saylani123';

    if ($username === '' || $password === '') {
        $error = 'Username aur password dono likhein.';
    } elseif ($username === $VALID_USER && $password === $VALID_PASS) {
        // Login success
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $username;
        $_SESSION['admin_login_time'] = time();

        // Activity log (optional)
        try {
            $pdo = getDB();
            $pdo->prepare("INSERT INTO activity_log (action, ref_table, ref_id, note) VALUES (?,?,?,?)")
                ->execute(['admin_login', 'admin', 0, "User: $username"]);
        } catch (Exception $e) { /* ignore */ }

        header('Location: admin.php');
        exit;
    } else {
        $error = 'Galat username ya password. Dobara try karein.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: { saylani: { green:'#8DC63F', blue:'#0066B3' } } } } }
</script>
<style>
  body { font-family: 'Segoe UI', Tahoma, sans-serif; }
  .login-bg {
    background: linear-gradient(135deg, #0066B3 0%, #8DC63F 100%);
  }
</style>
</head>
<body class="min-h-screen login-bg flex items-center justify-center p-4">

<div class="w-full max-w-md">
  <!-- Logo / Brand -->
  <div class="text-center mb-6">
    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center text-saylani-blue font-bold text-3xl mx-auto shadow-lg">S</div>
    <h1 class="text-white font-bold text-2xl mt-3">Saylani Madad-AI</h1>
    <p class="text-white/80 text-sm">Admin / Field Officer Portal</p>
  </div>

  <!-- Login Card -->
  <div class="bg-white rounded-2xl shadow-2xl p-6">
    <h2 class="text-lg font-bold text-saylani-blue mb-1">🔐 Admin Login</h2>
    <p class="text-xs text-gray-500 mb-5">Authorized personnel only</p>

    <?php if ($error): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 text-sm px-3 py-2 rounded-lg mb-4">
        ❌ <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-4">
      <div>
        <label class="text-sm font-semibold text-gray-700">Username</label>
        <input type="text" name="username" required autofocus
          value="<?= htmlspecialchars($username) ?>"
          class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
          placeholder="admin">
      </div>

      <div>
        <label class="text-sm font-semibold text-gray-700">Password</label>
        <input type="password" name="password" required
          class="w-full mt-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-saylani-blue outline-none"
          placeholder="••••••••">
      </div>

      <button type="submit"
        class="w-full bg-saylani-blue hover:bg-blue-800 text-white font-bold py-3 rounded-lg transition">
        🚀 Login to Dashboard
      </button>
    </form>

    <!-- Demo credentials box (hackathon ke liye helpful) -->
        <!-- ✅ Judge Demo Sandbox notice -->
    <div class="mt-5 p-3 bg-amber-50 border border-amber-300 rounded-lg">
      <p class="text-xs font-bold text-amber-800 mb-1">🧪 Judge Demo Sandbox — Hardcoded Credentials</p>
      <p class="text-[11px] text-amber-700 mb-2">Yeh credentials sirf hackathon demo ke liye hain. Production mein DB + hashed passwords + CSRF + 2FA use hoga.</p>
      <p class="text-xs text-gray-700">Username: <span class="font-mono font-bold">admin</span></p>
      <p class="text-xs text-gray-700">Password: <span class="font-mono font-bold">saylani123</span></p>
    </div>

    <div class="mt-4 text-center">
      <a href="index.php" class="text-xs text-saylani-blue hover:underline">← Wapas Public Portal par</a>
    </div>
  </div>

  <p class="text-center text-white/70 text-xs mt-4">
    Saylani Madad-AI © 2026 — Hackathon MVP Develop (Hameed Swati)
  </p>
</div>

</body>
</html>
