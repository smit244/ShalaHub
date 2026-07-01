<?php
$page = 'timetable-settings';
$pageTitle = 'AI Timetable Settings - Schoolos';
$topbarTitle = 'AI Timetable Settings';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$message = '';
$error = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_school_timings'])) {
        $start_time = $_POST['start_time'] ?? '08:00:00';
        $end_time = $_POST['end_time'] ?? '14:00:00';
        $lecture_duration = intval($_POST['lecture_duration'] ?? 45);
        $recess_start = $_POST['recess_start'] ?: null;
        $recess_end = $_POST['recess_end'] ?: null;
        
        try {
            // Check if settings exist
            $check = $conn->prepare("SELECT id FROM timetable_settings WHERE school_id = :sid");
            $check->execute([':sid' => $school_id]);
            if ($check->rowCount() > 0) {
                $stmt = $conn->prepare("UPDATE timetable_settings SET start_time = :st, end_time = :et, lecture_duration_mins = :ld, recess_start_time = :rst, recess_end_time = :ret WHERE school_id = :sid");
            } else {
                $stmt = $conn->prepare("INSERT INTO timetable_settings (school_id, start_time, end_time, lecture_duration_mins, recess_start_time, recess_end_time) VALUES (:sid, :st, :et, :ld, :rst, :ret)");
            }
            $stmt->execute([
                ':sid' => $school_id,
                ':st' => $start_time,
                ':et' => $end_time,
                ':ld' => $lecture_duration,
                ':rst' => $recess_start,
                ':ret' => $recess_end
            ]);
            $message = "School timings updated successfully.";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// Fetch current settings
$settings = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM timetable_settings WHERE school_id = :sid");
    $stmt->execute([':sid' => $school_id]);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">
    <div class="max-w-7xl mx-auto fade-up">
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable</a>
                <h1 class="text-2xl font-bold text-gray-900">AI Timetable Master Setup</h1>
                <p class="text-sm text-gray-500 mt-1">Configure all rules and constraints before generating the automatic timetable.</p>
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- School Timings Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-5 flex items-center">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 mr-3">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    School Timings & Shifts
                </h2>
                
                <form method="POST" action="">
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
                            <input type="time" name="start_time" value="<?php echo $settings['start_time'] ?? '08:00'; ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
                            <input type="time" name="end_time" value="<?php echo $settings['end_time'] ?? '14:00'; ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lecture Duration (Minutes)</label>
                        <select name="lecture_duration" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="30" <?php echo ($settings['lecture_duration_mins'] ?? 0) == 30 ? 'selected' : ''; ?>>30 Minutes</option>
                            <option value="35" <?php echo ($settings['lecture_duration_mins'] ?? 0) == 35 ? 'selected' : ''; ?>>35 Minutes</option>
                            <option value="40" <?php echo ($settings['lecture_duration_mins'] ?? 0) == 40 ? 'selected' : ''; ?>>40 Minutes</option>
                            <option value="45" <?php echo ($settings['lecture_duration_mins'] ?? 45) == 45 ? 'selected' : ''; ?>>45 Minutes</option>
                            <option value="50" <?php echo ($settings['lecture_duration_mins'] ?? 0) == 50 ? 'selected' : ''; ?>>50 Minutes</option>
                            <option value="60" <?php echo ($settings['lecture_duration_mins'] ?? 0) == 60 ? 'selected' : ''; ?>>60 Minutes</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Recess Start</label>
                            <input type="time" name="recess_start" value="<?php echo $settings['recess_start_time'] ?? ''; ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Recess End</label>
                            <input type="time" name="recess_end" value="<?php echo $settings['recess_end_time'] ?? ''; ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <button type="submit" name="save_school_timings" class="w-full bg-indigo-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-indigo-700 transition-colors shadow-sm">
                        Save Timings
                    </button>
                </form>
            </div>

            <!-- Other Config Links -->
            <div class="space-y-4">
                <a href="rooms.php" class="block bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:border-indigo-300 hover:shadow-md transition-all group">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-teal-50 flex items-center justify-center text-teal-600 mr-4 group-hover:bg-teal-600 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-door-open"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 group-hover:text-teal-700">Rooms & Labs Config</h3>
                                <p class="text-xs text-gray-500">Manage classrooms, labs and their capacity.</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-gray-300 group-hover:text-teal-600 transition-colors"></i>
                    </div>
                </a>

                <a href="teacher_availability.php" class="block bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:border-indigo-300 hover:shadow-md transition-all group">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center text-blue-600 mr-4 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-chalkboard-user"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 group-hover:text-blue-700">Teacher Workloads</h3>
                                <p class="text-xs text-gray-500">Set daily limits and unavailable days/slots.</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-gray-300 group-hover:text-blue-600 transition-colors"></i>
                    </div>
                </a>

                <a href="subject_rules.php" class="block bg-white rounded-2xl shadow-sm border border-gray-100 p-5 hover:border-indigo-300 hover:shadow-md transition-all group">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center text-purple-600 mr-4 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-book-open"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-900 group-hover:text-purple-700">Subject Requirements</h3>
                                <p class="text-xs text-gray-500">Define weekly lecture counts & lab requirements.</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-gray-300 group-hover:text-purple-600 transition-colors"></i>
                    </div>
                </a>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
