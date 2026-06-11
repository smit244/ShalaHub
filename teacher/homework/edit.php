<?php
$page = 'homework';
$pageTitle = 'Edit Homework - Teacher Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$homework_id = $_GET['id'] ?? 0;

$error = '';
$success = '';

// Fetch existing homework
$homework = null;
if ($conn && $homework_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM homework WHERE id = :id AND teacher_id = :tid");
        $stmt->bindParam(':id', $homework_id);
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $homework = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

if (!$homework) {
    echo "<script>alert('Homework not found or access denied.'); window.location.href='index.php';</script>";
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $section_id = !empty($_POST['section_id']) ? $_POST['section_id'] : null;
    $subject_id = $_POST['subject_id'] ?? '';
    $due_date = $_POST['due_date'] ?? '';

    if (empty($title) || empty($class_id) || empty($subject_id) || empty($due_date)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $query = "UPDATE homework SET class_id = :class_id, section_id = :section_id, subject_id = :subject_id, 
                      title = :title, description = :description, due_date = :due_date 
                      WHERE id = :id AND teacher_id = :teacher_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':class_id', $class_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':subject_id', $subject_id);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':due_date', $due_date);
            $stmt->bindParam(':id', $homework_id);
            $stmt->bindParam(':teacher_id', $teacher_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Homework updated successfully!";
                echo "<script>window.location.href='index.php';</script>";
                exit;
            } else {
                $error = "Failed to update homework.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch teacher's classes & subjects for dropdowns
$myClasses = [];
$mySubjects = [];
$allSections = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT DISTINCT c.id, c.class_name FROM teacher_subjects ts JOIN classes c ON ts.class_id = c.id WHERE ts.teacher_id = :tid");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $myClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("SELECT DISTINCT sub.id, sub.subject_name FROM teacher_subjects ts JOIN subjects sub ON ts.subject_id = sub.id WHERE ts.teacher_id = :tid");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $mySubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $conn->prepare("SELECT * FROM sections WHERE school_id = :sid");
        $stmt->bindParam(':sid', $_SESSION['school_id']);
        $stmt->execute();
        $allSections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="mb-7 fade-up">
        <div class="flex items-center gap-3 mb-1">
            <a href="index.php" class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <h1 class="text-2xl font-bold text-gray-900">Edit Homework</h1>
        </div>
        <p class="text-sm text-gray-400 ml-11">Update the details of the assignment</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-6 flex items-center gap-3 fade-up">
            <i class="fa-solid fa-circle-exclamation"></i>
            <p class="text-sm font-medium"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <div class="panel p-6 max-w-3xl fade-up fade-up-1">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <div class="mb-5">
                <label class="block text-sm font-bold text-gray-700 mb-1.5">Homework Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($homework['title']); ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Class <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select name="class_id" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm appearance-none">
                            <option value="">Select Class</option>
                            <?php foreach($myClasses as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $homework['class_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Section (Optional)</label>
                    <div class="relative">
                        <select name="section_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm appearance-none">
                            <option value="">All Sections</option>
                            <?php foreach($allSections as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo ($s['id'] == $homework['section_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['section_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Subject <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <select name="subject_id" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm appearance-none">
                            <option value="">Select Subject</option>
                            <?php foreach($mySubjects as $sub): ?>
                                <option value="<?php echo $sub['id']; ?>" <?php echo ($sub['id'] == $homework['subject_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sub['subject_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Due Date <span class="text-red-500">*</span></label>
                    <input type="date" name="due_date" value="<?php echo htmlspecialchars($homework['due_date']); ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm">
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold text-gray-700 mb-1.5">Description / Instructions</label>
                <textarea name="description" rows="4" class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all text-sm"><?php echo htmlspecialchars($homework['description']); ?></textarea>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold hover:bg-indigo-700 transition-colors shadow-lg shadow-indigo-200">
                    Save Changes
                </button>
                <a href="index.php" class="bg-white border border-gray-200 text-gray-700 px-6 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
