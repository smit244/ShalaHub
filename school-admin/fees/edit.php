<?php
$page = 'fees';
$pageTitle = 'Edit Fee - Shalahub';
$topbarTitle = 'Edit Fee Structure';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$school_id = $_SESSION['school_id'] ?? 0;
$fee_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$fee = null;
if ($conn && $fee_id) {
    $stmt = $conn->prepare("SELECT * FROM fee_structure WHERE id = :id AND school_id = :sid");
    $stmt->execute([':id' => $fee_id, ':sid' => $school_id]);
    $fee = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$fee) {
    echo "<script>alert('Fee not found.'); window.location.href='index.php';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $class_id = $_POST['class_id'] ?? null;
    $status = $_POST['status'] ?? 'active';
    $description = $_POST['description'] ?? '';

    if ($conn) {
        try {
            $query = "UPDATE fee_structure SET title = :title, amount = :amount, class_id = :class_id, status = :status, description = :description WHERE id = :id AND school_id = :sid";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':class_id', $class_id);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':id', $fee_id);
            $stmt->bindParam(':sid', $school_id);
            
            $stmt->execute();
            
            $_SESSION['success'] = "Fee structure updated successfully.";
            
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error updating fee: " . $e->getMessage();
        }
    } else {
        $error = "Database connection failed.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Fees</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Fee Structure</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="edit.php?id=<?php echo $fee_id; ?>" method="POST" class="p-8">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-indian-rupee-sign text-blue-500 mr-2"></i> Fee Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fee Title *</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($fee['title'] ?? ''); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Amount (₹) *</label>
                        <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($fee['amount'] ?? ''); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                        <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Classes</option>
                            <option value="1" <?php echo (($fee['class_id']??'') == '1') ? 'selected' : ''; ?>>Class 1</option>
                            <option value="2" <?php echo (($fee['class_id']??'') == '2') ? 'selected' : ''; ?>>Class 2</option>
                            <option value="3" <?php echo (($fee['class_id']??'') == '3') ? 'selected' : ''; ?>>Class 3</option>
                            <option value="4" <?php echo (($fee['class_id']??'') == '4') ? 'selected' : ''; ?>>Class 4</option>
                            <option value="5" <?php echo (($fee['class_id']??'') == '5') ? 'selected' : ''; ?>>Class 5</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" <?php echo (($fee['status']??'') == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (($fee['status']??'') == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($fee['description'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Fee
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
