<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'syllabus';
$pageTitle = 'Syllabus - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$syllabus = [];

if ($conn && $class_id) {
    try {
        $query = "SELECT syl.*, s.subject_name, t.first_name, t.last_name 
                  FROM syllabus syl
                  JOIN subjects s ON syl.subject_id = s.id
                  LEFT JOIN teachers t ON syl.teacher_id = t.id
                  WHERE syl.class_id = :class_id
                  ORDER BY syl.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':class_id' => $class_id]);
        $syllabus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Class Syllabus</h1>
                <p class="text-sm text-gray-500 mt-1">Course outlines and curriculum for your subjects</p>
            </div>
            <div class="mt-4 md:mt-0 px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl border border-indigo-100 flex items-center gap-2 font-semibold text-sm">
                <i class="fa-solid fa-list-check"></i>
                <?php echo count($syllabus); ?> Documents
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 fade-up fade-up-1">
            <?php if(empty($syllabus)): ?>
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-regular fa-folder-open text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">No Syllabus Available</h3>
                    <p class="text-sm text-gray-500 mt-1">Syllabus documents have not been uploaded for your class yet.</p>
                </div>
            <?php else: ?>
                <?php foreach($syllabus as $doc): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex flex-col hover:shadow-md transition-shadow">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 line-clamp-1" title="<?php echo htmlspecialchars($doc['title']); ?>">
                                        <?php echo htmlspecialchars($doc['title']); ?>
                                    </h3>
                                    <p class="text-xs font-semibold text-indigo-600 mt-0.5"><?php echo htmlspecialchars($doc['subject_name']); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if(!empty($doc['description'])): ?>
                            <p class="text-sm text-gray-600 mb-4 line-clamp-2 flex-1">
                                <?php echo htmlspecialchars($doc['description']); ?>
                            </p>
                        <?php else: ?>
                            <div class="flex-1"></div>
                        <?php endif; ?>
                        
                        <div class="flex items-center justify-between pt-4 border-t border-gray-50 mt-auto">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center text-[10px] font-bold">
                                    <?php 
                                        if ($doc['first_name']) echo strtoupper(substr($doc['first_name'],0,1));
                                        else echo '?';
                                    ?>
                                </div>
                                <span class="text-xs text-gray-500">
                                    <?php 
                                        if ($doc['first_name']) echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']);
                                        else echo 'Unknown Teacher';
                                    ?>
                                </span>
                            </div>
                            <?php if(!empty($doc['file_path'])): ?>
                                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="flex items-center gap-1.5 text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1.5 rounded-lg hover:bg-indigo-100 transition-colors">
                                    <i class="fa-solid fa-download"></i> View
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
