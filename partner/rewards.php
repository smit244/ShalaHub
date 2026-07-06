<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

// Fetch Partner current level
$stmtPartner = $conn->prepare("
    SELECT p.*, l.name as level_name, l.badge_icon, l.commission_percent 
    FROM partners p 
    JOIN partner_levels l ON p.level_id = l.id 
    WHERE p.id = ?
");
$stmtPartner->execute([$partner_id]);
$partner = $stmtPartner->fetch(PDO::FETCH_ASSOC);

// Fetch All Achievements & which ones are earned
$stmtAch = $conn->prepare("
    SELECT a.*, 
           (SELECT created_at FROM partner_earned_achievements ea WHERE ea.achievement_id = a.id AND ea.partner_id = ?) as earned_date
    FROM partner_achievements a 
    ORDER BY a.target_schools ASC
");
$stmtAch->execute([$partner_id]);
$achievements = $stmtAch->fetchAll(PDO::FETCH_ASSOC);

// Fetch Level History
$stmtHist = $conn->prepare("
    SELECT h.*, l_old.name as old_level, l_new.name as new_level
    FROM partner_level_history h
    LEFT JOIN partner_levels l_old ON h.old_level_id = l_old.id
    JOIN partner_levels l_new ON h.new_level_id = l_new.id
    WHERE h.partner_id = ?
    ORDER BY h.created_at DESC
");
$stmtHist->execute([$partner_id]);
$history = $stmtHist->fetchAll(PDO::FETCH_ASSOC);

// Fetch Partner Points & Scores
$stmtScore = $conn->prepare("SELECT * FROM partner_scores WHERE partner_id = ?");
$stmtScore->execute([$partner_id]);
$scores = $stmtScore->fetch(PDO::FETCH_ASSOC) ?: ['total_points' => 0];

// Fetch Points Ledger
$stmtLedger = $conn->prepare("SELECT * FROM partner_points_ledger WHERE partner_id = ? ORDER BY created_at DESC LIMIT 10");
$stmtLedger->execute([$partner_id]);
$points_ledger = $stmtLedger->fetchAll(PDO::FETCH_ASSOC);

// Fetch Enterprise Rewards (Physical/Cash)
$stmtRewards = $conn->prepare("
    SELECT h.*, r.name as reward_name, r.reward_type, r.reward_value 
    FROM partner_rewards_history h
    JOIN reward_configurations r ON h.reward_id = r.id
    WHERE h.partner_id = ?
    ORDER BY h.created_at DESC
");
$stmtRewards->execute([$partner_id]);
$enterprise_rewards = $stmtRewards->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Rewards & Achievements - SchoolOS Partner Portal';
$page = 'rewards';
$topbarTitle = 'Rewards & Achievements';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Rewards', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">
    <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        <!-- Current Level Badge -->
        <div class="lg:col-span-2 bg-gradient-to-br from-indigo-600 to-indigo-800 rounded-2xl shadow-xl overflow-hidden relative">
            <div class="absolute top-0 right-0 p-8 opacity-10">
                <i class="fa-solid <?php echo htmlspecialchars($partner['badge_icon']); ?> text-9xl text-white"></i>
            </div>
            <div class="p-8 text-white relative z-10 flex flex-col md:flex-row items-center gap-8 h-full">
                <div class="w-24 h-24 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center border-4 border-white/30 shadow-2xl shrink-0">
                    <i class="fa-solid <?php echo htmlspecialchars($partner['badge_icon']); ?> text-4xl text-white drop-shadow-lg"></i>
                </div>
                <div class="text-center md:text-left flex-1">
                    <p class="text-indigo-200 font-bold tracking-widest uppercase text-xs mb-1">Current Tier</p>
                    <h2 class="text-3xl font-black mb-3 drop-shadow-md"><?php echo htmlspecialchars($partner['level_name']); ?> Partner</h2>
                    <div class="inline-flex items-center gap-2 bg-black/20 px-3 py-1.5 rounded-lg backdrop-blur-sm">
                        <span class="text-indigo-200 text-xs">Commission:</span>
                        <span class="text-white font-bold text-sm"><?php echo number_format($partner['commission_percent'], 1); ?>%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Point Balance -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 relative overflow-hidden flex flex-col justify-center text-center">
            <div class="absolute top-0 right-0 p-4 opacity-5">
                <i class="fa-solid fa-star text-7xl text-amber-500"></i>
            </div>
            <p class="text-sm font-bold text-slate-500 mb-2 uppercase tracking-wide">Total Points</p>
            <h3 class="text-5xl font-black text-amber-500 mb-2 drop-shadow-sm"><?php echo number_format($scores['total_points']); ?></h3>
            <p class="text-xs text-slate-400">Earn points by adding leads, giving demos, and closing sales.</p>
        </div>
    </div>

    <!-- Achievements Grid -->
    <h3 class="text-xl font-bold text-slate-800 mb-6"><i class="fa-solid fa-trophy text-amber-500 mr-2"></i> Your Achievements</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <?php foreach($achievements as $a): 
            $isEarned = !empty($a['earned_date']);
        ?>
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 flex flex-col items-center text-center relative overflow-hidden group <?php echo $isEarned ? 'border-amber-200 shadow-md' : 'opacity-70 grayscale hover:grayscale-0 transition-all'; ?>">
            <?php if($isEarned): ?>
                <div class="absolute inset-0 bg-gradient-to-b from-amber-50 to-transparent opacity-50"></div>
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center text-white text-2xl shadow-lg shadow-amber-200 mb-4 relative z-10">
                    <i class="fa-solid <?php echo htmlspecialchars($a['icon']); ?>"></i>
                </div>
            <?php else: ?>
                <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 text-2xl mb-4 relative z-10">
                    <i class="fa-solid <?php echo htmlspecialchars($a['icon']); ?>"></i>
                </div>
            <?php endif; ?>
            
            <h4 class="font-bold text-slate-800 text-sm mb-1 relative z-10"><?php echo htmlspecialchars($a['name']); ?></h4>
            <p class="text-[10px] text-slate-500 relative z-10 mb-2"><?php echo htmlspecialchars($a['reward_text']); ?></p>
            
            <?php if($isEarned): ?>
                <span class="text-[9px] font-bold text-amber-600 bg-amber-50 px-2 py-1 rounded-full relative z-10">Unlocked <?php echo date('M d, Y', strtotime($a['earned_date'])); ?></span>
            <?php else: ?>
                <span class="text-[9px] font-bold text-slate-400 relative z-10"><i class="fa-solid fa-lock mr-1"></i> Requires <?php echo $a['target_schools']; ?> Sales</span>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Promotion History -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center bg-slate-50">
            <h3 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-clock-rotate-left text-sky-500 mr-2"></i> Level History</h3>
        </div>
        <div class="p-0">
            <?php if(empty($history)): ?>
                <div class="p-8 text-center text-slate-500">No promotion history yet. Make your first sale to start growing!</div>
            <?php else: ?>
                <div class="relative border-l-2 border-slate-200 ml-6 my-6 md:ml-12 md:my-8 space-y-8">
                    <?php foreach($history as $h): ?>
                    <div class="relative pl-6 md:pl-8">
                        <div class="absolute -left-[9px] top-1 w-4 h-4 rounded-full bg-sky-500 ring-4 ring-white"></div>
                        <div class="bg-slate-50 rounded-xl p-4 border border-slate-100 shadow-sm inline-block min-w-[280px]">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-600"><?php echo htmlspecialchars($h['old_level'] ?? 'Starter'); ?></span>
                                <i class="fa-solid fa-arrow-right text-slate-400 text-xs"></i>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700"><?php echo htmlspecialchars($h['new_level']); ?></span>
                            </div>
                            <p class="text-sm font-semibold text-slate-800 mb-1"><?php echo htmlspecialchars($h['reason']); ?></p>
                            <p class="text-[10px] text-slate-500"><?php echo date('F j, Y, g:i a', strtotime($h['created_at'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Points Ledger and Rewards Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
        <!-- Physical/Cash Rewards -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-gift text-rose-500 mr-2"></i> Milestone Rewards</h3>
            </div>
            <div class="p-0">
                <?php if(empty($enterprise_rewards)): ?>
                    <div class="p-8 text-center text-slate-500 text-sm">No milestone rewards unlocked yet. Keep selling!</div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100">
                        <?php foreach($enterprise_rewards as $er): ?>
                            <li class="p-4 hover:bg-slate-50 transition-colors flex items-center justify-between">
                                <div>
                                    <p class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($er['reward_name']); ?></p>
                                    <p class="text-[10px] text-slate-500">Unlocked: <?php echo date('d M Y', strtotime($er['created_at'])); ?></p>
                                </div>
                                <div class="text-right">
                                    <?php 
                                        $color = 'bg-amber-100 text-amber-700';
                                        if($er['status'] == 'Issued') $color = 'bg-sky-100 text-sky-700';
                                        if($er['status'] == 'Delivered') $color = 'bg-emerald-100 text-emerald-700';
                                    ?>
                                    <span class="px-2 py-1 rounded text-[10px] font-bold <?php echo $color; ?>"><?php echo $er['status']; ?></span>
                                    <?php if($er['reward_type'] === 'Cash'): ?>
                                        <p class="text-[11px] font-bold text-emerald-600 mt-1">₹<?php echo number_format($er['reward_value']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Points Ledger -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center bg-slate-50 justify-between">
                <h3 class="text-lg font-bold text-slate-800"><i class="fa-solid fa-list text-amber-500 mr-2"></i> Recent Points Activity</h3>
            </div>
            <div class="p-0">
                <?php if(empty($points_ledger)): ?>
                    <div class="p-8 text-center text-slate-500 text-sm">No points activity yet.</div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100">
                        <?php foreach($points_ledger as $pl): ?>
                            <li class="p-4 hover:bg-slate-50 transition-colors flex items-center justify-between">
                                <div>
                                    <p class="font-semibold text-slate-800 text-sm"><?php echo htmlspecialchars($pl['description'] ?? $pl['action']); ?></p>
                                    <p class="text-[10px] text-slate-500"><?php echo date('d M Y, h:i a', strtotime($pl['created_at'])); ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-amber-500 text-sm">+<?php echo number_format($pl['points']); ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
