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
        $stmt = $conn->prepare("SELECT * FROM exams WHERE school_id = :sid ORDER BY id DESC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching exams.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Exam List</h1>
                <p class="text-sm text-gray-500 mt-1">Manage all examinations for the current academic session.</p>
            </div>
            <a href="create-exam.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Create New Exam
            </a>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check mr-2"></i>
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Exam List Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4 w-16 text-center">ID</th>
                            <th class="p-4">Exam Name</th>
                            <th class="p-4">Duration</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($exams)): ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-500">
                                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                        <i class="fa-solid fa-file-pen text-2xl text-gray-400"></i>
                                    </div>
                                    <p class="font-medium text-gray-600">No exams found</p>
                                    <p class="text-sm mt-1">Get started by creating a new exam.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($exams as $exam): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="p-4 text-center text-sm text-gray-500">#<?php echo $exam['id']; ?></td>
                                    <td class="p-4">
                                        <p class="font-bold text-gray-900"><?php echo htmlspecialchars($exam['exam_name']); ?></p>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center text-sm text-gray-600">
                                            <i class="fa-regular fa-calendar-days text-gray-400 mr-2"></i>
                                            <span><?php echo date('d M, Y', strtotime($exam['start_date'])); ?> <span class="mx-1 text-gray-300">-</span> <?php echo date('d M, Y', strtotime($exam['end_date'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 text-center">
                                        <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Published</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-right">
                                        <div class="flex items-center justify-end space-x-2">
                                            <a href="exam-subjects.php?exam_id=<?php echo $exam['id']; ?>" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Manage Subjects">
                                                <i class="fa-solid fa-book-open"></i>
                                            </a>
                                            <a href="edit-exam.php?id=<?php echo $exam['id']; ?>" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit Exam">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            <a href="delete-exam.php?id=<?php echo $exam['id']; ?>" onclick="return confirm('Are you sure you want to delete this exam? All associated data will be lost.');" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete Exam">
                                                <i class="fa-solid fa-trash-can"></i>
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
        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="marks-entry.php" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex items-center group">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center mr-4 group-hover:bg-indigo-100 transition-colors">
                    <i class="fa-solid fa-marker"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 group-hover:text-indigo-600 transition-colors">Enter Marks</h3>
                    <p class="text-xs text-gray-500">Record student scores</p>
                </div>
            </a>
            
            <a href="publish-result.php" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex items-center group">
                <div class="w-10 h-10 rounded-lg bg-green-50 text-green-600 flex items-center justify-center mr-4 group-hover:bg-green-100 transition-colors">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 group-hover:text-green-600 transition-colors">Publish Results</h3>
                    <p class="text-xs text-gray-500">Make results visible</p>
                </div>
            </a>
            
            <a href="results.php" class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow flex items-center group">
                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mr-4 group-hover:bg-blue-100 transition-colors">
                    <i class="fa-solid fa-square-poll-vertical"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800 group-hover:text-blue-600 transition-colors">View Analytics</h3>
                    <p class="text-xs text-gray-500">Analyze performance</p>
                </div>
            </a>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
