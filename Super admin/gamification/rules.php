<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security validation failed.";
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add_reward') {
            $name = $_POST['name'] ?? '';
            $type = $_POST['reward_type'] ?? '';
            $target = intval($_POST['milestone_target'] ?? 0);
            $points = intval($_POST['points_required'] ?? 0);
            $value = floatval($_POST['reward_value'] ?? 0);
            
            try {
                $stmt = $conn->prepare("INSERT INTO reward_configurations (name, reward_type, milestone_target, points_required, reward_value) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $type, $target, $points, $value]);
                $_SESSION['success'] = "Reward rule added successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error: " . $e->getMessage();
            }
        } elseif ($action === 'delete_reward') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $conn->prepare("DELETE FROM reward_configurations WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success'] = "Reward rule deleted.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error.";
            }
        } elseif ($action === 'edit_reward') {
            $id = intval($_POST['id'] ?? 0);
            $name = $_POST['name'] ?? '';
            $type = $_POST['reward_type'] ?? '';
            $target = intval($_POST['milestone_target'] ?? 0);
            $points = intval($_POST['points_required'] ?? 0);
            $value = floatval($_POST['reward_value'] ?? 0);
            
            try {
                $stmt = $conn->prepare("UPDATE reward_configurations SET name = ?, reward_type = ?, milestone_target = ?, points_required = ?, reward_value = ? WHERE id = ?");
                $stmt->execute([$name, $type, $target, $points, $value, $id]);
                $_SESSION['success'] = "Reward rule updated successfully.";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error: " . $e->getMessage();
            }
        }
    }
    header("Location: rules.php");
    exit;
}

$stmt = $conn->query("SELECT * FROM reward_configurations ORDER BY milestone_target ASC, points_required ASC");
$rewards = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Gamification Rules - SchoolOS Super Admin';
$currentPage = 'gamification_rules';
$basePath = '/schoolos/Super admin/';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="content-wrapper bg-slate-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <div class="mb-6 flex justify-between items-end">
            <div>
                <h2 class="text-2xl font-bold text-slate-800">Gamification Rules</h2>
                <p class="text-sm text-slate-500 mt-1">Configure Enterprise Rewards and Milestones</p>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')" class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm">
                <i class="fa-solid fa-plus mr-2"></i> Add Rule
            </button>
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

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="p-4 border-b border-slate-100">Reward Name</th>
                        <th class="p-4 border-b border-slate-100">Type</th>
                        <th class="p-4 border-b border-slate-100">Milestone / Points</th>
                        <th class="p-4 border-b border-slate-100">Value</th>
                        <th class="p-4 border-b border-slate-100 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php foreach($rewards as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="p-4 font-bold text-slate-800"><?php echo htmlspecialchars($r['name']); ?></td>
                        <td class="p-4">
                            <span class="px-2 py-1 rounded text-xs font-bold bg-sky-100 text-sky-700"><?php echo $r['reward_type']; ?></span>
                        </td>
                        <td class="p-4">
                            <?php if($r['milestone_target'] > 0): ?>
                                <span class="text-slate-600 font-semibold"><i class="fa-solid fa-school text-slate-400 mr-1"></i> <?php echo $r['milestone_target']; ?> Schools</span>
                            <?php else: ?>
                                <span class="text-amber-600 font-semibold"><i class="fa-solid fa-star text-amber-400 mr-1"></i> <?php echo $r['points_required']; ?> Points</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 font-mono text-slate-600">
                            <?php echo $r['reward_value'] > 0 ? '₹'.number_format($r['reward_value'], 2) : 'N/A'; ?>
                        </td>
                        <td class="p-4 text-right">
                            <button type="button" onclick='openEditModal(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8"); ?>)' class="text-sky-500 hover:text-sky-700 p-2"><i class="fa-solid fa-pen-to-square"></i></button>
                            <form action="" method="POST" class="inline" onsubmit="return confirm('Delete this rule?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete_reward">
                                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                <button type="submit" class="text-rose-500 hover:text-rose-700 p-2"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Rule Modal -->
<div id="addModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800">Add Gamification Rule</h3>
            <button onclick="document.getElementById('addModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="add_reward">

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Reward Name</label>
                <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Reward Type</label>
                <select name="reward_type" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    <option value="Cash">Cash Bonus</option>
                    <option value="Voucher">Gift Voucher</option>
                    <option value="Gift">Physical Gift</option>
                    <option value="Travel">Travel Reward</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Milestone (Schools)</label>
                    <input type="number" name="milestone_target" placeholder="e.g. 50" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Or Points Req.</label>
                    <input type="number" name="points_required" placeholder="e.g. 1000" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
            </div>

            <div class="mb-5">
                <label class="block text-xs font-bold text-slate-700 mb-1">Value (₹) (Optional)</label>
                <input type="number" step="0.01" name="reward_value" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-bold text-white bg-sky-600 hover:bg-sky-700 rounded-lg">Save Rule</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Rule Modal -->
<div id="editModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="font-bold text-slate-800">Edit Gamification Rule</h3>
            <button onclick="document.getElementById('editModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="edit_reward">
            <input type="hidden" name="id" id="edit_id" value="">

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Reward Name</label>
                <input type="text" name="name" id="edit_name" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
            </div>

            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-700 mb-1">Reward Type</label>
                <select name="reward_type" id="edit_reward_type" required class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    <option value="Cash">Cash Bonus</option>
                    <option value="Voucher">Gift Voucher</option>
                    <option value="Gift">Physical Gift</option>
                    <option value="Travel">Travel Reward</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Milestone (Schools)</label>
                    <input type="number" name="milestone_target" id="edit_milestone_target" placeholder="e.g. 50" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Or Points Req.</label>
                    <input type="number" name="points_required" id="edit_points_required" placeholder="e.g. 1000" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
            </div>

            <div class="mb-5">
                <label class="block text-xs font-bold text-slate-700 mb-1">Value (₹) (Optional)</label>
                <input type="number" step="0.01" name="reward_value" id="edit_reward_value" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-bold text-white bg-sky-600 hover:bg-sky-700 rounded-lg">Update Rule</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(rule) {
    document.getElementById('edit_id').value = rule.id;
    document.getElementById('edit_name').value = rule.name;
    document.getElementById('edit_reward_type').value = rule.reward_type;
    document.getElementById('edit_milestone_target').value = rule.milestone_target;
    document.getElementById('edit_points_required').value = rule.points_required;
    document.getElementById('edit_reward_value').value = rule.reward_value;
    document.getElementById('editModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
