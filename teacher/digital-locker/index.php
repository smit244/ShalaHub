<?php
$page = 'digital-locker';
$pageTitle = 'Digital Locker - ShalaHub';
$topbarTitle = 'Digital Locker';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$database = new Database();
$conn = $database->getConnection();

// Fetch all active students in the teacher's classes
$students = [];
if ($conn && $teacher_id) {
    try {
        $query = "SELECT s.id, s.admission_no, s.first_name, s.last_name, s.roll_no, c.class_name, sec.section_name 
                  FROM students s 
                  LEFT JOIN classes c ON s.class_id = c.id 
                  LEFT JOIN sections sec ON s.section_id = sec.id 
                  WHERE s.school_id = :school_id AND s.status = 'active'
                  AND s.class_id IN (
                      SELECT class_id FROM teacher_subjects WHERE teacher_id = :teacher_id
                  )
                  ORDER BY c.class_name, sec.section_name, s.first_name";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':school_id', $school_id);
        $stmt->bindParam(':teacher_id', $teacher_id);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 md:p-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 mb-1">🗄️ Digital Locker</h1>
            <p class="text-sm text-gray-500">Access and manage student documents, certificates, and report cards.</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden fade-up fade-up-1">
        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gray-50/50">
            <h2 class="text-lg font-bold text-gray-800">Select Student</h2>
            <div class="relative max-w-md w-full sm:w-auto">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="searchInput" placeholder="Search by name, admission no, or class..." class="pl-10 pr-4 py-2 w-full border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="studentTable">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-100">
                        <th class="py-4 px-6 font-semibold text-sm text-gray-500 uppercase tracking-wider">Admission No</th>
                        <th class="py-4 px-6 font-semibold text-sm text-gray-500 uppercase tracking-wider">Student Name</th>
                        <th class="py-4 px-6 font-semibold text-sm text-gray-500 uppercase tracking-wider">Class & Section</th>
                        <th class="py-4 px-6 font-semibold text-sm text-gray-500 uppercase tracking-wider text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (count($students) > 0): ?>
                        <?php foreach ($students as $student): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="py-4 px-6 text-sm text-gray-600 font-medium"><?php echo htmlspecialchars($student['admission_no']); ?></td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs mr-3 flex-shrink-0">
                                            <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                                            <p class="text-xs text-gray-500">Roll: <?php echo htmlspecialchars($student['roll_no'] ?: '-'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        <?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?> 
                                        <?php echo $student['section_name'] ? ' - ' . htmlspecialchars($student['section_name']) : ''; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <a href="view.php?student_id=<?php echo $student['id']; ?>" class="inline-flex items-center text-indigo-600 hover:text-indigo-800 font-medium text-sm transition-colors bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg">
                                        <i class="fa-solid fa-folder-open mr-1.5"></i> Open Locker
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="py-12 text-center text-gray-500 text-sm">
                                <i class="fa-solid fa-inbox text-4xl mb-3 text-gray-300 block"></i>
                                No active students found in this school.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll('#studentTable tbody tr');
        
        rows.forEach(row => {
            if (row.cells.length > 1) {
                let text = row.innerText.toLowerCase();
                if (text.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
