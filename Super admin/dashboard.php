<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$totalSchools = 0;
$activeSubscriptions = 0;
$totalRevenue = 0;
$pendingTickets = 0;

try {
    $schoolStmt = $conn->query("SELECT COUNT(*) as total FROM schools");
    if($schoolStmt) $totalSchools = $schoolStmt->fetch(PDO::FETCH_ASSOC)['total'];

    $subStmt = $conn->query("SELECT COUNT(*) as active_subs FROM subscriptions WHERE status = 'active'");
    if($subStmt) $activeSubscriptions = $subStmt->fetch(PDO::FETCH_ASSOC)['active_subs'];

    $revStmt = $conn->query("SELECT SUM(amount) as total_revenue FROM subscriptions WHERE MONTH(start_date) = MONTH(CURDATE())");
    if($revStmt) $totalRevenue = $revStmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

    $ticketStmt = $conn->query("SELECT COUNT(*) as pending_tickets FROM support_tickets WHERE status = 'open' OR status = 'pending'");
    if($ticketStmt) $pendingTickets = $ticketStmt->fetch(PDO::FETCH_ASSOC)['pending_tickets'];
} catch (PDOException $e) {}

$pageTitle = 'Super Admin Dashboard - SchoolOS';
$page = 'dashboard';
$topbarTitle = 'Dashboard Overview';

$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$adminName = $_SESSION['admin_name'] ?? 'Super Admin';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header -->
    <div class="glass-header rounded-[32px] mb-8 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($adminName); ?></span> 👑</h1>
            <p class="text-sm text-gray-500 mt-1">Manage all SaaS operations and tenant schools.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative hidden sm:block">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" placeholder="Search schools..." class="pl-10 pr-4 py-2 bg-white/50 border border-white/80 rounded-[16px] focus:outline-none focus:ring-2 focus:ring-blue-500/50 backdrop-blur-md shadow-sm w-full md:w-64">
            </div>
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <?php if($pendingTickets > 0) echo '<span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>'; ?>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-building-columns"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalSchools); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Total Schools</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-money-check"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($totalRevenue); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">MRR This Month</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-arrow-trend-up"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($activeSubscriptions); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Active Subs</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-orange-50 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-headset"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($pendingTickets); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Pending Tickets</div>
            </div>
        </div>
    </div>

    <!-- Shareable Registration Links -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">Shareable Registration Links</h2>
    <div class="glass-card p-6 mb-8 rounded-[28px]">
        <p class="text-sm text-gray-500 mb-4">Copy and share these links with schools to allow them to self-register.</p>
        <div class="space-y-4">
            <?php 
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $baseUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/schoolos/register.php';
            ?>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 border border-gray-100 rounded-xl bg-white/50">
                <div>
                    <h3 class="font-bold text-gray-900">School Trial Registration</h3>
                    <p class="text-xs text-gray-500">14-day free trial</p>
                </div>
                <div class="mt-2 sm:mt-0 flex items-center gap-2 w-full sm:w-auto">
                    <input type="text" readonly value="<?php echo $baseUrl . '?type=trial'; ?>" class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 w-full sm:w-64 text-gray-600 outline-none" id="trialLinkSA">
                    <button onclick="navigator.clipboard.writeText(document.getElementById('trialLinkSA').value); alert('Link Copied!');" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="Copy Link">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 border border-gray-100 rounded-xl bg-white/50">
                <div>
                    <h3 class="font-bold text-gray-900">School Registration (Actual Subscription)</h3>
                    <p class="text-xs text-gray-500">Direct subscription registration</p>
                </div>
                <div class="mt-2 sm:mt-0 flex items-center gap-2 w-full sm:w-auto">
                    <input type="text" readonly value="<?php echo $baseUrl . '?type=subscription'; ?>" class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 w-full sm:w-64 text-gray-600 outline-none" id="subLinkSA">
                    <button onclick="navigator.clipboard.writeText(document.getElementById('subLinkSA').value); alert('Link Copied!');" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="Copy Link">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">SaaS Administration</h2>
    <div class="module-grid">
        
        <a href="Schools/index.php" class="module-card">
            <div class="module-icon"><i class="fa-solid fa-building-columns"></i></div>
            <div class="module-title">Schools</div>
            <div class="module-subtitle">Manage Tenants</div>
        </a>

        <a href="subscriptions/index.php" class="module-card">
            <div class="module-icon" style="color: #f97316; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);"><i class="fa-solid fa-money-check"></i></div>
            <div class="module-title">Subscriptions</div>
            <div class="module-subtitle">View Billing</div>
        </a>

        <a href="billing/index.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <div class="module-title">Payments</div>
            <div class="module-subtitle">Invoices & Txns</div>
        </a>
        
        <a href="plans/index.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-list-check"></i></div>
            <div class="module-title">Pricing Plans</div>
            <div class="module-subtitle">Manage Tiers</div>
        </a>

        <a href="support/index.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-solid fa-headset"></i></div>
            <div class="module-title">Support</div>
            <div class="module-subtitle">Helpdesk Tickets</div>
        </a>

        <a href="partners/index.php" class="module-card">
            <div class="module-icon" style="color: #ec4899; background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);"><i class="fa-solid fa-handshake"></i></div>
            <div class="module-title">Partners</div>
            <div class="module-subtitle">Sales Affiliates</div>
        </a>

        <a href="settings/index.php" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-gear"></i></div>
            <div class="module-title">Settings</div>
            <div class="module-subtitle">Global Config</div>
        </a>
        
        <a href="backups/index.php" class="module-card">
            <div class="module-icon" style="color: #14b8a6; background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%);"><i class="fa-solid fa-database"></i></div>
            <div class="module-title">Database</div>
            <div class="module-subtitle">Backups & Logs</div>
        </a>

    </div>

</main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
