<?php
$page = 'reports';
$pageTitle = 'Teacher Report - Shalahub';
$topbarTitle = 'Teacher Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$teachers = [];
$total_teachers = 0;
$active_count = 0;
$inactive_count = 0;

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT t.*, 
            (SELECT COUNT(*) FROM teacher_subjects ts WHERE ts.teacher_id = t.id) as subject_count
            FROM teachers t WHERE t.school_id = :sid ORDER BY t.first_name ASC");
        $stmt->execute([':sid' => $school_id]);
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_teachers = count($teachers);

        foreach ($teachers as $t) {
            if (($t['status'] ?? 'active') === 'active') $active_count++;
            else $inactive_count++;
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="mb-6">
            <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
            <h1 class="text-2xl font-bold text-gray-900">Teacher Report</h1>
            <p class="text-sm text-gray-500 mt-1">Staff listing, status, and subject assignment overview.</p>
        </div>

        <!-- Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Teachers</p>
                <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo $total_teachers; ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Active</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1"><?php echo $active_count; ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Inactive</p>
                <p class="text-3xl font-extrabold text-rose-500 mt-1"><?php echo $inactive_count; ?></p>
            </div>
        </div>

        <!-- Teacher Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-chalkboard-user text-emerald-500 mr-2"></i> All Teachers</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <th class="p-4">Name</th>
                            <th class="p-4">Email</th>
                            <th class="p-4">Phone</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Subject Assignments</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($teachers)): ?>
                            <tr><td colspan="6" class="p-8 text-center text-gray-400"><i class="fa-solid fa-chalkboard-user text-3xl mb-2 text-gray-300"></i><p>No teachers found.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $i => $t): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($t['email'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($t['phone'] ?? '-'); ?></td>
                                <td class="p-4 text-sm">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?php echo (($t['status'] ?? 'active') === 'active') ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'; ?>">
                                        <?php echo ucfirst($t['status'] ?? 'active'); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-sm">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 text-xs font-bold"><?php echo $t['subject_count']; ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
