<?php
$page = 'finance_income';
$pageTitle = 'Income Management - Schoolos';
$topbarTitle = 'Manage Income (Avak)';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/topbar.php';
require_once __DIR__ . '/../../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    try {
        // Log the deletion
        $logStmt = $conn->prepare("INSERT INTO transaction_logs (school_id, user_id, action, details) VALUES (:sid, :uid, 'deleted_income', :details)");
        $logStmt->execute([
            ':sid' => $school_id,
            ':uid' => $_SESSION['user_id'] ?? 0,
            ':details' => "Deleted income transaction ID: " . $delete_id
        ]);

        $delStmt = $conn->prepare("DELETE FROM income_transactions WHERE id = :id AND school_id = :sid");
        $delStmt->execute([':id' => $delete_id, ':sid' => $school_id]);
        $_SESSION['success'] = "Income record deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting record.";
    }
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

// Filtering
$whereClause = "WHERE i.school_id = :sid";
$params = [':sid' => $school_id];

if (!empty($_GET['category'])) {
    $whereClause .= " AND i.category_id = :cat";
    $params[':cat'] = $_GET['category'];
}
if (!empty($_GET['from_date'])) {
    $whereClause .= " AND i.date >= :fdate";
    $params[':fdate'] = $_GET['from_date'];
}
if (!empty($_GET['to_date'])) {
    $whereClause .= " AND i.date <= :tdate";
    $params[':tdate'] = $_GET['to_date'];
}

$query = "
    SELECT i.*, c.name as category_name, u.name as created_by_name 
    FROM income_transactions i 
    LEFT JOIN income_categories c ON i.category_id = c.id 
    LEFT JOIN users u ON i.created_by = u.id 
    $whereClause 
    ORDER BY i.date DESC, i.id DESC
";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch categories for filter
$catStmt = $conn->prepare("SELECT id, name FROM income_categories WHERE school_id = :sid ORDER BY name");
$catStmt->execute([':sid' => $school_id]);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Income Transactions</h1>
                <p class="text-sm text-gray-500 mt-1">View and manage all school income (Avak).</p>
            </div>
            <div class="flex gap-3">
                <a href="../dashboard.php" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium shadow-sm hover:bg-gray-50 transition-colors">
                    Back to Dashboard
                </a>
                <a href="create.php" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm transition-colors flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Add Income
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded text-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded text-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form action="" method="GET" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Category</label>
                    <select name="category" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-48">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">From Date</label>
                    <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-40">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">To Date</label>
                    <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" class="px-3 py-2 border border-gray-200 rounded-lg text-sm w-40">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">Filter</button>
                    <a href="index.php" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-200">Clear</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">Title</th>
                            <th class="px-6 py-4">Category</th>
                            <th class="px-6 py-4 text-right">Amount (₹)</th>
                            <th class="px-6 py-4">Reference No</th>
                            <th class="px-6 py-4">Receipt</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm divide-y divide-gray-100">
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">No income transactions found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $tx): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 text-gray-900 font-medium whitespace-nowrap"><?php echo date('d M Y', strtotime($tx['date'])); ?></td>
                                    <td class="px-6 py-4 text-gray-700">
                                        <div class="font-medium text-gray-900"><?php echo htmlspecialchars($tx['title']); ?></div>
                                        <?php if (!empty($tx['description'])): ?>
                                            <div class="text-xs text-gray-500 truncate w-48" title="<?php echo htmlspecialchars($tx['description']); ?>"><?php echo htmlspecialchars($tx['description']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?php echo htmlspecialchars($tx['category_name']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-emerald-600">
                                        ₹<?php echo number_format($tx['amount'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 text-gray-500 text-xs font-mono">
                                        <?php echo htmlspecialchars($tx['reference_no'] ?? '-'); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if (!empty($tx['receipt_file'])): ?>
                                            <a href="/schoolos/uploads/school_<?php echo $school_id; ?>/finance/receipts/<?php echo htmlspecialchars($tx['receipt_file']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700" title="View Uploaded Receipt">
                                                <i class="fa-solid fa-file-invoice"></i>
                                            </a>
                                        <?php elseif (!empty($tx['reference_no']) && strpos($tx['reference_no'], 'REC-') === 0): ?>
                                            <a href="../../fees/view-receipt.php?id=<?php echo urlencode($tx['reference_no']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700" title="View System Receipt">
                                                <i class="fa-solid fa-file-invoice"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-300">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2">
                                        <form action="" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this income record?');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="delete_id" value="<?php echo $tx['id']; ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 transition-colors" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
