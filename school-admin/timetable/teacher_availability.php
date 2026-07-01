<?php
$page = 'timetable-settings';
$pageTitle = 'Teacher Availability & Workload - Schoolos';
$topbarTitle = 'Teacher Availability & Workload';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$message = '';
$error = '';

// Handle updating teacher workload limits
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_workload'])) {
    $teacher_id = intval($_POST['teacher_id'] ?? 0);
    $max_daily = intval($_POST['max_daily_lectures'] ?? 6);
    $max_weekly = intval($_POST['max_weekly_lectures'] ?? 30);
    $can_take_consecutive = isset($_POST['can_take_consecutive']) ? 1 : 0;
    
    if ($teacher_id) {
        try {
            $stmt = $conn->prepare("UPDATE teachers SET max_daily_lectures = :md, max_weekly_lectures = :mw, can_take_consecutive = :cc WHERE id = :id AND school_id = :sid");
            $stmt->execute([':md' => $max_daily, ':mw' => $max_weekly, ':cc' => $can_take_consecutive, ':id' => $teacher_id, ':sid' => $school_id]);
            $message = "Teacher workload updated successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch all teachers
$teachers = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, email, mobile, employee_id, max_daily_lectures, max_weekly_lectures, can_take_consecutive FROM teachers WHERE school_id = :sid ORDER BY first_name ASC");
    $stmt->execute([':sid' => $school_id]);
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="settings.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable Settings</a>
                <h1 class="text-2xl font-bold text-gray-900">Teacher Workload Rules</h1>
                <p class="text-sm text-gray-500 mt-1">Configure daily/weekly maximum lectures for each teacher for the AI Engine.</p>
            </div>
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
                            <th class="px-6 py-4">Teacher Name</th>
                            <th class="px-6 py-4 text-center">Max Daily</th>
                            <th class="px-6 py-4 text-center">Max Weekly</th>
                            <th class="px-6 py-4 text-center">Allow Consecutive</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (empty($teachers)): ?>
                            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">No teachers found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($teacher['employee_id'] ?? $teacher['email']); ?></p>
                                    </td>
                                    <td class="px-6 py-4 text-center font-medium text-gray-700">
                                        <?php echo $teacher['max_daily_lectures']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center font-medium text-gray-700">
                                        <?php echo $teacher['max_weekly_lectures']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($teacher['can_take_consecutive']): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">Yes</span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-rose-100 text-rose-800">No</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <button onclick="editWorkload(<?php echo htmlspecialchars(json_encode($teacher)); ?>)" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 transition-colors">Edit</button>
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

<!-- Workload Modal -->
<div id="workloadModal" class="fixed inset-0 bg-gray-900/50 hidden items-center justify-center z-50 backdrop-blur-sm transition-all flex">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 overflow-hidden fade-up">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 text-lg" id="modalTitle">Edit Workload</h3>
            <button type="button" onclick="document.getElementById('workloadModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <form method="POST" action="">
            <div class="p-6">
                <input type="hidden" name="teacher_id" id="form_teacher_id" value="0">
                
                <div class="mb-4">
                    <p class="font-bold text-gray-800" id="form_teacher_name"></p>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Max Daily Lectures</label>
                        <input type="number" name="max_daily_lectures" id="form_max_daily" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Max Weekly Lectures</label>
                        <input type="number" name="max_weekly_lectures" id="form_max_weekly" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="flex items-center p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-gray-100 transition-colors">
                        <input type="checkbox" name="can_take_consecutive" id="form_consecutive" value="1" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="ml-3 text-sm text-gray-800 font-medium">Can take consecutive lectures</span>
                    </label>
                    <p class="text-[11px] text-gray-500 mt-1 ml-7">If unchecked, the AI will try to avoid assigning back-to-back classes for this teacher.</p>
                </div>
            </div>
            
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50 flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('workloadModal').classList.add('hidden')" class="px-5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">Cancel</button>
                <button type="submit" name="save_workload" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-colors shadow-sm">Save Workload</button>
            </div>
        </form>
    </div>
</div>

<script>
function editWorkload(teacher) {
    document.getElementById('form_teacher_name').innerText = teacher.first_name + ' ' + teacher.last_name;
    document.getElementById('form_teacher_id').value = teacher.id;
    document.getElementById('form_max_daily').value = teacher.max_daily_lectures;
    document.getElementById('form_max_weekly').value = teacher.max_weekly_lectures;
    document.getElementById('form_consecutive').checked = teacher.can_take_consecutive == 1;
    
    document.getElementById('workloadModal').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
