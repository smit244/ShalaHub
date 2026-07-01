<?php
$page = 'study-materials';
$pageTitle = 'Study Materials - SchoolOS';
$topbarTitle = 'Study Materials';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Ensure study_materials table exists and has correct schema
if ($conn) {
    try {
        $col_check = $conn->query("SHOW COLUMNS FROM study_materials LIKE 'school_id'");
        if (!$col_check || $col_check->rowCount() === 0) {
            $conn->exec("DROP TABLE IF EXISTS study_materials");
            $conn->exec("CREATE TABLE `study_materials` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `school_id` int(11) NOT NULL,
                `teacher_id` int(11) NOT NULL,
                `class_id` int(11) NOT NULL,
                `section_id` int(11) NOT NULL,
                `subject_id` int(11) NOT NULL,
                `title` varchar(255) NOT NULL,
                `description` text,
                `file_path` varchar(255) NOT NULL,
                `file_type` varchar(50) DEFAULT NULL,
                `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
        
        // Ensure upload directory exists
        $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/study_materials/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
    } catch (PDOException $e) {}
}

$materials = [];
if ($conn) {
    try {
        // Fetch materials along with class, section, and subject names
        $stmt = $conn->prepare("
            SELECT sm.*, c.class_name, s.section_name, sub.subject_name 
            FROM study_materials sm
            JOIN classes c ON sm.class_id = c.id
            JOIN sections s ON sm.section_id = s.id
            JOIN subjects sub ON sm.subject_id = sub.id
            WHERE sm.school_id = :sid AND sm.teacher_id = :tid
            ORDER BY sm.id DESC
        ");
        $stmt->execute([':sid' => $school_id, ':tid' => $teacher_id]);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Study Materials</h1>
            <p class="text-sm text-gray-500 mt-1">Upload and manage learning resources for your students.</p>
        </div>
        <a href="upload.php" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors">
            <i class="fa-solid fa-cloud-arrow-up mr-2"></i> Upload New Material
        </a>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-emerald-800"><?php echo htmlspecialchars($_SESSION['message']); ?></p>
        </div>
    </div>
    <?php unset($_SESSION['message']); endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5"></i>
        <div>
            <p class="text-sm font-bold text-rose-800"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
        </div>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <div class="space-y-4 fade-up fade-up-1">
        <?php if (empty($materials)): ?>
            <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mx-auto mb-4 border border-indigo-100">
                    <i class="fa-solid fa-folder-open text-2xl text-indigo-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Materials Uploaded</h3>
                <p class="text-sm text-gray-500 max-w-md mx-auto">You haven't uploaded any study materials yet. Click the upload button above to share resources with your students.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($materials as $item): ?>
                    <?php 
                        $iconClass = 'fa-file';
                        $colorClass = 'text-gray-500 bg-gray-50';
                        $ext = strtolower(pathinfo($item['file_path'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['pdf'])) { $iconClass = 'fa-file-pdf'; $colorClass = 'text-rose-500 bg-rose-50'; }
                        elseif (in_array($ext, ['doc', 'docx'])) { $iconClass = 'fa-file-word'; $colorClass = 'text-blue-500 bg-blue-50'; }
                        elseif (in_array($ext, ['ppt', 'pptx'])) { $iconClass = 'fa-file-powerpoint'; $colorClass = 'text-orange-500 bg-orange-50'; }
                        elseif (in_array($ext, ['xls', 'xlsx'])) { $iconClass = 'fa-file-excel'; $colorClass = 'text-emerald-500 bg-emerald-50'; }
                        elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) { $iconClass = 'fa-file-image'; $colorClass = 'text-purple-500 bg-purple-50'; }
                        elseif (in_array($ext, ['mp4', 'mkv', 'avi'])) { $iconClass = 'fa-file-video'; $colorClass = 'text-cyan-500 bg-cyan-50'; }
                        elseif (in_array($ext, ['zip', 'rar'])) { $iconClass = 'fa-file-zipper'; $colorClass = 'text-amber-500 bg-amber-50'; }
                    ?>
                    <div class="panel p-5 border border-gray-100 shadow-sm rounded-2xl bg-white hover:shadow-md transition-shadow flex flex-col group">
                        <div class="flex items-start justify-between mb-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center <?php echo $colorClass; ?>">
                                <i class="fa-solid <?php echo $iconClass; ?> text-xl"></i>
                            </div>
                            <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <a href="download.php?id=<?php echo $item['id']; ?>" class="w-8 h-8 rounded-lg flex items-center justify-center bg-gray-50 text-gray-600 hover:bg-indigo-50 hover:text-indigo-600 transition-colors" title="Download">
                                    <i class="fa-solid fa-download text-sm"></i>
                                </a>
                                <a href="delete.php?id=<?php echo $item['id']; ?>" class="w-8 h-8 rounded-lg flex items-center justify-center bg-gray-50 text-gray-600 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Delete" onclick="return confirm('Are you sure you want to delete this material?');">
                                    <i class="fa-solid fa-trash-can text-sm"></i>
                                </a>
                            </div>
                        </div>
                        
                        <h3 class="font-bold text-gray-900 text-lg mb-1 line-clamp-1" title="<?php echo htmlspecialchars($item['title']); ?>">
                            <?php echo htmlspecialchars($item['title']); ?>
                        </h3>
                        
                        <p class="text-xs text-gray-500 mb-4 line-clamp-2 min-h-[32px]">
                            <?php echo htmlspecialchars($item['description'] ?: 'No description provided.'); ?>
                        </p>
                        
                        <div class="mt-auto pt-4 border-t border-gray-50">
                            <div class="flex flex-wrap gap-2 mb-2">
                                <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-600 uppercase tracking-wider">
                                    <?php echo htmlspecialchars($item['class_name'] . ' - ' . $item['section_name']); ?>
                                </span>
                                <span class="px-2 py-1 rounded-md text-[10px] font-bold bg-gray-100 text-gray-600 uppercase tracking-wider">
                                    <?php echo htmlspecialchars($item['subject_name']); ?>
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 font-medium">
                                <i class="fa-regular fa-clock mr-1"></i> Uploaded <?php echo date('M d, Y', strtotime($item['uploaded_at'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
