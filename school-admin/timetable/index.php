<?php
$page = 'timetable';
$pageTitle = 'Class Timetable - Schoolos';
$topbarTitle = 'Class Timetable';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$class_id = $_GET['class_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';

// Fetch Classes
$classes = [];
if ($conn) {
    try {
        $c_stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $c_stmt->execute([':sid' => $school_id]);
        $classes = $c_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}

// Fetch Timetable if class is selected
$timetable = [
    'Monday' => [],
    'Tuesday' => [],
    'Wednesday' => [],
    'Thursday' => [],
    'Friday' => [],
    'Saturday' => []
];

if ($conn && $class_id) {
    try {
        $query = "SELECT t.*, sub.subject_name, tch.first_name, tch.last_name 
                  FROM timetable t
                  LEFT JOIN subjects sub ON t.subject_id = sub.id
                  LEFT JOIN teachers tch ON t.teacher_id = tch.id
                  WHERE t.class_id = :cid";
        
        $params = [':cid' => $class_id];
        
        if ($section_id) {
            $query .= " AND t.section_id = :secid";
            $params[':secid'] = $section_id;
        }
        
        $query .= " ORDER BY t.start_time ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($results as $row) {
            $day = $row['day_name'];
            if (isset($timetable[$day])) {
                $timetable[$day][] = $row;
            }
        }
    } catch(PDOException $e) {
        $error = "Error loading timetable: " . $e->getMessage();
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6 fade-up">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Class Timetable</h1>
            <p class="text-sm text-gray-500 mt-1">Manage weekly schedules class and section wise.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="create.php" class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Add Period
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
            <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
            <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="panel p-6 border border-gray-100 shadow-sm rounded-2xl mb-6 bg-white fade-up">
        <form method="GET" action="" class="flex flex-col md:flex-row gap-5 items-end">
            <div class="flex-1">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Select Class <span class="text-rose-500">*</span></label>
                <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                    <option value="">-- Select Class --</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($class_id == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1">
                <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-1.5">Select Section</label>
                <!-- In a real app, sections might be dynamic based on class, but here we can just use a generic list or leave it open -->
                <select name="section_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors">
                    <option value="">-- All Sections --</option>
                    <option value="1" <?php echo ($section_id == '1') ? 'selected' : ''; ?>>Section A</option>
                    <option value="2" <?php echo ($section_id == '2') ? 'selected' : ''; ?>>Section B</option>
                    <option value="3" <?php echo ($section_id == '3') ? 'selected' : ''; ?>>Section C</option>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-gray-800 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-900 transition-colors shadow-sm flex items-center">
                    <i class="fa-solid fa-filter mr-2"></i> Load Timetable
                </button>
            </div>
        </form>
    </div>

    <?php if ($class_id): ?>
    <!-- Timetable Grid -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-up">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-100">
                        <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider w-32 border-r border-gray-100">Day</th>
                        <th class="p-4 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Scheduled Periods</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($timetable as $day => $periods): ?>
                    <tr class="hover:bg-gray-50/30 transition-colors">
                        <td class="p-4 font-bold text-gray-800 border-r border-gray-100 bg-gray-50/30 align-top">
                            <?php echo $day; ?>
                        </td>
                        <td class="p-4">
                            <?php if (empty($periods)): ?>
                                <p class="text-sm text-gray-400 italic">No periods scheduled.</p>
                            <?php else: ?>
                                <div class="flex flex-wrap gap-3">
                                    <?php foreach($periods as $p): ?>
                                        <div class="bg-white border border-indigo-100 rounded-xl p-3 shadow-sm shadow-indigo-100/50 min-w-[200px] relative group">
                                            <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <a href="delete.php?id=<?php echo $p['id']; ?>" onclick="return confirm('Delete this period?')" class="text-rose-400 hover:text-rose-600 p-1">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </a>
                                            </div>
                                            <p class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider mb-1">
                                                <i class="fa-regular fa-clock mr-1"></i> 
                                                <?php echo date('h:i A', strtotime($p['start_time'])); ?> - <?php echo date('h:i A', strtotime($p['end_time'])); ?>
                                            </p>
                                            <p class="font-bold text-gray-800 text-sm mb-1"><?php echo htmlspecialchars($p['subject_name'] ?? 'Subject'); ?></p>
                                            <p class="text-xs text-gray-500 font-medium">
                                                <i class="fa-regular fa-user mr-1 text-gray-400"></i> <?php echo htmlspecialchars(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? '')); ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
        <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-gray-100 fade-up">
            <div class="w-20 h-20 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-400 mx-auto mb-5">
                <i class="fa-regular fa-calendar-days text-3xl"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Select a Class</h2>
            <p class="text-gray-500">Please select a class and section from the filter above to view its timetable.</p>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
