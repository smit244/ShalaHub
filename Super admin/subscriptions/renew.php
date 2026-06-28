<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$sub_id = $_GET['id'] ?? 0;
$subscription = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update Logic
    $id = $_POST['id'];
    $end_date = $_POST['end_date'] ?? '';
    $student_capacity = $_POST['student_capacity'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $status = $_POST['status'] ?? 'active';

    if (empty($end_date) || empty($amount)) {
        $_SESSION['error'] = "End Date and Amount are required.";
        header("Location: renew.php?id=$id");
        exit;
    }

    try {
        $updateQuery = "UPDATE subscriptions SET end_date = :edate, student_capacity = :cap, amount = :amt, status = :status WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':edate', $end_date);
        $stmt->bindParam(':cap', $student_capacity);
        $stmt->bindParam(':amt', $amount);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = "Subscription updated/renewed successfully!";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Update failed: " . $e->getMessage();
        header("Location: renew.php?id=$id");
        exit;
    }
} else {
    // Fetch Logic
    try {
        $stmt = $conn->prepare("SELECT sub.*, sch.school_name FROM subscriptions sub LEFT JOIN schools sch ON sub.school_id = sch.id WHERE sub.id = :id LIMIT 1");
        $stmt->bindParam(':id', $sub_id);
        $stmt->execute();
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$subscription) {
            $_SESSION['error'] = "Subscription not found.";
            header("Location: index.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error fetching subscription: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}

$pageTitle = 'Renew Subscription - ShalaHub';
$page = 'subscriptions';
$topbarTitle = 'Renew Subscription';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Subscriptions', 'url' => 'index.php'],
    ['name' => 'Renew', 'url' => '']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
            <?php require_once __DIR__ . '/../includes/breadcrumbs.php'; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                    <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
                </div>
            <?php endif; ?>

            <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-blue-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-rotate-right mr-2"></i>Renew / Update Subscription</h3>
                </div>
                
                <form action="renew.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="id" value="<?php echo $subscription['id']; ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- School Name (Read Only) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">School Name (Read Only)</label>
                            <input type="text" value="<?php echo htmlspecialchars($subscription['school_name'] ?? 'Unknown'); ?>" readonly class="w-full px-4 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
                        </div>

                        <!-- Plan Name (Read Only) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name (Read Only)</label>
                            <input type="text" value="<?php echo htmlspecialchars($subscription['plan_name']); ?>" readonly class="w-full px-4 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
                        </div>
                        
                        <!-- Start Date (Read Only) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Start Date (Read Only)</label>
                            <input type="text" value="<?php echo htmlspecialchars($subscription['start_date']); ?>" readonly class="w-full px-4 py-2 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg cursor-not-allowed">
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                            <select name="status" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none bg-white">
                                <option value="active" <?php echo ($subscription['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="expired" <?php echo ($subscription['status'] == 'expired') ? 'selected' : ''; ?>>Expired</option>
                            </select>
                        </div>

                        <!-- End Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">New End Date <span class="text-red-500">*</span></label>
                            <input type="date" name="end_date" value="<?php echo htmlspecialchars($subscription['end_date']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                            <p class="text-xs text-gray-500 mt-1">Change this to extend the subscription.</p>
                        </div>
                        
                        <!-- Student Capacity -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Student Capacity</label>
                            <input type="number" name="student_capacity" value="<?php echo htmlspecialchars($subscription['student_capacity'] ?? 0); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                            <p class="text-xs text-gray-500 mt-1">Update capacity if using Student Wise plan.</p>
                        </div>

                        <!-- Amount -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Amount Paid (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($subscription['amount']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        </div>

                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
