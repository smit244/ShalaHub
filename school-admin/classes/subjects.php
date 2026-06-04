<?php
$page = 'classes';
$pageTitle = 'Manage Subjects - Shalahub';
$topbarTitle = 'Class Subjects';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_GET['class_id'] ?? null;

if (!$class_id) {
    header('Location: index.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();

// Fetch Class details
$class_details = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM classes WHERE id = :id AND school_id = :sid");
        $stmt->bindParam(':id', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $class_details = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$class_details) {
            $_SESSION['error'] = "Class not found.";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
        }
    } catch (PDOException $e) {}
}

// Handle Add Subject Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $subject_name = trim($_POST['subject_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    
    if ($conn && !empty($subject_name)) {
        try {
            $query = "INSERT INTO subjects (school_id, class_id, subject_name, subject_code) VALUES (:sid, :cid, :sname, :scode)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':cid', $class_id);
            $stmt->bindParam(':sname', $subject_name);
            $stmt->bindParam(':scode', $subject_code);
            $stmt->execute();
            $_SESSION['success'] = "Subject '{$subject_name}' added successfully!";
            echo "<script>window.location.href = 'subjects.php?class_id={$class_id}';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Error adding subject: " . $e->getMessage();
        }
    } else {
        $error = "Subject Name is required.";
    }
}

// Handle Delete Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $subject_id = $_POST['subject_id'] ?? 0;
    if ($conn && $subject_id) {
        try {
            $stmt = $conn->prepare("DELETE FROM subjects WHERE id = :id AND class_id = :cid AND school_id = :sid");
            $stmt->bindParam(':id', $subject_id);
            $stmt->bindParam(':cid', $class_id);
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $_SESSION['success'] = "Subject deleted successfully!";
            echo "<script>window.location.href = 'subjects.php?class_id={$class_id}';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Cannot delete this subject because it is linked to other records (like exams or teacher assignments).";
        }
    }
}

// Fetch Subjects for this class
$subjects = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT * FROM subjects WHERE class_id = :cid AND school_id = :sid ORDER BY subject_name ASC");
        $stmt->bindParam(':cid', $class_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
        <div>
            <a href="index.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Classes</a>
            <h1 class="text-2xl font-bold text-gray-900">Manage Subjects</h1>
            <p class="text-sm text-gray-500 mt-1">Class: <span class="font-semibold text-indigo-600"><?php echo htmlspecialchars($class_details['class_name']); ?></span></p>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Add Subject Form -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <form action="subjects.php?class_id=<?php echo htmlspecialchars($class_id); ?>" method="POST" class="p-6">
                    <input type="hidden" name="action" value="add">
                    <h3 class="text-base font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fa-solid fa-plus text-blue-500 mr-2"></i> Add New Subject</h3>
                    
                    <div class="space-y-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject Name *</label>
                            <input type="text" name="subject_name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. Mathematics">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject Code</label>
                            <input type="text" name="subject_code" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. MATH-101">
                            <p class="text-xs text-gray-500 mt-1">Optional short code</p>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center justify-center">
                        <i class="fa-solid fa-check mr-2"></i> Add Subject
                    </button>
                </form>
            </div>
        </div>

        <!-- Subjects List -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-800"><i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Assigned Subjects</h3>
                    <span class="inline-flex items-center justify-center px-2 py-1 rounded bg-blue-100 text-blue-700 text-xs font-bold">
                        Total: <?php echo count($subjects); ?>
                    </span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4">Subject Name</th>
                                <th class="p-4">Subject Code</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($subjects)): ?>
                                <tr>
                                    <td colspan="3" class="p-8 text-center text-gray-500">
                                        <i class="fa-solid fa-book text-4xl mb-3 text-gray-300"></i>
                                        <p>No subjects added for this class yet.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($subjects as $sub): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4 font-medium text-gray-900">
                                            <div class="flex items-center">
                                                <div class="w-6 h-6 rounded bg-indigo-50 text-indigo-500 flex items-center justify-center mr-3 text-xs">
                                                    <i class="fa-solid fa-book"></i>
                                                </div>
                                                <?php echo htmlspecialchars($sub['subject_name']); ?>
                                            </div>
                                        </td>
                                        <td class="p-4 text-sm text-gray-600 font-mono">
                                            <?php echo htmlspecialchars($sub['subject_code'] ?: '-'); ?>
                                        </td>
                                        <td class="p-4 text-right">
                                            <form action="subjects.php?class_id=<?php echo $class_id; ?>" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this subject?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="subject_id" value="<?php echo $sub['id']; ?>">
                                                <button type="submit" class="text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
