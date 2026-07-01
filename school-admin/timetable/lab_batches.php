<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
}
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Handle AJAX for Teachers & Rooms (MUST BE BEFORE HTML OUTPUT)
if (isset($_GET['action']) && $_GET['action'] == 'get_availability') {
    ob_clean(); // Clear any potential output buffer
    header('Content-Type: application/json');
    $day = $_GET['day'] ?? '';
    $time = $_GET['time'] ?? '';
    
    // Find busy teachers
    $stmt = $conn->prepare("SELECT DISTINCT teacher_id FROM timetable WHERE school_id = ? AND day_name = ? AND start_time = ?");
    $stmt->execute([$school_id, $day, $time]);
    $busy_teachers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $teacher_query = "SELECT id, first_name, last_name FROM teachers WHERE school_id = ?";
    if (!empty($busy_teachers)) {
        $placeholders = str_repeat('?,', count($busy_teachers) - 1) . '?';
        $teacher_query .= " AND id NOT IN ($placeholders)";
        $params = array_merge([$school_id], $busy_teachers);
    } else {
        $params = [$school_id];
    }
    
    $stmt = $conn->prepare($teacher_query);
    $stmt->execute($params);
    $free_teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['teachers' => $free_teachers]);
    exit;
}

$page = 'timetable-batches';
$pageTitle = 'Manual Lab Batches - Schoolos';
$topbarTitle = 'Lab Batches';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Fetch Classes
$stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = ? ORDER BY class_name ASC");
$stmt->execute([$school_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Practical Subjects
$stmt = $conn->prepare("SELECT id, subject_name FROM subjects WHERE school_id = ? AND is_practical = 1 ORDER BY subject_name ASC");
$stmt->execute([$school_id]);
$practical_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Delete Batch
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM timetable WHERE id = ? AND school_id = ? AND is_locked = 1");
    $stmt->execute([$del_id, $school_id]);
    $message = "Batch deleted successfully.";
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_batch'])) {
    $class_id = $_POST['class_id'];
    $section_id = !empty($_POST['section_id']) ? $_POST['section_id'] : null;
    $subject_id = $_POST['subject_id'];
    $batch_name = $_POST['batch_name'];
    $day_name = $_POST['day_name'];
    $start_time = $_POST['start_time'];
    $teacher_id = !empty($_POST['teacher_id']) ? $_POST['teacher_id'] : null;
    $custom_teacher_name = !empty($_POST['custom_teacher_name']) ? $_POST['custom_teacher_name'] : null;
    
    // Assume 2 periods end time for demo purposes, could be calculated properly using slots
    $end_time = date('H:i:s', strtotime($start_time) + 7200); 
    
    $stmt = $conn->prepare("INSERT INTO timetable (school_id, class_id, section_id, batch_name, subject_id, teacher_id, custom_teacher_name, day_name, start_time, end_time, is_practical, is_locked) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)");
    $stmt->execute([$school_id, $class_id, $section_id, $batch_name, $subject_id, $teacher_id, $custom_teacher_name, $day_name, $start_time, $end_time]);
    $message = "Batch Saved Successfully!";
}

// Fetch Batches
$stmt = $conn->prepare("SELECT t.*, c.class_name, sub.subject_name, tr.first_name, tr.last_name 
                        FROM timetable t 
                        LEFT JOIN classes c ON t.class_id = c.id
                        LEFT JOIN subjects sub ON t.subject_id = sub.id
                        LEFT JOIN teachers tr ON t.teacher_id = tr.id
                        WHERE t.school_id = ? AND t.is_locked = 1 ORDER BY c.class_name, sub.subject_name, t.batch_name");
$stmt->execute([$school_id]);
$batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="p-6 sm:p-10 space-y-6">
    <div class="flex flex-col space-y-6 md:space-y-0 md:flex-row justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Manual Lab Batches</h1>
            <p class="text-gray-500 mt-1">Schedule practical batches before AI Generation</p>
        </div>
        <div>
            <button onclick="document.getElementById('batchModal').classList.remove('hidden')" class="px-5 py-2.5 bg-indigo-600 text-white font-medium rounded-xl hover:bg-indigo-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Schedule Batch
            </button>
        </div>
    </div>
    
    <?php if (isset($message) && $message): ?>
    <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-700">
        <i class="fa-solid fa-check-circle mr-2"></i> <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-500">
                <thead class="bg-gray-50/50 text-xs text-gray-400 uppercase tracking-wider font-semibold border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4">Class & Subject</th>
                        <th class="px-6 py-4">Batch</th>
                        <th class="px-6 py-4">Day & Time</th>
                        <th class="px-6 py-4">Faculty</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($batches)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mb-3">
                                        <i class="fa-solid fa-flask text-2xl text-gray-300"></i>
                                    </div>
                                    <p class="text-sm">No manual batches scheduled yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($batches as $b): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-900"><?= htmlspecialchars($b['class_name']) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($b['subject_name']) ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    Batch <?= htmlspecialchars($b['batch_name']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-gray-700"><?= htmlspecialchars($b['day_name']) ?></div>
                                <div class="text-xs text-gray-500"><?= date('h:i A', strtotime($b['start_time'])) ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-[10px] font-bold text-gray-600 mr-2">
                                        <?php if($b['teacher_id']): ?>
                                            <?= substr($b['first_name'],0,1).substr($b['last_name'],0,1) ?>
                                        <?php else: ?>
                                            <?= strtoupper(substr($b['custom_teacher_name'] ?? 'U', 0, 1)) ?>
                                        <?php endif; ?>
                                    </div>
                                    <span class="font-medium text-gray-700">
                                        <?php if($b['teacher_id']): ?>
                                            <?= htmlspecialchars($b['first_name'] . ' ' . $b['last_name']) ?>
                                        <?php else: ?>
                                            <?= htmlspecialchars($b['custom_teacher_name']) ?> <span class="text-[10px] text-indigo-500 ml-1">(Custom)</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="?delete=<?= $b['id'] ?>" onclick="return confirm('Are you sure you want to remove this batch?')" class="text-red-500 hover:text-red-700 p-2 hover:bg-red-50 rounded-lg transition-colors">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div id="batchModal" class="fixed inset-0 bg-gray-900/50 hidden items-center justify-center z-50 backdrop-blur-sm flex">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 overflow-hidden fade-up">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 text-lg">Schedule Lab Batch</h3>
            <button type="button" onclick="document.getElementById('batchModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        
        <form method="POST">
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Class *</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                            <option value="">Select Class</option>
                            <?php foreach($classes as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= $c['class_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Batch Name *</label>
                        <input type="text" name="batch_name" placeholder="e.g. A, B, C" required class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm uppercase">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Practical Subject *</label>
                    <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        <option value="">Select Subject</option>
                        <?php foreach($practical_subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= $s['subject_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Day *</label>
                        <select name="day_name" id="day_name" onchange="fetchAvailability()" required class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                            <option value="">Select Day</option>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Start Time *</label>
                        <input type="time" name="start_time" id="start_time" onchange="fetchAvailability()" required class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>
                </div>
                
                <div class="pt-2 border-t border-gray-100">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-gray-500">Available Faculty *</label>
                        <label class="flex items-center text-xs text-indigo-600 cursor-pointer">
                            <input type="checkbox" id="use_custom_teacher" onchange="toggleTeacherInput()" class="mr-1.5 rounded text-indigo-600 focus:ring-indigo-500">
                            Type Name Manually
                        </label>
                    </div>
                    
                    <div id="dropdown_container">
                        <p class="text-[10px] text-indigo-600 mb-2 italic"><i class="fa-solid fa-magic mr-1"></i> Auto-filtered based on selected day and time.</p>
                        <select name="teacher_id" id="teacher_id" class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-gray-50">
                            <option value="">Select Day/Time first...</option>
                        </select>
                    </div>
                    
                    <div id="custom_input_container" class="hidden">
                        <input type="text" name="custom_teacher_name" id="custom_teacher_name" placeholder="Enter teacher name..." class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>
                </div>
            </div>
            
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('batchModal').classList.add('hidden')" class="px-5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                <button type="submit" name="save_batch" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-colors shadow-sm">Save Batch</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleTeacherInput() {
    let useCustom = document.getElementById('use_custom_teacher').checked;
    let dropdownContainer = document.getElementById('dropdown_container');
    let customContainer = document.getElementById('custom_input_container');
    let teacherSelect = document.getElementById('teacher_id');
    let customInput = document.getElementById('custom_teacher_name');
    
    if (useCustom) {
        dropdownContainer.classList.add('hidden');
        customContainer.classList.remove('hidden');
        teacherSelect.removeAttribute('required');
        customInput.setAttribute('required', 'required');
    } else {
        dropdownContainer.classList.remove('hidden');
        customContainer.classList.add('hidden');
        customInput.removeAttribute('required');
        teacherSelect.setAttribute('required', 'required');
    }
}

function fetchAvailability() {
    let day = document.getElementById('day_name').value;
    let time = document.getElementById('start_time').value;
    let teacherSelect = document.getElementById('teacher_id');
    
    if (day && time) {
        teacherSelect.innerHTML = '<option value="">Loading...</option>';
        if (time.length === 5) time += ':00';
        
        fetch(`?action=get_availability&day=${day}&time=${time}`)
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">Select Available Teacher</option>';
                data.teachers.forEach(t => {
                    html += `<option value="${t.id}">${t.first_name} ${t.last_name}</option>`;
                });
                teacherSelect.innerHTML = html;
                teacherSelect.classList.remove('bg-gray-50');
                teacherSelect.classList.add('bg-white', 'ring-2', 'ring-indigo-100');
            });
    } else {
        teacherSelect.innerHTML = '<option value="">Select Day/Time first...</option>';
        teacherSelect.classList.add('bg-gray-50');
        teacherSelect.classList.remove('bg-white', 'ring-2', 'ring-indigo-100');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
