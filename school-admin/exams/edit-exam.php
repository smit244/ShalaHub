<?php
$page = 'exams';
$pageTitle = 'Edit Exam - Schoolos';
$topbarTitle = 'Edit Exam';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$database = new Database();
$conn = $database->getConnection();

$exam = null;

if ($conn) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $exam_name = $_POST['exam_name'] ?? '';
        $exam_group_id = !empty($_POST['exam_group_id']) ? $_POST['exam_group_id'] : null;
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';

        try {
            $query = "UPDATE exams SET exam_group_id = :egid, exam_name = :ename, start_date = :sdate, end_date = :edate WHERE id = :id AND school_id = :sid";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':egid' => $exam_group_id,
                ':ename' => $exam_name,
                ':sdate' => $start_date,
                ':edate' => $end_date,
                ':id' => $exam_id,
                ':sid' => $school_id
            ]);
            
            $_SESSION['message'] = "Exam '$exam_name' updated successfully!";
            echo "<script>window.location.href = 'exam-list.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Failed to update exam: " . $e->getMessage();
        }
    }

    // Fetch existing exam data
    try {
        $stmt = $conn->prepare("SELECT * FROM exams WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $exam_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$exam) {
            echo "<script>alert('Exam not found!'); window.location.href='exam-list.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        $error = "Failed to fetch exam data.";
    }
} else {
    $error = "Database connection failed.";
}

// Fetch Exam Groups
$exam_groups = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, group_name FROM exam_groups WHERE school_id = :sid ORDER BY group_name ASC");
        $stmt->execute([':sid' => $school_id]);
        $exam_groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-3xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="exam-list.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Edit Exam</h1>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i>
                <span class="font-medium text-sm"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($exam): ?>
        <div class="panel rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 bg-white flex items-center">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 mr-3">
                    <i class="fa-solid fa-pen-to-square text-sm"></i>
                </div>
                <h3 class="font-bold text-gray-900">Update Exam Details</h3>
            </div>
            
            <form method="POST" action="" class="p-6">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Exam Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="exam_name" value="<?php echo htmlspecialchars($exam['exam_name']); ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all form-input">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Exam Group</label>
                        <select name="exam_group_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all form-input">
                            <option value="">-- Select Group (Optional) --</option>
                            <?php foreach($exam_groups as $group): ?>
                                <option value="<?php echo $group['id']; ?>" <?php echo ($exam['exam_group_id'] == $group['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($group['group_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Start Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($exam['start_date']); ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all form-input">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">End Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($exam['end_date']); ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-all form-input">
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-gray-100 pt-6">
                    <a href="exam-list.php" class="bg-white border border-gray-200 text-gray-600 px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-50 transition-colors mr-3">
                        Cancel
                    </a>
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20 flex items-center">
                        <i class="fa-solid fa-check mr-2"></i> Update Exam
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
