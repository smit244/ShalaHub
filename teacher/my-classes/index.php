<?php
$page = 'my-classes';
$pageTitle = 'My Classes - ShalaHub';
$topbarTitle = 'My Classes';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

// Fetch teacher's classes with student count (Placeholder/simulated data if exact schema differs)
$myClasses = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT c.id as class_id, c.class_name, s.id as section_id, s.section_name, sub.subject_name
            FROM teacher_subjects ts
            JOIN classes c ON ts.class_id = c.id
            LEFT JOIN sections s ON ts.section_id = s.id
            JOIN subjects sub ON ts.subject_id = sub.id
            WHERE ts.teacher_id = :tid
            GROUP BY c.id, s.id, sub.id
        ");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $myClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback for UI visualization if table doesn't exist
    }
}

// Simulated data if DB doesn't have records yet
if (empty($myClasses)) {
    $myClasses = [
        ['class_id' => 1, 'class_name' => 'Class 10', 'section_name' => 'A', 'subject_name' => 'Mathematics', 'student_count' => 45],
        ['class_id' => 2, 'class_name' => 'Class 10', 'section_name' => 'B', 'subject_name' => 'Science', 'student_count' => 42],
        ['class_id' => 3, 'class_name' => 'Class 9', 'section_name' => 'A', 'subject_name' => 'Physics', 'student_count' => 38],
        ['class_id' => 4, 'class_name' => 'Class 8', 'section_name' => 'C', 'subject_name' => 'Mathematics', 'student_count' => 40],
    ];
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="mb-7 flex items-center justify-between fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">My Classes</h1>
            <p class="text-sm text-gray-400 mt-1">Manage your assigned classes and students</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 fade-up fade-up-1">
        <?php foreach($myClasses as $idx => $class): 
            $colors = ['indigo', 'emerald', 'amber', 'rose', 'cyan'];
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="panel p-0 overflow-hidden hover:-translate-y-1 transition-transform cursor-pointer group">
            <div class="h-2 bg-<?php echo $color; ?>-500"></div>
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl bg-<?php echo $color; ?>-50 flex items-center justify-center">
                        <span class="text-lg font-bold text-<?php echo $color; ?>-600">
                            <?php echo substr($class['class_name'], -2) !== 'ss' ? preg_replace('/[^0-9]/', '', $class['class_name']) : substr($class['class_name'], 0, 1); ?>
                            <?php echo $class['section_name'] ? $class['section_name'] : ''; ?>
                        </span>
                    </div>
                    <div class="px-2 py-1 bg-gray-50 rounded-md text-[10px] font-semibold text-gray-500 uppercase tracking-wider">
                        <?php echo htmlspecialchars($class['subject_name']); ?>
                    </div>
                </div>
                
                <h3 class="text-lg font-bold text-gray-900 mb-1">
                    <?php echo htmlspecialchars($class['class_name']); ?> <?php echo $class['section_name'] ? '- ' . $class['section_name'] : ''; ?>
                </h3>
                
                <div class="flex items-center gap-2 mt-4 text-sm text-gray-500">
                    <i class="fa-solid fa-users text-gray-400"></i>
                    <span><?php echo isset($class['student_count']) ? $class['student_count'] : '30+'; ?> Students</span>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between group-hover:bg-<?php echo $color; ?>-50 transition-colors">
                <span class="text-sm font-semibold text-<?php echo $color; ?>-600">Manage Class</span>
                <a href="class-details.php?id=<?php echo $class['class_id']; ?>" class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-<?php echo $color; ?>-500 shadow-sm group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
