<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Levels
$stmt = $conn->query("SELECT * FROM partner_levels ORDER BY target_schools ASC");
$levels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Achievements
$stmtA = $conn->query("SELECT * FROM partner_achievements ORDER BY target_schools ASC");
$achievements = $stmtA->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Levels & Gamification - SchoolOS Super Admin';
$currentPage = 'partner_levels';
$basePath = '/schoolos/Super admin/';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="content-wrapper bg-slate-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-800">Levels & Gamification</h2>
            <p class="text-sm text-slate-500 mt-1">Configure partner growth targets, commission rules, and achievements.</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Levels Configuration -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                    <h3 class="font-bold text-slate-800"><i class="fa-solid fa-layer-group text-sky-500 mr-2"></i> Partner Levels</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach($levels as $l): ?>
                            <div class="flex items-center justify-between p-4 border border-slate-100 rounded-xl hover:border-sky-200 hover:shadow-sm transition-all group">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center mr-4 text-slate-500 group-hover:text-sky-600 group-hover:bg-sky-50 transition-colors">
                                        <i class="fa-solid <?php echo htmlspecialchars($l['badge_icon'] ?: 'fa-shield-halved'); ?>"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800"><?php echo htmlspecialchars($l['name']); ?></h4>
                                        <p class="text-xs text-slate-500">Target: <?php echo $l['target_schools']; ?> Schools</p>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <div class="text-right mr-6">
                                        <div class="text-sm font-bold text-emerald-600"><?php echo number_format($l['commission_percent'], 1); ?>%</div>
                                        <div class="text-[10px] text-slate-400">Commission</div>
                                    </div>
                                    <button onclick="editLevel(<?php echo htmlspecialchars(json_encode($l)); ?>)" class="text-slate-400 hover:text-sky-600 transition-colors"><i class="fa-solid fa-pen-to-square"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Gamification / Achievements -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
                    <h3 class="font-bold text-slate-800"><i class="fa-solid fa-trophy text-amber-500 mr-2"></i> Gamification Milestones</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach($achievements as $a): ?>
                            <div class="flex items-center p-4 border border-slate-100 rounded-xl">
                                <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center mr-4 text-amber-500">
                                    <i class="fa-solid <?php echo htmlspecialchars($a['icon']); ?>"></i>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-bold text-slate-800"><?php echo htmlspecialchars($a['name']); ?></h4>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($a['reward_text']); ?></p>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-bold text-slate-700"><?php echo $a['target_schools']; ?></div>
                                    <div class="text-[10px] text-slate-400">Target</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4 p-4 bg-sky-50 rounded-xl text-sm text-sky-800 flex items-start">
                        <i class="fa-solid fa-circle-info mt-1 mr-3 text-sky-500"></i>
                        <p>Milestones are automatically awarded to partners by the Promotion Engine when they cross the required number of active schools.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Level Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800">Edit Level: <span id="modal_level_name" class="text-sky-600"></span></h3>
            <button onclick="document.getElementById('editModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="LevelController.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update_level">
            <input type="hidden" name="level_id" id="modal_level_id">

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Target Schools (Min required)</label>
                <input type="number" name="target_schools" id="modal_target" required class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm font-bold">
                <p class="text-[10px] text-slate-500 mt-1">Partners will auto-promote to this level upon hitting this target.</p>
            </div>

            <div class="mb-5">
                <label class="block text-xs font-bold text-slate-700 mb-1">Commission Percentage (%)</label>
                <input type="number" step="0.01" name="commission_percent" id="modal_commission" required class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm font-bold text-emerald-600">
                <p class="text-[10px] text-slate-500 mt-1">This rate applies to all future subscription sales by the partner.</p>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-bold text-white bg-sky-600 hover:bg-sky-700 rounded-lg shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function editLevel(data) {
    document.getElementById('modal_level_id').value = data.id;
    document.getElementById('modal_level_name').innerText = data.name;
    document.getElementById('modal_target').value = data.target_schools;
    document.getElementById('modal_commission').value = data.commission_percent;
    
    document.getElementById('editModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
