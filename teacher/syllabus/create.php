<?php
$page = 'syllabus';
$pageTitle = 'Add Syllabus - SchoolOS';
$topbarTitle = 'Add New Syllabus';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;

$classes = [];
$subjects = [];

if ($conn) {
    // Fetch classes
    $stmt = $conn->prepare("SELECT * FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch subjects
    $stmt = $conn->prepare("SELECT * FROM subjects WHERE school_id = :sid ORDER BY subject_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $class_id = $_POST['class_id'] ?? 0;
    $subject_id = $_POST['subject_id'] ?? 0;
    $description = trim($_POST['description'] ?? '');
    
    $file_path = null;

    if (empty($title) || empty($class_id) || empty($subject_id)) {
        $error = "Please fill in all required fields.";
    } else {
        // Handle file upload
        if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/syllabus/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid('syl_') . '.' . $file_extension;
                if (move_uploaded_file($_FILES['document']['tmp_name'], $upload_dir . $new_filename)) {
                    $file_path = $new_filename;
                } else {
                    $error = "Failed to upload the file.";
                }
            } else {
                $error = "Invalid file type. Allowed types: PDF, DOC, DOCX, TXT, JPG, PNG.";
            }
        }

        if (!isset($error) && $conn) {
            try {
                $query = "INSERT INTO syllabus (school_id, teacher_id, class_id, subject_id, title, description, file_path) 
                          VALUES (:sid, :tid, :cid, :subid, :title, :description, :file_path)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':sid', $school_id);
                $stmt->bindParam(':tid', $teacher_id);
                $stmt->bindParam(':cid', $class_id);
                $stmt->bindParam(':subid', $subject_id);
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':file_path', $file_path);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Syllabus added successfully.";
                    echo "<script>window.location.href='index.php';</script>";
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Syllabus
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Add New Syllabus</h1>
        <p class="text-sm text-gray-500 mt-1">Upload syllabus material for your classes</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-700 p-4 mb-6 rounded shadow-sm fade-up">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-1 xl:grid-cols-3 gap-6 fade-up fade-up-1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        
        <!-- Main Details -->
        <div class="xl:col-span-2 space-y-6">
            <div class="panel p-6 bg-white rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Basic Information</h3>
                
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Syllabus Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="e.g., Mathematics Term 1 Syllabus" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Class <span class="text-rose-500">*</span></label>
                            <select name="class_id" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Subject <span class="text-rose-500">*</span></label>
                            <select name="subject_id" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['subject_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="5" placeholder="Add some details about this syllabus..." class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"></textarea>
                    </div>

                </div>
            </div>
        </div>

        <!-- Settings Sidebar -->
        <div class="space-y-6">
            <div class="panel p-6 bg-white rounded-xl shadow-sm border border-gray-100">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">File Attachment</h3>
                
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Upload Syllabus File</label>
                        <input type="file" name="document" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        <p class="text-xs text-gray-500 mt-2">Max file size: 5MB. Allowed types: PDF, DOC, DOCX, TXT, Image.</p>
                    </div>
                </div>
            </div>

            <!-- Publish Actions -->
            <div class="panel p-6 bg-gray-50 border border-indigo-100 rounded-xl shadow-sm">
                <div class="flex flex-col gap-3">
                    <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                        <i class="fa-solid fa-check mr-2"></i> Save Syllabus
                    </button>
                    <a href="index.php" class="w-full py-3 bg-white border border-gray-300 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-50 transition-colors flex items-center justify-center text-center">
                        Cancel
                    </a>
                </div>
            </div>
        </div>

    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
