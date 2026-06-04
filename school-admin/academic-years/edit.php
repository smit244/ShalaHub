<?php
$page = 'academic-years';
$pageTitle = 'Edit Academic Year - Shalahub';
$topbarTitle = 'Edit Academic Year';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$year_id = $_GET['id'] ?? null;

if (!$year_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch existing data
$year = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM academic_years WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $year_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $year = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$year) {
            $_SESSION['error'] = "Academic year not found.";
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
    $year_name = trim($_POST['year_name'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if ($conn) {
        try {
            $query = "UPDATE academic_years SET year_name = :yname, start_date = :sdate, end_date = :edate, status = :status WHERE id = :id AND school_id = :sid";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':yname', $year_name);
            $stmt->bindParam(':sdate', $start_date);
            $stmt->bindParam(':edate', $end_date);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $year_id);
            $stmt->bindParam(':sid', $school_id);
            
            $stmt->execute();
            
            $_SESSION['success'] = "Academic Year updated successfully!";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error updating academic year: " . $e->getMessage();
        }
    } else {
        $error = "Database connection failed.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-3xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Academic Years</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Academic Year</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <form action="edit.php?id=<?php echo htmlspecialchars($year_id); ?>" method="POST" class="p-8">
                
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-pen-to-square text-blue-500 mr-2"></i> Update Details</h3>
                
                <div class="space-y-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Year Name *</label>
                        <input type="text" name="year_name" value="<?php echo htmlspecialchars($year['year_name']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                            <input type="date" name="start_date" value="<?php echo htmlspecialchars($year['start_date']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Date *</label>
                            <input type="date" name="end_date" value="<?php echo htmlspecialchars($year['end_date']); ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                            <option value="active" <?php echo $year['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $year['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t pt-6 mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Academic Year
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
