<?php
$page = 'classes';
$pageTitle = 'Add Class - Shalahub';
$topbarTitle = 'Add Class';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $conn = $database->getConnection();
    
    $class_name = trim($_POST['class_name'] ?? '');

    if ($conn && !empty($class_name)) {
        try {
            $query = "INSERT INTO classes (school_id, class_name) VALUES (:sid, :cname)";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':cname', $class_name);
            $stmt->execute();
            
            $_SESSION['success'] = "Class '{$class_name}' added successfully!";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error adding class: " . $e->getMessage();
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
                <h1 class="text-2xl font-bold text-gray-900">Add Class</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="create.php" method="POST" class="p-8">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-layer-group text-blue-500 mr-2"></i> Class Details</h3>
                
                <div class="space-y-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Class Name *</label>
                        <input type="text" name="class_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. Class 1">
                        <p class="text-xs text-gray-500 mt-1">Provide a name or number for the class (e.g., Nursery, KG, Class 10).</p>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="reset" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Reset Form
                    </button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Class
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
