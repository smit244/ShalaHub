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

    $ticketStmt = $conn->query("SELECT COUNT(*) as pending_tickets FROM support_tickets WHERE status = 'open' OR status = 'pending'");
    if($ticketStmt) $pendingTickets = $ticketStmt->fetch(PDO::FETCH_ASSOC)['pending_tickets'];

    $recentSchoolsStmt = $conn->query("SELECT school_name, email, status, created_at FROM schools ORDER BY created_at DESC LIMIT 5");
    if($recentSchoolsStmt) $recentSchools = $recentSchoolsStmt->fetchAll(PDO::FETCH_ASSOC);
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

            <!-- Top Row Grid (3 stats + 1 side panel) -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
                
                <!-- Stat Cards Container (Col Span 3) -->
                <div class="lg:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-6">
                    
                    <!-- Card 1: Schools -->
                    <a href="/Shalahub/Super admin/Schools/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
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
                    <a href="/Shalahub/Super admin/revenue/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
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
                    <a href="/Shalahub/Super admin/subscriptions/index.php" class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col justify-between h-48 relative overflow-hidden group hover:shadow-md transition-shadow cursor-pointer block">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center text-lg">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                            <!-- No percentage tag here as per mockup -->
                        </div>
                        <div class="mt-auto">
                            <p class="text-xs font-bold text-gray-500 mb-1">Net New Subscriptions</p>
                            <h3 class="text-4xl font-extrabold text-gray-900 tracking-tight"><?php echo number_format($activeSubscriptions); ?></h3>
                        </div>
                    </a>
                    
                </div>

                <!-- AI Health Insights (Col Span 1) -->
                <div class="lg:col-span-1 bg-white rounded-2xl p-6 border border-blue-100 shadow-sm flex flex-col h-full relative overflow-hidden">
                    <div class="flex items-center mb-5">
                        <i class="fa-solid fa-sparkles text-purple-600 mr-2"></i>
                        <h3 class="text-sm font-bold text-gray-800">AI Health Insights</h3>
                    </div>
                    
                    <div class="space-y-3 mb-auto">
                        <!-- Risk Item 1 -->
                        <div class="bg-red-50 border border-red-100 rounded-xl p-3 flex justify-between items-start">
                            <div class="flex items-start">
                                <div class="w-2 h-2 rounded-full bg-red-500 mt-1.5 mr-2"></div>
                                <div>
                                    <p class="text-xs font-bold text-gray-900">Oakridge High</p>
                                    <p class="text-[10px] text-gray-500 mt-0.5">Usage dropped 40%</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-red-600">Risk: High</span>
                        </div>
                        
                        <!-- Risk Item 2 -->
                        <div class="bg-orange-50 border border-orange-100 rounded-xl p-3 flex justify-between items-start">
                            <div class="flex items-start">
                                <div class="w-2 h-2 rounded-full bg-orange-500 mt-1.5 mr-2"></div>
                                <div>
                                    <p class="text-xs font-bold text-gray-900">Lincoln Prep</p>
                                    <p class="text-[10px] text-gray-500 mt-0.5">Payment overdue 5d</p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-orange-600">Risk: Med</span>
                        </div>
                    </div>
                    
                    <button class="w-full mt-4 py-2 bg-white border border-gray-200 text-xs font-bold text-gray-700 rounded-lg hover:bg-gray-50 transition-colors shadow-sm">
                        View All At-Risk Accounts
                    </button>
                </div>
            </div>

            <!-- Bottom Row Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Map / Nodes Area -->
                <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm relative min-h-[300px] flex flex-col">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-base font-bold text-gray-800">Global Active Nodes</h3>
                        <a href="#" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">View Detailed Map</a>
                    </div>
                    
                    <!-- Stylized Map Placeholder -->
                    <div class="flex-1 bg-gray-50 rounded-xl border border-dashed border-gray-200 relative flex items-center justify-center overflow-hidden">
                        <!-- Dots pattern background -->
                        <div class="absolute inset-0" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 20px 20px;"></div>
                        
                        <!-- Simulated Nodes -->
                        <div class="absolute top-1/4 left-1/4 w-3 h-3 bg-blue-500 rounded-full shadow-[0_0_15px_rgba(59,130,246,0.6)] animate-pulse"></div>
                        <div class="absolute top-1/2 left-2/3 w-4 h-4 bg-purple-600 rounded-full shadow-[0_0_20px_rgba(147,51,234,0.8)] animate-pulse" style="animation-delay: 1s"></div>
                        <div class="absolute bottom-1/3 left-1/2 w-2 h-2 bg-green-400 rounded-full shadow-[0_0_10px_rgba(74,222,128,0.5)] animate-pulse" style="animation-delay: 0.5s"></div>
                        
                        <!-- Label -->
                        <div class="relative z-10 bg-white/90 backdrop-blur px-4 py-2 rounded-lg border border-gray-200 shadow-sm text-xs font-bold text-gray-600 font-mono">
                            Interactive WebGL Map Canvas Area
                        </div>
                    </div>
                </div>

                <!-- Admin Activity -->
                <div class="lg:col-span-1 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex flex-col h-full">
                    <h3 class="text-base font-bold text-gray-800 mb-6">Admin Activity</h3>
                    
                    <div class="relative border-l border-gray-100 ml-3 space-y-6">
                        
                        <!-- Activity 1 -->
                        <div class="relative pl-6">
                            <div class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-blue-600 ring-4 ring-white"></div>
                            <p class="text-[10px] font-bold text-gray-400 mb-0.5">10:42 AM</p>
                            <h4 class="text-xs font-bold text-gray-800">System Upgrade Triggered</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Automated v2.4 rollout to 450 nodes in NA region.</p>
                        </div>
                        
                        <!-- Activity 2 -->
                        <div class="relative pl-6">
                            <div class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-gray-300 ring-4 ring-white"></div>
                            <p class="text-[10px] font-bold text-gray-400 mb-0.5">09:15 AM</p>
                            <h4 class="text-xs font-bold text-gray-800">New Enterprise Account</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Wellington District onboarded 12 new campuses.</p>
                        </div>
                        
                        <!-- Activity 3 -->
                        <div class="relative pl-6">
                            <div class="absolute -left-[5px] top-1.5 w-2.5 h-2.5 rounded-full bg-gray-300 ring-4 ring-white"></div>
                            <p class="text-[10px] font-bold text-gray-400 mb-0.5">Yesterday, 14:30</p>
                            <h4 class="text-xs font-bold text-gray-800">Security Audit Passed</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Q3 compliance check completed with zero flags.</p>
                        </div>

                    </div>
                </div>

            </div>

        </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
