<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = 'Dashboard - SchoolOS Partner Portal';
$page = 'dashboard';
$topbarTitle = 'Partner Dashboard';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';

$partner_id = $_SESSION['partner_id'];
$database = new Database();
$conn = $database->getConnection();

// Auto-evaluate Gamification to catch any missed updates (e.g. from manual admin activations)
try {
    require_once __DIR__ . '/services/GamificationService.php';
    $gamificationService = new GamificationService($conn);
    $gamificationService->evaluatePartner($partner_id, null);
} catch (Exception $e) {}

// Fetch Partner Details
$partner = [];
try {
    $stmt = $conn->prepare("
        SELECT p.*, pl.name as level_name, pl.commission_percent, pl.target_schools 
        FROM partners p 
        LEFT JOIN partner_levels pl ON p.level_id = pl.id 
        WHERE p.id = :id
    ");
    $stmt->execute([':id' => $partner_id]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Real Stats for Phase 7
$stats = [
    'schools_sold' => 0,
    'monthly_leads' => 0,
    'pending_commission' => 0,
    'wallet_balance' => $partner['wallet_balance'] ?? 0,
    'certificates_earned' => 0
];

// Schools Sold
try {
    $stmtS = $conn->prepare("SELECT COUNT(*) FROM schools WHERE partner_id = :id AND status = 'active'");
    $stmtS->execute([':id' => $partner_id]);
    $stats['schools_sold'] = $stmtS->fetchColumn();
} catch (PDOException $e) {}

// Monthly Leads
try {
    $stmtM = $conn->prepare("SELECT COUNT(*) FROM partner_leads WHERE partner_id = :id AND MONTH(created_at) = MONTH(CURRENT_DATE) AND YEAR(created_at) = YEAR(CURRENT_DATE) AND deleted_at IS NULL");
    $stmtM->execute([':id' => $partner_id]);
    $stats['monthly_leads'] = $stmtM->fetchColumn();
} catch (PDOException $e) {}

// Pending Commission
try {
    $stmtP = $conn->prepare("SELECT SUM(COALESCE(NULLIF(net_amount, 0), amount)) FROM partner_commissions WHERE partner_id = :id AND status = 'Approved'");
    $stmtP->execute([':id' => $partner_id]);
    $stats['pending_commission'] = $stmtP->fetchColumn() ?: 0;
} catch (PDOException $e) {}

// Fetch Monthly Revenue for Chart
$monthly_revenue = array_fill(0, 12, 0);
try {
    $stmtRev = $conn->prepare("
        SELECT MONTH(created_at) as m, SUM(COALESCE(NULLIF(net_amount, 0), amount)) as total 
        FROM partner_commissions 
        WHERE partner_id = :id AND YEAR(created_at) = YEAR(CURRENT_DATE) AND status IN ('Approved', 'Paid')
        GROUP BY MONTH(created_at)
    ");
    $stmtRev->execute([':id' => $partner_id]);
    $revData = $stmtRev->fetchAll(PDO::FETCH_ASSOC);
    foreach($revData as $row) {
        $monthly_revenue[$row['m'] - 1] = (float)$row['total'];
    }
} catch (PDOException $e) {}

// Fetch Recent Payouts/Commissions
$recent_payouts = [];
try {
    $stmtPayouts = $conn->prepare("
        SELECT c.*, s.school_name 
        FROM partner_commissions c
        LEFT JOIN schools s ON c.school_id = s.id
        WHERE c.partner_id = :id AND c.status != 'Pending'
        ORDER BY c.created_at DESC LIMIT 5
    ");
    $stmtPayouts->execute([':id' => $partner_id]);
    $recent_payouts = $stmtPayouts->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
// Fetch Gamification & Next Level Info
$currentSchools = $stats['schools_sold'];
$next_level = null;
try {
    $stmtNext = $conn->prepare("SELECT * FROM partner_levels WHERE target_schools > ? ORDER BY target_schools ASC LIMIT 1");
    $stmtNext->execute([$currentSchools]);
    $next_level = $stmtNext->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

if ($next_level) {
    $targetSchools = $next_level['target_schools'];
    $percentToNext = min(100, ($currentSchools / $targetSchools) * 100);
} else {
    // Top level reached
    $targetSchools = $currentSchools;
    $percentToNext = 100;
}$mock_recent_leads = [
    // ['school_name' => 'Vidya Mandir', 'status' => 'won', 'date' => '2024-03-15'],
];

$mock_recent_payouts = [
    // ['amount' => 5000, 'status' => 'paid', 'date' => '2024-03-01'],
];

// Fetch Today's Follow-ups
$todays_followups = [];
try {
    $stmtF = $conn->prepare("
        SELECT f.*, l.school_name 
        FROM partner_follow_ups f 
        JOIN partner_leads l ON f.lead_id = l.id 
        WHERE f.partner_id = :id AND f.scheduled_date = CURRENT_DATE AND f.status = 'Pending'
        ORDER BY f.scheduled_time ASC LIMIT 5
    ");
    $stmtF->execute([':id' => $partner_id]);
    $todays_followups = $stmtF->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch Upcoming Demos (Next 7 days)
$upcoming_demos = [];
try {
    $stmtD = $conn->prepare("
        SELECT d.*, l.school_name 
        FROM partner_demos d 
        JOIN partner_leads l ON d.lead_id = l.id 
        WHERE d.partner_id = :id AND d.scheduled_date BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY) AND d.status = 'Pending'
        ORDER BY d.scheduled_date ASC, d.scheduled_time ASC LIMIT 5
    ");
    $stmtD->execute([':id' => $partner_id]);
    $upcoming_demos = $stmtD->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$badges = ['Silver']; // Mock badges

$photoUrl = !empty($partner['profile_photo']) ? '../uploads/partners/' . $partner['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($_SESSION['partner_name']).'&background=0ea5e9&color=fff';

// Fetch Top 3 Partners for Widget
$top_partners_widget = [];
try {
    $stmtTop = $conn->prepare("
        SELECT p.company_name, u.name, ps.monthly_points as points
        FROM partner_scores ps
        JOIN partners p ON ps.partner_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE p.status = 'active' AND ps.monthly_points > 0
        ORDER BY ps.monthly_points DESC
        LIMIT 3
    ");
    $stmtTop->execute();
    $top_partners_widget = $stmtTop->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6 md:p-8">
    
    <!-- Hero Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-sky-900 to-slate-900 p-8 mb-8 shadow-2xl">
        <div class="absolute top-0 right-0 -mt-16 -mr-16 w-64 h-64 bg-sky-500 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob"></div>
        <div class="absolute bottom-0 left-0 -mb-16 -ml-16 w-64 h-64 bg-emerald-500 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-2000"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row items-center gap-6">
            <div class="relative group">
                <div class="w-24 h-24 rounded-full p-1 bg-gradient-to-tr from-amber-300 to-sky-400">
                    <img src="<?php echo htmlspecialchars($photoUrl); ?>" class="w-full h-full object-cover rounded-full border-4 border-slate-900" alt="Partner Photo">
                </div>
                <div class="absolute -bottom-2 -right-2 bg-slate-900 p-1.5 rounded-full border border-slate-700">
                    <i class="fa-solid fa-medal text-amber-400"></i>
                </div>
            </div>
            
            <div class="flex-1 text-center md:text-left">
                <div class="flex flex-col md:flex-row md:items-center gap-3 mb-2">
                    <h1 class="text-3xl font-extrabold text-white">Welcome, <?php echo htmlspecialchars($_SESSION['partner_name']); ?>!</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-400/20 text-amber-400 border border-amber-400/30 uppercase tracking-wide">
                        <?php echo htmlspecialchars($partner['level_name'] ?? 'Silver'); ?> Partner
                    </span>
                </div>
                <p class="text-slate-300 font-medium">Partner ID: <span class="text-sky-400"><?php echo htmlspecialchars($partner['partner_id']); ?></span> • Member since <?php echo date('M Y', strtotime($partner['created_at'])); ?></p>
            </div>
            
            <div class="flex flex-col items-center md:items-end gap-2">
                <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/10 text-center min-w-[140px]">
                    <p class="text-xs text-slate-300 uppercase tracking-wider mb-1 font-semibold">Commission Rate</p>
                    <p class="text-3xl font-black text-white"><?php echo number_format($partner['commission_percent'] ?? 10, 0); ?><span class="text-sky-400 text-xl">%</span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Referral Links Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Actual Link -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 flex flex-col justify-between">
            <div class="mb-4">
                <h3 class="text-lg font-bold text-slate-800 flex items-center"><i class="fa-solid fa-link text-indigo-500 mr-2"></i> Actual Registration Link</h3>
                <p class="text-sm text-slate-500">For schools ready to start their trial and register an actual account.</p>
            </div>
            <div class="flex items-center gap-2 w-full">
                <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 flex-1 text-sm font-mono text-slate-700 truncate select-all" id="actualLink">
                    <?php 
                        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'];
                        $actualLink = $protocol . "://" . $host . "/schoolos/register.php?ref=PRT-" . $partner['id'];
                        echo htmlspecialchars($actualLink); 
                    ?>
                </div>
                <button onclick="copyLink('actualLink')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-3 rounded-xl font-bold shadow-sm transition-colors flex items-center shrink-0">
                    <i class="fa-regular fa-copy"></i>
                </button>
            </div>
        </div>

        <!-- Demo Link -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 flex flex-col justify-between">
            <div class="mb-4">
                <h3 class="text-lg font-bold text-slate-800 flex items-center"><i class="fa-solid fa-laptop-code text-sky-500 mr-2"></i> Demo Registration Link</h3>
                <p class="text-sm text-slate-500">For schools that want to try a demo account first. Forms will say "Demo".</p>
            </div>
            <div class="flex items-center gap-2 w-full">
                <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 flex-1 text-sm font-mono text-slate-700 truncate select-all" id="demoLink">
                    <?php 
                        $demoLink = $protocol . "://" . $host . "/schoolos/register.php?ref=PRT-" . $partner['id'] . "&type=demo";
                        echo htmlspecialchars($demoLink); 
                    ?>
                </div>
                <button onclick="copyLink('demoLink')" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-3 rounded-xl font-bold shadow-sm transition-colors flex items-center shrink-0">
                    <i class="fa-regular fa-copy"></i>
                </button>
            </div>
        </div>
    </div>
    
    <script>
    function copyLink(elementId) {
        const link = document.getElementById(elementId).innerText.trim();
        navigator.clipboard.writeText(link).then(() => {
            alert("Link copied to clipboard!");
        });
    }
    </script>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Schools Sold -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:scale-125 transition-transform duration-500">
                <i class="fa-solid fa-school text-6xl text-sky-600"></i>
            </div>
            <p class="text-sm font-semibold text-slate-500 mb-1">Schools Sold</p>
            <h3 class="text-3xl font-black text-slate-800"><?php echo $stats['schools_sold']; ?></h3>
            <p class="text-xs font-medium text-emerald-500 mt-2"><i class="fa-solid fa-arrow-trend-up"></i> +0 this month</p>
        </div>

        <!-- Monthly Leads -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:scale-125 transition-transform duration-500">
                <i class="fa-solid fa-bullseye text-6xl text-indigo-600"></i>
            </div>
            <p class="text-sm font-semibold text-slate-500 mb-1">Leads (This Month)</p>
            <h3 class="text-3xl font-black text-slate-800"><?php echo $stats['monthly_leads']; ?></h3>
            <p class="text-xs font-medium text-slate-400 mt-2">Active pipeline</p>
        </div>

        <!-- Pending Commission -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:scale-125 transition-transform duration-500">
                <i class="fa-solid fa-hourglass-half text-6xl text-amber-600"></i>
            </div>
            <p class="text-sm font-semibold text-slate-500 mb-1">Pending Commission</p>
            <h3 class="text-3xl font-black text-slate-800">₹<?php echo number_format($stats['pending_commission']); ?></h3>
            <p class="text-xs font-medium text-amber-500 mt-2"><i class="fa-solid fa-clock"></i> Awaiting approval</p>
        </div>

        <!-- Wallet Balance -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 relative overflow-hidden group hover:shadow-md transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:scale-125 transition-transform duration-500">
                <i class="fa-solid fa-wallet text-6xl text-emerald-600"></i>
            </div>
            <p class="text-sm font-semibold text-slate-500 mb-1">Wallet Balance</p>
            <h3 class="text-3xl font-black text-slate-800">₹<?php echo number_format($stats['wallet_balance']); ?></h3>
            <p class="text-xs font-medium text-emerald-500 mt-2"><i class="fa-solid fa-money-bill-wave"></i> Ready to withdraw</p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 mb-8">
        
        <!-- Main Content (Left 2 columns) -->
        <div class="xl:col-span-2 space-y-8">
            
            <!-- Target Progress & Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Target Progress -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold text-slate-800">Level Progress</h3>
                            <i class="fa-solid fa-trophy text-amber-400 text-xl"></i>
                        </div>
                        <?php if ($next_level): ?>
                            <p class="text-sm text-slate-500 mb-4">You are <span class="font-bold text-slate-800"><?php echo $targetSchools - $currentSchools; ?> schools</span> away from the next tier.</p>
                            
                            <div class="relative pt-1 mb-2">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-500 mb-2">
                                    <span><?php echo $currentSchools; ?> Sold</span>
                                    <span><?php echo $targetSchools; ?> Target</span>
                                </div>
                                <div class="overflow-hidden h-4 mb-4 text-xs flex rounded-full bg-slate-100">
                                    <div style="width: <?php echo $percentToNext; ?>%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-gradient-to-r from-sky-400 to-sky-600 transition-all duration-1000 ease-out"></div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-sky-50 rounded-xl p-4 flex items-start gap-3">
                            <i class="fa-solid fa-circle-info text-sky-500 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-semibold text-sky-900">Unlock <?php echo htmlspecialchars($next_level['name']); ?> Level</p>
                                <p class="text-xs text-sky-700 mt-1">Reaching your target upgrades your commission rate to <?php echo number_format($next_level['commission_percent'], 1); ?>% and unlocks new achievements.</p>
                            </div>
                        </div>
                        <?php else: ?>
                            <p class="text-sm text-slate-500 mb-4">Congratulations! You have reached the highest tier.</p>
                            <div class="bg-emerald-50 rounded-xl p-4 flex items-start gap-3 mt-4">
                                <i class="fa-solid fa-crown text-emerald-500 mt-0.5"></i>
                                <div>
                                    <p class="text-sm font-semibold text-emerald-900">Top Tier Achieved</p>
                                    <p class="text-xs text-emerald-700 mt-1">You are enjoying the maximum commission rate available.</p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                </div>

                <!-- Lead Conversion Chart -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Lead Conversion</h3>
                    <div class="relative h-48 flex justify-center">
                        <canvas id="leadChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-slate-800">Revenue & Commission Trend</h3>
                    <select class="bg-slate-50 border border-slate-200 text-slate-700 text-sm rounded-lg focus:ring-sky-500 focus:border-sky-500 p-2">
                        <option>This Year</option>
                        <option>Last Year</option>
                    </select>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Recent Leads Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-slate-800">Recent Leads</h3>
                    <a href="#" class="text-sm font-semibold text-sky-600 hover:text-sky-700">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                                <th class="p-4">School Name</th>
                                <th class="p-4">Status</th>
                                <th class="p-4">Date</th>
                                <th class="p-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if(empty($mock_recent_leads)): ?>
                            <tr>
                                <td colspan="4" class="p-8 text-center">
                                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 text-slate-400 mb-3">
                                        <i class="fa-solid fa-inbox text-xl"></i>
                                    </div>
                                    <p class="text-slate-500 font-medium">No leads yet</p>
                                    <p class="text-xs text-slate-400 mt-1">Start adding leads to build your pipeline.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <!-- Render rows when we have data -->
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Sidebar (Right column) -->
        <div class="space-y-8">
            
            <!-- Quick Actions -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4">Quick Actions</h3>
                <div class="grid grid-cols-2 gap-3">
                    <a href="leads/create.php" class="flex flex-col items-center justify-center p-4 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-600 border border-slate-100 transition-colors group">
                        <i class="fa-solid fa-user-plus text-xl text-slate-400 group-hover:text-sky-500 mb-2"></i>
                        <span class="text-xs font-semibold text-slate-600 group-hover:text-sky-700">Add Lead</span>
                    </a>
                    <a href="wallet.php" class="flex flex-col items-center justify-center p-4 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-600 border border-slate-100 transition-colors group">
                        <i class="fa-solid fa-money-bill-transfer text-xl text-slate-400 group-hover:text-sky-500 mb-2"></i>
                        <span class="text-xs font-semibold text-slate-600 group-hover:text-sky-700">Withdraw</span>
                    </a>
                    <a href="marketing.php" class="flex flex-col items-center justify-center p-4 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-600 border border-slate-100 transition-colors group">
                        <i class="fa-solid fa-file-pdf text-xl text-slate-400 group-hover:text-sky-500 mb-2"></i>
                        <span class="text-xs font-semibold text-slate-600 group-hover:text-sky-700">Brochure</span>
                    </a>
                    <a href="certificates.php" class="flex flex-col items-center justify-center p-4 rounded-xl bg-slate-50 hover:bg-sky-50 hover:text-sky-600 border border-slate-100 transition-colors group">
                        <i class="fa-solid fa-certificate text-xl text-slate-400 group-hover:text-sky-500 mb-2"></i>
                        <span class="text-xs font-semibold text-slate-600 group-hover:text-sky-700">Certificates</span>
                    </a>
                </div>
            </div>

            <!-- Top Partners Widget -->
            <div class="bg-gradient-to-br from-indigo-900 to-slate-900 rounded-2xl shadow-lg p-6 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-ranking-star text-6xl"></i>
                </div>
                <div class="flex justify-between items-center mb-4 relative z-10">
                    <h3 class="text-lg font-bold flex items-center"><i class="fa-solid fa-trophy text-amber-400 mr-2"></i> Top Partners</h3>
                    <a href="leaderboard.php" class="text-xs font-semibold text-indigo-300 hover:text-white transition-colors">View All &rarr;</a>
                </div>
                
                <div class="space-y-3 relative z-10">
                    <?php if(empty($top_partners_widget)): ?>
                        <div class="bg-white/10 rounded-xl p-4 border border-white/10 text-center">
                            <p class="text-sm font-medium">No top partners this month yet.</p>
                        </div>
                    <?php else: foreach($top_partners_widget as $index => $tp): 
                        $rank = $index + 1;
                        $rankColor = 'text-slate-400';
                        if ($rank == 1) $rankColor = 'text-amber-400';
                        if ($rank == 2) $rankColor = 'text-slate-300';
                        if ($rank == 3) $rankColor = 'text-orange-400';
                    ?>
                        <div class="flex items-center justify-between bg-white/10 rounded-xl p-3 border border-white/10 backdrop-blur-sm group hover:bg-white/20 transition-colors">
                            <div class="flex items-center">
                                <div class="w-6 text-center <?php echo $rankColor; ?> font-black text-lg mr-2">
                                    #<?php echo $rank; ?>
                                </div>
                                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-sm mr-3">
                                    <?php echo strtoupper(substr($tp['company_name'] ?: $tp['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold truncate max-w-[120px]" title="<?php echo htmlspecialchars($tp['company_name'] ?: $tp['name']); ?>">
                                        <?php echo htmlspecialchars($tp['company_name'] ?: $tp['name']); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-base font-black text-amber-400"><?php echo number_format($tp['points']); ?></p>
                                <p class="text-[10px] text-indigo-200 font-bold uppercase tracking-wider -mt-1">Pts</p>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Today's Follow-ups -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800">Today's Follow-ups</h3>
                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-2 py-1 rounded-full"><?php echo count($todays_followups); ?></span>
                </div>
                <div class="space-y-3">
                    <?php if(empty($todays_followups)): ?>
                        <div class="text-center py-4 bg-slate-50 rounded-xl border border-slate-100 border-dashed">
                            <i class="fa-solid fa-mug-hot text-slate-300 text-2xl mb-2"></i>
                            <p class="text-sm text-slate-500 font-medium">No pending follow-ups today.</p>
                        </div>
                    <?php else: foreach($todays_followups as $f): 
                        $icon = 'fa-phone text-blue-500';
                        if($f['follow_up_type'] === 'WhatsApp') $icon = 'fa-whatsapp text-emerald-500';
                        if($f['follow_up_type'] === 'Email') $icon = 'fa-envelope text-slate-500';
                    ?>
                        <div class="flex items-start p-3 bg-slate-50 hover:bg-slate-100 rounded-xl transition-colors border border-slate-100">
                            <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm mr-3 shrink-0">
                                <i class="fa-solid <?php echo $icon; ?>"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <a href="leads/view.php?id=<?php echo $f['lead_id']; ?>" class="text-sm font-bold text-slate-800 hover:text-sky-600 truncate block"><?php echo htmlspecialchars($f['school_name']); ?></a>
                                <div class="flex items-center text-xs text-slate-500 mt-1">
                                    <i class="fa-regular fa-clock mr-1"></i> <?php echo date('h:i A', strtotime($f['scheduled_time'])); ?>
                                    <span class="mx-2">•</span>
                                    <span class="<?php echo $f['priority'] === 'Urgent' ? 'text-red-500 font-bold' : ($f['priority'] === 'High' ? 'text-orange-500 font-semibold' : ''); ?>"><?php echo $f['priority']; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
                <a href="calendar.php" class="block text-center text-sm font-semibold text-sky-600 hover:text-sky-700 mt-4">View Calendar &rarr;</a>
            </div>

            <!-- Upcoming Demos -->
            <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-2xl shadow-lg p-6 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 p-4 opacity-10">
                    <i class="fa-solid fa-desktop text-6xl"></i>
                </div>
                <h3 class="text-lg font-bold mb-4 relative z-10 flex items-center"><i class="fa-solid fa-video text-emerald-300 mr-2"></i> Upcoming Demos</h3>
                
                <div class="space-y-3 relative z-10">
                    <?php if(empty($upcoming_demos)): ?>
                        <div class="bg-white/10 rounded-xl p-4 border border-white/10 text-center">
                            <p class="text-sm font-medium">No demos scheduled for the next 7 days.</p>
                        </div>
                    <?php else: foreach($upcoming_demos as $d): ?>
                        <div class="bg-white/10 rounded-xl p-3 border border-white/10 backdrop-blur-sm">
                            <div class="flex justify-between items-start mb-2">
                                <a href="leads/view.php?id=<?php echo $d['lead_id']; ?>" class="text-sm font-bold truncate pr-2 hover:underline"><?php echo htmlspecialchars($d['school_name']); ?></a>
                                <span class="text-xs font-bold bg-white/20 px-2 py-0.5 rounded-full whitespace-nowrap">
                                    <?php echo date('M d', strtotime($d['scheduled_date'])); ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-emerald-100"><i class="fa-regular fa-clock mr-1"></i> <?php echo date('h:i A', strtotime($d['scheduled_time'])); ?></span>
                                <?php if($d['is_offline']): ?>
                                    <span class="text-amber-300 font-semibold"><i class="fa-solid fa-car"></i> Offline Visit</span>
                                <?php elseif($d['meeting_link']): ?>
                                    <a href="<?php echo htmlspecialchars($d['meeting_link']); ?>" target="_blank" class="text-sky-300 hover:text-sky-200 font-semibold"><i class="fa-solid fa-link"></i> Join</a>
                                <?php else: ?>
                                    <span class="text-slate-300">No link</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Recent Payouts -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4">Recent Commissions</h3>
                <div class="space-y-4">
                    <?php if(empty($recent_payouts)): ?>
                        <div class="text-center py-4">
                            <p class="text-sm text-slate-500">No commissions yet.</p>
                        </div>
                    <?php else: foreach($recent_payouts as $p): 
                        $statusColor = $p['status'] === 'Paid' ? 'text-emerald-500' : ($p['status'] === 'Approved' ? 'text-sky-500' : 'text-amber-500');
                        $icon = $p['status'] === 'Paid' ? 'fa-check-circle' : 'fa-clock';
                    ?>
                        <div class="flex items-center justify-between border-b border-slate-50 pb-3 last:border-0 last:pb-0">
                            <div>
                                <p class="text-sm font-bold text-slate-800"><?php echo htmlspecialchars($p['school_name'] ?? 'School'); ?></p>
                                <p class="text-xs text-slate-500"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-bold text-slate-800">+₹<?php echo number_format($p['net_amount'] > 0 ? $p['net_amount'] : $p['amount']); ?></p>
                                <p class="text-xs font-semibold <?php echo $statusColor; ?>"><i class="fa-solid <?php echo $icon; ?>"></i> <?php echo $p['status']; ?></p>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

        </div>
    </div>

</main>

<script>
    // Pass PHP revenue data to JS
    const monthlyRevenueData = <?php echo json_encode($monthly_revenue); ?>;

    document.addEventListener('DOMContentLoaded', function() {
        
        // 1. Revenue Chart
        const ctxRev = document.getElementById('revenueChart').getContext('2d');
        
        // Gradient for line chart
        let gradient = ctxRev.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(14, 165, 233, 0.5)'); // Sky 500
        gradient.addColorStop(1, 'rgba(14, 165, 233, 0.0)');
        
        new Chart(ctxRev, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Commission (₹)',
                    data: monthlyRevenueData,
                    borderColor: '#0ea5e9',
                    backgroundColor: gradient,
                    borderWidth: 3,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#0ea5e9',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [4, 4], color: '#f1f5f9' },
                        border: { display: false }
                    },
                    x: {
                        grid: { display: false },
                        border: { display: false }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });

        // 2. Lead Conversion Chart (Donut)
        // Here we can dynamically pass Won/Pending/Lost counts
        const wonCount = <?php echo $stats['schools_sold']; ?>;
        const pendingCount = <?php echo $stats['monthly_leads']; ?>;
        
        const ctxLead = document.getElementById('leadChart').getContext('2d');
        new Chart(ctxLead, {
            type: 'doughnut',
            data: {
                labels: ['Won (Converted)', 'Pending (Leads)'],
                datasets: [{
                    data: [wonCount, pendingCount],
                    backgroundColor: ['#10b981', '#f59e0b'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '75%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                }
            }
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
