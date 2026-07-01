<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/Super admin/config/database.php';

if (!isset($_GET['token']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$token_hash = hash('sha256', $token);

$database = new Database();
$conn = $database->getConnection();

// Validate token
$stmt = $conn->prepare("SELECT id, role, reset_token_expires_at FROM users WHERE reset_token_hash = :hash LIMIT 1");
$stmt->execute([':hash' => $token_hash]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Invalid or expired password reset link.");
}

if (strtotime($user['reset_token_expires_at']) < time()) {
    die("This password reset link has expired. Please request a new one.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user record and invalidate token
        $updateStmt = $conn->prepare("UPDATE users SET password = :password, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = :id");
        $updateStmt->execute([
            ':password' => $hashed_password,
            ':id' => $user['id']
        ]);
        
        $_SESSION['success'] = "Your password has been successfully reset! You can now log in.";
        
        $login_url = "index.php";
        if (isset($user['role'])) {
            switch ($user['role']) {
                case 'school_admin':
                    $login_url = "school-admin/login.php";
                    break;
                case 'teacher':
                    $login_url = "teacher/login.php";
                    break;
                case 'student':
                case 'parent':
                    $login_url = "student/login.php";
                    break;
                case 'office_executive':
                    $login_url = "office-executive/login.php";
                    break;
                case 'super_admin':
                    $login_url = "Super admin/login.php";
                    break;
            }
        }
        
        header("Location: " . $login_url);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SchoolOS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .fade-up { animation: fadeUp 0.5s ease-out forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fadeUp { to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md p-8 bg-white rounded-2xl shadow-xl border border-gray-100 fade-up relative overflow-hidden">
        
        <!-- Decorative Header -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"></div>
        
        <div class="text-center mb-8 mt-2">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 text-blue-600 mb-4 shadow-sm border border-blue-100">
                <i class="fa-solid fa-lock text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight">Set New Password</h1>
            <p class="text-sm text-gray-500 mt-2 font-medium">Please enter your new password below.</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-red-500 mt-0.5"></i>
                <div class="text-sm text-red-700 font-medium"><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-key text-gray-400"></i>
                    </div>
                    <input type="password" name="password" required minlength="6" placeholder="Enter new password" class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-gray-50 focus:bg-white transition-all text-sm font-medium text-gray-800 placeholder-gray-400">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Confirm Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-check-double text-gray-400"></i>
                    </div>
                    <input type="password" name="confirm_password" required minlength="6" placeholder="Confirm new password" class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-gray-50 focus:bg-white transition-all text-sm font-medium text-gray-800 placeholder-gray-400">
                </div>
            </div>

            <button type="submit" class="w-full py-3 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-bold shadow-md shadow-blue-500/20 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                <i class="fa-solid fa-save text-blue-100"></i> Save New Password
            </button>
        </form>

    </div>
</body>
</html>
