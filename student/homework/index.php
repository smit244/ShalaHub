<?php
$page = 'homework';
$pageTitle = 'Homework - Schoolos';
$topbarTitle = 'My Homework';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$pendingHomework = [];
$completedHomework = [];

if ($conn) {
    try {
        // Fetch Pending Homework
        $stmt = $conn->prepare("
            SELECT h.*, s.subject_name 
            FROM homework h 
            LEFT JOIN subjects s ON h.subject_id = s.id
            LEFT JOIN homework_submissions hs ON h.id = hs.homework_id AND hs.student_id = :student_id
            WHERE h.class_id = :class_id AND (h.section_id = :section_id OR h.section_id IS NULL OR h.section_id = 0 OR h.section_id = '') AND hs.id IS NULL
            ORDER BY h.due_date ASC
        ");
        $stmt->execute([':student_id' => $student_id, ':class_id' => $class_id, ':section_id' => $section_id]);
        $pendingHomework = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch Completed Homework
        $stmt2 = $conn->prepare("
            SELECT h.*, s.subject_name, hs.status as submission_status, hs.marks_obtained, hs.submitted_at, hs.id as submission_id
            FROM homework h 
            LEFT JOIN subjects s ON h.subject_id = s.id
            JOIN homework_submissions hs ON h.id = hs.homework_id AND hs.student_id = :student_id
            WHERE h.class_id = :class_id AND (h.section_id = :section_id OR h.section_id IS NULL OR h.section_id = 0 OR h.section_id = '')
            ORDER BY hs.submitted_at DESC
        ");
        $stmt2->execute([':student_id' => $student_id, ':class_id' => $class_id, ':section_id' => $section_id]);
        $completedHomework = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {}
}

// Ensure the directory exists
$uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/homework_submissions/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8 bg-gray-50">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900">Homework</h1>
        <p class="text-gray-500 mt-1">View assigned homework and track your submissions.</p>
    </div>

    <!-- Tabs (Visual only, stacked layout) -->
    <div class="space-y-10">
        
        <!-- Pending Homework Section -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-800 flex items-center">
                    <i class="fa-regular fa-clock text-amber-500 mr-2"></i> Pending Homework
                    <span class="ml-3 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800"><?php echo count($pendingHomework); ?></span>
                </h2>
            </div>
            
            <?php if (empty($pendingHomework)): ?>
                <div class="glass-card rounded-2xl p-8 text-center bg-white border border-gray-100">
                    <div class="w-16 h-16 bg-green-100 text-green-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800">All caught up!</h3>
                    <p class="text-gray-500 mt-1">You have no pending homework tasks.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($pendingHomework as $hw): 
                        $dueDate = strtotime($hw['due_date']);
                        $isOverdue = $dueDate < strtotime('today');
                    ?>
                        <div class="glass-card bg-white rounded-2xl p-5 border border-gray-100 shadow-sm hover:shadow-md transition-all flex flex-col h-full">
                            <div class="flex justify-between items-start mb-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 uppercase tracking-wider">
                                    <?php echo htmlspecialchars($hw['subject_name']); ?>
                                </span>
                                <?php if ($isOverdue): ?>
                                    <span class="text-xs font-bold text-red-600 bg-red-50 px-2 py-1 rounded">Overdue</span>
                                <?php else: ?>
                                    <span class="text-xs font-medium text-gray-500">Due: <?php echo date('M d', $dueDate); ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-base font-bold text-gray-900 mb-2 line-clamp-2"><?php echo htmlspecialchars($hw['title']); ?></h3>
                            <p class="text-sm text-gray-500 mb-4 line-clamp-3 flex-grow"><?php echo strip_tags($hw['description']); ?></p>
                            <div class="pt-4 border-t border-gray-100 mt-auto">
                                <a href="view.php?id=<?php echo $hw['id']; ?>" class="block w-full text-center bg-indigo-600 text-white py-2 rounded-xl text-sm font-medium hover:bg-indigo-700 transition-colors">
                                    View & Submit
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Completed Homework Section -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-800 flex items-center">
                    <i class="fa-solid fa-check-circle text-emerald-500 mr-2"></i> Submitted Homework
                    <span class="ml-3 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800"><?php echo count($completedHomework); ?></span>
                </h2>
                <a href="history.php" class="text-sm text-indigo-600 font-medium hover:underline">View History</a>
            </div>

            <?php if (empty($completedHomework)): ?>
                <div class="glass-card rounded-2xl p-8 text-center bg-white border border-gray-100">
                    <p class="text-gray-500">You haven't submitted any homework yet.</p>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
<table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-6 py-4 font-semibold">Subject & Title</th>
                                <th class="px-6 py-4 font-semibold">Submitted Date</th>
                                <th class="px-6 py-4 font-semibold">Status</th>
                                <th class="px-6 py-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach (array_slice($completedHomework, 0, 5) as $hw): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-gray-900"><?php echo htmlspecialchars($hw['title']); ?></p>
                                        <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($hw['subject_name']); ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        <?php echo date('M d, Y', strtotime($hw['submitted_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($hw['submission_status'] === 'graded'): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Graded (<?php echo floatval($hw['marks_obtained']); ?> marks)
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                Pending Review
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="view.php?id=<?php echo $hw['id']; ?>" class="text-indigo-600 hover:text-indigo-900 font-medium text-sm">Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
</div>
                    <?php if(count($completedHomework) > 5): ?>
                    <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 text-center">
                        <a href="history.php" class="text-sm text-gray-600 hover:text-gray-900 font-medium">View all <?php echo count($completedHomework); ?> submissions</a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


