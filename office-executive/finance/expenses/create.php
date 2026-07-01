<?php
$page = 'finance_expenses';
$pageTitle = 'Add Expense - Schoolos';
$topbarTitle = 'Add New Expense (Javak)';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// Fetch Categories
$catStmt = $conn->prepare("SELECT id, name FROM expense_categories WHERE school_id = :sid ORDER BY name");
$catStmt->execute([':sid' => $school_id]);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $date = $_POST['date'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    
    // Default to pending for amounts over 5000, otherwise auto-approve if allowed (for now we auto-approve all or set pending based on form)
    $status = ($_POST['amount'] > 5000) ? 'pending' : 'approved'; 

    if (empty($category_id) || empty($amount) || empty($date) || empty($title)) {
        $error = "Please fill all required fields.";
    } else {
        $bill_file = null;
        if (isset($_FILES['bill_file']) && $_FILES['bill_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../../uploads/school_' . $school_id . '/finance/bills/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['bill_file']['name'], PATHINFO_EXTENSION));
            $bill_file = 'exp_' . uniqid() . '.' . $file_ext;
            move_uploaded_file($_FILES['bill_file']['tmp_name'], $upload_dir . $bill_file);
        }

        try {
            $stmt = $conn->prepare("INSERT INTO expense_transactions (school_id, category_id, amount, date, title, description, bill_file, payment_method, status, created_by) VALUES (:sid, :cat, :amt, :date, :title, :desc, :bill, :pm, :status, :user_id)");
            $stmt->execute([
                ':sid' => $school_id,
                ':cat' => $category_id,
                ':amt' => $amount,
                ':date' => $date,
                ':title' => $title,
                ':desc' => $description,
                ':bill' => $bill_file,
                ':pm' => $payment_method,
                ':status' => $status,
                ':user_id' => $user_id
            ]);

            $logStmt = $conn->prepare("INSERT INTO transaction_logs (school_id, user_id, action, details) VALUES (:sid, :uid, 'added_expense', :details)");
            $logStmt->execute([
                ':sid' => $school_id,
                ':uid' => $user_id,
                ':details' => "Added expense: $title, Amount: $amount, Status: $status"
            ]);

            $_SESSION['success'] = "Expense transaction added successfully. " . ($status == 'pending' ? "It is pending approval." : "");
            echo "<script>window.location.href='index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center mb-6 gap-3">
            <a href="index.php" class="text-gray-400 hover:text-red-600 transition-colors">
                <i class="fa-solid fa-arrow-left text-lg"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Add New Expense</h1>
                <p class="text-sm text-gray-500 mt-1">Record a new school expense transaction.</p>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div class="p-6">
                
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 flex gap-3 mb-6 text-blue-800 text-sm">
                    <i class="fa-solid fa-circle-info mt-0.5"></i>
                    <div>Expenses exceeding <strong>₹5,000</strong> will be automatically marked as <em>Pending</em> and require Admin approval.</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Expense Title *</label>
                        <input type="text" name="title" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500" placeholder="e.g. October Electricity Bill">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Category *</label>
                        <select name="category_id" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500 bg-white">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Amount (₹) *</label>
                        <input type="number" step="0.01" name="amount" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500 font-bold text-red-600" placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date *</label>
                        <input type="date" name="date" required value="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Method</label>
                        <select name="payment_method" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500 bg-white">
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer / NEFT</option>
                            <option value="Cheque">Cheque</option>
                            <option value="UPI">UPI</option>
                            <option value="Credit Card">Credit Card</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Description / Notes</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500" placeholder="Additional details about this expense..."></textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Bill/Invoice</label>
                        <input type="file" name="bill_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-500 bg-gray-50 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100 transition-colors">
                        <p class="text-xs text-gray-500 mt-1">Allowed formats: JPG, PNG, PDF. Max size: 2MB.</p>
                    </div>
                </div>

            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                <a href="index.php" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2.5 bg-red-600 text-white rounded-lg font-medium hover:bg-red-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-check mr-2"></i> Save Expense
                </button>
            </div>
        </form>

    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
