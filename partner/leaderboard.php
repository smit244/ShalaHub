<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../Super admin/config/database.php';
require_once __DIR__ . '/models/PartnerAuth.php';

if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$partner_id = $_SESSION['partner_id'];

// Filter parameters
$period = $_GET['period'] ?? 'monthly';
$orderColumn = $period === 'all_time' ? 'total_points' : 'monthly_points';

// Fetch top partners
$top_partners = [];
try {
    $stmt = $conn->prepare("
        SELECT p.id, p.company_name, u.name, pl.name as level_name, ps.$orderColumn as points
        FROM partner_scores ps
        JOIN partners p ON ps.partner_id = p.id
        JOIN users u ON p.user_id = u.id
        LEFT JOIN partner_levels pl ON p.level_id = pl.id
        WHERE p.status = 'active' AND ps.$orderColumn > 0
        ORDER BY ps.$orderColumn DESC, ps.updated_at DESC
        LIMIT 20
    ");
    $stmt->execute();
    $top_partners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Find current partner's rank
$my_rank = '-';
$my_points = 0;
foreach ($top_partners as $index => $p) {
    if ($p['id'] == $partner_id) {
        $my_rank = $index + 1;
        $my_points = $p['points'];
        break;
    }
}

// If not in top 20, fetch their specific points
if ($my_rank === '-') {
    try {
        $stmtMe = $conn->prepare("SELECT $orderColumn FROM partner_scores WHERE partner_id = ?");
        $stmtMe->execute([$partner_id]);
        $my_points = $stmtMe->fetchColumn() ?: 0;
        
        if ($my_points > 0) {
            // Calculate rank using count
            $stmtRank = $conn->prepare("SELECT COUNT(*) + 1 FROM partner_scores WHERE $orderColumn > ? AND partner_id IN (SELECT id FROM partners WHERE status='active')");
            $stmtRank->execute([$my_points]);
            $my_rank = $stmtRank->fetchColumn();
        }
    } catch (PDOException $e) {}
}


$pageTitle = 'Partner Leaderboard - SchoolOS';
$page = 'leaderboard';
$topbarTitle = 'Leaderboard';
$breadcrumbs = [
    ['name' => 'Dashboard', 'url' => 'dashboard.php'],
    ['name' => 'Leaderboard', 'url' => '']
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6 relative">
    <!-- Confetti Background for top rankers -->
    <?php if (in_array($my_rank, [1, 2, 3])): ?>
    <div class="absolute inset-0 pointer-events-none opacity-20 bg-[url('/schoolos/assets/images/confetti-bg.png')] bg-repeat z-0"></div>
    <?php endif; ?>

    <div class="relative z-10">
        <?php require_once __DIR__ . '/includes/breadcrumbs.php'; ?>

        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h2 class="text-3xl font-extrabold text-slate-800 tracking-tight flex items-center">
                    <i class="fa-solid fa-trophy text-amber-500 mr-3"></i> Top Partners Leaderboard
                </h2>
                <p class="text-slate-500 text-sm mt-1 ml-10">Compete with other partners, earn points, and climb the ranks!</p>
            </div>
            
            <div class="flex bg-white rounded-xl shadow-sm border border-slate-100 p-1">
                <a href="?period=monthly" class="px-5 py-2 text-sm font-bold rounded-lg <?php echo $period === 'monthly' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'; ?>">This Month</a>
                <a href="?period=all_time" class="px-5 py-2 text-sm font-bold rounded-lg <?php echo $period === 'all_time' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'; ?>">All Time</a>
            </div>
        </div>

        <!-- Podium Section (Top 3) -->
        <?php if (count($top_partners) >= 3): ?>
        <div class="flex justify-center items-end h-72 mb-12 gap-2 md:gap-6 mt-8">
            <!-- Rank 2 -->
            <div class="w-1/3 max-w-[200px] flex flex-col items-center group">
                <div class="relative mb-3 flex flex-col items-center transition-transform group-hover:-translate-y-2">
                    <div class="w-16 h-16 rounded-full bg-slate-200 border-4 border-slate-300 shadow-lg flex items-center justify-center text-slate-500 font-bold text-xl relative z-10">
                        <?php echo strtoupper(substr($top_partners[1]['company_name'] ?: $top_partners[1]['name'], 0, 1)); ?>
                    </div>
                    <div class="bg-slate-800 text-white text-[10px] font-bold px-3 py-1 rounded-full absolute -bottom-2 z-20 whitespace-nowrap shadow-md">
                        <?php echo htmlspecialchars($top_partners[1]['company_name'] ?: $top_partners[1]['name']); ?>
                    </div>
                </div>
                <div class="w-full bg-gradient-to-t from-slate-300 to-slate-200 h-32 rounded-t-xl shadow-inner flex flex-col items-center justify-start pt-4 border-t-4 border-slate-400 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white opacity-20 pointer-events-none" style="clip-path: polygon(0 0, 100% 10%, 100% 100%, 0% 100%);"></div>
                    <span class="text-4xl font-black text-slate-400/50 absolute bottom-2">2</span>
                    <span class="text-slate-700 font-extrabold text-xl"><?php echo number_format($top_partners[1]['points']); ?> <span class="text-xs text-slate-500 font-medium block text-center">PTS</span></span>
                </div>
            </div>

            <!-- Rank 1 -->
            <div class="w-1/3 max-w-[220px] flex flex-col items-center group">
                <div class="relative mb-4 flex flex-col items-center transition-transform group-hover:-translate-y-3">
                    <i class="fa-solid fa-crown text-3xl text-amber-400 absolute -top-8 animate-bounce drop-shadow-md z-20"></i>
                    <div class="w-20 h-20 rounded-full bg-amber-100 border-4 border-amber-400 shadow-xl shadow-amber-200/50 flex items-center justify-center text-amber-600 font-bold text-2xl relative z-10 ring-4 ring-white">
                        <?php echo strtoupper(substr($top_partners[0]['company_name'] ?: $top_partners[0]['name'], 0, 1)); ?>
                    </div>
                    <div class="bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold px-4 py-1.5 rounded-full absolute -bottom-3 z-20 whitespace-nowrap shadow-lg ring-2 ring-white">
                        <?php echo htmlspecialchars($top_partners[0]['company_name'] ?: $top_partners[0]['name']); ?>
                    </div>
                </div>
                <div class="w-full bg-gradient-to-t from-amber-300 to-amber-200 h-44 rounded-t-xl shadow-inner flex flex-col items-center justify-start pt-6 border-t-4 border-amber-400 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white opacity-20 pointer-events-none" style="clip-path: polygon(0 0, 100% 20%, 100% 100%, 0% 100%);"></div>
                    <span class="text-6xl font-black text-amber-500/30 absolute bottom-2">1</span>
                    <span class="text-amber-900 font-black text-2xl drop-shadow-sm"><?php echo number_format($top_partners[0]['points']); ?> <span class="text-xs text-amber-700/80 font-bold block text-center uppercase tracking-widest">Points</span></span>
                </div>
            </div>

            <!-- Rank 3 -->
            <div class="w-1/3 max-w-[200px] flex flex-col items-center group">
                <div class="relative mb-3 flex flex-col items-center transition-transform group-hover:-translate-y-2">
                    <div class="w-16 h-16 rounded-full bg-orange-50 border-4 border-orange-300 shadow-lg flex items-center justify-center text-orange-600 font-bold text-xl relative z-10">
                        <?php echo strtoupper(substr($top_partners[2]['company_name'] ?: $top_partners[2]['name'], 0, 1)); ?>
                    </div>
                    <div class="bg-slate-800 text-white text-[10px] font-bold px-3 py-1 rounded-full absolute -bottom-2 z-20 whitespace-nowrap shadow-md">
                        <?php echo htmlspecialchars($top_partners[2]['company_name'] ?: $top_partners[2]['name']); ?>
                    </div>
                </div>
                <div class="w-full bg-gradient-to-t from-orange-300 to-orange-200 h-28 rounded-t-xl shadow-inner flex flex-col items-center justify-start pt-4 border-t-4 border-orange-400 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white opacity-20 pointer-events-none" style="clip-path: polygon(0 20%, 100% 0%, 100% 100%, 0% 100%);"></div>
                    <span class="text-4xl font-black text-orange-500/30 absolute bottom-2">3</span>
                    <span class="text-orange-900 font-extrabold text-xl"><?php echo number_format($top_partners[2]['points']); ?> <span class="text-xs text-orange-800/70 font-medium block text-center">PTS</span></span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- My Rank Banner -->
        <div class="bg-indigo-600 rounded-2xl shadow-lg shadow-indigo-200 p-6 mb-8 text-white flex flex-col md:flex-row items-center justify-between relative overflow-hidden">
            <div class="absolute right-0 top-0 opacity-10"><i class="fa-solid fa-trophy text-9xl -mt-6 -mr-6 transform rotate-12"></i></div>
            
            <div class="flex items-center relative z-10 mb-4 md:mb-0">
                <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center text-2xl mr-4 backdrop-blur-sm border border-white/30">
                    <i class="fa-solid fa-ranking-star"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Your Current Ranking</h3>
                    <p class="text-indigo-100 text-sm">Based on <?php echo $period === 'all_time' ? 'all-time' : 'this month\'s'; ?> gamification points.</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-6 relative z-10">
                <div class="text-center">
                    <p class="text-indigo-200 text-xs font-bold uppercase tracking-wider mb-1">Rank</p>
                    <p class="text-3xl font-black">#<?php echo $my_rank; ?></p>
                </div>
                <div class="h-10 border-l border-white/20"></div>
                <div class="text-center">
                    <p class="text-indigo-200 text-xs font-bold uppercase tracking-wider mb-1">Points</p>
                    <p class="text-3xl font-black"><?php echo number_format($my_points); ?></p>
                </div>
            </div>
        </div>

        <!-- Leaderboard Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                <h3 class="font-bold text-slate-800">Top 20 Partners</h3>
                <span class="text-xs font-bold bg-white px-3 py-1 rounded-full text-slate-500 border border-slate-200 shadow-sm">
                    <?php echo $period === 'all_time' ? 'All Time' : 'This Month'; ?>
                </span>
            </div>
            
            <?php if (empty($top_partners)): ?>
                <div class="p-12 text-center">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-slate-300">
                        <i class="fa-solid fa-users-slash"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">No Data Available</h3>
                    <p class="text-slate-500 text-sm">No points have been earned in this period yet.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                <th class="p-4 w-20 text-center">Rank</th>
                                <th class="p-4">Partner</th>
                                <th class="p-4">Level</th>
                                <th class="p-4 text-right">Points Earned</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 text-sm">
                            <?php foreach($top_partners as $index => $p): 
                                $rank = $index + 1;
                                $isMe = ($p['id'] == $partner_id);
                                $rowClass = $isMe ? 'bg-indigo-50/50 hover:bg-indigo-50' : 'hover:bg-slate-50';
                                
                                $rankHtml = "<span class='font-bold text-slate-500 text-base'>#$rank</span>";
                                if ($rank == 1) $rankHtml = "<i class='fa-solid fa-trophy text-amber-400 text-xl drop-shadow-sm'></i>";
                                if ($rank == 2) $rankHtml = "<i class='fa-solid fa-trophy text-slate-400 text-xl drop-shadow-sm'></i>";
                                if ($rank == 3) $rankHtml = "<i class='fa-solid fa-trophy text-orange-400 text-xl drop-shadow-sm'></i>";
                            ?>
                            <tr class="<?php echo $rowClass; ?> transition-colors <?php echo $isMe ? 'border-l-4 border-l-indigo-500' : 'border-l-4 border-l-transparent'; ?>">
                                <td class="p-4 text-center">
                                    <?php echo $rankHtml; ?>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-100 to-sky-100 text-indigo-700 flex items-center justify-center font-bold mr-3 shadow-sm border border-white">
                                            <?php echo strtoupper(substr($p['company_name'] ?: $p['name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 <?php echo $isMe ? 'text-indigo-700' : ''; ?>">
                                                <?php echo htmlspecialchars($p['company_name'] ?: $p['name']); ?> 
                                                <?php if($isMe): ?><span class="ml-2 bg-indigo-100 text-indigo-700 text-[10px] px-2 py-0.5 rounded-full uppercase">You</span><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold border border-slate-200">
                                        <?php echo htmlspecialchars($p['level_name'] ?? 'Partner'); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <span class="font-extrabold text-slate-800 text-base <?php echo $isMe ? 'text-indigo-700' : ''; ?>">
                                        <?php echo number_format($p['points']); ?>
                                    </span>
                                    <span class="text-xs font-bold text-slate-400 uppercase ml-1">pts</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
