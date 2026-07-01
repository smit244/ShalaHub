<?php
$page = 'allocations';
$pageTitle = 'Class & Subject Allocation - Schoolos';
$topbarTitle = 'Allocations Overview';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$class_id = $_GET['class_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Subjects & Teachers
$allocations = [];
if ($class_id) {
    $q = "
        SELECT s.id as subject_id, s.subject_name, s.subject_code,
               t.id as teacher_id, t.first_name, t.last_name, t.employee_id
        FROM subjects s
        LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
        LEFT JOIN teachers t ON ts.teacher_id = t.id
        WHERE s.school_id = :sid AND s.class_id = :cid
        ORDER BY s.subject_name ASC
    ";
    $stmt = $conn->prepare($q);
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
    $allocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Class & Subject Allocation</h1>
                <p class="text-sm text-gray-500 mt-1">Overview of subjects assigned to each class and their respective teachers.</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="allocations.php" class="flex flex-col md:flex-row gap-4 items-end">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required onchange="this.form.submit()">
                        <option value="">-- Choose a Class --</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <a href="allocations.php" class="bg-gray-100 text-gray-700 px-6 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors shadow-sm block text-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <?php if ($class_id): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-book-open text-blue-500 mr-2"></i> Subjects & Teachers</h3>
                    <span class="text-sm font-medium bg-blue-100 text-blue-800 py-1 px-3 rounded-full"><?php echo count($allocations); ?> Subjects</span>
                </div>
                
                <?php if (empty($allocations)): ?>
                    <div class="p-12 text-center">
                        <i class="fa-solid fa-folder-open text-5xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900">No Subjects Found</h3>
                        <p class="text-gray-500 mt-1">There are no subjects assigned to this class yet.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                    <th class="p-4">Subject</th>
                                    <th class="p-4">Code</th>
                                    <th class="p-4">Assigned Teacher</th>
                                    <th class="p-4">Teacher ID</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach($allocations as $row): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="p-4">
                                            <span class="font-medium text-gray-900"><?php echo htmlspecialchars($row['subject_name']); ?></span>
                                        </td>
                                        <td class="p-4 text-gray-600">
                                            <?php echo htmlspecialchars($row['subject_code']); ?>
                                        </td>
                                        <td class="p-4">
                                            <?php if ($row['teacher_id']): ?>
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-xs">
                                                        <?php echo strtoupper(substr($row['first_name'], 0, 1)); ?>
                                                    </div>
                                                    <span class="font-medium text-gray-900"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></span>
                                                </div>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                                                    Not Assigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-4 text-gray-500">
                                            <?php echo $row['employee_id'] ? htmlspecialchars($row['employee_id']) : '-'; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                <i class="fa-solid fa-magnifying-glass text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">Select a Class</h3>
                <p class="text-gray-500 mt-1">Please select a class from the dropdown above to view subject and teacher allocations.</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
