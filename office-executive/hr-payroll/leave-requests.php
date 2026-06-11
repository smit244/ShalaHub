<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
$page = 'leave-requests';
$pageTitle = 'Leave Requests - Shalahub';
$topbarTitle = 'Leave Requests';

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$admin_id = $_SESSION['office_executive_id'] ?? 0;

// Handle Approve/Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action_type']; // 'approved' or 'rejected'
    $action_reason = $_POST['action_reason'] ?? '';
    
    try {
        $stmt = $conn->prepare("UPDATE leave_requests SET status = ?, action_by = ?, action_reason = ? WHERE id = ? AND school_id = ?");
        $stmt->execute([$action, $admin_id, $action_reason, $request_id, $school_id]);
        $_SESSION['success'] = "Leave request " . htmlspecialchars($action) . " successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating leave request.";
    }
    header("Location: leave-requests.php");
    exit;
}

// Fetch Leave Requests
$requests = [];
if ($conn) {
    try {
        $query = "SELECT lr.*, lt.name as type_name, u.name as user_name, u.role as user_role 
                  FROM leave_requests lr 
                  JOIN leave_types lt ON lr.leave_type_id = lt.id 
                  JOIN users u ON lr.user_id = u.id 
                  WHERE lr.school_id = :sid 
                  ORDER BY lr.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching leave requests.";
    }
}
?>


<?php
$base_url = '../';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Leave Requests</h1>
            <p class="text-sm text-gray-500 mt-1">Manage leave applications from your staff members.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
             <!-- Placeholder for settings if needed -->
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Staff Member</th>
                        <th class="p-4">Leave Type</th>
                        <th class="p-4">Dates</th>
                        <th class="p-4">Reason</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <p>No leave requests found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($requests as $req): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 font-bold text-xs">
                                            <?php echo strtoupper(substr($req['user_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($req['user_name']); ?></p>
                                            <p class="text-[10px] text-gray-500 uppercase tracking-wider"><?php echo str_replace('_', ' ', $req['user_role']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-4 text-sm text-gray-700">
                                    <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                        <?php echo htmlspecialchars($req['type_name']); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-sm text-gray-600">
                                    <?php echo date('d M Y', strtotime($req['start_date'])); ?> 
                                    <i class="fa-solid fa-arrow-right text-[10px] mx-1 text-gray-400"></i> 
                                    <?php echo date('d M Y', strtotime($req['end_date'])); ?>
                                </td>
                                <td class="p-4 text-sm text-gray-600 max-w-xs truncate" title="<?php echo htmlspecialchars($req['reason']); ?>">
                                    <?php echo htmlspecialchars($req['reason'] ?: '-'); ?>
                                </td>
                                <td class="p-4 text-center">
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Pending</span>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Approved</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <?php if ($req['status'] === 'pending'): ?>
                                    <div class="flex justify-end space-x-2">
                                        <form method="POST" class="inline" onsubmit="return confirm('Approve this leave?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action_type" value="approved">
                                            <button type="submit" class="bg-green-500 text-white p-1.5 rounded hover:bg-green-600 transition" title="Approve">
                                                <i class="fa-solid fa-check w-4"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Reject this leave?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action_type" value="rejected">
                                            <button type="submit" class="bg-red-500 text-white p-1.5 rounded hover:bg-red-600 transition" title="Reject">
                                                <i class="fa-solid fa-xmark w-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">Actioned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

