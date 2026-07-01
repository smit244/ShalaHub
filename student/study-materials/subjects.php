<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'subjects';
$pageTitle = 'My Subjects - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$subjects = [];

if ($conn && $class_id) {
    try {
        $query = "SELECT s.id, s.subject_name, s.subject_code, t.first_name, t.last_name, t.email 
                  FROM subjects s
                  LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id AND ts.class_id = :class_id
                  LEFT JOIN teachers t ON ts.teacher_id = t.id
                  WHERE s.class_id = :class_id
                  ORDER BY s.subject_name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':class_id' => $class_id]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">My Subjects</h1>
                <p class="text-sm text-gray-500 mt-1">Subjects and assigned teachers for your class</p>
            </div>
            <div class="mt-4 md:mt-0 px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl border border-indigo-100 flex items-center gap-2 font-semibold text-sm">
                <i class="fa-solid fa-book"></i>
                <?php echo count($subjects); ?> Subjects
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-up fade-up-1">
            <?php if(empty($subjects)): ?>
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-books text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">No Subjects Found</h3>
                    <p class="text-sm text-gray-500 mt-1">There are no subjects assigned to your class yet.</p>
                </div>
            <?php else: ?>
                <?php foreach($subjects as $sub): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition-shadow relative overflow-hidden group">
                        <div class="absolute top-0 left-0 w-1 h-full bg-indigo-500 transform -translate-x-full group-hover:translate-x-0 transition-transform"></div>
                        
                        <div class="flex items-start justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl flex-shrink-0">
                                <i class="fa-solid fa-book-open-reader"></i>
                            </div>
                            <span class="px-2.5 py-1 bg-gray-100 text-gray-600 text-[10px] font-bold uppercase tracking-wider rounded-lg">
                                Code: <?php echo htmlspecialchars($sub['subject_code'] ?: 'N/A'); ?>
                            </span>
                        </div>
                        
                        <h3 class="text-xl font-bold text-gray-900 mb-1"><?php echo htmlspecialchars($sub['subject_name']); ?></h3>
                        
                        <div class="mt-5 pt-5 border-t border-gray-100 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-sm font-bold flex-shrink-0">
                                <?php 
                                    if ($sub['first_name']) echo strtoupper(substr($sub['first_name'],0,1));
                                    else echo '?';
                                ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-0.5">Teacher</p>
                                <p class="text-sm font-semibold text-gray-800 truncate">
                                    <?php 
                                        if ($sub['first_name']) echo htmlspecialchars($sub['first_name'] . ' ' . $sub['last_name']);
                                        else echo 'Not Assigned';
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
