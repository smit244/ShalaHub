<?php
$page = 'my-classes';
$pageTitle = 'Class Details - ShalaHub';
$topbarTitle = 'Class Details';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$class_id = $_GET['id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$className = "Unknown Class";
$subjectName = "Unknown Subject";

if ($conn && $class_id) {
    $stmt = $conn->prepare("
        SELECT c.class_name, GROUP_CONCAT(DISTINCT sub.subject_name SEPARATOR ', ') as subject_name
        FROM teacher_subjects ts
        JOIN classes c ON ts.class_id = c.id
        JOIN subjects sub ON ts.subject_id = sub.id
        WHERE ts.class_id = :cid AND ts.teacher_id = :tid
        GROUP BY c.id
    ");
    $stmt->bindParam(':cid', $class_id);
    $stmt->bindParam(':tid', $teacher_id);
    $stmt->execute();
    $classData = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($classData) {
        $className = $classData['class_name'];
        $subjectName = $classData['subject_name'];
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <!-- Header Section -->
    <div class="mb-8 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-4 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Classes
        </a>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($className); ?></h1>
                    <span class="px-3 py-1 bg-indigo-100 text-indigo-700 text-xs font-bold rounded-full uppercase tracking-wider">
                        <?php echo htmlspecialchars($subjectName); ?>
                    </span>
                </div>
                <p class="text-sm text-gray-500 mt-1">Manage students, performance, and communication for this class.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="communication.php?id=<?php echo $class_id; ?>" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-indigo-700 hover:shadow transition-all">
                    <i class="fa-solid fa-bullhorn mr-2"></i> Announce
                </a>
            </div>
        </div>
    </div>

    <!-- Features Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 fade-up fade-up-1">
        
        <!-- Students Hub -->
        <a href="students.php?id=<?php echo $class_id; ?>" class="panel p-6 border border-gray-100 hover:border-indigo-100 hover:shadow-lg transition-all group block">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mb-5 group-hover:scale-110 group-hover:bg-indigo-500 group-hover:text-white transition-all">
                <i class="fa-solid fa-user-graduate text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Students</h3>
            <p class="text-sm text-gray-500 mb-4 line-clamp-2">View class student list, roll numbers, detailed profiles, and parent contact information.</p>
            <div class="flex items-center text-sm font-semibold text-indigo-600">
                Manage Students <i class="fa-solid fa-arrow-right ml-2 text-xs group-hover:translate-x-1 transition-transform"></i>
            </div>
        </a>

        <!-- Communication -->
        <a href="communication.php?id=<?php echo $class_id; ?>" class="panel p-6 border border-gray-100 hover:border-emerald-100 hover:shadow-lg transition-all group block">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mb-5 group-hover:scale-110 group-hover:bg-emerald-500 group-hover:text-white transition-all">
                <i class="fa-regular fa-comments text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Communication</h3>
            <p class="text-sm text-gray-500 mb-4 line-clamp-2">Send messages to the entire class, specific parents, or share important notices and announcements.</p>
            <div class="flex items-center text-sm font-semibold text-emerald-600">
                Open Hub <i class="fa-solid fa-arrow-right ml-2 text-xs group-hover:translate-x-1 transition-transform"></i>
            </div>
        </a>

        <!-- Performance -->
        <a href="performance.php?id=<?php echo $class_id; ?>" class="panel p-6 border border-gray-100 hover:border-amber-100 hover:shadow-lg transition-all group block">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mb-5 group-hover:scale-110 group-hover:bg-amber-500 group-hover:text-white transition-all">
                <i class="fa-solid fa-chart-line text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Performance</h3>
            <p class="text-sm text-gray-500 mb-4 line-clamp-2">Track academic progress, view subject grades, and monitor student attendance statistics.</p>
            <div class="flex items-center text-sm font-semibold text-amber-600">
                View Analytics <i class="fa-solid fa-arrow-right ml-2 text-xs group-hover:translate-x-1 transition-transform"></i>
            </div>
        </a>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
