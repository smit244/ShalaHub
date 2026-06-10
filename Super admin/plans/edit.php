<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$plan_id = $_GET['id'] ?? 0;
$plan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $plan_name = $_POST['plan_name'] ?? '';
    $monthly_price = $_POST['monthly_price'] ?? 0;
    $yearly_price = $_POST['yearly_price'] ?? 0;
    $max_students = $_POST['max_students'] ?? 0;
    $max_teachers = $_POST['max_teachers'] ?? 0;
    $extra_student_price = $_POST['extra_student_price'] ?? 0;
    $extra_teacher_price = $_POST['extra_teacher_price'] ?? 0;
    $features = $_POST['features'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if (empty($plan_name)) {
        $_SESSION['error'] = "Plan Name is required.";
        header("Location: edit.php?id=$id");
        exit;
    }

    try {
        $updateQuery = "UPDATE plans SET plan_name = :pname, monthly_price = :mprice, yearly_price = :yprice, max_students = :mstu, max_teachers = :mtea, extra_student_price = :estu, extra_teacher_price = :etea, features = :feat, status = :status WHERE id = :id";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':pname', $plan_name);
        $stmt->bindParam(':mprice', $monthly_price);
        $stmt->bindParam(':yprice', $yearly_price);
        $stmt->bindParam(':mstu', $max_students);
        $stmt->bindParam(':mtea', $max_teachers);
        $stmt->bindParam(':estu', $extra_student_price);
        $stmt->bindParam(':etea', $extra_teacher_price);
        $stmt->bindParam(':feat', $features);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = "Plan updated successfully!";
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Update failed: " . $e->getMessage();
        header("Location: edit.php?id=$id");
        exit;
    }
} else {
    try {
        $stmt = $conn->prepare("SELECT * FROM plans WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $plan_id);
        $stmt->execute();
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) {
            $_SESSION['error'] = "Plan not found.";
            header("Location: index.php");
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error fetching plan: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}

$pageTitle = 'Edit Plan - ShalaHub';
$page = 'plans';
$topbarTitle = 'Edit Plan';
$backUrl = 'index.php';
$breadcrumbs = [
    ['name' => 'Plans', 'url' => 'index.php'],
    ['name' => htmlspecialchars($plan['plan_name']), 'url' => '']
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
                <div class="bg-indigo-600 px-6 py-4">
                    <h3 class="text-lg font-bold text-white"><i class="fa-solid fa-pen-to-square mr-2"></i>Update Plan Details</h3>
                </div>
                
                <form action="edit.php" method="POST" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="id" value="<?php echo $plan['id']; ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Plan Name -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Plan Name <span class="text-red-500">*</span></label>
                            <input type="text" name="plan_name" value="<?php echo htmlspecialchars($plan['plan_name']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Status -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                            <select name="status" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="active" <?php echo ($plan['status'] == 'active') ? 'selected' : ''; ?>>Active (Visible)</option>
                                <option value="inactive" <?php echo ($plan['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                            </select>
                        </div>

                        <!-- Monthly Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Monthly Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="monthly_price" value="<?php echo htmlspecialchars($plan['monthly_price']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Yearly Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Yearly Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" name="yearly_price" value="<?php echo htmlspecialchars($plan['yearly_price']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Max Students -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Maximum Students <span class="text-red-500">*</span></label>
                            <input type="number" name="max_students" value="<?php echo htmlspecialchars($plan['max_students']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Max Teachers -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Maximum Teachers <span class="text-red-500">*</span></label>
                            <input type="number" name="max_teachers" value="<?php echo htmlspecialchars($plan['max_teachers']); ?>" required class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Extra Student Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Extra Student Price /mo (₹)</label>
                            <input type="number" step="0.01" name="extra_student_price" value="<?php echo htmlspecialchars($plan['extra_student_price'] ?? '100.00'); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Extra Teacher Price -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Extra Teacher Price /mo (₹)</label>
                            <input type="number" step="0.01" name="extra_teacher_price" value="<?php echo htmlspecialchars($plan['extra_teacher_price'] ?? '200.00'); ?>" class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>

                        <!-- Features -->
                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Features Included <span class="text-red-500">*</span></label>
                            <textarea name="features" rows="5" required class="form-input w-full p-4 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"><?php echo htmlspecialchars($plan['features']); ?></textarea>
                            <p class="text-xs text-gray-500 mt-1">Please enter one feature per line.</p>
                        </div>

                    </div>

                    <div class="mt-8 flex justify-end space-x-4 border-t border-gray-100 pt-6">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 transition-colors">Cancel</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white font-semibold rounded-lg hover:bg-indigo-700 shadow-md transition-colors flex items-center">
                            <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

        </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
