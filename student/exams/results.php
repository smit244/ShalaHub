<?php
$page = 'exams';
$pageTitle = 'My Results - ShalaHub';
$topbarTitle = 'Exam Results';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$student_id = $_SESSION['student_profile_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

$database = new Database();
$conn = $database->getConnection();

$published_exams = [];
if ($conn) {
    try {
        // Fetch all published exams that have subjects configured for this class
        $stmt = $conn->prepare("
            SELECT DISTINCT e.id, e.exam_name, e.start_date, e.end_date 
            FROM exams e 
            JOIN exam_subjects es ON e.id = es.exam_id 
            WHERE e.school_id = :sid AND e.is_published = 1 AND es.class_id = :cid
            ORDER BY e.id DESC
        ");
        $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
        $published_exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error fetching published exams.";
    }
}

$selected_exam = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$report_card = null;
$overall_stats = [
    'total_max' => 0,
    'total_obtained' => 0,
    'percentage' => 0,
    'is_pass' => true
];

if ($conn && $selected_exam) {
    // Validate if it's a published exam
    $is_valid = false;
    foreach ($published_exams as $pe) {
        if ($pe['id'] == $selected_exam) {
            $is_valid = true;
            break;
        }
    }

    if ($is_valid) {
        // Fetch report card details
        $marks_q = $conn->prepare("
            SELECT sub.subject_name, es.max_marks, es.passing_marks, m.marks_obtained 
            FROM exam_subjects es 
            JOIN subjects sub ON es.subject_id = sub.id 
            LEFT JOIN marks m ON m.subject_id = es.subject_id AND m.exam_id = es.exam_id AND m.student_id = :sid 
            WHERE es.exam_id = :eid AND es.class_id = :cid
        ");
        $marks_q->execute([
            ':sid' => $student_id,
            ':eid' => $selected_exam,
            ':cid' => $class_id
        ]);
        
        $report_card = $marks_q->fetchAll(PDO::FETCH_ASSOC);
        
        if ($report_card) {
            foreach ($report_card as $row) {
                $overall_stats['total_max'] += $row['max_marks'];
                $obtained = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : 0;
                $overall_stats['total_obtained'] += $obtained;
                
                if ($obtained < $row['passing_marks']) {
                    $overall_stats['is_pass'] = false;
                }
            }
            if ($overall_stats['total_max'] > 0) {
                $overall_stats['percentage'] = round(($overall_stats['total_obtained'] / $overall_stats['total_max']) * 100, 2);
            }
            
            // Calculate Grade
            $pct = $overall_stats['percentage'];
            if (!$overall_stats['is_pass']) {
                $overall_stats['grade'] = 'F';
            } elseif ($pct >= 90) {
                $overall_stats['grade'] = 'A+';
            } elseif ($pct >= 80) {
                $overall_stats['grade'] = 'A';
            } elseif ($pct >= 70) {
                $overall_stats['grade'] = 'B';
            } elseif ($pct >= 60) {
                $overall_stats['grade'] = 'C';
            } elseif ($pct >= 50) {
                $overall_stats['grade'] = 'D';
            } else {
                $overall_stats['grade'] = 'F';
            }

            // Calculate Rank
            $rank_q = $conn->prepare("
                SELECT m.student_id, SUM(m.marks_obtained) as total
                FROM marks m
                JOIN students s ON m.student_id = s.id
                WHERE m.exam_id = :eid AND s.class_id = :cid
                GROUP BY m.student_id
                ORDER BY total DESC
            ");
            $rank_q->execute([':eid' => $selected_exam, ':cid' => $class_id]);
            $peer_totals = $rank_q->fetchAll(PDO::FETCH_ASSOC);
            
            $rank = 1;
            $prev_total = null;
            $actual_rank = 1;
            $student_rank = '-';
            
            foreach ($peer_totals as $idx => $pt) {
                if ($prev_total !== null && $pt['total'] < $prev_total) {
                    $rank = $idx + 1;
                }
                if ($pt['student_id'] == $student_id) {
                    $student_rank = $rank;
                    break;
                }
                $prev_total = $pt['total'];
            }
            
            $overall_stats['rank'] = $student_rank;
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 bg-gray-50/50">
    <div class="mb-6 fade-up">
        <a href="exam-list.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-indigo-600 mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Timetable
        </a>
        <h1 class="text-2xl font-bold text-gray-900">My Exam Results</h1>
        <p class="text-sm text-gray-500 mt-1">View your report cards for published examinations.</p>
    </div>

    <!-- Filter Panel -->
    <div class="panel p-6 mb-8 border border-gray-100 shadow-sm rounded-2xl bg-white fade-up fade-up-1">
        <form method="GET" action="" class="flex flex-col sm:flex-row gap-4 items-end">
            <div class="flex-1">
                <label class="block text-sm font-bold text-gray-700 mb-2">Select Published Exam</label>
                <select name="exam_id" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required onchange="this.form.submit()">
                    <option value="">-- Choose Exam --</option>
                    <?php foreach ($published_exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>" <?php echo $selected_exam == $exam['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($exam['exam_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <?php if ($selected_exam): ?>
        <?php if (!$report_card): ?>
            <div class="panel p-8 text-center rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                    <i class="fa-solid fa-folder-open text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">No Results Found</h3>
                <p class="text-sm text-gray-500">Your report card for this exam is currently unavailable.</p>
            </div>
        <?php else: ?>
            <div id="report-card-container" class="fade-up fade-up-2">
                <!-- Report Card Summary -->
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
                    <!-- Total Marks -->
                    <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex flex-col items-center justify-center text-center col-span-2 lg:col-span-1">
                        <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-3">
                            <i class="fa-solid fa-bullseye"></i>
                        </div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total Marks</p>
                        <h3 class="text-2xl font-black text-gray-900">
                            <?php echo $overall_stats['total_obtained']; ?> <span class="text-sm text-gray-400 font-medium">/ <?php echo $overall_stats['total_max']; ?></span>
                        </h3>
                    </div>
                    
                    <!-- Percentage -->
                    <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex flex-col items-center justify-center text-center">
                        <div class="w-12 h-12 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-3">
                            <i class="fa-solid fa-percent"></i>
                        </div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Percentage</p>
                        <h3 class="text-2xl font-black text-indigo-600"><?php echo $overall_stats['percentage']; ?>%</h3>
                    </div>

                    <!-- Grade -->
                    <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex flex-col items-center justify-center text-center">
                        <div class="w-12 h-12 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-3">
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Overall Grade</p>
                        <h3 class="text-2xl font-black text-purple-600"><?php echo htmlspecialchars($overall_stats['grade']); ?></h3>
                    </div>

                    <!-- Rank -->
                    <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex flex-col items-center justify-center text-center">
                        <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-3">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Class Rank</p>
                        <h3 class="text-2xl font-black text-amber-600">
                            <?php 
                                $r = $overall_stats['rank'];
                                if ($r !== '-') {
                                    $ends = array('th','st','nd','rd','th','th','th','th','th','th');
                                    if (($r %100) >= 11 && ($r%100) <= 13)
                                       echo $r . 'th';
                                    else
                                       echo $r . $ends[$r % 10];
                                } else {
                                    echo '-';
                                }
                            ?>
                        </h3>
                    </div>

                    <!-- Final Result -->
                    <div class="panel p-6 rounded-2xl shadow-sm border border-gray-100 bg-white flex flex-col items-center justify-center text-center col-span-2 lg:col-span-1">
                        <div class="w-12 h-12 rounded-full <?php echo $overall_stats['is_pass'] ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'; ?> flex items-center justify-center text-xl mb-3">
                            <i class="fa-solid <?php echo $overall_stats['is_pass'] ? 'fa-award' : 'fa-xmark'; ?>"></i>
                        </div>
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Final Result</p>
                        <h3 class="text-2xl font-black <?php echo $overall_stats['is_pass'] ? 'text-emerald-600' : 'text-rose-600'; ?>">
                            <?php echo $overall_stats['is_pass'] ? 'PASS' : 'FAIL'; ?>
                        </h3>
                    </div>
                </div>

                <!-- Detailed Subjects -->
                <div class="panel border border-gray-100 shadow-sm rounded-2xl overflow-hidden bg-white">
                    <div class="px-6 py-5 border-b border-gray-100 bg-gray-50/50 flex items-center justify-between">
                        <h3 class="font-bold text-gray-800"><i class="fa-solid fa-file-invoice mr-2 text-indigo-500"></i> Detailed Marks Breakdown</h3>
                        <button onclick="window.print()" class="text-sm font-bold text-indigo-600 hover:text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-4 py-2 rounded-lg transition-colors flex items-center">
                            <i class="fa-solid fa-print mr-2"></i> Print
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-white border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                                    <th class="px-6 py-4">Subject</th>
                                    <th class="px-6 py-4 text-center">Max Marks</th>
                                    <th class="px-6 py-4 text-center">Passing Marks</th>
                                    <th class="px-6 py-4 text-center">Marks Obtained</th>
                                    <th class="px-6 py-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php foreach ($report_card as $row): ?>
                                    <?php 
                                        $obt = $row['marks_obtained'] !== null ? floatval($row['marks_obtained']) : null; 
                                        $is_sub_pass = ($obt !== null && $obt >= $row['passing_marks']);
                                    ?>
                                    <tr class="hover:bg-gray-50/50 transition-colors">
                                        <td class="px-6 py-4 font-bold text-sm text-gray-900">
                                            <?php echo htmlspecialchars($row['subject_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center font-semibold text-gray-600">
                                            <?php echo $row['max_marks']; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center text-sm text-gray-500">
                                            <?php echo $row['passing_marks']; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($obt !== null): ?>
                                                <span class="font-black text-gray-900"><?php echo $obt; ?></span>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($obt !== null): ?>
                                                <?php if ($is_sub_pass): ?>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider">Pass</span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider">Fail</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php elseif (empty($published_exams)): ?>
        <div class="panel p-12 text-center rounded-2xl shadow-sm border border-gray-100 bg-white fade-up fade-up-2">
            <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4 border border-gray-100">
                <i class="fa-solid fa-hourglass-half text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">No Published Results</h3>
            <p class="text-sm text-gray-500">Your school has not published any exam results yet. Please check back later.</p>
        </div>
    <?php endif; ?>

</main>

<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #report-card-container, #report-card-container * {
            visibility: visible;
        }
        #report-card-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .fa-print, button {
            display: none !important;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
