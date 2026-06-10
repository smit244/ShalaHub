<?php
$page = 'exams';
$pageTitle = 'Publish Exam Results - Shalahub';
$topbarTitle = 'Publish Results';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../school-admin/helpers/send_result_email.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$error = '';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS `exams` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `school_id` int(11) NOT NULL,
            `exam_name` varchar(255) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `is_published` tinyint(1) DEFAULT 0,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        
        $col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
        }
    } catch (PDOException $e) {}
}

if ($conn && isset($_GET['action']) && isset($_GET['exam_id'])) {
    $action = $_GET['action'];
    $exam_id = intval($_GET['exam_id']);
    
    if ($action === 'publish' || $action === 'unpublish') {
        $status = ($action === 'publish') ? 1 : 0;
        try {
            $update_sql = "UPDATE exams SET is_published = :status WHERE id = :eid AND school_id = :sid";
            $stmt = $conn->prepare($update_sql);
            $stmt->execute([':status' => $status, ':eid' => $exam_id, ':sid' => $school_id]);
            
            if ($status == 1) {
                // Fetch exam name
                $exam_stmt = $conn->prepare("SELECT exam_name FROM exams WHERE id = :eid");
                $exam_stmt->execute([':eid' => $exam_id]);
                $exam_name = $exam_stmt->fetchColumn();

                // Fetch students who have marks for this exam
                $st_stmt = $conn->prepare("
                    SELECT DISTINCT s.id, s.first_name, s.last_name, s.email, s.class_id 
                    FROM students s 
                    JOIN marks m ON m.student_id = s.id 
                    WHERE m.exam_id = :eid AND s.status = 'active'
                ");
                $st_stmt->execute([':eid' => $exam_id]);
                $students = $st_stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($students as $student) {
                    $student_id = $student['id'];
                    $class_id = $student['class_id'];
                    
                    // Fetch marks and subjects for this student
                    $marks_q = $conn->prepare("
                        SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
                        FROM exam_subjects es 
                        JOIN subjects sub ON es.subject_id = sub.id 
                        LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
                        WHERE es.exam_id = :eid AND es.class_id = :cid
                    ");
                    $marks_q->execute([
                        ':sid' => $student_id,
                        ':eid' => $exam_id,
                        ':cid' => $class_id
                    ]);
                    
                    $total_max = 0;
                    $total_obtained = 0;
                    $is_pass = true;
                    $marks_list = [];

                    while ($row = $marks_q->fetch(PDO::FETCH_ASSOC)) {
                        $marks_list[] = $row;
                        $total_max += $row['max_marks'];
                        $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
                        $total_obtained += $obtained;
                        
                        if ($obtained < $row['passing_marks']) {
                            $is_pass = false;
                        }
                    }
                    
                    if ($total_max > 0 && !empty($student['email'])) {
                        $percentage = ($total_obtained / $total_max) * 100;
                        $grade = $is_pass ? 'PASS' : 'FAIL';
                        sendResultEmail($student, $exam_name, $total_max, $total_obtained, round($percentage, 2), $grade, $marks_list);
                    }
                }
            }

            $_SESSION['message'] = ($status == 1) ? "Exam results published successfully! Students have been emailed their results." : "Exam results unpublished. Hidden from students.";
            echo "<script>window.location.href = 'publish-result.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Failed to update status: " . $e->getMessage();
        }
    }
}

$exams = [];
if ($conn) {
    try {
        $stmt_exams = $conn->prepare("SELECT * FROM exams WHERE school_id = :sid ORDER BY id DESC");
        $stmt_exams->execute([':sid' => $school_id]);
        $exams = $stmt_exams->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Failed to fetch exams.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        
        <div class="flex items-center justify-between mb-6">
            <div>
                <a href="exam-list.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Exams</a>
                <h1 class="text-2xl font-bold text-gray-900">Publish Exam Results</h1>
                <p class="text-sm text-gray-500 mt-1">Make exam results visible to students and parents.</p>
            </div>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check mr-2"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50">
                <p class="text-sm text-gray-600">
                    <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i> Publishing an exam will make the results visible to students and parents in their respective portals. You can unpublish anytime.
                </p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4 w-16 text-center">ID</th>
                            <th class="p-4">Exam Name</th>
                            <th class="p-4">Duration</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($exams)): ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-gray-500">No exams found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($exams as $exam): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="p-4 text-center text-sm text-gray-500">#<?php echo $exam['id']; ?></td>
                                    <td class="p-4">
                                        <p class="font-bold text-gray-900"><?php echo htmlspecialchars($exam['exam_name']); ?></p>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center text-sm text-gray-600">
                                            <i class="fa-regular fa-calendar-days text-gray-400 mr-2"></i>
                                            <span><?php echo date('d M, Y', strtotime($exam['start_date'])); ?> <span class="mx-1 text-gray-300">-</span> <?php echo date('d M, Y', strtotime($exam['end_date'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 text-center">
                                        <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <i class="fa-solid fa-eye mr-1"></i> Published
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                <i class="fa-solid fa-eye-slash mr-1"></i> Hidden
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-right">
                                        <div class="flex items-center justify-end space-x-2">
                                            <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                                <a href="?action=unpublish&exam_id=<?php echo $exam['id']; ?>" class="bg-yellow-50 text-yellow-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-yellow-100 transition-colors" onclick="return confirm('Are you sure you want to unpublish? Students will no longer see the results.')">
                                                    Unpublish
                                                </a>
                                            <?php else: ?>
                                                <a href="?action=publish&exam_id=<?php echo $exam['id']; ?>" class="bg-green-50 text-green-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-green-100 transition-colors" onclick="return confirm('Are you sure you want to publish this result?')">
                                                    Publish Result
                                                </a>
                                            <?php endif; ?>
                                            <a href="report-card.php?exam_id=<?php echo $exam['id']; ?>" class="bg-blue-50 text-blue-700 px-3 py-1.5 rounded text-sm font-medium hover:bg-blue-100 transition-colors" title="View Report Cards">
                                                Report Cards
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
