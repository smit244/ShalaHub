<?php
$page = 'classes';
$pageTitle = 'Edit Class - Shalahub';
$topbarTitle = 'Edit Class';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_GET['id'] ?? null;

if (!$class_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch existing data
$class = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM classes WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $class = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$class) {
            $_SESSION['error'] = "Class not found.";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        echo "<script>window.location.href = 'index.php';</script>";
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = trim($_POST['class_name'] ?? '');

    if ($conn && !empty($class_name)) {
        try {
            $query = "UPDATE classes SET class_name = :cname WHERE id = :id AND school_id = :sid";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':cname', $class_name);
            $stmt->bindParam(':id', $class_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            
            $_SESSION['success'] = "Class updated successfully!";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error updating class: " . $e->getMessage();
        }
    } else {
        $error = "Database connection failed or class name is empty.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-3xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Classes</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Class</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="edit.php?id=<?php echo htmlspecialchars($class_id); ?>" method="POST" class="p-8">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-pen-to-square text-blue-500 mr-2"></i> Update Details</h3>
                
                <div class="space-y-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class Name *</label>
                        <input type="text" name="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
