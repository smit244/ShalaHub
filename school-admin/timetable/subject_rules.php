<?php
$page = 'timetable-settings';
$pageTitle = 'Subject AI Rules - Schoolos';
$topbarTitle = 'Subject AI Rules';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_subject'])) {
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $weekly_lectures = intval($_POST['weekly_lectures'] ?? 5);
    $is_practical = isset($_POST['is_practical']) ? 1 : 0;
    $required_lab_type = $is_practical ? trim($_POST['required_lab_type'] ?? '') : null;
    $prefer_consecutive = isset($_POST['prefer_consecutive']) ? 1 : 0;
    $is_difficult = isset($_POST['is_difficult']) ? 1 : 0;
    $weekly_labs = intval($_POST['weekly_labs'] ?? 0);
    $lab_duration_periods = intval($_POST['lab_duration_periods'] ?? 2);
    
    if ($subject_id) {
        try {
            $stmt = $conn->prepare("UPDATE subjects SET weekly_lectures = :wl, weekly_labs = :wlab, lab_duration_periods = :ldp, is_practical = :isp, required_lab_type = :rlt, prefer_consecutive = :pc, is_difficult = :idiff WHERE id = :id AND school_id = :sid");
            $stmt->execute([
                ':wl' => $weekly_lectures,
                ':wlab' => $weekly_labs,
                ':ldp' => $lab_duration_periods,
                ':isp' => $is_practical,
                ':rlt' => $required_lab_type,
                ':pc' => $prefer_consecutive,
                ':idiff' => $is_difficult,
                ':id' => $subject_id,
                ':sid' => $school_id
            ]);
            $message = "Subject AI rules updated successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch classes for filter
$classes = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : ($classes[0]['id'] ?? 0);

// Fetch subjects for selected class
$subjects = [];
if ($conn && $class_id) {
    $stmt = $conn->prepare("SELECT s.*, c.class_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.id WHERE s.school_id = :sid AND s.class_id = :cid ORDER BY s.subject_name ASC");
    $stmt->execute([':sid' => $school_id, ':cid' => $class_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="settings.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable Settings</a>
                <h1 class="text-2xl font-bold text-gray-900">Subject Constraints & Rules</h1>
                <p class="text-sm text-gray-500 mt-1">Set the required weekly lectures, lab usage, and AI scheduling preference.</p>
            </div>
            
            <form method="GET" class="flex gap-2">
                <select name="class_id" onchange="this.form.submit()" class="px-4 py-2 bg-white border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 text-sm font-medium">
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>" <?php echo $class_id == $cls['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="bg-gray-50/50 border-b border-gray-100 text-[11px] uppercase tracking-wider text-gray-400 font-bold">
                            <th class="px-6 py-4">Subject Name</th>
                            <th class="px-6 py-4 text-center">Weekly Lectures</th>
                            <th class="px-6 py-4">Attributes</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($subjects)): ?>
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">No subjects found for this class.</td></tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $subject): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($subject['subject_name']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($subject['subject_code'] ?? 'No Code'); ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-center font-medium text-gray-700">
                                        <?php echo $subject['weekly_lectures']; ?> / week
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <?php if ($subject['is_difficult']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-red-100 text-red-800"><i class="fa-solid fa-brain mr-1"></i> Difficult (Morning)</span>
                                            <?php endif; ?>
                                            <?php if ($subject['is_practical']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-teal-100 text-teal-800"><i class="fa-solid fa-flask mr-1"></i> Lab: <?php echo htmlspecialchars($subject['required_lab_type']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($subject['prefer_consecutive']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800"><i class="fa-solid fa-link mr-1"></i> Consecutive</span>
                                            <?php endif; ?>
                                            <?php if (!$subject['is_difficult'] && !$subject['is_practical'] && !$subject['prefer_consecutive']): ?>
                                                <span class="text-xs text-gray-400 italic">Standard Subject</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button onclick="editSubject(<?php echo htmlspecialchars(json_encode($subject)); ?>)" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 transition-colors">Edit Rules</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Subject Rules Modal -->
<div id="subjectModal" class="fixed inset-0 bg-gray-900/50 hidden items-center justify-center z-50 backdrop-blur-sm transition-all flex">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 overflow-hidden fade-up">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 text-lg" id="modalTitle">Edit Subject AI Rules</h3>
            <button type="button" onclick="document.getElementById('subjectModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <form method="POST" action="">
            <div class="p-6">
                <input type="hidden" name="subject_id" id="form_subject_id" value="0">
                
                <div class="mb-5">
                    <p class="font-bold text-gray-800" id="form_subject_name"></p>
                    <p class="text-xs text-gray-500" id="form_class_name"></p>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Required Weekly Lectures *</label>
                    <input type="number" name="weekly_lectures" id="form_weekly_lectures" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="space-y-3">
                    <label class="flex items-center p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-gray-100 transition-colors">
                        <input type="checkbox" name="is_difficult" id="form_is_difficult" value="1" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="ml-3 text-sm text-gray-800 font-medium">Difficult Subject</span>
                    </label>
                    <p class="text-[11px] text-gray-500 mt-1 ml-7 -mt-2 mb-2">AI will try to schedule this in morning periods.</p>

                    <label class="flex items-center p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-gray-100 transition-colors">
                        <input type="checkbox" name="prefer_consecutive" id="form_prefer_consecutive" value="1" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="ml-3 text-sm text-gray-800 font-medium">Prefer Consecutive Periods</span>
                    </label>
                    
                    <div class="border border-gray-200 rounded-xl p-3 bg-gray-50">
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" name="is_practical" id="form_is_practical" value="1" onchange="document.getElementById('labTypeDiv').classList.toggle('hidden', !this.checked)" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span class="ml-3 text-sm text-gray-800 font-medium">Requires Lab (Practical)</span>
                        </label>
                        <div class="mt-3 hidden pl-7 space-y-3" id="labTypeDiv">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Weekly Labs (Number of labs per week)</label>
                                <input type="number" name="weekly_labs" id="form_weekly_labs" value="0" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Lab Duration (Consecutive Periods)</label>
                                <input type="number" name="lab_duration_periods" id="form_lab_duration_periods" value="2" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Required Lab Type</label>
                                <input type="text" name="required_lab_type" id="form_required_lab_type" placeholder="e.g. Computer, Science" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('subjectModal').classList.add('hidden')" class="px-5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                <button type="submit" name="save_subject" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-colors shadow-sm">Save Rules</button>
            </div>
        </form>
    </div>
</div>

<script>
function editSubject(subject) {
    document.getElementById('form_subject_name').innerText = subject.subject_name;
    document.getElementById('form_class_name').innerText = subject.class_name;
    
    document.getElementById('form_subject_id').value = subject.id;
    document.getElementById('form_weekly_lectures').value = subject.weekly_lectures;
    
    document.getElementById('form_is_difficult').checked = subject.is_difficult == 1;
    document.getElementById('form_prefer_consecutive').checked = subject.prefer_consecutive == 1;
    
    const isPractical = document.getElementById('form_is_practical');
    isPractical.checked = subject.is_practical == 1;
    
    document.getElementById('labTypeDiv').classList.toggle('hidden', !isPractical.checked);
    document.getElementById('form_weekly_labs').value = subject.weekly_labs || 0;
    document.getElementById('form_lab_duration_periods').value = subject.lab_duration_periods || 2;
    document.getElementById('form_required_lab_type').value = subject.required_lab_type || '';
    
    document.getElementById('subjectModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
