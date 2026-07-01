<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
$page = 'my-leaves';
$pageTitle = 'My Leaves - Schoolos';
$topbarTitle = 'My Leaves';

require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;

// Apply Leave
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_leave'])) {
    $leave_type_id = $_POST['leave_type_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'] ?? '';
    
    try {
        $stmt = $conn->prepare("INSERT INTO leave_requests (school_id, user_id, leave_type_id, start_date, end_date, reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$school_id, $user_id, $leave_type_id, $start_date, $end_date, $reason]);
        $_SESSION['success'] = "Leave application submitted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error submitting leave application.";
    }
    header("Location: leaves.php");
    exit;
}

// Fetch Leave Types
$leave_types = [];
try {
    // Basic defaults if empty (in a real app, admin configures this)
    $check_types = $conn->prepare("SELECT id, name FROM leave_types WHERE school_id = ?");
    $check_types->execute([$school_id]);
    if ($check_types->rowCount() == 0) {
        $conn->exec("INSERT INTO leave_types (school_id, name, default_days) VALUES ($school_id, 'Sick Leave', 12)");
        $conn->exec("INSERT INTO leave_types (school_id, name, default_days) VALUES ($school_id, 'Casual Leave', 12)");
        $check_types->execute([$school_id]);
    }
    $leave_types = $check_types->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch My Requests
$requests = [];
try {
    $query = "SELECT lr.*, lt.name as type_name 
              FROM leave_requests lr 
              JOIN leave_types lt ON lr.leave_type_id = lt.id 
              WHERE lr.user_id = :uid AND lr.school_id = :sid 
              ORDER BY lr.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([':uid' => $user_id, ':sid' => $school_id]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>


<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start mb-6 gap-6">
        <div class="w-full md:w-2/3">
            <h1 class="text-2xl font-bold text-gray-900">My Leave Applications</h1>
            <p class="text-sm text-gray-500 mt-1">View the status of your leave requests.</p>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 my-6 rounded shadow-sm">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 my-6 rounded shadow-sm">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mt-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4">Type</th>
                                <th class="p-4">Dates</th>
                                <th class="p-4">Reason</th>
                                <th class="p-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-gray-500">
                                        <p>You haven't applied for any leaves yet.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($requests as $req): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($req['type_name']); ?></td>
                                        <td class="p-4 text-sm text-gray-600">
                                            <?php echo date('d M Y', strtotime($req['start_date'])); ?> 
                                            <i class="fa-solid fa-arrow-right mx-1 text-gray-400 text-[10px]"></i> 
                                            <?php echo date('d M Y', strtotime($req['end_date'])); ?>
                                        </td>
                                        <td class="p-4 text-sm text-gray-500 max-w-xs truncate" title="<?php echo htmlspecialchars($req['reason']); ?>">
                                            <?php echo htmlspecialchars($req['reason'] ?: '-'); ?>
                                        </td>
                                        <td class="p-4 text-center">
                                            <?php if ($req['status'] === 'pending'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Pending</span>
                                            <?php elseif ($req['status'] === 'approved'): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800" title="<?php echo htmlspecialchars($req['action_reason'] ?? ''); ?>">Approved</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800" title="<?php echo htmlspecialchars($req['action_reason'] ?? ''); ?>">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Apply Leave Form -->
        <div class="w-full md:w-1/3 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h3 class="text-lg font-bold text-gray-900 mb-4 border-b border-gray-100 pb-2">Apply for Leave</h3>
            <form method="POST" action="leaves.php">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="apply_leave" value="1">
                
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Leave Type</label>
                    <select name="leave_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                        <option value="">Select Type</option>
                        <?php foreach($leave_types as $lt): ?>
                            <option value="<?php echo $lt['id']; ?>"><?php echo htmlspecialchars($lt['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="grid  grid-cols-1 md:grid-cols-2  gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">End Date</label>
                        <input type="date" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Reason</label>
                    <textarea name="reason" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Please specify..."></textarea>
                </div>
                
                <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2.5 rounded-lg shadow hover:bg-blue-700 transition">
                    Submit Application
                </button>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

