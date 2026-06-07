<?php
$page = 'reports';
$pageTitle = 'Admission Report - Shalahub';
$topbarTitle = 'Admission Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$students = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.school_id = :sid ORDER BY s.id DESC LIMIT 50");
        $stmt->execute([':sid' => $school_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
                <h1 class="text-2xl font-bold text-gray-900">Admission Report</h1>
                <p class="text-sm text-gray-500 mt-1">Recent admissions and new student overview.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-user-plus text-indigo-500 mr-2"></i> Recently Admitted Students</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <th class="p-4">Student Name</th>
                            <th class="p-4">Admission No</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Mobile</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($students)): ?>
                            <tr><td colspan="5" class="p-8 text-center text-gray-400"><p>No recent admissions found.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $i => $s): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($s['admission_no'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($s['class_name'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($s['mobile'] ?? '-'); ?></td>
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
