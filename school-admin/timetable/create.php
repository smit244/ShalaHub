<?php
$page = 'timetable';
$pageTitle = 'Add Period - Shalahub';
$topbarTitle = 'Schedule Period';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$classes = [];
$subjects = [];
$teachers = [];

if ($conn) {
    try {
        $c_stmt = $conn->prepare("SELECT id, class_name FROM classes WHERE school_id = :sid ORDER BY class_name");
        $c_stmt->execute([':sid' => $school_id]);
        $classes = $c_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $s_stmt = $conn->prepare("SELECT id, subject_name FROM subjects WHERE school_id = :sid ORDER BY subject_name");
        $s_stmt->execute([':sid' => $school_id]);
        $subjects = $s_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $t_stmt = $conn->prepare("SELECT id, first_name, last_name FROM teachers WHERE school_id = :sid AND status = 'active' ORDER BY first_name");
        $t_stmt->execute([':sid' => $school_id]);
        $teachers = $t_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto fade-up">
        
        <div class="flex items-center justify-between mb-7">
            <div>
                <a href="index.php" class="text-xs font-semibold text-indigo-500 hover:text-indigo-700 transition-colors uppercase tracking-wider mb-2 inline-flex items-center"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Timetable</a>
                <h1 class="text-2xl font-bold text-gray-900">Schedule New Period</h1>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 mb-6 rounded-xl shadow-sm flex items-center">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i> <span class="font-medium text-sm"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-900 flex items-center">
                    <i class="fa-regular fa-clock text-indigo-500 mr-2"></i> Period Details
                </h3>
            </div>
            
            <form action="save.php" method="POST" class="p-8">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <!-- Class -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Class <span class="text-rose-500">*</span></label>
                        <select name="class_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            <option value="">Select Class</option>
                            <?php foreach($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Section -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Section <span class="text-rose-500">*</span></label>
                        <select name="section_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            <option value="1">Section A</option>
                            <option value="2">Section B</option>
                            <option value="3">Section C</option>
                        </select>
                    </div>
                    
                    <!-- Subject -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Subject <span class="text-rose-500">*</span></label>
                        <select name="subject_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            <option value="">Select Subject</option>
                            <?php foreach($subjects as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['subject_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Teacher -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Teacher <span class="text-rose-500">*</span></label>
                        <select name="teacher_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            <option value="">Select Teacher</option>
                            <?php foreach($teachers as $t): ?>
                                <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <hr class="border-gray-100 mb-8">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <!-- Day -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Day of Week <span class="text-rose-500">*</span></label>
                        <select name="day_name" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                        </select>
                    </div>
                    
                    <!-- Start Time -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">Start Time <span class="text-rose-500">*</span></label>
                        <input type="time" name="start_time" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                    </div>
                    
                    <!-- End Time -->
                    <div>
                        <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">End Time <span class="text-rose-500">*</span></label>
                        <input type="time" name="end_time" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:ring-indigo-500 focus:border-indigo-500 transition-colors" required>
                    </div>
                </div>

                <div class="flex justify-end pt-4">
                    <a href="index.php" class="px-6 py-2.5 border border-gray-200 text-gray-600 font-semibold text-sm rounded-xl hover:bg-gray-50 transition-colors mr-3">Cancel</a>
                    <button type="submit" class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-colors shadow-sm shadow-indigo-600/20">
                        Save Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
