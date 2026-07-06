<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/auth_helper.php';

// Check if partner is logged in
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Handle Force Logout
if (isset($_POST['action']) && $_POST['action'] === 'force_logout') {
    $sid = $_POST['session_id'];
    // Cannot force logout current session here, only other sessions
    if ($sid !== session_id()) {
        $stmt = $conn->prepare("DELETE FROM partner_sessions WHERE session_id = ? AND user_id = ?");
        $stmt->execute([$sid, $user_id]);
        $_SESSION['success'] = "Device logged out successfully.";
    }
    header("Location: security.php");
    exit;
}

// Handle Change Password
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if ($new === $confirm) {
        if (preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]{8,}$/', $new)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $hash = $stmt->fetchColumn();
            
            if (password_verify($current, $hash)) {
                $newHash = password_hash($new, PASSWORD_DEFAULT);
                $conn->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user_id]);
                
                $stmtEmail = $conn->prepare("SELECT email FROM users WHERE id = ?");
                $stmtEmail->execute([$user_id]);
                $email = $stmtEmail->fetchColumn();
                
                $conn->prepare("INSERT INTO partner_login_logs (email, user_id, ip_address, status) VALUES (?, ?, ?, 'success')")
                     ->execute([$email, $user_id, $_SERVER['REMOTE_ADDR']]);
                     
                $_SESSION['success'] = "Password changed successfully.";
            } else {
                $_SESSION['error'] = "Current password is incorrect.";
            }
        } else {
            $_SESSION['error'] = "New password does not meet security requirements.";
        }
    } else {
        $_SESSION['error'] = "New passwords do not match.";
    }
    header("Location: security.php");
    exit;
}

// Fetch Login History
$login_logs = [];
try {
    $stmt = $conn->prepare("SELECT * FROM partner_login_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $login_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

// Fetch Active Sessions
$active_sessions = [];
try {
    $stmt = $conn->prepare("SELECT * FROM partner_sessions WHERE user_id = ? ORDER BY last_activity DESC");
    $stmt->execute([$user_id]);
    $active_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

$pageTitle = 'Security - Partner Portal';
$page = 'security';
$topbarTitle = 'Security Settings';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Security', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <?php if(isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        </div>
    <?php endif; ?>

    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left Column: Password & Active Sessions -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Change Password -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-lock text-sky-500 mr-2"></i> Change Password</h3>
                </div>
                <div class="p-6">
                    <form action="security.php" method="POST" autocomplete="off">
                        <input type="hidden" name="action" value="change_password">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                                <input type="password" name="current_password" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                                <input type="password" name="new_password" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none transition-all">
                                <p class="text-xs text-gray-500 mt-1">Min 8 chars, 1 uppercase, 1 lowercase, 1 number, 1 symbol.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                                <input type="password" name="confirm_password" required class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-sky-500 outline-none transition-all">
                            </div>
                            <button type="submit" class="w-full bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                                Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Active Sessions -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-slate-50 border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-desktop text-sky-500 mr-2"></i> Active Devices</h3>
                </div>
                <div class="p-0">
                    <ul class="divide-y divide-gray-100">
                        <?php foreach($active_sessions as $sess): ?>
                        <li class="p-4 hover:bg-gray-50 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <?php 
                                    $icon = 'fa-desktop';
                                    if(stripos($sess['user_agent'], 'mobile') !== false) $icon = 'fa-mobile-screen-button';
                                ?>
                                <div class="w-10 h-10 rounded-full bg-sky-50 flex items-center justify-center text-sky-500">
                                    <i class="fa-solid <?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($sess['ip_address']); ?></p>
                                    <p class="text-xs text-gray-500">Last active: <?php echo date('d M Y, h:i A', $sess['last_activity']); ?></p>
                                </div>
                            </div>
                            <?php if($sess['session_id'] === session_id()): ?>
                                <span class="text-xs font-bold text-green-600 bg-green-50 px-2 py-1 rounded">Current Device</span>
                            <?php else: ?>
                                <form action="security.php" method="POST" class="m-0" onsubmit="return confirm('Log out from this device?');">
                                    <input type="hidden" name="action" value="force_logout">
                                    <input type="hidden" name="session_id" value="<?php echo htmlspecialchars($sess['session_id']); ?>">
                                    <button type="submit" class="text-red-500 hover:bg-red-50 p-2 rounded-lg transition-colors" title="Force Logout">
                                        <i class="fa-solid fa-power-off"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                        <?php if(empty($active_sessions)): ?>
                            <li class="p-4 text-center text-sm text-gray-500">No other active sessions.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            
        </div>
        
        <!-- Right Column: Login History -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-slate-50 border-b border-gray-100 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-clock-rotate-left text-sky-500 mr-2"></i> Recent Login Activity</h3>
                    <span class="text-xs text-gray-500">Showing last 10 attempts</span>
                </div>
                <div class="p-0 overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                <th class="p-4">Date & Time</th>
                                <th class="p-4">IP Address</th>
                                <th class="p-4">Browser & OS</th>
                                <th class="p-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <?php foreach($login_logs as $log): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4 whitespace-nowrap">
                                    <?php echo date('d M Y, h:i A', strtotime($log['created_at'])); ?>
                                </td>
                                <td class="p-4 font-mono text-gray-600">
                                    <?php echo htmlspecialchars($log['ip_address']); ?>
                                </td>
                                <td class="p-4 text-gray-600">
                                    <?php echo htmlspecialchars($log['browser']); ?> on <?php echo htmlspecialchars($log['os']); ?>
                                </td>
                                <td class="p-4">
                                    <?php if($log['status'] === 'success'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Success
                                        </span>
                                    <?php elseif($log['status'] === 'locked'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            Locked
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                            Failed
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($login_logs)): ?>
                            <tr>
                                <td colspan="4" class="p-6 text-center text-gray-500">No login activity found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
