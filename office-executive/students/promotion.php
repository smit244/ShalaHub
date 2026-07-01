<?php
$page = 'students';
$pageTitle = 'Student Promotion - Schoolos';
$topbarTitle = 'Bulk Promote Students';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$students = [];
$from_class = $_GET['from_class'] ?? '';
$to_class = $_GET['to_class'] ?? '';

// Fetch students for the selected class if submitted via GET
if ($from_class && $conn) {
    try {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, admission_no, roll_no FROM students WHERE school_id = :sid AND class_id = :class_id AND status = 'active' ORDER BY first_name ASC");
        $stmt->execute([':sid' => $school_id, ':class_id' => $from_class]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Handle Promotion POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promote'])) {
    $to_class_post = $_POST['to_class'] ?? '';
    $student_ids = $_POST['student_ids'] ?? [];

    if ($to_class_post && !empty($student_ids) && $conn) {
        try {
            $conn->beginTransaction();
            $updateStmt = $conn->prepare("UPDATE students SET class_id = :to_class WHERE id = :id AND school_id = :sid");
            
            $promotedCount = 0;
            foreach ($student_ids as $id) {
                $updateStmt->execute([
                    ':to_class' => $to_class_post,
                    ':id' => $id,
                    ':sid' => $school_id
                ]);
                $promotedCount++;
            }
            $conn->commit();
            $_SESSION['success'] = "Successfully promoted $promotedCount students to Class $to_class_post.";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        } catch (PDOException $e) {
            $conn->rollBack();
            $_SESSION['error'] = "Error promoting students.";
        }
    } else {
        $_SESSION['error'] = "Please select target class and at least one student.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-5xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Students</a>
                <h1 class="text-2xl font-bold text-gray-900">Student Promotion</h1>
                <p class="text-sm text-gray-500 mt-1">Promote students from one class to another for the new academic year.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Selection Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <form action="promotion.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="w-full md:w-1/3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Promote From Class</label>
                    <select name="from_class" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <option value="">Select Class</option>
                        <option value="1" <?php echo $from_class == '1' ? 'selected' : ''; ?>>Class 1</option>
                        <option value="2" <?php echo $from_class == '2' ? 'selected' : ''; ?>>Class 2</option>
                        <option value="3" <?php echo $from_class == '3' ? 'selected' : ''; ?>>Class 3</option>
                        <option value="4" <?php echo $from_class == '4' ? 'selected' : ''; ?>>Class 4</option>
                        <option value="5" <?php echo $from_class == '5' ? 'selected' : ''; ?>>Class 5</option>
                    </select>
                </div>
                <div class="w-full md:w-1/3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Promote To Class</label>
                    <select name="to_class" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                        <option value="">Select Class</option>
                        <option value="1" <?php echo $to_class == '1' ? 'selected' : ''; ?>>Class 1</option>
                        <option value="2" <?php echo $to_class == '2' ? 'selected' : ''; ?>>Class 2</option>
                        <option value="3" <?php echo $to_class == '3' ? 'selected' : ''; ?>>Class 3</option>
                        <option value="4" <?php echo $to_class == '4' ? 'selected' : ''; ?>>Class 4</option>
                        <option value="5" <?php echo $to_class == '5' ? 'selected' : ''; ?>>Class 5</option>
                        <option value="6" <?php echo $to_class == '6' ? 'selected' : ''; ?>>Class 6</option>
                    </select>
                </div>
                <div class="w-full md:w-1/3">
                    <button type="submit" class="w-full bg-gray-800 text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-900 transition-colors shadow-sm">
                        <i class="fa-solid fa-magnifying-glass mr-2"></i> Fetch Students
                    </button>
                </div>
            </form>
        </div>

        <!-- Student List for Promotion -->
        <?php if ($from_class): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800">Students in Class <?php echo htmlspecialchars($from_class); ?></h3>
                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded font-medium"><?php echo count($students); ?> Students found</span>
                </div>
                
                <form action="promotion.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="to_class" value="<?php echo htmlspecialchars($to_class); ?>">
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                    <th class="p-4 w-12 text-center">
                                        <input type="checkbox" id="selectAll" class="rounded text-blue-600 focus:ring-blue-500 w-4 h-4 cursor-pointer">
                                    </th>
                                    <th class="p-4">Adm. No</th>
                                    <th class="p-4">Student Name</th>
                                    <th class="p-4">Roll No</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="4" class="p-8 text-center text-gray-500">No active students found in this class.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $student): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="p-4 text-center">
                                                <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" class="student-checkbox rounded text-blue-600 focus:ring-blue-500 w-4 h-4 cursor-pointer">
                                            </td>
                                            <td class="p-4 font-mono text-sm text-gray-600"><?php echo htmlspecialchars($student['admission_no']); ?></td>
                                            <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                            <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (!empty($students)): ?>
                        <div class="p-4 border-t border-gray-100 bg-gray-50 flex justify-end">
                            <button type="submit" name="promote" onclick="return confirm('Are you sure you want to promote the selected students to Class <?php echo htmlspecialchars($to_class); ?>?');" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center disabled:opacity-50" <?php echo empty($to_class) ? 'disabled' : ''; ?>>
                                <i class="fa-solid fa-angles-up mr-2"></i> Promote Selected Students
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>

    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
