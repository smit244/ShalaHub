<?php
$page = 'timetable';
$pageTitle = 'Timetable View - Schoolos';
$topbarTitle = 'Timetable Overview';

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
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Sections
$sections = [];
if ($class_id) {
    $stmt = $conn->prepare("SELECT id, section_name FROM sections WHERE class_id = :cid ORDER BY section_name ASC");
    $stmt->execute([':cid' => $class_id]);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch Timetable
$timetable = [];
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

if ($class_id && $section_id) {
    $q = "
        SELECT tt.*, 
               s.subject_name,
               t.first_name, t.last_name
        FROM timetable tt
        LEFT JOIN subjects s ON tt.subject_id = s.id
        LEFT JOIN teachers t ON tt.teacher_id = t.id
        WHERE s.school_id = :sid AND tt.class_id = :cid AND tt.section_id = :secid
        ORDER BY FIELD(tt.day_name, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), tt.start_time ASC
    ";
    $stmt = $conn->prepare($q);
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id, ':secid' => $section_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by day
    foreach ($days as $day) {
        $timetable[$day] = [];
    }
    foreach ($results as $row) {
        if (in_array($row['day_name'], $days)) {
            $timetable[$row['day_name']][] = $row;
        }
    }
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Timetable View</h1>
            <p class="text-sm text-gray-500 mt-1">Review the weekly schedule for any class and section.</p>
        </div>

        <!-- Filter -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <form method="GET" action="timetable.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                    <select name="class_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required onchange="this.form.submit()">
                        <option value="">-- Choose a Class --</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Section</label>
                    <select name="section_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" required onchange="this.form.submit()" <?php echo empty($class_id) ? 'disabled' : ''; ?>>
                        <option value="">-- Choose a Section --</option>
                        <?php foreach($sections as $s): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo $section_id == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['section_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <a href="timetable.php" class="bg-gray-100 text-gray-700 px-6 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors shadow-sm block text-center w-full">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <?php if ($class_id && $section_id): ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach($days as $day): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
                            <h3 class="font-semibold text-gray-800"><i class="fa-regular fa-calendar text-indigo-500 mr-2"></i> <?php echo $day; ?></h3>
                            <span class="text-xs font-medium bg-indigo-100 text-indigo-800 py-1 px-2 rounded-full"><?php echo count($timetable[$day]); ?> Classes</span>
                        </div>
                        <div class="p-0">
                            <?php if (empty($timetable[$day])): ?>
                                <p class="p-4 text-sm text-gray-500 text-center">No classes scheduled.</p>
                            <?php else: ?>
                                <ul class="divide-y divide-gray-100">
                                    <?php foreach($timetable[$day] as $slot): ?>
                                        <li class="p-4 hover:bg-gray-50 transition-colors flex justify-between items-center">
                                            <div>
                                                <p class="font-bold text-gray-900"><?php echo htmlspecialchars($slot['subject_name']); ?></p>
                                                <p class="text-xs text-gray-500 mt-0.5"><i class="fa-solid fa-chalkboard-user mr-1"></i> <?php echo htmlspecialchars($slot['first_name'] . ' ' . $slot['last_name']); ?></p>
                                            </div>
                                            <div class="text-right">
                                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                                                    <i class="fa-regular fa-clock mr-1"></i>
                                                    <?php echo date('h:i A', strtotime($slot['start_time'])) . ' - ' . date('h:i A', strtotime($slot['end_time'])); ?>
                                                </span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 rounded-xl shadow-sm border border-gray-100 text-center">
                <i class="fa-regular fa-calendar-days text-5xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900">Select Class & Section</h3>
                <p class="text-gray-500 mt-1">Please select a class and section to view the weekly timetable.</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
