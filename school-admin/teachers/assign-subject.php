<?php
$page = 'teachers';
$pageTitle = 'Assign Subjects - Schoolos';
$topbarTitle = 'Assign Subjects';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_GET['id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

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

$allSubjects = [];
if ($conn) {
    try {
        $subStmt = $conn->prepare("SELECT id, class_id, subject_name FROM subjects WHERE school_id = :sid ORDER BY subject_name ASC");
        $subStmt->execute([':sid' => $school_id]);
        $allSubjects = $subStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_subject'])) {
    $class_id = $_POST['class_id'] ?? '';
    $subject_name = trim($_POST['subject_name'] ?? '');
    
    if ($class_id && $subject_name) {
        try {
            // Find or create subject
            $subStmt = $conn->prepare("SELECT id FROM subjects WHERE school_id = :sid AND class_id = :cid AND subject_name = :subj");
            $subStmt->execute([':sid' => $school_id, ':cid' => $class_id, ':subj' => $subject_name]);
            $subject = $subStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($subject) {
                $subject_id = $subject['id'];
            } else {
                $insSub = $conn->prepare("INSERT INTO subjects (school_id, class_id, subject_name) VALUES (:sid, :cid, :subj)");
                $insSub->execute([':sid' => $school_id, ':cid' => $class_id, ':subj' => $subject_name]);
                $subject_id = $conn->lastInsertId();
            }

            // Check if already assigned
            $checkStmt = $conn->prepare("SELECT id FROM teacher_subjects WHERE teacher_id = :tid AND class_id = :cid AND subject_id = :subid");
            $checkStmt->execute([':tid' => $teacher_id, ':cid' => $class_id, ':subid' => $subject_id]);
            
            if ($checkStmt->rowCount() > 0) {
                $_SESSION['error'] = "This subject is already assigned to this teacher for the selected class.";
            } else {
                $insertStmt = $conn->prepare("INSERT INTO teacher_subjects (teacher_id, class_id, subject_id) VALUES (:tid, :cid, :subid)");
                $insertStmt->execute([
                    ':tid' => $teacher_id,
                    ':cid' => $class_id,
                    ':subid' => $subject_id
                ]);
                $_SESSION['success'] = "Successfully assigned '$subject_name' in Class $class_id.";
                echo "<script>window.location.href = 'assign-subject.php?id=$teacher_id';</script>";
                exit;
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error assigning subject: " . $e->getMessage();
        }
    }
}

// Handle Unassign
if (isset($_GET['remove']) && $conn) {
    $remove_id = $_GET['remove'];
    try {
        $delStmt = $conn->prepare("DELETE FROM teacher_subjects WHERE id = :id AND teacher_id = :tid");
        $delStmt->execute([':id' => $remove_id, ':tid' => $teacher_id]);
        $_SESSION['success'] = "Subject assignment removed successfully.";
        echo "<script>window.location.href = 'assign-subject.php?id=$teacher_id';</script>";
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error removing subject.";
    }
}

// Fetch current assignments
$assignments = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT ts.id, ts.class_id, s.subject_name 
            FROM teacher_subjects ts 
            LEFT JOIN subjects s ON ts.subject_id = s.id 
            WHERE ts.teacher_id = :tid 
            ORDER BY ts.class_id ASC
        ");
        $stmt->execute([':tid' => $teacher_id]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

$fullName = htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']);
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="view.php?id=<?php echo $teacher_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Profile</a>
                <h1 class="text-2xl font-bold text-gray-900">Assign Subjects</h1>
                <p class="text-sm text-gray-500 mt-1">Manage subjects taught by <?php echo $fullName; ?>.</p>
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
                            <select name="class_id" id="class_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="">Select Class</option>
                <?php foreach($filterClasses as $fc): ?>
                    <option value="<?php echo $fc['id']; ?>"><?php echo htmlspecialchars($fc['class_name'] . ($fc['stream'] ? ' - '.$fc['stream'] : '')); ?></option>
                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject Name *</label>
                            <select name="subject_name" id="subject_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 bg-white">
                                <option value="">Select Class First</option>
                            </select>
                        </div>
                        <button type="submit" name="assign_subject" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm">
                            Assign Subject
                        </button>
                    </form>
                </div>
            </div>

            <!-- Current Assignments -->
            <div class="md:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Subjects Taught</h3>
                    </div>
                    
                    <?php if (empty($assignments)): ?>
                        <div class="p-10 text-center text-gray-500">
                            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-gray-100">
                                <i class="fa-solid fa-book text-2xl text-gray-400"></i>
                            </div>
                            <p>This teacher does not have any assigned subjects yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="p-0">
                            <div class="overflow-x-auto">
<table class="w-full text-left">
                                <thead>
                                    <tr class="bg-gray-50 text-xs text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                        <th class="p-4 font-semibold">Subject</th>
                                        <th class="p-4 font-semibold">Class</th>
                                        <th class="p-4 text-right font-semibold">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($assignments as $assignment): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="p-4 font-medium text-gray-900"><?php echo htmlspecialchars($assignment['subject_name']); ?></td>
                                            <td class="p-4 text-gray-600">Class <?php echo htmlspecialchars($assignment['class_id']); ?></td>
                                            <td class="p-4 text-right">
                                                <a href="?id=<?php echo $teacher_id; ?>&remove=<?php echo $assignment['id']; ?>" onclick="return confirm('Remove this subject?');" class="text-gray-400 hover:text-red-600 p-2 rounded hover:bg-red-50" title="Remove">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>


        </div>
    </div>
</main>

<script>
    const allSubjects = <?php echo json_encode($allSubjects); ?>;
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('subject_name');

    classSelect.addEventListener('change', function() {
        const classId = this.value;
        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
        
        if (classId) {
            const filteredSubjects = allSubjects.filter(sub => sub.class_id == classId);
            if (filteredSubjects.length > 0) {
                filteredSubjects.forEach(sub => {
                    const option = document.createElement('option');
                    option.value = sub.subject_name;
                    option.textContent = sub.subject_name;
                    subjectSelect.appendChild(option);
                });
            } else {
                subjectSelect.innerHTML = '<option value="">No subjects found for this class</option>';
            }
        } else {
            subjectSelect.innerHTML = '<option value="">Select Class First</option>';
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
