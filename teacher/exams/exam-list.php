<?php
$page = 'exams';
$pageTitle = 'Exam List - ShalaHub';
$topbarTitle = 'Examinations';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$exams = [];
if ($conn) {
    // Ensure is_published column exists
    try {
        $col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
        }
    } catch (PDOException $e) {}

    try {
        // Fetch all exams for the school
        $stmt = $conn->prepare("SELECT * FROM exams WHERE school_id = :sid ORDER BY id DESC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching exams.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <h1 class="text-2xl font-bold text-gray-900">Examinations</h1>
        <p class="text-sm text-gray-500 mt-1">View the school examination schedule and enter marks for your subjects.</p>
    </div>

    <!-- Quick Links -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 fade-up fade-up-1">
        <a href="marks-entry.php" class="panel p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md hover:-translate-y-1 transition-all flex items-center group bg-white">
            <div class="w-14 h-14 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center mr-5 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-pen-to-square text-xl"></i>
            </div>
            <div>
                <h3 class="font-bold text-lg text-gray-900">Enter Student Marks</h3>
                <p class="text-sm text-gray-500 mt-0.5">Record grades for the subjects you teach</p>
            </div>
        </a>
        
        <a href="class-results.php" class="panel p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md hover:-translate-y-1 transition-all flex items-center group bg-white">
            <div class="w-14 h-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mr-5 group-hover:scale-110 transition-transform">
                <i class="fa-solid fa-chart-line text-xl"></i>
            </div>
            <div>
                <h3 class="font-bold text-lg text-gray-900">Class Performance</h3>
                <p class="text-sm text-gray-500 mt-0.5">View overall results for your assigned class</p>
            </div>
        </a>
    </div>

    <!-- Exam List -->
    <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden bg-white fade-up fade-up-2">
        <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
            <h3 class="font-bold text-gray-800">School Examinations</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-white border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                        <th class="px-6 py-4">Exam Name</th>
                        <th class="px-6 py-4">Duration</th>
                        <th class="px-6 py-4 text-center">Result Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($exams)): ?>
                        <tr>
                            <td colspan="3" class="p-12 text-center">
                                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                    <i class="fa-solid fa-calendar-xmark text-2xl text-gray-400"></i>
                                </div>
                                <p class="font-bold text-gray-700 text-lg mb-1">No upcoming exams</p>
                                <p class="text-sm text-gray-400">The school administration has not scheduled any exams yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($exams as $exam): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-sm text-gray-900"><?php echo htmlspecialchars($exam['exam_name']); ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center text-sm text-gray-600 font-medium">
                                        <i class="fa-regular fa-calendar text-indigo-400 mr-2"></i>
                                        <span><?php echo date('M d, Y', strtotime($exam['start_date'])); ?> <span class="mx-1 text-gray-400">-</span> <?php echo date('M d, Y', strtotime($exam['end_date'])); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                            Published
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">
                                            Draft / Grading
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
