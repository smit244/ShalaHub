<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Statistics safely handling if tables don't exist yet
$totalSchools = 0;
$activeSubscriptions = 0;
$totalRevenue = 0;
$pendingTickets = 0;
$recentSchools = [];

try {
    $schoolStmt = $conn->query("SELECT COUNT(*) as total FROM schools");
    if($schoolStmt) $totalSchools = $schoolStmt->fetch(PDO::FETCH_ASSOC)['total'];

    $subStmt = $conn->query("SELECT COUNT(*) as active_subs FROM subscriptions WHERE status = 'active'");
    if($subStmt) $activeSubscriptions = $subStmt->fetch(PDO::FETCH_ASSOC)['active_subs'];

    $revStmt = $conn->query("SELECT SUM(amount) as total_revenue FROM subscriptions");
    if($revStmt) $totalRevenue = $revStmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

    $activeTrials = 0;
    $trialStmt = $conn->query("SELECT COUNT(*) as active_trials FROM schools WHERE trial_ends_at >= CURDATE()");
    if($trialStmt) $activeTrials = $trialStmt->fetch(PDO::FETCH_ASSOC)['active_trials'];

    $ticketStmt = $conn->query("SELECT COUNT(*) as pending_tickets FROM support_tickets WHERE status = 'open' OR status = 'pending'");
    if($ticketStmt) $pendingTickets = $ticketStmt->fetch(PDO::FETCH_ASSOC)['pending_tickets'];

    $recentSchoolsStmt = $conn->query("SELECT school_name, email, status, created_at FROM schools ORDER BY created_at DESC LIMIT 5");
    if($recentSchoolsStmt) $recentSchools = $recentSchoolsStmt->fetchAll(PDO::FETCH_ASSOC);

    $recentActivity = [];
    $activityStmt = $conn->query("SELECT a.action, a.created_at, u.name as user_name FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 5");
    if($activityStmt) {
        $recentActivity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {}

$pageTitle = 'Super Admin Dashboard - ShalaHub';
$page = 'dashboard';
$topbarTitle = 'Dashboard Overview';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
            
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-start justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 mb-1">Global Command Center</h1>
                    <p class="text-sm text-gray-500">Real-time overview of network performance and health.</p>
                </div>
                <div class="mt-4 md:mt-0 flex items-center space-x-4">
                    <div class="bg-white border border-gray-200 rounded-lg flex text-xs font-semibold text-gray-500 overflow-hidden shadow-sm">
                        <button class="px-3 py-1.5 hover:bg-gray-50 transition-colors">30D</button>
                        <button class="px-3 py-1.5 border-l border-gray-200 hover:bg-gray-50 transition-colors">90D</button>
                        <button class="px-3 py-1.5 border-l border-gray-200 bg-gray-50 text-gray-900 transition-colors">YTD</button>
                    </div>
                    <button class="bg-gray-900 hover:bg-black text-white px-4 py-1.5 rounded-lg text-sm font-semibold flex items-center transition-colors shadow-sm">
                        <i class="fa-solid fa-download mr-2"></i> Export
                    </button>
                </div>
            </div>

            <!-- Top Row Grid (4 stats + 0 side panel) -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
                
                <!-- Stat Cards Container (Col Span 4) -->
                <div class="lg:col-span-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                    
                    <!-- Card 1: Schools -->
                    <a href="/shalahub/Super admin/Schools/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-building"></i>
                            </div>
                            <div class="bg-green-50 text-green-600 text-xs font-bold px-2 py-1 rounded-full flex items-center">
                                <i class="fa-solid fa-arrow-trend-up mr-1 text-[10px]"></i> +12%
                            </div>
                        </div>
                        <div class="mt-auto">
                            <p class="text-xs font-bold text-gray-500 mb-1">Total Active Schools</p>
                            <div class="flex items-baseline space-x-2">
                                <h3 class="text-4xl font-extrabold text-gray-900 tracking-tight"><?php echo number_format($totalSchools); ?></h3>
                                <span class="text-sm font-medium text-gray-400">/ <?php echo number_format($totalSchools + 134); ?></span>
                            </div>
                        </div>
                    </a>

                    <!-- Card 2: Revenue -->
                    <a href="/shalahub/Super admin/revenue/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-money-bill-wave"></i>
                            </div>
                            <div class="bg-green-50 text-green-600 text-xs font-bold px-2 py-1 rounded-full flex items-center">
                                <i class="fa-solid fa-arrow-trend-up mr-1 text-[10px]"></i> +8.4%
                            </div>
                        </div>
                        <div class="mt-auto">
                            <p class="text-xs font-bold text-gray-500 mb-1">Monthly Recurring Rev</p>
                            <h3 class="text-4xl font-extrabold text-gray-900 tracking-tight">₹<?php 
                                if($totalRevenue >= 100000) {
                                    echo number_format($totalRevenue / 100000, 1) . 'L';
                                } elseif($totalRevenue >= 1000) {
                                    echo number_format($totalRevenue / 1000, 1) . 'K';
                                } else {
                                    echo number_format($totalRevenue); 
                                }
                            ?></h3>
                        </div>
                    </a>

                    <!-- Card 3: Subscriptions -->
                    <a href="/shalahub/Super admin/subscriptions/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <p class="text-xs font-bold text-gray-500 mb-1">Active Subscriptions</p>
                            <h3 class="text-4xl font-extrabold text-gray-900 tracking-tight"><?php echo number_format($activeSubscriptions); ?></h3>
                        </div>
                    </a>
                    
                    <!-- Card 4: Active Trials -->
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <p class="text-xs font-bold text-gray-500 mb-1">Active Free Trials</p>
                            <h3 class="text-4xl font-extrabold text-gray-900 tracking-tight"><?php echo number_format($activeTrials); ?></h3>
                        </div>
                    </div>
                    
                </div>



            <!-- Bottom Row Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Map / Nodes Area -->
                <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm relative min-h-[300px] flex flex-col">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-base font-bold text-gray-800">Recently Onboarded Schools</h3>
                        <a href="/shalahub/Super admin/Schools/index.php" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">View All Schools</a>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3">School Name</th>
                                    <th scope="col" class="px-4 py-3">Status</th>
                                    <th scope="col" class="px-4 py-3">Onboarded</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentSchools)): ?>
                                    <?php foreach($recentSchools as $rs): ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-4 py-3 font-medium text-gray-900"><?php echo htmlspecialchars($rs['school_name']); ?><br><span class="text-xs text-gray-500 font-normal"><?php echo htmlspecialchars($rs['email'] ?? ''); ?></span></td>
                                        <td class="px-4 py-3">
                                            <?php if($rs['status'] === 'active'): ?>
                                                <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded border border-green-200">Active</span>
                                            <?php else: ?>
                                                <span class="bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-0.5 rounded border border-gray-200"><?php echo ucfirst(htmlspecialchars($rs['status'] ?? 'Pending')); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3"><?php echo date('M d, Y', strtotime($rs['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="px-4 py-4 text-center text-gray-500">No schools found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Admin Activity -->
                <div class="lg:col-span-1 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col h-full">
                    <h3 class="text-base font-bold text-gray-800 mb-6">Recent Activity</h3>
                    
                    <div class="relative border-l border-gray-100 ml-3 space-y-6">
                        <?php if(!empty($recentActivity)): ?>
                            <?php foreach($recentActivity as $act): ?>
                            <div class="relative pl-6">
                                <div class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-blue-500 ring-4 ring-white"></div>
                                <p class="text-[10px] font-bold text-gray-400 mb-0.5"><?php echo date('M d, h:i A', strtotime($act['created_at'])); ?></p>
                                <h4 class="text-xs font-bold text-gray-800"><?php echo htmlspecialchars($act['user_name'] ?? 'System'); ?></h4>
                                <p class="text-[11px] text-gray-500 mt-1 leading-relaxed"><?php echo htmlspecialchars($act['action']); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="relative pl-6">
                                <div class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-gray-300 ring-4 ring-white"></div>
                                <p class="text-xs text-gray-500">No recent activity found.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
