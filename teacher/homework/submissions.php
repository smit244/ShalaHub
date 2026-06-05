<?php
$page = 'homework';
$pageTitle = 'Homework Submissions - Teacher Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$homework_id = $_GET['id'] ?? 0;

$homework = null;
$students = [];

if ($conn && $homework_id) {
    try {
        // Get homework details
        $stmt = $conn->prepare("SELECT h.*, c.class_name, s.section_name, sub.subject_name 
                                FROM homework h 
                                JOIN classes c ON h.class_id = c.id 
                                LEFT JOIN sections s ON h.section_id = s.id 
                                JOIN subjects sub ON h.subject_id = sub.id 
                                WHERE h.id = :id AND h.teacher_id = :tid");
        $stmt->bindParam(':id', $homework_id);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($homework) {
            // Get all students in that class/section
            $query = "SELECT id, admission_no, first_name, last_name, roll_no 
                      FROM students WHERE class_id = :cid AND status = 'active'";
            if (!empty($homework['section_id'])) {
                $query .= " AND section_id = :sid";
            }
            $query .= " ORDER BY first_name ASC";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':cid', $homework['class_id']);
            if (!empty($homework['section_id'])) {
                $stmt->bindParam(':sid', $homework['section_id']);
            }
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch(PDOException $e) {}
}

if (!$homework) {
    echo "<script>alert('Homework not found.'); window.location.href='index.php';</script>";
    exit;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="flex items-center justify-between mb-7 fade-up">
        <div class="flex items-center gap-3">
            <a href="index.php" class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Submissions</h1>
                <p class="text-sm text-gray-400 mt-1"><?php echo htmlspecialchars($homework['title']); ?> - <?php echo htmlspecialchars($homework['subject_name']); ?></p>
            </div>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-xl mb-6 flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-info mt-1"></i>
        <div>
            <p class="text-sm font-medium">Digital Submissions Note</p>
            <p class="text-xs mt-0.5 opacity-80">Currently, ShalaHub tracks offline homework assignments. Use the student list below to track offline submissions. Digital file uploads for students will be enabled in future updates.</p>
        </div>
    </div>

    <!-- Homework Summary -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 fade-up fade-up-1">
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0 text-indigo-500">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Assigned To</p>
                <p class="text-sm font-semibold text-gray-800">Class <?php echo htmlspecialchars($homework['class_name'] . ($homework['section_name'] ? ' - '.$homework['section_name'] : '')); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0 text-emerald-500">
                <i class="fa-regular fa-calendar-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Due Date</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo date('M d, Y', strtotime($homework['due_date'])); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-amber-50 flex items-center justify-center flex-shrink-0 text-amber-500">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Total Students</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo count($students); ?></p>
            </div>
        </div>
        <div class="panel p-4 flex items-center gap-4">
            <div class="w-10 h-10 rounded-lg bg-cyan-50 flex items-center justify-center flex-shrink-0 text-cyan-500">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase">Status</p>
                <p class="text-sm font-semibold text-gray-800"><?php echo (strtotime($homework['due_date']) >= time()) ? 'Active' : 'Past Due'; ?></p>
            </div>
        </div>
    </div>

    <!-- Student List -->
    <div class="panel overflow-hidden fade-up fade-up-2">
        <div class="px-5 py-4 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <h3 class="text-sm font-bold text-gray-800">Student Roster</h3>
            <button class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                Print List
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-4 text-left">Roll No</th>
                        <th class="px-6 py-4 text-left">Student Name</th>
                        <th class="px-6 py-4 text-left">Adm No</th>
                        <th class="px-6 py-4 text-left">Status</th>
                        <th class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (!empty($students)): ?>
                        <?php foreach($students as $idx => $stu): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-3">
                                <span class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($stu['roll_no'] ?: '-'); ?></span>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                        <?php echo strtoupper(substr($stu['first_name'],0,1)); ?>
                                    </div>
                                    <span class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($stu['first_name'] . ' ' . $stu['last_name']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-500">
                                <?php echo htmlspecialchars($stu['admission_no']); ?>
                            </td>
                            <td class="px-6 py-3">
                                <select class="text-xs font-semibold px-2 py-1 rounded-md border border-gray-200 focus:outline-none focus:border-indigo-500 bg-white">
                                    <option value="pending">Pending</option>
                                    <option value="submitted">Submitted Offline</option>
                                    <option value="checked">Checked</option>
                                </select>
                            </td>
                            <td class="px-6 py-3 text-right">
                                <button class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 inline-flex items-center justify-center transition-colors" title="Mark as Checked">
                                    <i class="fa-solid fa-check text-sm"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">
                                No students found in this class.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
