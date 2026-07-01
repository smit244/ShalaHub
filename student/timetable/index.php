<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'timetable';
$pageTitle = 'Class Timetable - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$timetable = [];
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

if ($conn && $class_id) {
    try {
        $query = "SELECT t.*, s.subject_name, tchr.first_name, tchr.last_name 
                  FROM timetable t
                  LEFT JOIN subjects s ON t.subject_id = s.id
                  LEFT JOIN teachers tchr ON t.teacher_id = tchr.id
                  WHERE t.class_id = :class_id AND t.section_id = :section_id
                  ORDER BY t.start_time ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':class_id' => $class_id, ':section_id' => $section_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Group by day_name
        foreach ($days as $day) {
            $timetable[$day] = [];
        }

        foreach ($results as $row) {
            $day = ucfirst(strtolower($row['day_name']));
            if (isset($timetable[$day])) {
                $timetable[$day][] = $row;
            }
        }
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Class Timetable</h1>
                <p class="text-sm text-gray-500 mt-1">Your weekly schedule and classes</p>
            </div>
            <button class="mt-4 md:mt-0 flex items-center justify-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl hover:bg-gray-50 transition-colors shadow-sm text-sm font-semibold">
                <i class="fa-solid fa-print"></i>
                Print Timetable
            </button>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 fade-up fade-up-1">
            <?php foreach($days as $day): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-50 bg-gray-50/50 flex items-center justify-between">
                        <h3 class="font-bold text-gray-800 flex items-center gap-2">
                            <i class="fa-regular fa-calendar text-indigo-500"></i>
                            <?php echo $day; ?>
                        </h3>
                        <span class="text-xs font-semibold px-2 py-1 bg-indigo-50 text-indigo-600 rounded-md">
                            <?php echo count($timetable[$day]); ?> Classes
                        </span>
                    </div>
                    
                    <div class="p-0">
                        <?php if(empty($timetable[$day])): ?>
                            <div class="p-8 text-center text-gray-400">
                                <i class="fa-solid fa-mug-hot text-3xl mb-3 opacity-20"></i>
                                <p class="text-sm font-medium">No classes scheduled</p>
                            </div>
                        <?php else: ?>
                            <div class="divide-y divide-gray-50">
                                <?php foreach($timetable[$day] as $class): ?>
                                    <div class="p-4 hover:bg-gray-50/50 transition-colors flex items-center gap-4">
                                        <div class="w-16 flex-shrink-0 text-center">
                                            <p class="text-xs font-bold text-gray-900"><?php echo date('h:i A', strtotime($class['start_time'])); ?></p>
                                            <p class="text-[10px] font-semibold text-gray-400 mt-0.5"><?php echo date('h:i A', strtotime($class['end_time'])); ?></p>
                                        </div>
                                        <div class="w-1 h-10 rounded-full bg-indigo-200 flex-shrink-0"></div>
                                        <div>
                                            <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($class['subject_name'] ?? 'Subject Not Set'); ?></p>
                                            <p class="text-xs text-gray-500 mt-0.5 flex items-center gap-1.5">
                                                <i class="fa-solid fa-user-tie text-[10px]"></i>
                                                <?php echo htmlspecialchars(($class['first_name'] ?? '') . ' ' . ($class['last_name'] ?? '')); ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
