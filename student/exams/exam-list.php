<?php
$page = 'exams';
$pageTitle = 'My Exams & Timetable - SchoolOS';
$topbarTitle = 'Exam Timetable';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$exams = [];
if ($conn) {
    // Ensure is_published column exists
    try {
        $col_check = $conn->query("SHOW COLUMNS FROM exams LIKE 'is_published'");
        if ($col_check->rowCount() === 0) {
            $conn->exec("ALTER TABLE exams ADD is_published TINYINT(1) DEFAULT 0");
        }
    } catch (PDOException $e) {}

    try {
        // Fetch all exams
        $stmt = $conn->prepare("SELECT * FROM exams WHERE school_id = :sid ORDER BY id DESC");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $all_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch subjects specifically configured for this student's class
        $stmt_sub = $conn->prepare("
            SELECT es.*, sub.subject_name, sub.subject_code 
            FROM exam_subjects es
            JOIN subjects sub ON es.subject_id = sub.id
            WHERE es.class_id = :cid
            ORDER BY es.exam_date ASC, es.start_time ASC
        ");
        $stmt_sub->bindParam(':cid', $class_id);
        $stmt_sub->execute();
        $class_exam_subjects = $stmt_sub->fetchAll(PDO::FETCH_ASSOC);

        // Group subjects by exam
        $grouped_subjects = [];
        foreach ($class_exam_subjects as $sub) {
            $grouped_subjects[$sub['exam_id']][] = $sub;
        }

        // Only keep exams that have subjects configured for this class
        foreach ($all_exams as $exam) {
            if (isset($grouped_subjects[$exam['id']])) {
                $exam['timetable'] = $grouped_subjects[$exam['id']];
                $exams[] = $exam;
            }
        }
    } catch (PDOException $e) {
        $error = "Error fetching exam details.";
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <h1 class="text-2xl font-bold text-gray-900">Exam Timetable</h1>
        <p class="text-sm text-gray-500 mt-1">View your upcoming examination schedules and subject details.</p>
    </div>

    <!-- Quick Links -->
    <div class="mb-8 fade-up fade-up-1">
        <a href="results.php" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-indigo-700 transition-colors">
            <i class="fa-solid fa-square-poll-vertical mr-2 text-indigo-200"></i> View Published Results
        </a>
    </div>

    <div class="space-y-8 fade-up fade-up-2">
        <?php if (empty($exams)): ?>
            <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-calendar-xmark text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Upcoming Exams</h3>
                <p class="text-sm text-gray-500">Your school has not scheduled any exams for your class at this moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($exams as $exam): ?>
                <?php
                    $start = strtotime($exam['start_date']);
                    $end = strtotime($exam['end_date']);
                    $is_past = time() > $end;
                    $is_active = time() >= $start && time() <= $end;
                ?>
                <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden bg-white group">
                    <div class="px-6 py-5 border-b border-gray-100 <?php echo $is_active ? 'bg-indigo-50/50' : 'bg-gray-50/50'; ?> flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="font-bold text-lg text-gray-900"><?php echo htmlspecialchars($exam['exam_name']); ?></h3>
                                <?php if ($is_active): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700 uppercase tracking-wider">Ongoing</span>
                                <?php elseif ($is_past): ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-200 text-gray-600 uppercase tracking-wider">Completed</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider">Upcoming</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-500 mt-1 font-medium">
                                <i class="fa-regular fa-calendar mr-1"></i> <?php echo date('M d, Y', $start); ?> - <?php echo date('M d, Y', $end); ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-3 mt-4 sm:mt-0 sm:ml-auto">
                            <?php if (isset($exam['is_published']) && $exam['is_published'] == 1): ?>
                                <a href="results.php?exam_id=<?php echo $exam['id']; ?>" class="inline-flex items-center text-sm font-bold text-emerald-600 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition-colors shrink-0">
                                    <i class="fa-solid fa-ranking-star mr-2"></i> Results Published!
                                </a>
                            <?php endif; ?>
                            <a href="hall-ticket.php?exam_id=<?php echo $exam['id']; ?>" target="_blank" class="inline-flex items-center text-sm font-bold text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition-colors shrink-0">
                                <i class="fa-solid fa-id-card mr-2"></i> Hall Ticket
                            </a>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-white border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                    <th class="px-6 py-4">Date</th>
                                    <th class="px-6 py-4">Subject</th>
                                    <th class="px-6 py-4">Timing</th>
                                    <th class="px-6 py-4 text-center">Max Marks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php foreach ($exam['timetable'] as $sub): ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <span class="font-bold text-gray-900"><?php echo !empty($sub['exam_date']) ? date('M d, Y', strtotime($sub['exam_date'])) : 'TBA'; ?></span>
                                                <span class="text-xs text-gray-500"><?php echo !empty($sub['exam_date']) ? date('l', strtotime($sub['exam_date'])) : '-'; ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="font-bold text-sm text-gray-900"><?php echo htmlspecialchars($sub['subject_name']); ?></p>
                                            <p class="text-[10px] text-gray-400 font-medium uppercase tracking-wider mt-0.5"><?php echo htmlspecialchars($sub['subject_code']); ?></p>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if (!empty($sub['start_time']) && !empty($sub['end_time'])): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold bg-gray-100 text-gray-700">
                                                    <i class="fa-regular fa-clock mr-1.5 text-gray-400"></i>
                                                    <?php echo date('h:i A', strtotime($sub['start_time'])); ?> - <?php echo date('h:i A', strtotime($sub['end_time'])); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400 font-medium">To Be Announced</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="font-bold text-gray-900"><?php echo $sub['max_marks']; ?></span>
                                            <span class="text-xs text-gray-400 block mt-0.5">(Pass: <?php echo $sub['passing_marks']; ?>)</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
