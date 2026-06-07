<?php
$page = 'study-materials';
$pageTitle = 'Study Materials - ShalaHub';
$topbarTitle = 'Study Materials';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$materials = [];
if ($conn && $class_id && $section_id) {
    try {
        $stmt = $conn->prepare("
            SELECT sm.*, sub.subject_name, t.first_name as teacher_fname, t.last_name as teacher_lname
            FROM study_materials sm
            JOIN subjects sub ON sm.subject_id = sub.id
            JOIN teachers t ON sm.teacher_id = t.id
            WHERE sm.school_id = :sid AND sm.class_id = :cid AND sm.section_id = :secid
            ORDER BY sm.id DESC
        ");
        $stmt->execute([':sid' => $school_id, ':cid' => $class_id, ':secid' => $section_id]);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Group materials by subject for a nicer UI
$grouped_materials = [];
foreach ($materials as $item) {
    $grouped_materials[$item['subject_name']][] = $item;
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <h1 class="text-2xl font-bold text-gray-900">Study Materials</h1>
        <p class="text-sm text-gray-500 mt-1">Access notes, presentations, and resources uploaded by your teachers.</p>
    </div>

    <div class="space-y-8 fade-up fade-up-1">
        <?php if (empty($grouped_materials)): ?>
            <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mx-auto mb-4 border border-indigo-100">
                    <i class="fa-solid fa-folder-open text-2xl text-indigo-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Materials Available</h3>
                <p class="text-sm text-gray-500">Your teachers haven't uploaded any study materials for your class yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($grouped_materials as $subject => $items): ?>
                <div class="mb-8">
                    <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fa-solid fa-book-open text-indigo-500 mr-2"></i> <?php echo htmlspecialchars($subject); ?>
                        <span class="ml-2 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 text-xs font-bold"><?php echo count($items); ?></span>
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($items as $item): ?>
                            <?php 
                                $iconClass = 'fa-file';
                                $colorClass = 'text-gray-500 bg-gray-50 border-gray-100 hover:border-gray-300';
                                $btnClass = 'bg-gray-100 text-gray-700 hover:bg-gray-200';
                                
                                $ext = strtolower(pathinfo($item['file_path'], PATHINFO_EXTENSION));
                                if (in_array($ext, ['pdf'])) { 
                                    $iconClass = 'fa-file-pdf'; 
                                    $colorClass = 'text-rose-500 bg-rose-50 border-rose-100 hover:border-rose-300'; 
                                    $btnClass = 'bg-rose-100 text-rose-700 hover:bg-rose-200';
                                }
                                elseif (in_array($ext, ['doc', 'docx'])) { 
                                    $iconClass = 'fa-file-word'; 
                                    $colorClass = 'text-blue-500 bg-blue-50 border-blue-100 hover:border-blue-300'; 
                                    $btnClass = 'bg-blue-100 text-blue-700 hover:bg-blue-200';
                                }
                                elseif (in_array($ext, ['ppt', 'pptx'])) { 
                                    $iconClass = 'fa-file-powerpoint'; 
                                    $colorClass = 'text-orange-500 bg-orange-50 border-orange-100 hover:border-orange-300'; 
                                    $btnClass = 'bg-orange-100 text-orange-700 hover:bg-orange-200';
                                }
                                elseif (in_array($ext, ['xls', 'xlsx'])) { 
                                    $iconClass = 'fa-file-excel'; 
                                    $colorClass = 'text-emerald-500 bg-emerald-50 border-emerald-100 hover:border-emerald-300'; 
                                    $btnClass = 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200';
                                }
                            ?>
                            <div class="panel p-5 border border-gray-100 shadow-sm rounded-2xl bg-white flex flex-col hover:shadow-md transition-all">
                                <div class="flex items-start gap-4 mb-3">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 border <?php echo $colorClass; ?> transition-colors">
                                        <i class="fa-solid <?php echo $iconClass; ?> text-xl"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-bold text-gray-900 text-[15px] leading-snug line-clamp-2" title="<?php echo htmlspecialchars($item['title']); ?>">
                                            <?php echo htmlspecialchars($item['title']); ?>
                                        </h3>
                                        <p class="text-[11px] text-gray-500 mt-1 font-medium">
                                            By <?php echo htmlspecialchars($item['teacher_fname'] . ' ' . $item['teacher_lname']); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <p class="text-xs text-gray-500 mb-5 line-clamp-2 min-h-[32px]">
                                    <?php echo htmlspecialchars($item['description'] ?: 'No description provided.'); ?>
                                </p>
                                
                                <div class="mt-auto flex items-center justify-between pt-4 border-t border-gray-50">
                                    <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">
                                        <i class="fa-regular fa-calendar mr-1"></i> <?php echo date('M d, Y', strtotime($item['uploaded_at'])); ?>
                                    </span>
                                    <a href="download.php?id=<?php echo $item['id']; ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center <?php echo $btnClass; ?>">
                                        <i class="fa-solid fa-download mr-1.5"></i> Download
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
