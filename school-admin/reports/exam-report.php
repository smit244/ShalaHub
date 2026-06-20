<?php
$page = 'reports';
$pageTitle = 'Exam Results Report - Shalahub';
$topbarTitle = 'Exam Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$filter_exam = $_GET['exam_id'] ?? '';
$filter_class = $_GET['class_id'] ?? '';

$exams = [];
$classes = [];
$results = [];
$subject_stats = [];
$toppers = [];

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, exam_name FROM exams WHERE school_id = :sid ORDER BY start_date DESC");
        $stmt->execute([':sid' => $school_id]);
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $stmt->execute([':sid' => $school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($filter_exam) {
            // Subject-wise stats
            $query = "SELECT sub.subject_name,
                      COUNT(m.id) as total_students,
                      ROUND(AVG(m.marks_obtained), 1) as avg_marks,
                      MAX(m.marks_obtained) as max_marks,
                      MIN(m.marks_obtained) as min_marks
                      FROM marks m
                      JOIN subjects sub ON m.subject_id = sub.id
                      JOIN students s ON m.student_id = s.id
                      WHERE m.exam_id = :eid AND s.school_id = :sid";
            $params = [':eid' => $filter_exam, ':sid' => $school_id];
            if ($filter_class) {
                $query .= " AND s.class_id = :cid";
                $params[':cid'] = $filter_class;
            }
            $query .= " GROUP BY sub.id, sub.subject_name ORDER BY sub.subject_name";
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $subject_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Toppers (by total marks)
            $query = "SELECT s.first_name, s.last_name, c.class_name, SUM(m.marks_obtained) as total_marks
                      FROM marks m
                      JOIN students s ON m.student_id = s.id
                      LEFT JOIN classes c ON s.class_id = c.id
                      WHERE m.exam_id = :eid AND s.school_id = :sid";
            $params2 = [':eid' => $filter_exam, ':sid' => $school_id];
            if ($filter_class) {
                $query .= " AND s.class_id = :cid";
                $params2[':cid'] = $filter_class;
            }
            $query .= " GROUP BY s.id, s.first_name, s.last_name, c.class_name ORDER BY total_marks DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute($params2);
            $toppers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // All results
            $query = "SELECT s.first_name, s.last_name, c.class_name, sub.subject_name, m.marks_obtained
                      FROM marks m
                      JOIN students s ON m.student_id = s.id
                      LEFT JOIN classes c ON s.class_id = c.id
                      JOIN subjects sub ON m.subject_id = sub.id
                      WHERE m.exam_id = :eid AND s.school_id = :sid";
            $params3 = [':eid' => $filter_exam, ':sid' => $school_id];
            if ($filter_class) {
                $query .= " AND s.class_id = :cid";
                $params3[':cid'] = $filter_class;
            }
            $query .= " ORDER BY s.first_name, sub.subject_name";
            $stmt = $conn->prepare($query);
            $stmt->execute($params3);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="mb-6">
            <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
            <h1 class="text-2xl font-bold text-gray-900">Exam Results Report</h1>
            <p class="text-sm text-gray-500 mt-1">Exam-wise results, class toppers, and subject analysis.</p>
        </div>

        <!-- Filter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <form method="GET" class="flex flex-col md:flex-row gap-5 items-end">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Select Exam <span class="text-rose-500">*</span></label>
                    <select name="exam_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                            <option value="<?php echo $e['id']; ?>" <?php echo ($filter_exam == $e['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['exam_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Class (Optional)</label>
                    <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_class == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="bg-gray-800 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-900 transition-colors shadow-sm">
                        <i class="fa-solid fa-filter mr-2"></i> Load Results
                    </button>
                </div>
            </form>
        </div>

        <?php if ($filter_exam): ?>

        <!-- Subject-wise Stats -->
        <?php if (!empty($subject_stats)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-chart-bar text-purple-500 mr-2"></i> Subject-wise Analysis</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">Subject</th>
                            <th class="p-4 text-center">Students</th>
                            <th class="p-4 text-center">Average</th>
                            <th class="p-4 text-center">Highest</th>
                            <th class="p-4 text-center">Lowest</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($subject_stats as $ss): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($ss['subject_name']); ?></td>
                            <td class="p-4 text-center text-sm text-gray-600"><?php echo $ss['total_students']; ?></td>
                            <td class="p-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-600"><?php echo $ss['avg_marks']; ?></span>
                            </td>
                            <td class="p-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600"><?php echo $ss['max_marks']; ?></span>
                            </td>
                            <td class="p-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-600"><?php echo $ss['min_marks']; ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Toppers -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-trophy text-amber-500 mr-2"></i> Top 10 Scorers</h3>
                </div>
                <div class="p-4">
                    <?php if (empty($toppers)): ?>
                        <p class="text-center text-gray-400 py-4">No results found.</p>
                    <?php else: ?>
                        <div class="space-y-2">
                            <?php foreach ($toppers as $i => $tp): ?>
                            <div class="flex items-center gap-3 p-3 rounded-xl <?php echo ($i < 3) ? 'bg-amber-50/50 border border-amber-100' : 'bg-gray-50/50 border border-gray-100'; ?>">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm font-extrabold shrink-0 
                                    <?php echo ($i === 0) ? 'bg-amber-400 text-white' : (($i === 1) ? 'bg-gray-300 text-white' : (($i === 2) ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-500')); ?>">
                                    <?php echo $i + 1; ?>
                                </div>
                                <div class="flex-1">
                                    <p class="font-bold text-gray-900 text-sm"><?php echo htmlspecialchars($tp['first_name'] . ' ' . $tp['last_name']); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($tp['class_name'] ?? ''); ?></p>
                                </div>
                                <span class="text-sm font-extrabold text-indigo-600"><?php echo number_format($tp['total_marks'], 1); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Subject Visual Bars -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-chart-simple text-indigo-500 mr-2"></i> Average Marks by Subject</h3>
                </div>
                <div class="p-6">
                    <?php if (empty($subject_stats)): ?>
                        <p class="text-center text-gray-400 py-4">No data available.</p>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($subject_stats as $ss): ?>
                            <?php $bar_pct = min(100, $ss['avg_marks']); ?>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($ss['subject_name']); ?></span>
                                    <span class="text-sm font-bold text-gray-900"><?php echo $ss['avg_marks']; ?></span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-500 <?php echo ($ss['avg_marks'] >= 70) ? 'bg-emerald-500' : (($ss['avg_marks'] >= 40) ? 'bg-amber-500' : 'bg-rose-500'); ?>" style="width: <?php echo max(2, $bar_pct); ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Full Results Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-table text-gray-500 mr-2"></i> Detailed Results</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <th class="p-4">Student</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Subject</th>
                            <th class="p-4 text-center">Marks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($results)): ?>
                            <tr><td colspan="5" class="p-8 text-center text-gray-400"><p>No results found for this exam.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($results as $i => $r): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($r['class_name'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($r['subject_name']); ?></td>
                                <td class="p-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?php echo ($r['marks_obtained'] >= 70) ? 'bg-emerald-50 text-emerald-600' : (($r['marks_obtained'] >= 40) ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-600'); ?>">
                                        <?php echo number_format($r['marks_obtained'], 1); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php else: ?>
        <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-gray-100">
            <div class="w-20 h-20 rounded-full bg-purple-50 flex items-center justify-center text-purple-400 mx-auto mb-5">
                <i class="fa-solid fa-chart-bar text-3xl"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Select an Exam</h2>
            <p class="text-gray-500">Choose an exam from the filter above to view its results analysis.</p>
        </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
