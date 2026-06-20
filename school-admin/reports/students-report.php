<?php
$page = 'reports';
$pageTitle = 'Students Report - Shalahub';
$topbarTitle = 'Students Report';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$filter_class = $_GET['class_id'] ?? '';

// Fetch classes for filter
$classes = [];
$class_data = [];
$gender_data = ['Male' => 0, 'Female' => 0, 'Other' => 0];
$total_students = 0;

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $stmt->execute([':sid' => $school_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Class-wise student counts
        $query = "SELECT c.class_name, COUNT(s.id) as student_count 
                  FROM classes c 
                  LEFT JOIN students s ON c.id = s.class_id 
                  WHERE c.school_id = :sid 
                  GROUP BY c.id, c.class_name 
                  ORDER BY c.class_name";
        $stmt = $conn->prepare($query);
        $stmt->execute([':sid' => $school_id]);
        $class_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Gender distribution
        $query = "SELECT COALESCE(gender, 'Other') as gender, COUNT(*) as cnt FROM students WHERE school_id = :sid GROUP BY gender";
        $stmt = $conn->prepare($query);
        $stmt->execute([':sid' => $school_id]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $gender_data[$row['gender']] = $row['cnt'];
        }

        // Students list with filter
        $list_query = "SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.school_id = :sid";
        $params = [':sid' => $school_id];
        if ($filter_class) {
            $list_query .= " AND s.class_id = :cid";
            $params[':cid'] = $filter_class;
        }
        $list_query .= " ORDER BY s.first_name ASC";
        $stmt = $conn->prepare($list_query);
        $stmt->execute($params);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_students = count($students);

    } catch (PDOException $e) {
        $students = [];
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Reports</a>
                <h1 class="text-2xl font-bold text-gray-900">Students Report</h1>
                <p class="text-sm text-gray-500 mt-1">Class-wise student enrollment and gender distribution.</p>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Students</p>
                <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_students); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Male</p>
                <p class="text-3xl font-extrabold text-indigo-600 mt-1"><?php echo number_format($gender_data['Male']); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Female</p>
                <p class="text-3xl font-extrabold text-pink-500 mt-1"><?php echo number_format($gender_data['Female']); ?></p>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Classes</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1"><?php echo count($class_data); ?></p>
            </div>
        </div>

        <!-- Class-wise Breakdown -->
        <?php if (!empty($class_data)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-layer-group text-indigo-500 mr-2"></i> Class-wise Enrollment</h3>
            </div>
            <div class="p-6">
                <div class="space-y-3">
                    <?php foreach ($class_data as $cd): ?>
                    <?php $pct = ($total_students > 0) ? round(($cd['student_count'] / max(1,$total_students)) * 100) : 0; ?>
                    <div class="flex items-center gap-4">
                        <span class="text-sm font-semibold text-gray-700 w-28 shrink-0"><?php echo htmlspecialchars($cd['class_name']); ?></span>
                        <div class="flex-1 bg-gray-100 rounded-full h-5 overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-indigo-500 to-indigo-400 rounded-full transition-all duration-500 flex items-center justify-end pr-2" style="width: <?php echo max(2, $pct); ?>%">
                                <?php if ($pct > 10): ?>
                                <span class="text-[10px] font-bold text-white"><?php echo $cd['student_count']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="text-sm font-bold text-gray-600 w-14 text-right"><?php echo $cd['student_count']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter + Student Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex flex-col md:flex-row justify-between items-center gap-3">
                <h3 class="font-bold text-gray-900 flex items-center"><i class="fa-solid fa-list text-indigo-500 mr-2"></i> Students List</h3>
                <form method="GET" class="flex gap-3 items-center">
                    <select name="class_id" class="px-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($filter_class == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-gray-800 text-white px-5 py-2 rounded-xl text-sm font-semibold hover:bg-gray-900 transition-colors">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                            <th class="p-4">#</th>
                            <th class="p-4">Student Name</th>
                            <th class="p-4">Admission No</th>
                            <th class="p-4">Class</th>
                            <th class="p-4">Gender</th>
                            <th class="p-4">Email</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($students)): ?>
                            <tr><td colspan="6" class="p-8 text-center text-gray-400"><i class="fa-solid fa-users text-3xl mb-2 text-gray-300"></i><p>No students found.</p></td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $i => $s): ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="p-4 text-sm text-gray-400"><?php echo $i + 1; ?></td>
                                <td class="p-4 font-semibold text-gray-900"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td class="p-4 text-sm text-gray-600 font-mono"><?php echo htmlspecialchars($s['admission_no'] ?? '-'); ?></td>
                                <td class="p-4 text-sm text-gray-600"><?php echo htmlspecialchars($s['class_name'] ?? '-'); ?></td>
                                <td class="p-4 text-sm">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold <?php echo ($s['gender'] ?? '') === 'Male' ? 'bg-indigo-50 text-indigo-600' : (($s['gender'] ?? '') === 'Female' ? 'bg-pink-50 text-pink-600' : 'bg-gray-100 text-gray-500'); ?>">
                                        <?php echo htmlspecialchars($s['gender'] ?? '-'); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-sm text-gray-500"><?php echo htmlspecialchars($s['email'] ?? '-'); ?></td>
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
