<?php
$page = 'exams';
$pageTitle = 'Create Exam - Shalahub';
$topbarTitle = 'Create Exam';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exam_name = $_POST['exam_name'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    $database = new Database();
    $conn = $database->getConnection();

    if ($conn) {
        try {
            $query = "INSERT INTO exams (school_id, exam_name, start_date, end_date) VALUES (:sid, :ename, :sdate, :edate)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':sid' => $school_id,
                ':ename' => $exam_name,
                ':sdate' => $start_date,
                ':edate' => $end_date
            ]);
            
            $_SESSION['message'] = "Exam '$exam_name' created successfully!";
            echo "<script>window.location.href = 'exam-list.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Failed to create exam: " . $e->getMessage();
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
                <a href="exam-list.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Create New Exam</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50">
                <h3 class="font-bold text-gray-800"><i class="fa-solid fa-file-circle-plus text-blue-500 mr-2"></i> Exam Details</h3>
            </div>
            
            <form method="POST" action="" class="p-6">
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Exam Name *</label>
                    <input type="text" name="exam_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. Mid Term Examination 2023-24">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                        <input type="date" name="start_date" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date *</label>
                        <input type="date" name="end_date" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-gray-100 pt-6 mt-2">
                    <a href="exam-list.php" class="bg-white border border-gray-300 text-gray-700 px-6 py-2.5 rounded-lg font-medium hover:bg-gray-50 transition-colors mr-3">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2.5 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Exam
                    </button>
                </div>
            </form>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
