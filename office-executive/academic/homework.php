<?php
$page = 'homework';
$pageTitle = 'Homework Monitoring - Shalahub';
$topbarTitle = 'Homework Overview';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../includes/helpers/fetch_classes_sections.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$class_id = $_GET['class_id'] ?? '';
$subject_id = $_GET['subject_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Subjects based on Class
$subjects = [];
if ($class_id) {
    $stmt = $conn->prepare("SELECT id, subject_name FROM subjects WHERE school_id = :sid AND class_id = :cid ORDER BY subject_name ASC");
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Homework
$homeworkList = [];
$today = date('Y-m-d');

if ($conn) {
    $q = "
        SELECT h.*, 
               c.class_name, 
               sec.section_name,
               s.subject_name,
               t.first_name, t.last_name
        FROM homework h
        LEFT JOIN classes c ON h.class_id = c.id
        LEFT JOIN sections sec ON h.section_id = sec.id
        LEFT JOIN subjects s ON h.subject_id = s.id
        LEFT JOIN teachers t ON h.teacher_id = t.id
        WHERE c.school_id = :sid
    ";
    
    $params = [':sid' => $school_id];
    
    if ($class_id) {
        $q .= " AND h.class_id = :cid";
        $params[':cid'] = $class_id;
    }
    if ($subject_id) {
        $q .= " AND h.subject_id = :subid";
        $params[':subid'] = $subject_id;
    }
    
    $q .= " ORDER BY h.due_date DESC, h.created_at DESC";
    
    $stmt = $conn->prepare($q);
    $stmt->execute($params);
    $homeworkList = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Homework Monitoring</h1>
            <p class="text-sm text-gray-500 mt-1">Track homework assignments across all classes and subjects.</p>
        </div>

        <!-- Filter -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="homework.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()">
                        <option value="">All Classes</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Filter by Subject</label>
                    <select name="subject_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" onchange="this.form.submit()" <?php echo empty($class_id) ? 'disabled' : ''; ?>>
                        <option value="">All Subjects</option>
                        <?php foreach($subjects as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $subject_id == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['subject_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <a href="homework.php" class="bg-gray-100 text-gray-700 px-6 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors shadow-sm block text-center w-full">
                        Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-semibold text-gray-800"><i class="fa-solid fa-book text-blue-500 mr-2"></i> Assigned Homework</h3>
                <span class="text-sm font-medium bg-blue-100 text-blue-800 py-1 px-3 rounded-full"><?php echo count($homeworkList); ?> Records</span>
            </div>
            
            <?php if (empty($homeworkList)): ?>
                <div class="p-12 text-center">
                    <i class="fa-solid fa-list-check text-5xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900">No Homework Found</h3>
                    <p class="text-gray-500 mt-1">No assignments match your current filters.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                                <th class="p-4">Target Class</th>
                                <th class="p-4">Assignment Details</th>
                                <th class="p-4">Assigned By</th>
                                <th class="p-4">Due Date</th>
                                <th class="p-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($homeworkList as $hw): 
                                $isPastDue = $hw['due_date'] < $today;
                            ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="p-4">
                                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($hw['class_name']); ?></p>
                                        <p class="text-xs text-gray-500 mt-0.5">Section <?php echo htmlspecialchars($hw['section_name']); ?></p>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex flex-col">
                                            <span class="inline-flex items-center w-max px-2 py-0.5 mb-1 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 uppercase tracking-wide">
                                                <?php echo htmlspecialchars($hw['subject_name']); ?>
                                            </span>
                                            <span class="font-bold text-gray-900"><?php echo htmlspecialchars($hw['title']); ?></span>
                                            <span class="text-xs text-gray-500 line-clamp-1 mt-1" title="<?php echo htmlspecialchars($hw['description']); ?>">
                                                <?php echo htmlspecialchars($hw['description']); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-[10px]">
                                                <?php echo strtoupper(substr($hw['first_name'], 0, 1)); ?>
                                            </div>
                                            <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($hw['first_name'] . ' ' . $hw['last_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span class="font-medium <?php echo $isPastDue ? 'text-red-600' : 'text-gray-900'; ?>">
                                            <?php echo date('d M Y', strtotime($hw['due_date'])); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?php if ($isPastDue): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800 border border-gray-200">
                                                <i class="fa-solid fa-check-double mr-1"></i> Past Due
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                                                <i class="fa-regular fa-clock mr-1"></i> Active
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
