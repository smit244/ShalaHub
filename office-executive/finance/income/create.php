<?php
$page = 'finance_income';
$pageTitle = 'Add Income - Schoolos';
$topbarTitle = 'Add New Income (Avak)';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// Fetch Categories
$catStmt = $conn->prepare("SELECT id, name FROM income_categories WHERE school_id = :sid ORDER BY name");
$catStmt->execute([':sid' => $school_id]);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $date = $_POST['date'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $reference_no = trim($_POST['reference_no'] ?? '');

    if (empty($category_id) || empty($amount) || empty($date) || empty($title)) {
        $error = "Please fill all required fields.";
    } else {
        $receipt_file = null;
        if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../../uploads/school_' . $school_id . '/finance/receipts/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION));
            $receipt_file = 'inc_' . uniqid() . '.' . $file_ext;
            move_uploaded_file($_FILES['receipt_file']['tmp_name'], $upload_dir . $receipt_file);
        }

        try {
            $stmt = $conn->prepare("INSERT INTO income_transactions (school_id, category_id, amount, date, title, description, receipt_file, reference_no, created_by) VALUES (:sid, :cat, :amt, :date, :title, :desc, :receipt, :ref, :user_id)");
            $stmt->execute([
                ':sid' => $school_id,
                ':cat' => $category_id,
                ':amt' => $amount,
                ':date' => $date,
                ':title' => $title,
                ':desc' => $description,
                ':receipt' => $receipt_file,
                ':ref' => $reference_no,
                ':user_id' => $user_id
            ]);

            $logStmt = $conn->prepare("INSERT INTO transaction_logs (school_id, user_id, action, details) VALUES (:sid, :uid, 'added_income', :details)");
            $logStmt->execute([
                ':sid' => $school_id,
                ':uid' => $user_id,
                ':details' => "Added income: $title, Amount: $amount"
            ]);

            $_SESSION['success'] = "Income transaction added successfully.";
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
            <a href="index.php" class="text-gray-400 hover:text-blue-600 transition-colors">
                <i class="fa-solid fa-arrow-left text-lg"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Add New Income</h1>
                <p class="text-sm text-gray-500 mt-1">Record a new school income transaction.</p>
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
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Income Title *</label>
                        <input type="text" name="title" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500" placeholder="e.g. 10th Standard Admission Fees - Rahul">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Category *</label>
                        <select name="category_id" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Amount (₹) *</label>
                        <input type="number" step="0.01" name="amount" required class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-bold text-emerald-600" placeholder="0.00">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date *</label>
                        <input type="date" name="date" required value="<?php echo date('Y-m-d'); ?>" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Reference No / Txn ID</label>
                        <input type="text" name="reference_no" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 font-mono text-sm" placeholder="e.g. CHQ-100234">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Description / Notes</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500" placeholder="Additional details about this income..."></textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Receipt (Optional)</label>
                        <input type="file" name="receipt_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-gray-50 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors">
                        <p class="text-xs text-gray-500 mt-1">Allowed formats: JPG, PNG, PDF. Max size: 2MB.</p>
                    </div>
                </div>

            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                <a href="index.php" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 text-white rounded-lg font-medium hover:bg-emerald-700 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-check mr-2"></i> Save Income
                </button>
            </div>
        </form>

    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
