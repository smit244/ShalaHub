<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Date Filter Logic
$period = $_GET['period'] ?? '30D';
$dateCondition = '';
$dateConditionActivity = '';
$prevDateCondition = '';

if ($period === '30D') {
    $dateCondition = ">= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $prevDateCondition = "BETWEEN DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $dateConditionActivity = "a.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
} elseif ($period === '90D') {
    $dateCondition = ">= DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
    $prevDateCondition = "BETWEEN DATE_SUB(CURDATE(), INTERVAL 180 DAY) AND DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
    $dateConditionActivity = "a.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
} elseif ($period === 'YTD') {
    $dateCondition = ">= MAKEDATE(YEAR(CURDATE()), 1)";
    $prevDateCondition = "BETWEEN MAKEDATE(YEAR(CURDATE())-1, 1) AND MAKEDATE(YEAR(CURDATE())-1, 365)";
    $dateConditionActivity = "YEAR(a.created_at) = YEAR(CURDATE())";
}

// Fetch Statistics safely handling if tables don't exist yet
$totalSchools = 0;
$activeSubscriptions = 0;
$totalRevenue = 0;
$pendingTickets = 0;
$recentSchools = [];

try {
    // Current Period Stats
    $schoolStmt = $conn->query("SELECT COUNT(*) as total FROM schools WHERE created_at $dateCondition");
    if($schoolStmt) $totalSchools = $schoolStmt->fetch(PDO::FETCH_ASSOC)['total'];

    $prevSchoolStmt = $conn->query("SELECT COUNT(*) as total FROM schools WHERE created_at $prevDateCondition");
    $prevSchools = $prevSchoolStmt ? $prevSchoolStmt->fetch(PDO::FETCH_ASSOC)['total'] : 0;
    $schoolGrowth = $prevSchools > 0 ? round((($totalSchools - $prevSchools) / $prevSchools) * 100, 1) : 0;

    $subStmt = $conn->query("SELECT COUNT(*) as active_subs FROM subscriptions WHERE status = 'active' AND start_date $dateCondition");
    if($subStmt) $activeSubscriptions = $subStmt->fetch(PDO::FETCH_ASSOC)['active_subs'];

    $revStmt = $conn->query("SELECT SUM(amount) as total_revenue FROM subscriptions WHERE start_date $dateCondition");
    if($revStmt) $totalRevenue = $revStmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

    $prevRevStmt = $conn->query("SELECT SUM(amount) as total_revenue FROM subscriptions WHERE start_date $prevDateCondition");
    $prevRev = $prevRevStmt ? ($prevRevStmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0) : 0;
    $revGrowth = $prevRev > 0 ? round((($totalRevenue - $prevRev) / $prevRev) * 100, 1) : 0;

    $activeTrials = 0;
    $trialStmt = $conn->query("SELECT COUNT(*) as active_trials FROM schools WHERE trial_ends_at >= CURDATE()");
    if($trialStmt) $activeTrials = $trialStmt->fetch(PDO::FETCH_ASSOC)['active_trials'];

    $ticketStmt = $conn->query("SELECT COUNT(*) as pending_tickets FROM support_tickets WHERE status = 'open' OR status = 'pending'");
    if($ticketStmt) $pendingTickets = $ticketStmt->fetch(PDO::FETCH_ASSOC)['pending_tickets'];

    $recentSchoolsStmt = $conn->query("SELECT school_name, email, status, created_at FROM schools ORDER BY created_at DESC LIMIT 5");
    if($recentSchoolsStmt) $recentSchools = $recentSchoolsStmt->fetchAll(PDO::FETCH_ASSOC);

    $recentActivity = [];
    $activityWhere = $dateConditionActivity ? "WHERE " . $dateConditionActivity : "";
    $activityStmt = $conn->query("SELECT a.action, a.created_at, u.name as user_name FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id $activityWhere ORDER BY a.created_at DESC LIMIT 5");
    if($activityStmt) {
        $recentActivity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Chart Data (Last 6 Months Revenue)
    $chartData = [];
    $chartLabels = [];
    for($i = 5; $i >= 0; $i--) {
        $monthName = date('M', strtotime("-$i months"));
        $chartLabels[] = $monthName;
        $mStart = date('Y-m-01', strtotime("-$i months"));
        $mEnd = date('Y-m-t', strtotime("-$i months"));
        $mRevStmt = $conn->prepare("SELECT SUM(amount) as r FROM subscriptions WHERE start_date BETWEEN ? AND ?");
        $mRevStmt->execute([$mStart, $mEnd]);
        $mRev = $mRevStmt->fetch(PDO::FETCH_ASSOC)['r'] ?? 0;
        $chartData[] = $mRev;
    }

} catch (PDOException $e) {}

$pageTitle = 'Super Admin Dashboard - SchoolOS';
$page = 'dashboard';
$topbarTitle = 'Dashboard Overview';
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

        <!-- Main Dashboard Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f8fafc] p-6 md:p-8">
            
            <!-- Premium Greeting Banner -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-900 via-indigo-950 to-navy-950 p-6 md:p-8 mb-8 shadow-lg shadow-indigo-950/10 fade-up">
                <div class="absolute -top-24 -right-24 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-indigo-600/10 rounded-full blur-3xl pointer-events-none"></div>
                
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">Global Command Center</h1>
                        <p class="text-sm text-indigo-200/80 mt-2 max-w-xl">Real-time overview of network performance, health, subscription status, and billing events.</p>
                    </div>
                    <div class="flex items-center space-x-3">
                        <form method="GET" action="" id="periodForm" class="flex items-center space-x-3 m-0">
                            <div class="bg-white/10 border border-white/10 rounded-xl flex text-xs font-bold text-white overflow-hidden shadow-sm p-1 backdrop-blur-md">
                                <button type="submit" name="period" value="30D" class="px-3 py-1.5 <?php echo $period === '30D' ? 'bg-white text-indigo-950 shadow-sm' : 'hover:bg-white/10 text-white'; ?> transition-colors rounded-lg">30D</button>
                                <button type="submit" name="period" value="90D" class="px-3 py-1.5 <?php echo $period === '90D' ? 'bg-white text-indigo-950 shadow-sm' : 'hover:bg-white/10 text-white'; ?> transition-colors rounded-lg">90D</button>
                                <button type="submit" name="period" value="YTD" class="px-3 py-1.5 <?php echo $period === 'YTD' ? 'bg-white text-indigo-950 shadow-sm' : 'hover:bg-white/10 text-white'; ?> transition-colors rounded-lg">YTD</button>
                            </div>
                            <button type="button" onclick="window.print()" class="bg-white/10 hover:bg-white/20 text-white border border-white/10 px-4 py-2 rounded-xl text-sm font-semibold flex items-center transition-all shadow-md backdrop-blur-md">
                                <i class="fa-solid fa-download mr-2 text-indigo-200"></i> Export Data
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Top Row Grid (4 stats + 0 side panel) -->
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
                
                <!-- Stat Cards Container (Col Span 4) -->
                <div class="lg:col-span-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                    
                    <!-- Card 1: Schools -->
                    <a href="/schoolos/Super admin/Schools/index.php" class="kpi-card p-6 flex flex-col justify-between h-48 relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-blue-50/20 rounded-full translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform duration-300"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-blue-400 text-white flex items-center justify-center text-lg shadow-md shadow-blue-200/50">
                                <i class="fa-solid fa-building"></i>
                            </div>
                            <span class="<?php echo $schoolGrowth >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?> text-xs font-bold px-2.5 py-1 rounded-full flex items-center">
                                <i class="fa-solid <?php echo $schoolGrowth >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down'; ?> mr-1 text-[10px]"></i> <?php echo $schoolGrowth > 0 ? '+' : ''; ?><?php echo $schoolGrowth; ?>%
                            </span>
                        </div>
                        <div class="relative z-10 mt-auto">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total Active Schools</p>
                            <div class="flex items-baseline space-x-2">
                                <h3 class="text-3xl font-extrabold text-slate-800 tracking-tight"><?php echo number_format($totalSchools); ?></h3>
                            </div>
                        </div>
                    </a>

                    <!-- Card 2: Revenue -->
                    <a href="/schoolos/Super admin/revenue/index.php" class="kpi-card p-6 flex flex-col justify-between h-48 relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-emerald-50/20 rounded-full translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform duration-300"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-emerald-400 text-white flex items-center justify-center text-lg shadow-md shadow-emerald-200/50">
                                <i class="fa-solid fa-money-bill-wave"></i>
                            </div>
                            <span class="<?php echo $revGrowth >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'; ?> text-xs font-bold px-2.5 py-1 rounded-full flex items-center">
                                <i class="fa-solid <?php echo $revGrowth >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down'; ?> mr-1 text-[10px]"></i> <?php echo $revGrowth > 0 ? '+' : ''; ?><?php echo $revGrowth; ?>%
                            </span>
                        </div>
                        <div class="relative z-10 mt-auto">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Monthly Recurring Rev</p>
                            <h3 class="text-3xl font-extrabold text-slate-800 tracking-tight">₹<?php 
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
                    <a href="/schoolos/Super admin/subscriptions/index.php" class="kpi-card p-6 flex flex-col justify-between h-48 relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-indigo-50/20 rounded-full translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform duration-300"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-indigo-400 text-white flex items-center justify-center text-lg shadow-md shadow-indigo-200/50">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                        </div>
                        <div class="relative z-10 mt-auto">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Active Subscriptions</p>
                            <h3 class="text-3xl font-extrabold text-slate-800 tracking-tight"><?php echo number_format($activeSubscriptions); ?></h3>
                        </div>
                    </a>
                    
                    <!-- Card 4: Active Trials -->
                    <div class="kpi-card p-6 flex flex-col justify-between h-48 relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-amber-50/20 rounded-full translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform duration-300"></div>
                        <div class="flex justify-between items-start relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-600 to-amber-400 text-white flex items-center justify-center text-lg shadow-md shadow-amber-200/50">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                        </div>
                        <div class="relative z-10 mt-auto">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Active Free Trials</p>
                            <h3 class="text-3xl font-extrabold text-slate-800 tracking-tight"><?php echo number_format($activeTrials); ?></h3>
                        </div>
                    </div>
                    
                </div>
            </div>

            <!-- Chart Row -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm mb-6 fade-up">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-base font-bold text-gray-800">Revenue Growth (Last 6 Months)</h3>
                </div>
                <div class="w-full h-[300px]">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Bottom Row Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up">
                
                <!-- Map / Nodes Area -->
                <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-sm relative min-h-[300px] flex flex-col">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-base font-bold text-gray-800">Recently Onboarded Schools</h3>
                        <a href="/schoolos/Super admin/Schools/index.php" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">View All Schools</a>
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

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('revenueChart');
    if(ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chartLabels ?? []); ?>,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: <?php echo json_encode($chartData ?? []); ?>,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4f46e5',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 12,
                        titleFont: { size: 13 },
                        bodyFont: { size: 14, weight: 'bold' },
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return '₹' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: { color: '#64748b', font: { size: 12 } }
                    },
                    y: {
                        grid: { color: '#f1f5f9', drawBorder: false },
                        ticks: {
                            color: '#64748b',
                            font: { size: 12 },
                            callback: function(value) {
                                if(value >= 1000) return '₹' + (value/1000) + 'K';
                                return '₹' + value;
                            }
                        },
                        beginAtZero: true
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
