<?php
$page = 'assignments';
$pageTitle = 'Assignments - SchoolOS';
$topbarTitle = 'Assignment Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$assignments = [];

if ($conn) {
    $query = "SELECT a.*, sub.subject_name, c.class_name, sec.section_name,
              (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) as submissions,
              (SELECT COUNT(*) FROM students st WHERE st.class_id = a.class_id AND st.section_id = a.section_id) as total_students
              FROM assignments a
              LEFT JOIN subjects sub ON a.subject_id = sub.id
              LEFT JOIN classes c ON a.class_id = c.id
              LEFT JOIN sections sec ON a.section_id = sec.id
              WHERE a.teacher_id = :tid AND a.school_id = :sid
              ORDER BY a.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([':tid' => $teacher_id, ':sid' => $school_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatusBadge($status) {
    if ($status === 'Published') return 'bg-emerald-100 text-emerald-700 border-emerald-200';
    if ($status === 'Draft') return 'bg-gray-100 text-gray-700 border-gray-200';
    if ($status === 'Scheduled') return 'bg-amber-100 text-amber-700 border-amber-200';
    return 'bg-indigo-100 text-indigo-700 border-indigo-200';
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Assignments</h1>
            <p class="text-sm text-gray-500 mt-1">Manage homework, projects, and activities</p>
        </div>
        <div>
            <a href="create.php" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-all flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Create Assignment
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-emerald-800">Success</h4>
            <p class="text-xs text-emerald-600 mt-1"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Assignment Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-up fade-up-2">
        <?php if (empty($assignments)): ?>
            <div class="col-span-full py-12 text-center bg-white rounded-2xl shadow-sm border border-gray-100">
                <div class="w-16 h-16 bg-indigo-50 text-indigo-500 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-file-pen text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">No Assignments Yet</h3>
                <p class="text-sm text-gray-500 mt-1 mb-6">You haven't created any assignments for your classes.</p>
                <a href="create.php" class="inline-flex items-center px-4 py-2 bg-indigo-50 text-indigo-700 font-bold text-sm rounded-lg hover:bg-indigo-100 transition-colors">
                    <i class="fa-solid fa-plus mr-2"></i> Create Your First Assignment
                </a>
            </div>
        <?php else: ?>
            <?php foreach($assignments as $assignment): ?>
            <div class="panel p-0 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all group border border-gray-100 flex flex-col bg-white">
                
                <div class="p-6 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border <?php echo getStatusBadge($assignment['status']); ?>">
                            <?php if($assignment['status'] == 'Scheduled') echo '<i class="fa-regular fa-clock mr-1"></i>'; ?>
                            <?php echo htmlspecialchars($assignment['status']); ?>
                        </span>
                        <span class="text-xs font-bold text-gray-400 uppercase tracking-wider bg-gray-50 px-2 py-1 rounded">
                            <?php echo htmlspecialchars($assignment['type']); ?>
                        </span>
                    </div>
                    
                    <h3 class="text-lg font-bold text-gray-900 mb-1 line-clamp-2" title="<?php echo htmlspecialchars($assignment['title']); ?>">
                        <?php echo htmlspecialchars($assignment['title']); ?>
                    </h3>
                    
                    <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                        <span class="font-semibold text-indigo-600"><?php echo htmlspecialchars($assignment['subject_name'] ?? 'Subject'); ?></span>
                        <span>&bull;</span>
                        <span><?php echo htmlspecialchars($assignment['class_name'] . ($assignment['section_name'] ? ' - '.$assignment['section_name'] : '')); ?></span>
                    </div>
                    
                    <div class="space-y-2 mt-auto">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500"><i class="fa-regular fa-calendar-xmark w-5"></i> Due:</span>
                            <span class="font-medium text-gray-900"><?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500"><i class="fa-solid fa-award w-5"></i> Marks:</span>
                            <span class="font-medium text-gray-900"><?php echo $assignment['total_marks']; ?></span>
                        </div>
                        <?php if ($assignment['status'] === 'Published'): ?>
                        <div class="flex items-center justify-between text-sm mt-3 pt-3 border-t border-gray-100">
                            <span class="text-gray-500">Submissions:</span>
                            <span class="font-bold text-emerald-600"><?php echo $assignment['submissions']; ?> / <?php echo $assignment['total_students']; ?></span>
                        </div>
                        <div class="w-full h-1.5 bg-gray-100 rounded-full mt-2 overflow-hidden">
                            <?php 
                                $percent = ($assignment['total_students'] > 0) ? ($assignment['submissions'] / $assignment['total_students']) * 100 : 0; 
                            ?>
                            <div class="h-full bg-emerald-500 rounded-full" style="width: <?php echo min(100, $percent); ?>%"></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <div class="flex gap-2">
                        <a href="edit.php?id=<?php echo $assignment['id']; ?>" class="p-2 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded transition-colors" title="Edit">
                            <i class="fa-solid fa-pen text-sm"></i>
                        </a>
                        <button onclick="if(confirm('Are you sure you want to delete this assignment?')) window.location.href='delete.php?id=<?php echo $assignment['id']; ?>';" class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded transition-colors" title="Delete">
                            <i class="fa-solid fa-trash text-sm"></i>
                        </button>
                    </div>
                    <?php if ($assignment['status'] === 'Published'): ?>
                    <a href="marks.php?id=<?php echo $assignment['id']; ?>" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                        Evaluate <i class="fa-solid fa-arrow-right ml-1"></i>
                    </a>
                    <?php endif; ?>
                </div>
                
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
