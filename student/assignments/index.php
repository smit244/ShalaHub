<?php
$page = 'assignments';
$pageTitle = 'Assignments - SchoolOS';
$topbarTitle = 'My Assignments';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$student_profile_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$assignments = [];

if ($conn && $student_profile_id && $class_id) {
    $query = "SELECT a.*, sub.subject_name, tch.first_name, tch.last_name, s.status as sub_status, s.marks_obtained, s.submitted_at
              FROM assignments a
              LEFT JOIN subjects sub ON a.subject_id = sub.id
              LEFT JOIN teachers tch ON a.teacher_id = tch.id
              LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = :stid
              WHERE a.class_id = :cid AND (a.section_id = :secid OR a.section_id IS NULL OR a.section_id = 0 OR a.section_id = '') AND a.school_id = :sid AND a.status = 'Published'
              ORDER BY a.due_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([
        ':stid' => $student_profile_id,
        ':cid' => $class_id,
        ':secid' => $section_id,
        ':sid' => $school_id
    ]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <h1 class="text-2xl font-bold text-gray-900">My Assignments</h1>
        <p class="text-sm text-gray-500 mt-1">View and submit your homework and projects.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-up fade-up-1">
        <?php if (empty($assignments)): ?>
            <div class="col-span-full py-12 text-center bg-white rounded-2xl shadow-sm border border-gray-100">
                <div class="w-16 h-16 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-check-double text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">All Caught Up!</h3>
                <p class="text-sm text-gray-500 mt-1">You have no active assignments right now.</p>
            </div>
        <?php else: ?>
            <?php foreach($assignments as $a): ?>
            <?php 
                $is_due_soon = (strtotime($a['due_date']) - time() < 86400 * 2) && !$a['sub_status']; 
                $status_bg = 'bg-gray-100 text-gray-600';
                $status_txt = 'Pending';
                
                if ($a['sub_status'] === 'Evaluated') {
                    $status_bg = 'bg-emerald-100 text-emerald-700';
                    $status_txt = 'Evaluated';
                } elseif ($a['sub_status'] === 'Submitted') {
                    $status_bg = 'bg-blue-100 text-blue-700';
                    $status_txt = 'Submitted';
                } elseif (strtotime($a['due_date']) < time()) {
                    $status_bg = 'bg-rose-100 text-rose-700';
                    $status_txt = 'Overdue';
                } elseif ($is_due_soon) {
                    $status_bg = 'bg-amber-100 text-amber-700';
                    $status_txt = 'Due Soon';
                }
            ?>
            <div class="panel p-0 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all group border <?php echo ($is_due_soon) ? 'border-amber-200' : 'border-gray-100'; ?> flex flex-col bg-white">
                <div class="p-6 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border border-transparent <?php echo $status_bg; ?>">
                            <?php echo $status_txt; ?>
                        </span>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider bg-gray-50 px-2 py-1 rounded">
                            <?php echo htmlspecialchars($a['type']); ?>
                        </span>
                    </div>
                    
                    <h3 class="text-lg font-bold text-gray-900 mb-1 line-clamp-2">
                        <?php echo htmlspecialchars($a['title']); ?>
                    </h3>
                    
                    <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                        <span class="font-semibold text-blue-600"><?php echo htmlspecialchars($a['subject_name']); ?></span>
                        <span>&bull;</span>
                        <span><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></span>
                    </div>
                    
                    <div class="space-y-2 mt-auto">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500"><i class="fa-regular fa-calendar-xmark w-5"></i> Due:</span>
                            <span class="font-medium <?php echo ($is_due_soon) ? 'text-amber-600' : 'text-gray-900'; ?>">
                                <?php echo date('M d, Y h:i A', strtotime($a['due_date'])); ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500"><i class="fa-solid fa-award w-5"></i> Marks:</span>
                            <?php if ($a['sub_status'] === 'Evaluated'): ?>
                                <span class="font-bold text-emerald-600"><?php echo $a['marks_obtained']; ?> / <?php echo $a['total_marks']; ?></span>
                            <?php else: ?>
                                <span class="font-medium text-gray-900"><?php echo $a['total_marks']; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 text-center">
                    <a href="view.php?id=<?php echo $a['id']; ?>" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors w-full justify-center">
                        <?php echo ($a['sub_status']) ? 'View Submission' : 'View & Submit'; ?> <i class="fa-solid fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
