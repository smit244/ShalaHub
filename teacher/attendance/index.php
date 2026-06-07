<?php
$page = 'attendance';
$pageTitle = 'Attendance - ShalaHub';
$topbarTitle = 'Attendance Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

$myClasses = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT c.id as class_id, c.class_name, '' as section_name,
                   (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.school_id = :sid AND st.status = 'active') as student_count
            FROM teacher_subjects ts
            JOIN classes c ON ts.class_id = c.id
            WHERE ts.teacher_id = :tid
            GROUP BY c.id
        ");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $myClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Handle error silently
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-7 flex items-center justify-between fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Class Attendance</h1>
            <p class="text-sm text-gray-500 mt-1">Select a class to mark or view attendance</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 fade-up fade-up-1">
        <?php foreach($myClasses as $idx => $class): 
            $colors = ['indigo', 'emerald', 'amber', 'rose', 'cyan'];
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="panel p-0 overflow-hidden group">
            <div class="h-2 bg-<?php echo $color; ?>-500"></div>
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-<?php echo $color; ?>-50 flex items-center justify-center">
                        <span class="text-lg font-bold text-<?php echo $color; ?>-600">
                            <?php echo substr($class['class_name'], -2) !== 'ss' ? preg_replace('/[^0-9]/', '', $class['class_name']) : substr($class['class_name'], 0, 1); ?>
                        </span>
                    </div>
                </div>
                
                <h3 class="text-lg font-bold text-gray-900 mb-1">
                    <?php echo htmlspecialchars($class['class_name']); ?>
                </h3>
                
                <div class="flex items-center gap-2 mt-4 text-sm text-gray-500">
                    <i class="fa-solid fa-users text-gray-400"></i>
                    <span><?php echo $class['student_count']; ?> Students</span>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex flex-col gap-3 group-hover:bg-<?php echo $color; ?>-50/30 transition-colors">
                <a href="mark-attendance.php?id=<?php echo $class['class_id']; ?>" class="w-full py-2 bg-<?php echo $color; ?>-600 text-white rounded-lg flex items-center justify-center text-sm font-semibold hover:bg-<?php echo $color; ?>-700 shadow-sm transition-colors">
                    <i class="fa-solid fa-check-to-slot mr-2"></i> Mark Attendance
                </a>
                <a href="attendance-history.php?id=<?php echo $class['class_id']; ?>" class="w-full py-2 bg-white border border-gray-200 text-gray-700 rounded-lg flex items-center justify-center text-sm font-semibold hover:bg-gray-50 transition-colors">
                    <i class="fa-solid fa-clock-rotate-left mr-2"></i> View History
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
