<?php
$page = 'reports';
$pageTitle = 'Custom Report - Schoolos';
$topbarTitle = 'Custom Report Builder';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$module = $_GET['module'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$filter_class = $_GET['class_id'] ?? '';

$classes = [];
$results = [];
$columns = [];

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $stmt->execute([':sid' => $school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($module) {
            $params = [':sid' => $school_id];

            switch ($module) {
                case 'students':
                    $columns = ['Name', 'Admission No', 'Class', 'Gender', 'Email', 'Phone'];
                    $query = "SELECT s.first_name, s.last_name, s.admission_no, c.class_name, s.gender, s.email, s.phone 
                              FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.school_id = :sid";
                    if ($filter_class) { $query .= " AND s.class_id = :cid"; $params[':cid'] = $filter_class; }
                    $query .= " ORDER BY s.first_name";
                    break;

                case 'teachers':
                    $columns = ['Name', 'Email', 'Phone', 'Status'];
                    $query = "SELECT first_name, last_name, email, phone, status FROM teachers WHERE school_id = :sid ORDER BY first_name";
                    break;

                case 'fees':
                    $columns = ['Receipt No', 'Student', 'Amount', 'Mode', 'Date'];
                    $query = "SELECT fp.receipt_no, s.first_name, s.last_name, fp.amount, fp.payment_mode, fp.payment_date 
                              FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid";
                    if ($date_from) { $query .= " AND fp.payment_date >= :d1"; $params[':d1'] = $date_from; }
                    if ($date_to) { $query .= " AND fp.payment_date <= :d2"; $params[':d2'] = $date_to; }
                    $query .= " ORDER BY fp.id DESC";
                    break;

                case 'attendance':
                    $columns = ['Student', 'Date', 'Status'];
                    $query = "SELECT s.first_name, s.last_name, a.attendance_date, a.status 
                              FROM attendance_students a JOIN students s ON a.student_id = s.id WHERE s.school_id = :sid";
                    if ($filter_class) { $query .= " AND s.class_id = :cid"; $params[':cid'] = $filter_class; }
                    if ($date_from) { $query .= " AND a.attendance_date >= :d1"; $params[':d1'] = $date_from; }
                    if ($date_to) { $query .= " AND a.attendance_date <= :d2"; $params[':d2'] = $date_to; }
                    $query .= " ORDER BY a.attendance_date DESC LIMIT 200";
                    break;

                default:
                    $query = null;
            }

            if (isset($query)) {
                $stmt = $conn->prepare($query);
                $stmt->execute($params);
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="mb-6">
            <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
            <h1 class="text-2xl font-bold text-gray-900">Custom Report Builder</h1>
            <p class="text-sm text-gray-500 mt-1">Select a module and apply filters to generate a custom report.</p>
        </div>

        <!-- Filter Form -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5 items-end">
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Module <span class="text-rose-500">*</span></label>
                    <select name="module" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500" required>
                        <option value="">Select Module</option>
                        <option value="students" <?php echo ($module == 'students') ? 'selected' : ''; ?>>Students</option>
                        <option value="teachers" <?php echo ($module == 'teachers') ? 'selected' : ''; ?>>Teachers</option>
                        <option value="fees" <?php echo ($module == 'fees') ? 'selected' : ''; ?>>Fee Payments</option>
                        <option value="attendance" <?php echo ($module == 'attendance') ? 'selected' : ''; ?>>Attendance</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Class</label>
                    <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_class == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <button type="submit" class="w-full bg-indigo-600 text-white px-6 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm">
                        <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Generate
                    </button>
                </div>
            </form>
        </div>

        <?php if ($module): ?>
        <!-- Results -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 flex items-center">
                    <i class="fa-solid fa-table text-indigo-500 mr-2"></i> 
                    Results — <?php echo ucfirst($module); ?> 
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 text-xs font-bold"><?php echo count($results); ?> rows</span>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <?php foreach ($columns as $col): ?>
                                <th class="p-4"><?php echo $col; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($results)): ?>
                            <tr><td colspan="<?php echo count($columns) + 1; ?>" class="p-8 text-center text-gray-400"><p>No results found for the selected filters.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($results as $i => $row): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <?php 
                                $vals = array_values($row);
                                // Combine first_name + last_name for display
                                if (in_array($module, ['students', 'attendance', 'fees'])) {
                                    $name = $vals[0] . ' ' . $vals[1];
                                    array_splice($vals, 0, 2, [$name]);
                                }
                                foreach ($vals as $j => $v): ?>
                                    <td class="p-4 text-sm <?php echo ($j === 0) ? 'font-semibold text-gray-900' : 'text-gray-600'; ?>">
                                        <?php 
                                        if ($module === 'fees' && $j === 2) echo '₹' . number_format($v, 2);
                                        elseif (strpos($v ?? '', '-') !== false && strlen($v ?? '') === 10 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) echo date('d M, Y', strtotime($v));
                                        else echo htmlspecialchars($v ?? '-');
                                        ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-gray-100">
            <div class="w-20 h-20 rounded-full bg-rose-50 flex items-center justify-center text-rose-400 mx-auto mb-5">
                <i class="fa-solid fa-sliders text-3xl"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Build Your Report</h2>
            <p class="text-gray-500">Select a module and apply filters above to generate a custom report.</p>
        </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
