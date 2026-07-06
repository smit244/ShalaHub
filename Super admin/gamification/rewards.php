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
        
        if ($action === 'update_status') {
            $id = intval($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';
            
            try {
                $stmtGet = $conn->prepare("
                    SELECT h.partner_id, h.status as current_status, r.reward_type, r.reward_value, r.name
                    FROM partner_rewards_history h
                    JOIN reward_configurations r ON h.reward_id = r.id
                    WHERE h.id = ?
                ");
                $stmtGet->execute([$id]);
                $reward = $stmtGet->fetch(PDO::FETCH_ASSOC);

                if ($reward) {
                    $conn->beginTransaction();
                    
                    $stmt = $conn->prepare("UPDATE partner_rewards_history SET status = ?, issued_by = ? WHERE id = ?");
                    $stmt->execute([$status, $_SESSION['admin_id'], $id]);

                    if ($status === 'Issued' && $reward['current_status'] === 'Pending' && ($reward['reward_type'] === 'Cash' || $reward['reward_type'] === 'Commission') && $reward['reward_value'] > 0) {
                        require_once __DIR__ . '/../../partner/services/WalletService.php';
                        $wallet = new WalletService($conn);
                        $wallet->logTransaction($reward['partner_id'], 'Credit', 'Bonus', $reward['reward_value'], "Bonus Approved: " . $reward['name'], $id);
                    }

                    $conn->commit();
                    $_SESSION['success'] = "Reward status updated to $status.";
                } else {
                    $_SESSION['error'] = "Reward not found.";
                }
            } catch (Exception $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $_SESSION['error'] = "Database error: " . $e->getMessage();
            }
        }
    }
    header("Location: rewards.php");
    exit;
}

$stmt = $conn->query("
    SELECT h.*, u.name as partner_name, r.name as reward_name, r.reward_type 
    FROM partner_rewards_history h
    JOIN partners p ON h.partner_id = p.id
    JOIN users u ON p.user_id = u.id
    JOIN reward_configurations r ON h.reward_id = r.id
    ORDER BY h.created_at DESC
");
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Reward Approvals - SchoolOS Super Admin';
$currentPage = 'gamification_rewards';
$basePath = '/schoolos/Super admin/';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="content-wrapper bg-slate-50 min-h-screen p-6">
    <div class="max-w-7xl mx-auto">
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-slate-800">Reward Approvals</h2>
            <p class="text-sm text-slate-500 mt-1">Manage physical gifts, vouchers, and travel rewards</p>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="p-4 border-b border-slate-100">Date</th>
                        <th class="p-4 border-b border-slate-100">Partner</th>
                        <th class="p-4 border-b border-slate-100">Reward</th>
                        <th class="p-4 border-b border-slate-100">Status</th>
                        <th class="p-4 border-b border-slate-100 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if(empty($history)): ?>
                        <tr><td colspan="5" class="p-8 text-center text-slate-500">No rewards history found.</td></tr>
                    <?php endif; ?>
                    <?php foreach($history as $h): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="p-4 text-slate-500"><?php echo date('d M Y', strtotime($h['created_at'])); ?></td>
                        <td class="p-4 font-bold text-sky-600"><?php echo htmlspecialchars($h['partner_name']); ?></td>
                        <td class="p-4">
                            <div class="font-bold text-slate-800"><?php echo htmlspecialchars($h['reward_name']); ?></div>
                            <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($h['reward_type']); ?></div>
                        </td>
                        <td class="p-4">
                            <?php 
                                $color = 'bg-amber-100 text-amber-700';
                                if($h['status'] == 'Issued') $color = 'bg-sky-100 text-sky-700';
                                if($h['status'] == 'Delivered') $color = 'bg-emerald-100 text-emerald-700';
                            ?>
                            <span class="px-2 py-1 rounded text-xs font-bold <?php echo $color; ?>"><?php echo $h['status']; ?></span>
                        </td>
                        <td class="p-4 text-right">
                            <?php if($h['status'] === 'Pending'): ?>
                                <form action="" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to update this?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?php echo $h['id']; ?>">
                                    <input type="hidden" name="status" value="Issued">
                                    <?php if($h['reward_type'] === 'Cash' || $h['reward_type'] === 'Commission'): ?>
                                        <button type="submit" class="bg-emerald-50 text-emerald-600 hover:bg-emerald-100 px-3 py-1.5 rounded text-xs font-bold transition-colors"><i class="fa-solid fa-check mr-1"></i> Approve Bonus</button>
                                    <?php else: ?>
                                        <button type="submit" class="bg-sky-50 text-sky-600 hover:bg-sky-100 px-3 py-1.5 rounded text-xs font-bold transition-colors">Mark Issued</button>
                                    <?php endif; ?>
                                </form>
                            <?php elseif($h['status'] === 'Issued' && !in_array($h['reward_type'], ['Cash', 'Commission'])): ?>
                                <form action="" method="POST" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?php echo $h['id']; ?>">
                                    <input type="hidden" name="status" value="Delivered">
                                    <button type="submit" class="bg-emerald-50 text-emerald-600 hover:bg-emerald-100 px-3 py-1.5 rounded text-xs font-bold transition-colors">Mark Delivered</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
