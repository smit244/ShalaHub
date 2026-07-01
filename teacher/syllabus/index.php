<?php
$page = 'syllabus';
$pageTitle = 'Syllabus - SchoolOS';
$topbarTitle = 'Syllabus Management';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$syllabi = [];
if ($conn) {
    try {
        $query = "SELECT s.*, c.class_name, sub.subject_name 
                  FROM syllabus s 
                  JOIN classes c ON s.class_id = c.id 
                  JOIN subjects sub ON s.subject_id = sub.id 
                  WHERE s.school_id = :sid AND s.teacher_id = :tid 
                  ORDER BY s.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $syllabi = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching syllabus records.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Syllabus</h1>
            <p class="text-sm text-gray-500 mt-1">Manage syllabus for your classes and subjects</p>
        </div>
        <div>
            <a href="create.php" class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-all flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add New Syllabus
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 mb-6 rounded shadow-sm fade-up">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error) || isset($_SESSION['error'])): ?>
        <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-6 rounded shadow-sm fade-up">
            <?php echo $error ?? $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Syllabus Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 fade-up fade-up-2">
        <?php if (empty($syllabi)): ?>
            <div class="col-span-full panel p-12 text-center flex flex-col items-center justify-center bg-white rounded-xl border border-gray-100 shadow-sm">
                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mb-4">
                    <i class="fa-solid fa-book-open text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">No Syllabus Uploaded</h3>
                <p class="text-gray-500 max-w-sm mx-auto mb-6">You haven't added any syllabus yet. Click the button below to get started.</p>
                <a href="create.php" class="px-5 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-bold rounded-lg shadow-sm hover:bg-gray-50 transition-colors">
                    Add New Syllabus
                </a>
            </div>
        <?php else: ?>
            <?php foreach($syllabi as $item): ?>
            <div class="panel p-0 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all group border border-gray-100 flex flex-col bg-white rounded-xl">
                
                <div class="p-6 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border bg-indigo-50 text-indigo-700 border-indigo-200">
                            <?php echo htmlspecialchars($item['class_name']); ?>
                        </span>
                    </div>
                    
                    <h3 class="text-lg font-bold text-gray-900 mb-1 line-clamp-2" title="<?php echo htmlspecialchars($item['title']); ?>">
                        <?php echo htmlspecialchars($item['title']); ?>
                    </h3>
                    
                    <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                        <span class="font-semibold text-indigo-600"><i class="fa-solid fa-book mr-1"></i> <?php echo htmlspecialchars($item['subject_name']); ?></span>
                    </div>

                    <?php if (!empty($item['description'])): ?>
                        <p class="text-sm text-gray-600 line-clamp-3 mb-4">
                            <?php echo nl2br(htmlspecialchars($item['description'])); ?>
                        </p>
                    <?php endif; ?>
                    
                    <div class="space-y-2 mt-auto">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500"><i class="fa-regular fa-calendar w-5"></i> Added:</span>
                            <span class="font-medium text-gray-900"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <div class="flex gap-2 items-center">
                        <a href="manage_topics.php?subject_id=<?php echo $item['subject_id']; ?>" class="px-3 py-1.5 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded text-xs font-bold transition-colors flex items-center" title="Manage Topics">
                            <i class="fa-solid fa-list-check mr-1.5"></i> Manage Topics
                        </a>
                        <a href="edit.php?id=<?php echo $item['id']; ?>" class="p-2 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded transition-colors" title="Edit">
                            <i class="fa-solid fa-pen text-sm"></i>
                        </a>
                        <button onclick="if(confirm('Are you sure you want to delete this syllabus?')) window.location.href='delete.php?id=<?php echo $item['id']; ?>';" class="p-2 text-gray-500 hover:text-rose-600 hover:bg-rose-50 rounded transition-colors" title="Delete">
                            <i class="fa-solid fa-trash text-sm"></i>
                        </button>
                    </div>
                    <?php if (!empty($item['file_path'])): ?>
                    <a href="/schoolos/uploads/school_<?php echo $school_id; ?>/syllabus/<?php echo htmlspecialchars($item['file_path']); ?>" target="_blank" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors flex items-center">
                        <i class="fa-solid fa-download mr-1"></i> Download
                    </a>
                    <?php endif; ?>
                </div>
                
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
