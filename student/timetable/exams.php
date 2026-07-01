<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
$page = 'exam-timetable';
$pageTitle = 'Exam Timetable - Student Portal';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_profile_id'] ?? $_SESSION['student_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$exams = [];

if ($conn && $class_id) {
    try {
        // Group by exam
        $query = "SELECT e.exam_name, e.start_date as exam_start, e.end_date as exam_end, 
                         es.exam_date, es.start_time, es.end_time, es.max_marks, es.passing_marks,
                         s.subject_name 
                  FROM exams e
                  JOIN exam_subjects es ON e.id = es.exam_id
                  JOIN subjects s ON es.subject_id = s.id
                  WHERE es.class_id = :class_id AND e.is_published = 1
                  ORDER BY e.start_date DESC, es.exam_date ASC, es.start_time ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([':class_id' => $class_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $row) {
            $examName = $row['exam_name'];
            if (!isset($exams[$examName])) {
                $exams[$examName] = [];
            }
            $exams[$examName][] = $row;
        }
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-8">
    <div class="max-w-5xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 fade-up">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Exam Timetable</h1>
                <p class="text-sm text-gray-500 mt-1">Schedules for your upcoming and past examinations</p>
            </div>
            <button class="mt-4 md:mt-0 flex items-center justify-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2 rounded-xl hover:bg-gray-50 transition-colors shadow-sm text-sm font-semibold">
                <i class="fa-solid fa-download"></i>
                Download PDF
            </button>
        </div>

        <div class="space-y-8 fade-up fade-up-1">
            <?php if(empty($exams)): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-clipboard-list text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">No Exams Scheduled</h3>
                    <p class="text-sm text-gray-500 mt-1">There are no published exam timetables for your class right now.</p>
                </div>
            <?php else: ?>
                <?php foreach($exams as $examName => $subjects): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-6 py-5 border-b border-gray-50 bg-indigo-50/50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-indigo-900 flex items-center gap-2">
                                    <i class="fa-solid fa-file-signature text-indigo-500"></i>
                                    <?php echo htmlspecialchars($examName); ?>
                                </h3>
                                <p class="text-xs text-indigo-600/70 font-semibold mt-1 uppercase tracking-wider">
                                    <?php echo count($subjects); ?> Subjects
                                </p>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                                        <th class="px-6 py-4 text-left">Date</th>
                                        <th class="px-6 py-4 text-left">Subject</th>
                                        <th class="px-6 py-4 text-left">Time</th>
                                        <th class="px-6 py-4 text-center">Max Marks</th>
                                        <th class="px-6 py-4 text-center">Passing</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <?php foreach($subjects as $sub): ?>
                                    <tr class="hover:bg-gray-50/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-lg bg-gray-50 border border-gray-100 flex flex-col items-center justify-center">
                                                    <span class="text-[10px] font-bold text-gray-400 uppercase leading-none"><?php echo date('M', strtotime($sub['exam_date'])); ?></span>
                                                    <span class="text-sm font-black text-gray-800 leading-none mt-0.5"><?php echo date('d', strtotime($sub['exam_date'])); ?></span>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-semibold text-gray-800"><?php echo date('l', strtotime($sub['exam_date'])); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($sub['subject_name']); ?></span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-100">
                                                <i class="fa-regular fa-clock"></i>
                                                <?php echo date('h:i A', strtotime($sub['start_time'])) . ' - ' . date('h:i A', strtotime($sub['end_time'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="text-sm font-semibold text-gray-700"><?php echo $sub['max_marks']; ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="text-sm font-semibold text-emerald-600"><?php echo $sub['passing_marks']; ?></span>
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

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
