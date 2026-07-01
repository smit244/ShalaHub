<?php
$page = 'assignments';
$pageTitle = 'Edit Assignment - SchoolOS';
$topbarTitle = 'Edit Assignment';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$school_id = $_SESSION['school_id'] ?? 0;
$teacher_id = $_SESSION['teacher_id'] ?? 0;
$assignment_id = $_GET['id'] ?? 0;

$success_msg = '';
$error_msg = '';

$assignment = null;
$classes = [];
$sections = [];
$subjects = [];
$chapters = [];

if ($conn && $assignment_id) {
    // Fetch assignment
    $stmt = $conn->prepare("SELECT * FROM assignments WHERE id = :id AND teacher_id = :tid AND school_id = :sid");
    $stmt->execute([':id' => $assignment_id, ':tid' => $teacher_id, ':sid' => $school_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
    }

    // Fetch lists
    $stmt = $conn->prepare("SELECT * FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT s.*, c.class_name FROM sections s JOIN classes c ON s.class_id = c.id WHERE c.school_id = :sid ORDER BY c.class_name, s.section_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT * FROM subjects WHERE school_id = :sid ORDER BY subject_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT c.*, s.subject_name FROM chapters c JOIN subjects s ON c.subject_id = s.id WHERE s.school_id = :sid ORDER BY s.subject_name, c.chapter_no ASC");
    $stmt->execute([':sid' => $school_id]);
    $chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $subject_id = $_POST['subject_id'] ?? 0;
    $class_section = $_POST['class_section'] ?? '';
    $chapter_id = empty($_POST['chapter_id']) ? null : $_POST['chapter_id'];
    $description = $_POST['description'] ?? '';
    $total_marks = $_POST['total_marks'] ?? 0;
    $passing_marks = $_POST['passing_marks'] ?? 0;
    $due_date = $_POST['due_date'] ?? '';
    $type = $_POST['type'] ?? 'Homework';
    $action = $_POST['action'] ?? 'Draft'; 
    $status = ($action === 'Draft') ? 'Draft' : 'Published'; 

    list($class_id, $section_id) = explode('-', $class_section . '-0');

    if (empty($title) || empty($subject_id) || empty($class_id) || empty($due_date)) {
        $error_msg = "Please fill in all required fields.";
    } else {
        $file_path = $assignment['file_path'];

        if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../uploads/school_' . $school_id . '/assignments/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid('assgn_') . '.' . $file_extension;
                if (move_uploaded_file($_FILES['document']['tmp_name'], $upload_dir . $new_filename)) {
                    // delete old file
                    if (!empty($file_path) && file_exists($upload_dir . $file_path)) {
                        unlink($upload_dir . $file_path);
                    }
                    $file_path = $new_filename;
                } else {
                    $error_msg = "Failed to upload the file.";
                }
            } else {
                $error_msg = "Invalid file type.";
            }
        }

        if (empty($error_msg)) {
            try {
                $query = "UPDATE assignments SET class_id=:cid, section_id=:secid, subject_id=:subid, chapter_id=:chapid, 
                          title=:title, description=:desc, due_date=:due, type=:type, status=:status, 
                          total_marks=:tmarks, passing_marks=:pmarks, file_path=:file 
                          WHERE id=:id AND teacher_id=:tid";
                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ':cid' => $class_id,
                    ':secid' => $section_id,
                    ':subid' => $subject_id,
                    ':chapid' => $chapter_id,
                    ':title' => $title,
                    ':desc' => $description,
                    ':due' => $due_date,
                    ':type' => $type,
                    ':status' => $status,
                    ':tmarks' => $total_marks,
                    ':pmarks' => $passing_marks,
                    ':file' => $file_path,
                    ':id' => $assignment_id,
                    ':tid' => $teacher_id
                ]);

                $_SESSION['success'] = "Assignment updated successfully!";
                echo "<script>window.location.href='index.php';</script>";
                exit;

            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Assignments
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Edit Assignment</h1>
    </div>

    <?php if ($error_msg): ?>
    <div class="mb-6 p-4 bg-rose-50 border border-rose-100 rounded-xl flex items-start gap-3 fade-up">
        <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5"></i>
        <div>
            <h4 class="text-sm font-bold text-rose-800">Error</h4>
            <p class="text-xs text-rose-600 mt-1"><?php echo htmlspecialchars($error_msg); ?></p>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data" class="grid grid-cols-1 xl: grid-cols-1 md:grid-cols-3  gap-6 fade-up fade-up-1">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <div class="xl:col-span-2 space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Basic Information</h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assignment Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($assignment['title']); ?>" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all">
                    </div>

                    <div class="grid grid-cols-1 md: grid-cols-1 md:grid-cols-2  gap-5">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Subject <span class="text-rose-500">*</span></label>
                            <select name="subject_id" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Subject</option>
                                <?php foreach($subjects as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php if($assignment['subject_id'] == $s['id']) echo 'selected'; ?>><?php echo htmlspecialchars($s['subject_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Chapter / Topic</label>
                            <select name="chapter_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                                <option value="">Select Topic</option>
                                <?php foreach($chapters as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php if($assignment['chapter_id'] == $c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['subject_name'] . ' - ' . $c['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Instructions / Description</label>
                        <textarea name="description" rows="5" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all"><?php echo htmlspecialchars($assignment['description']); ?></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Attachments (Optional)</label>
                        <?php if(!empty($assignment['file_path'])): ?>
                            <p class="text-sm text-gray-500 mb-2">Current File: <a href="../../uploads/assignments/<?php echo $assignment['file_path']; ?>" target="_blank" class="text-indigo-600 underline"><?php echo $assignment['file_path']; ?></a></p>
                        <?php endif; ?>
                        <input type="file" name="document" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-200 p-2 rounded-lg">
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="panel p-6">
                <h3 class="text-base font-bold text-gray-900 mb-5 border-b border-gray-100 pb-3">Assignment Settings</h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assignment Type</label>
                        <select name="type" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                            <option value="Homework" <?php if($assignment['type']=='Homework') echo 'selected'; ?>>Homework</option>
                            <option value="Project" <?php if($assignment['type']=='Project') echo 'selected'; ?>>Project</option>
                            <option value="Activity" <?php if($assignment['type']=='Activity') echo 'selected'; ?>>Activity</option>
                            <option value="Worksheet" <?php if($assignment['type']=='Worksheet') echo 'selected'; ?>>Worksheet</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Assign To Class & Section <span class="text-rose-500">*</span></label>
                        <select name="class_section" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-white">
                            <option value="">Select Target Audience</option>
                            <?php foreach($sections as $s): ?>
                            <option value="<?php echo $s['class_id'].'-'.$s['id']; ?>" <?php if($assignment['class_id']==$s['class_id'] && $assignment['section_id']==$s['id']) echo 'selected'; ?>><?php echo htmlspecialchars($s['class_name'].' - '.$s['section_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid  grid-cols-1 md:grid-cols-2  gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Total Marks</label>
                            <input type="number" name="total_marks" value="<?php echo htmlspecialchars($assignment['total_marks']); ?>" min="0" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Passing Marks</label>
                            <input type="number" name="passing_marks" value="<?php echo htmlspecialchars($assignment['passing_marks']); ?>" min="0" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Due Date & Time <span class="text-rose-500">*</span></label>
                        <?php 
                        $formatted_due_date = date('Y-m-d\TH:i', strtotime($assignment['due_date']));
                        ?>
                        <input type="datetime-local" name="due_date" value="<?php echo $formatted_due_date; ?>" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none text-gray-700">
                    </div>
                </div>
            </div>

            <div class="panel p-6 bg-gray-50 border-indigo-100">
                <div class="flex flex-col gap-3">
                    <button type="submit" name="action" value="Publish" class="w-full py-3 bg-indigo-600 text-white text-sm font-bold rounded-lg shadow-sm hover:bg-indigo-700 transition-colors flex items-center justify-center">
                        <i class="fa-solid fa-paper-plane mr-2"></i> Update & Publish
                    </button>
                    <button type="submit" name="action" value="Draft" class="w-full py-3 bg-white border border-indigo-200 text-indigo-700 text-sm font-bold rounded-lg hover:bg-indigo-50 transition-colors flex items-center justify-center">
                        Save as Draft
                    </button>
                </div>
            </div>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

