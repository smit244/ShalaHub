<?php
$page = 'homework';
$pageTitle = 'Homework History - Shalahub';
$topbarTitle = 'Homework History';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$history = [];

if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT h.*, s.subject_name, hs.status as submission_status, hs.marks_obtained, hs.teacher_remarks, hs.submitted_at, hs.id as submission_id
            FROM homework h 
            LEFT JOIN subjects s ON h.subject_id = s.id
            JOIN homework_submissions hs ON h.id = hs.homework_id AND hs.student_id = :student_id
            WHERE h.class_id = :class_id AND h.section_id = :section_id
            ORDER BY hs.submitted_at DESC
        ");
        $stmt->execute([':student_id' => $student_id, ':class_id' => $class_id, ':section_id' => $section_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8 bg-gray-50">
    <div class="mb-6">
        <a href="index.php" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 font-medium mb-4">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Homework
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Homework History</h1>
        <p class="text-gray-500 mt-1">Review all your past submissions and teacher feedback.</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <?php if (empty($history)): ?>
            <div class="p-12 text-center text-gray-500">
                <i class="fa-solid fa-folder-open text-4xl mb-3 text-gray-300"></i>
                <p>You haven't submitted any homework yet.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">`r`n<table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="bg-gray-50 text-gray-600 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Subject & Title</th>
                        <th class="px-6 py-4 font-semibold">Submitted On</th>
                        <th class="px-6 py-4 font-semibold">Status / Grade</th>
                        <th class="px-6 py-4 font-semibold">Remarks</th>
                        <th class="px-6 py-4 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($history as $item): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900"><?php echo htmlspecialchars($item['title']); ?></p>
                                <p class="text-xs text-indigo-600 font-medium mt-0.5 uppercase tracking-wider"><?php echo htmlspecialchars($item['subject_name']); ?></p>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                <?php echo date('M d, Y', strtotime($item['submitted_at'])); ?>
                                <span class="block text-xs text-gray-400"><?php echo date('h:i A', strtotime($item['submitted_at'])); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($item['submission_status'] === 'graded'): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">
                                        <i class="fa-solid fa-check mr-1.5"></i> Graded
                                    </span>
                                    <span class="block text-xs font-bold text-emerald-600 mt-1.5 ml-1"><?php echo floatval($item['marks_obtained']); ?> Marks</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                        <i class="fa-solid fa-clock mr-1.5"></i> Pending Review
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php if (!empty($item['teacher_remarks'])): ?>
                                    <p class="text-xs text-gray-600 truncate max-w-[200px]" title="<?php echo htmlspecialchars($item['teacher_remarks']); ?>">
                                        "<?php echo htmlspecialchars($item['teacher_remarks']); ?>"
                                    </p>
                                <?php else: ?>
                                    <span class="text-gray-400 italic text-xs">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="view.php?id=<?php echo $item['id']; ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-50 text-gray-600 hover:bg-indigo-50 hover:text-indigo-600 transition-colors" title="View Details">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>`r`n</div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

