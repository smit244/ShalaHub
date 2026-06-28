<?php
$page = 'exams';
$pageTitle = 'Exam List - Shalahub';
$topbarTitle = 'Exam Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Ensure exams table exists
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `exams` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `exam_name` varchar(255) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `is_published` tinyint(1) DEFAULT 0,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

$exams = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT e.*, eg.group_name FROM exams e LEFT JOIN exam_groups eg ON e.exam_group_id = eg.id WHERE e.school_id = :sid ORDER BY e.id DESC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching exams.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-7">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Exam List</h1>
                <p class="text-sm text-gray-400 mt-1">Manage all examinations and timetables for the current academic session.</p>
            </div>
            <div class="flex space-x-3">
                <a href="exam-groups.php" class="bg-white text-gray-700 border border-gray-200 px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-50 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-layer-group mr-2"></i> Manage Groups
                </a>
                <a href="create-exam.php" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20 flex items-center">
                    <i class="fa-solid fa-plus mr-2"></i> Create New Exam
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i>
                <span class="font-medium text-sm"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i>
                <span class="font-medium text-sm"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <!-- Exam List Table -->
        <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                            <th class="px-6 py-4 w-16 text-center">ID</th>
                            <th class="px-6 py-4">Exam Name</th>
                            <th class="px-6 py-4">Duration</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($exams)): ?>
                            <tr>
                                <td colspan="5" class="p-12 text-center">
                                    <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                        <i class="fa-solid fa-file-pen text-2xl text-gray-400"></i>
                                    </div>
                                    <p class="font-bold text-gray-700 text-lg mb-1">No exams found</p>
                                    <p class="text-sm text-gray-400">Get started by creating a new exam.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($exams as $exam): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors group">
                                    <td class="px-6 py-4 text-center text-xs font-semibold text-gray-400">#<?php echo $exam['id']; ?></td>
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-sm text-gray-800"><?php echo htmlspecialchars($exam['exam_name']); ?></p>
                                        <?php if (!empty($exam['group_name'])): ?>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-600">
                                                <i class="fa-solid fa-folder text-[9px] mr-1"></i><?php echo htmlspecialchars($exam['group_name']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center text-xs text-gray-500">
                                            <i class="fa-regular fa-calendar-days text-gray-400 mr-2"></i>
                                            <span><?php echo date('d M, Y', strtotime($exam['start_date'])); ?> <span class="mx-1 text-gray-300">-</span> <?php echo date('d M, Y', strtotime($exam['end_date'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-600">Published</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-600">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end space-x-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <a href="exam-subjects.php?exam_id=<?php echo $exam['id']; ?>" class="w-8 h-8 flex items-center justify-center text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors" title="Timetable & Subjects">
                                                <i class="fa-solid fa-calendar-check text-sm"></i>
                                            </a>
                                            <a href="edit-exam.php?id=<?php echo $exam['id']; ?>" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors" title="Edit Exam">
                                                <i class="fa-solid fa-pen text-sm"></i>
                                            </a>
                                            <a href="delete-exam.php?id=<?php echo $exam['id']; ?>" onclick="return confirm('Are you sure you want to delete this exam? All associated data will be lost.');" class="w-8 h-8 flex items-center justify-center text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Delete Exam">
                                                <i class="fa-solid fa-trash-can text-sm"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-5">
            <a href="marks-entry.php" class="panel p-5 rounded-2xl shadow-sm border border-gray-100 hover:-translate-y-1 hover:shadow-md transition-all flex items-center group">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-marker text-lg"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-gray-800">Enter Marks</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Record student scores</p>
                </div>
            </a>
            
            <a href="publish-result.php" class="panel p-5 rounded-2xl shadow-sm border border-gray-100 hover:-translate-y-1 hover:shadow-md transition-all flex items-center group">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-bullhorn text-lg"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-gray-800">Publish Results</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Make results visible</p>
                </div>
            </a>
            
            <a href="results.php" class="panel p-5 rounded-2xl shadow-sm border border-gray-100 hover:-translate-y-1 hover:shadow-md transition-all flex items-center group">
                <div class="w-12 h-12 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-chart-pie text-lg"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm text-gray-800">View Analytics</h3>
                    <p class="text-[11px] text-gray-400 mt-0.5">Analyze performance</p>
                </div>
            </a>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
