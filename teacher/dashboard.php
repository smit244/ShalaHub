<?php
$page = 'dashboard';
$pageTitle = 'Teacher Dashboard - SchoolOS';
$topbarTitle = 'Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
require_once __DIR__ . '/../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$teacher_id = $_SESSION['teacher_id'] ?? 0;
$user_id = $_SESSION['user_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;

// Initialize metrics
$totalStudents = 0;
$totalSubjects = 0;
$pendingHomeworks = 0;
$todayClasses = [];
$latestNotices = [];

if ($conn) {
    try {
        // 1. Get Subjects taught by teacher
        $stmt = $conn->prepare("SELECT COUNT(*) FROM teacher_subjects WHERE teacher_id = :tid");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $totalSubjects = $stmt->fetchColumn();

        // 2. Get Total Students in those classes
        $stmt = $conn->prepare("SELECT COUNT(DISTINCT s.id) FROM students s 
                                LEFT JOIN teacher_subjects ts ON s.class_id = ts.class_id AND ts.teacher_id = :tid
                                LEFT JOIN class_teachers ct ON s.class_id = ct.class_id AND (ct.section_id = s.section_id OR ct.section_id = '' OR ct.section_id IS NULL) AND ct.teacher_id = :tid
                                WHERE s.school_id = :sid AND s.status = 'active' AND (ts.teacher_id IS NOT NULL OR ct.teacher_id IS NOT NULL)");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $totalStudents = $stmt->fetchColumn();

        // 3. Pending Homework
        $stmt = $conn->prepare("SELECT COUNT(*) FROM homework WHERE teacher_id = :tid AND due_date >= CURDATE()");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $pendingHomeworks = $stmt->fetchColumn();

        // 4. Today's Classes
        $todayName = date('l'); 
        $stmt = $conn->prepare("SELECT t.start_time, t.end_time, c.class_name, s.section_name, sub.subject_name 
                                FROM timetable t 
                                JOIN classes c ON t.class_id = c.id
                                LEFT JOIN sections s ON t.section_id = s.id
                                JOIN subjects sub ON t.subject_id = sub.id
                                WHERE t.teacher_id = :tid AND t.day_name = :dayname 
                                ORDER BY t.start_time ASC LIMIT 4");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->bindParam(':dayname', $todayName);
        $stmt->execute();
        $todayClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 5. Notices
        $stmt = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 3");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $latestNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {}
}

// Greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
$schoolName = $_SESSION['school_name'] ?? 'your school';
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header (Sticky) -->
    <div id="dashboardHeader" class="glass-header flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($teacherName); ?></span> 👨‍🏫</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your classes, students, and curriculum.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative hidden sm:block">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" placeholder="Search classes..." class="pl-10 pr-4 py-2 bg-white/50 border border-white/80 rounded-[16px] focus:outline-none focus:ring-2 focus:ring-blue-500/50 backdrop-blur-md shadow-sm w-full md:w-64">
            </div>
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <?php if(!empty($latestNotices)) echo '<span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>'; ?>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($teacherName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">My Students</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-book"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalSubjects); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">My Subjects</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-orange-50 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-clock"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo count($todayClasses); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Classes Today</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-rose-50 text-rose-600 flex items-center justify-center text-xl"><i class="fa-solid fa-book-open-reader"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($pendingHomeworks); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Active Homework</div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">Teacher Modules</h2>
    <div class="module-grid">
        
        <a href="students/index.php" class="module-card">
            <div class="module-icon"><i class="fa-solid fa-users"></i></div>
            <div class="module-title">My Classes</div>
            <div class="module-subtitle">View Students</div>
        </a>
        
        <a href="attendance/index.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-regular fa-calendar-check"></i></div>
            <div class="module-title">Attendance</div>
            <div class="module-subtitle">Mark Daily</div>
        </a>

        <a href="homework/index.php" class="module-card">
            <div class="module-icon" style="color: #06b6d4; background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);"><i class="fa-solid fa-book-open"></i></div>
            <div class="module-title">Homework</div>
            <div class="module-subtitle">Assign & Grade</div>
        </a>

        <a href="exams/index.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-pen-nib"></i></div>
            <div class="module-title">Exams & Marks</div>
            <div class="module-subtitle">Update Scores</div>
        </a>

        <a href="timetable/index.php" class="module-card">
            <div class="module-icon" style="color: #eab308; background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);"><i class="fa-solid fa-clock"></i></div>
            <div class="module-title">My Schedule</div>
            <div class="module-subtitle">View Timetable</div>
        </a>

        <a href="communication/index.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-regular fa-comments"></i></div>
            <div class="module-title">Messages</div>
            <div class="module-subtitle">Chat with Parents</div>
        </a>

        <a href="study-materials/index.php" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-file-pdf"></i></div>
            <div class="module-title">Study Material</div>
            <div class="module-subtitle">Upload Resources</div>
        </a>
        
        <a href="notifications/index.php" class="module-card">
            <div class="module-icon" style="color: #ec4899; background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);"><i class="fa-solid fa-bullhorn"></i></div>
            <div class="module-title">Notice Board</div>
            <div class="module-subtitle">School Updates</div>
        </a>

    </div>

</main>
</div>

<?php if(isset($conn)) $conn = null; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
