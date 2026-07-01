<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'study-materials';
$pageTitle = 'Study Materials - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$materials = [];

if ($conn && $class_id) {
    try {
        $query = "SELECT sm.*, s.subject_name, t.first_name, t.last_name 
                  FROM study_materials sm
                  JOIN subjects s ON sm.subject_id = s.id
                  LEFT JOIN teachers t ON sm.teacher_id = t.id
                  WHERE sm.class_id = :class_id AND (sm.section_id = :section_id OR sm.section_id IS NULL OR sm.section_id = 0)
                  ORDER BY sm.uploaded_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':class_id' => $class_id, ':section_id' => $section_id]);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Study Materials</h1>
                <p class="text-sm text-gray-500 mt-1">Download notes, assignments, and reference materials</p>
            </div>
            <div class="mt-4 md:mt-0 px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl border border-indigo-100 flex items-center gap-2 font-semibold text-sm">
                <i class="fa-solid fa-laptop-file"></i>
                <?php echo count($materials); ?> Resources
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 fade-up fade-up-1">
            <?php if(empty($materials)): ?>
                <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-regular fa-folder-open text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">No Materials Found</h3>
                    <p class="text-sm text-gray-500 mt-1">Your teachers haven't uploaded any study materials yet.</p>
                </div>
            <?php else: ?>
                <?php foreach($materials as $mat): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex flex-col hover:shadow-md transition-shadow group">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center gap-3">
                                <?php 
                                    $icon = 'fa-file-lines';
                                    $color = 'text-blue-600 bg-blue-50';
                                    if(strpos(strtolower($mat['file_type']), 'pdf') !== false) {
                                        $icon = 'fa-file-pdf';
                                        $color = 'text-red-600 bg-red-50';
                                    } elseif(strpos(strtolower($mat['file_type']), 'image') !== false || strpos(strtolower($mat['file_type']), 'jpg') !== false) {
                                        $icon = 'fa-image';
                                        $color = 'text-emerald-600 bg-emerald-50';
                                    } elseif(strpos(strtolower($mat['file_type']), 'video') !== false) {
                                        $icon = 'fa-circle-play';
                                        $color = 'text-purple-600 bg-purple-50';
                                    }
                                ?>
                                <div class="w-12 h-12 rounded-xl <?php echo $color; ?> flex items-center justify-center text-xl">
                                    <i class="fa-solid <?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-900 line-clamp-1" title="<?php echo htmlspecialchars($mat['title']); ?>">
                                        <?php echo htmlspecialchars($mat['title']); ?>
                                    </h3>
                                    <p class="text-xs font-semibold text-indigo-600 mt-0.5"><?php echo htmlspecialchars($mat['subject_name']); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if(!empty($mat['description'])): ?>
                            <p class="text-sm text-gray-600 mb-4 line-clamp-2 flex-1">
                                <?php echo htmlspecialchars($mat['description']); ?>
                            </p>
                        <?php else: ?>
                            <div class="flex-1"></div>
                        <?php endif; ?>
                        
                        <div class="flex items-center justify-between pt-4 border-t border-gray-50 mt-auto">
                            <span class="text-xs text-gray-400 font-medium">
                                <i class="fa-regular fa-clock mr-1"></i> <?php echo date('M d, Y', strtotime($mat['uploaded_at'])); ?>
                            </span>
                            <?php if(!empty($mat['file_path'])): ?>
                                <a href="/schoolos/uploads/school_<?php echo $school_id; ?>/study_materials/<?php echo htmlspecialchars($mat['file_path']); ?>" download="<?php echo htmlspecialchars($mat['title'] . '.' . pathinfo($mat['file_path'], PATHINFO_EXTENSION)); ?>" class="flex items-center gap-1.5 text-xs font-bold text-gray-600 bg-gray-50 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-100 transition-colors group-hover:bg-indigo-600 group-hover:text-white group-hover:border-indigo-600">
                                    <i class="fa-solid fa-download"></i> Download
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
