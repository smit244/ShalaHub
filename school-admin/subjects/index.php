<?php
$page = 'subjects';
$pageTitle = 'Subjects Management - SchoolOS';
$topbarTitle = 'Subjects';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

// Create table if not exists
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `subjects` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `subject_name` varchar(255) NOT NULL,
            `subject_code` varchar(50) DEFAULT NULL,
            `subject_type` enum('Theory','Practical') DEFAULT 'Theory',
            `status` enum('active','inactive') DEFAULT 'active',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

$subjects = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM subjects WHERE school_id = :sid ORDER BY id DESC");
        $stmt->execute([':sid' => $school_id]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Failed to load subjects.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Manage Subjects</h1>
            <p class="text-sm text-gray-500 mt-1">Add, edit, and manage academic subjects for your school.</p>
        </div>
        <a href="create.php" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors">
            <i class="fa-solid fa-plus mr-2"></i> Add New Subject
        </a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-emerald-800"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
        </div>
    </div>
    <?php unset($_SESSION['message']); endif; ?>

    <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden bg-white fade-up fade-up-1">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                        <th class="px-6 py-4">Subject Name</th>
                        <th class="px-6 py-4">Subject Code</th>
                        <th class="px-6 py-4">Type</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="5" class="p-12 text-center">
                                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                    <i class="fa-solid fa-book text-2xl text-gray-400"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 mb-1">No Subjects Found</h3>
                                <p class="text-sm text-gray-500">You haven't added any subjects yet. Click "Add New Subject" to begin.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subjects as $sub): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors group">
                                <td class="px-6 py-4 font-bold text-sm text-gray-900">
                                    <?php echo htmlspecialchars($sub['subject_name']); ?>
                                </td>
                                <td class="px-6 py-4 font-medium text-sm text-gray-600 uppercase">
                                    <?php echo htmlspecialchars($sub['subject_code']); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($sub['subject_type'] ?? 'Theory'); ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if (($sub['status'] ?? 'active') === 'active'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider">Active</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <a href="edit.php?id=<?php echo $sub['id']; ?>" class="w-8 h-8 rounded-lg flex items-center justify-center bg-gray-100 text-gray-600 hover:bg-indigo-100 hover:text-indigo-600 transition-colors" title="Edit">
                                            <i class="fa-solid fa-pen text-sm"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $sub['id']; ?>" class="w-8 h-8 rounded-lg flex items-center justify-center bg-gray-100 text-gray-600 hover:bg-rose-100 hover:text-rose-600 transition-colors" title="Delete" onclick="return confirm('Are you sure you want to delete this subject?');">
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
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
