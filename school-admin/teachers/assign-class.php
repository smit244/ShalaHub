<?php
$page = 'teachers';
$pageTitle = 'Assign Class Teacher - Shalahub';
$topbarTitle = 'Assign Class';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

// Ensure class_teachers table exists
if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `class_teachers` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `teacher_id` int(11) NOT NULL,
            `class_id` int(11) NOT NULL,
            `section_id` varchar(50) DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (PDOException $e) {}
}

$teacher = [];
if ($teacher_id && $conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM teachers WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$teacher) {
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {
        echo "Error fetching data.";
        exit;
    }
} else {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_class'])) {
    $class_id = $_POST['class_id'] ?? '';
    $section_id = $_POST['section_id'] ?? '';
    
    if ($class_id) {
        try {
            // Check if already assigned
            $checkStmt = $conn->prepare("SELECT id FROM class_teachers WHERE school_id = :sid AND class_id = :cid AND section_id = :secid");
            $checkStmt->execute([':sid' => $school_id, ':cid' => $class_id, ':secid' => $section_id]);
            
            if ($checkStmt->rowCount() > 0) {
                $_SESSION['error'] = "This Class & Section already has an assigned Class Teacher.";
            } else {
                $insertStmt = $conn->prepare("INSERT INTO class_teachers (school_id, teacher_id, class_id, section_id) VALUES (:sid, :tid, :cid, :secid)");
                $insertStmt->execute([
                    ':sid' => $school_id,
                    ':tid' => $teacher_id,
                    ':cid' => $class_id,
                    ':secid' => $section_id
                ]);
                $_SESSION['success'] = "Successfully assigned as Class Teacher for Class $class_id " . ($section_id ? "(Sec: $section_id)" : "");
                echo "<script>window.location.href = 'assign-class.php?id=$teacher_id';</script>";
                exit;
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error assigning class: " . $e->getMessage();
        }
    }
}

// Handle Unassign
if (isset($_GET['remove']) && $conn) {
    $remove_id = $_GET['remove'];
    try {
        $delStmt = $conn->prepare("DELETE FROM class_teachers WHERE id = :id AND teacher_id = :tid AND school_id = :sid");
        $delStmt->execute([':id' => $remove_id, ':tid' => $teacher_id, ':sid' => $school_id]);
        $_SESSION['success'] = "Assignment removed successfully.";
        echo "<script>window.location.href = 'assign-class.php?id=$teacher_id';</script>";
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error removing assignment.";
    }
}

// Fetch current assignments
$assignments = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM class_teachers WHERE teacher_id = :tid AND school_id = :sid");
        $stmt->execute([':tid' => $teacher_id, ':sid' => $school_id]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

$fullName = htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="view.php?id=<?php echo $teacher_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Assign Class Teacher</h1>
                <p class="text-sm text-gray-500 mt-1">Manage class teacher responsibilities for <?php echo $fullName; ?>.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Assignment Form -->
            <div class="md:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden sticky top-6">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-plus-circle text-blue-500 mr-2"></i> New Assignment</h3>
                    </div>
                    <form action="" method="POST" class="p-5">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                            <select name="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="">Select Class</option>
                                <option value="1">Class 1</option>
                                <option value="2">Class 2</option>
                                <option value="3">Class 3</option>
                                <option value="4">Class 4</option>
                                <option value="5">Class 5</option>
                                <option value="6">Class 6</option>
                                <option value="7">Class 7</option>
                                <option value="8">Class 8</option>
                                <option value="9">Class 9</option>
                                <option value="10">Class 10</option>
                            </select>
                        </div>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Section (Optional)</label>
                            <select name="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="">None</option>
                                <option value="A">Section A</option>
                                <option value="B">Section B</option>
                                <option value="C">Section C</option>
                            </select>
                        </div>
                        <button type="submit" name="assign_class" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                            Assign Class
                        </button>
                    </form>
                </div>
            </div>

            <!-- Current Assignments -->
            <div class="md:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-chalkboard-user text-blue-500 mr-2"></i> Current Responsibilities</h3>
                    </div>
                    
                    <?php if (empty($assignments)): ?>
                        <div class="p-10 text-center text-gray-500">
                            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                <i class="fa-solid fa-ban text-2xl text-gray-400"></i>
                            </div>
                            <p>This teacher is not assigned as a Class Teacher to any class.</p>
                        </div>
                    <?php else: ?>
                        <ul class="divide-y divide-gray-100">
                            <?php foreach ($assignments as $assignment): ?>
                                <li class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mr-4 shrink-0 font-bold">
                                            C<?php echo htmlspecialchars($assignment['class_id']); ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-gray-900">
                                                Class <?php echo htmlspecialchars($assignment['class_id']); ?>
                                                <?php echo $assignment['section_id'] ? '- Section ' . htmlspecialchars($assignment['section_id']) : ''; ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-0.5">Role: Class Teacher</p>
                                        </div>
                                    </div>
                                    <a href="?id=<?php echo $teacher_id; ?>&remove=<?php echo $assignment['id']; ?>" onclick="return confirm('Remove this assignment?');" class="p-2 text-gray-400 hover:text-red-600 transition-colors rounded-lg hover:bg-red-50" title="Remove Assignment">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
