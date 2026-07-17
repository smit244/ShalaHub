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

$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$partnerName = $_SESSION['partner_name'] ?? 'Partner';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header -->
    <div class="glass-header rounded-[32px] mb-8 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($partnerName); ?></span> 🤝</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your leads, schools, and commissions.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative hidden sm:block">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" placeholder="Search leads..." class="pl-10 pr-4 py-2 bg-white/50 border border-white/80 rounded-[16px] focus:outline-none focus:ring-2 focus:ring-blue-500/50 backdrop-blur-md shadow-sm w-full md:w-64">
            </div>
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($partnerName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-users-viewfinder"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['monthly_leads']); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Monthly Leads</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-building-columns"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($stats['schools_sold']); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Schools Active</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-wallet"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($stats['wallet_balance']); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Wallet Balance</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-orange-50 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-money-bill-wave"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($stats['pending_commission']); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Pending Payouts</div>
            </div>
        </div>
    </div>

    <!-- Shareable Registration Links -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">Shareable Registration Links</h2>
    <div class="glass-card p-6 mb-8 rounded-[28px]">
        <p class="text-sm text-gray-500 mb-4">Copy and share these links with schools to allow them to self-register under your referral.</p>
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
                    <input type="text" readonly value="<?php echo $baseUrl . '?type=trial&ref=PRT-' . $partner_id; ?>" class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 w-full sm:w-64 text-gray-600 outline-none" id="trialLinkPT">
                    <button onclick="navigator.clipboard.writeText(document.getElementById('trialLinkPT').value); alert('Link Copied!');" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="Copy Link">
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
                    <input type="text" readonly value="<?php echo $baseUrl . '?type=subscription&ref=PRT-' . $partner_id; ?>" class="text-sm bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 w-full sm:w-64 text-gray-600 outline-none" id="subLinkPT">
                    <button onclick="navigator.clipboard.writeText(document.getElementById('subLinkPT').value); alert('Link Copied!');" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="Copy Link">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">Partner Modules</h2>
    <div class="module-grid">
        
        <a href="leads/index.php" class="module-card">
            <div class="module-icon"><i class="fa-solid fa-users-viewfinder"></i></div>
            <div class="module-title">Leads</div>
            <div class="module-subtitle">Pipeline & Tracking</div>
        </a>

        <a href="schools/index.php" class="module-card">
            <div class="module-icon" style="color: #f97316; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);"><i class="fa-solid fa-building-columns"></i></div>
            <div class="module-title">My Schools</div>
            <div class="module-subtitle">Manage Clients</div>
        </a>

        <a href="wallet.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-solid fa-money-check-dollar"></i></div>
            <div class="module-title">Commissions</div>
            <div class="module-subtitle">Earnings History</div>
        </a>
        
        <a href="wallet.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-money-bill-transfer"></i></div>
            <div class="module-title">Payouts</div>
            <div class="module-subtitle">Withdraw Funds</div>
        </a>

        <a href="rewards.php" class="module-card">
            <div class="module-icon" style="color: #eab308; background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);"><i class="fa-solid fa-trophy"></i></div>
            <div class="module-title">Rewards</div>
            <div class="module-subtitle">Badges & Levels</div>
        </a>

        <a href="marketing.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-solid fa-photo-film"></i></div>
            <div class="module-title">Marketing Assets</div>
            <div class="module-subtitle">Brochures & Videos</div>
        </a>
        
        <a href="javascript:void(0)" onclick="alert('Profile Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-user-gear"></i></div>
            <div class="module-title">Profile</div>
            <div class="module-subtitle">Account Settings</div>
        </a>

    </div>

</main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
