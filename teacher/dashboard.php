<?php
$page = 'dashboard';
$pageTitle = 'Teacher Dashboard - ShalaHub';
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
                                JOIN teacher_subjects ts ON s.class_id = ts.class_id 
                                WHERE ts.teacher_id = :tid AND s.status = 'active'");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $totalStudents = $stmt->fetchColumn();

        // 3. Pending Homework (Total homework created by this teacher)
        $stmt = $conn->prepare("SELECT COUNT(*) FROM homework WHERE teacher_id = :tid AND due_date >= CURDATE()");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->execute();
        $pendingHomeworks = $stmt->fetchColumn();

        // 4. Today's Classes
        $todayName = date('l'); // e.g., Monday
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
        
    } catch (PDOException $e) {
        // Handle error quietly
    }
}

// Greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';

$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
$todayFormatted = date('l, F j, Y');
?>

<!-- ═══ Dashboard Content ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">

    <!-- ── Greeting ── -->
    <div class="mb-7 fade-up">
        <h1 class="text-2xl font-bold text-gray-900"><?php echo $greeting; ?>, <?php echo htmlspecialchars($teacherName); ?></h1>
        <p class="text-sm text-gray-400 mt-1">Here's your schedule for <?php echo $todayFormatted; ?></p>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-7">

        <!-- My Students -->
        <a href="students/index.php" class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-1">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-users text-lg text-indigo-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">My Students</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></h3>
                    <span class="inline-flex items-center text-[11px] font-semibold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-md">
                        Enrolled
                    </span>
                </div>
            </div>
        </a>

        <!-- My Subjects -->
        <a href="my-subjects/index.php" class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-2">
            <div class="w-12 h-12 rounded-xl bg-cyan-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-book text-lg text-cyan-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">Subjects</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900"><?php echo number_format($totalSubjects); ?></h3>
                </div>
            </div>
        </a>

        <!-- Active Homework -->
        <a href="homework/index.php" class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-3">
            <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-book-open-reader text-lg text-amber-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">Active Homework</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900"><?php echo number_format($pendingHomeworks); ?></h3>
                    <span class="text-[11px] font-medium text-gray-400">due soon</span>
                </div>
            </div>
        </a>
    </div>

    <!-- ── Main Grid: 2 columns ── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-4">

        <!-- ════ LEFT COLUMN (2/3) ════ -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Today's Classes -->
            <div class="panel overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Today's Timetable</h3>
                    <a href="timetable/index.php" class="text-xs font-medium text-indigo-500 hover:text-indigo-700 transition-colors">Full Schedule →</a>
                </div>
                <div class="p-5 space-y-4">
                    <?php if (!empty($todayClasses)): ?>
                        <?php foreach($todayClasses as $idx => $cls): 
                            $bgColors = ['bg-indigo-50', 'bg-emerald-50', 'bg-amber-50', 'bg-rose-50', 'bg-cyan-50'];
                            $textColors = ['text-indigo-500', 'text-emerald-500', 'text-amber-500', 'text-rose-500', 'text-cyan-500'];
                            $colorIdx = $idx % count($bgColors);
                        ?>
                        <div class="flex items-center gap-4 p-3 rounded-xl border border-gray-100 hover:shadow-md transition-shadow">
                            <div class="w-14 h-14 rounded-lg <?php echo $bgColors[$colorIdx]; ?> flex flex-col items-center justify-center flex-shrink-0">
                                <span class="text-xs font-bold <?php echo $textColors[$colorIdx]; ?>"><?php echo date('H:i', strtotime($cls['start_time'])); ?></span>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($cls['subject_name']); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5">Class <?php echo htmlspecialchars($cls['class_name'] . ($cls['section_name'] ? ' - '.$cls['section_name'] : '')); ?></p>
                            </div>
                            <div class="text-right hidden sm:block">
                                <p class="text-[11px] text-gray-400">Duration</p>
                                <p class="text-xs font-medium text-gray-600">
                                    <?php 
                                        $t1 = strtotime($cls['start_time']);
                                        $t2 = strtotime($cls['end_time']);
                                        echo round(abs($t2 - $t1) / 60, 2); 
                                    ?> mins
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-6">
                            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-mug-hot text-2xl text-gray-300"></i>
                            </div>
                            <p class="text-sm font-medium text-gray-600">No classes scheduled for today.</p>
                            <p class="text-xs text-gray-400 mt-1">Enjoy your free time or prepare for upcoming lectures.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Access / Actions -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="attendance/index.php" class="panel p-4 flex flex-col items-center text-center hover:-translate-y-1 transition-transform cursor-pointer">
                    <div class="w-10 h-10 rounded-full bg-emerald-50 flex items-center justify-center mb-2">
                        <i class="fa-solid fa-clipboard-user text-emerald-500"></i>
                    </div>
                    <span class="text-xs font-semibold text-gray-700">Take Attendance</span>
                </a>
                <a href="homework/create.php" class="panel p-4 flex flex-col items-center text-center hover:-translate-y-1 transition-transform cursor-pointer">
                    <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center mb-2">
                        <i class="fa-solid fa-plus text-indigo-500"></i>
                    </div>
                    <span class="text-xs font-semibold text-gray-700">Assign Homework</span>
                </a>
                <a href="exams/index.php" class="panel p-4 flex flex-col items-center text-center hover:-translate-y-1 transition-transform cursor-pointer">
                    <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center mb-2">
                        <i class="fa-solid fa-pen-nib text-amber-500"></i>
                    </div>
                    <span class="text-xs font-semibold text-gray-700">Update Marks</span>
                </a>
                <a href="communication/index.php" class="panel p-4 flex flex-col items-center text-center hover:-translate-y-1 transition-transform cursor-pointer">
                    <div class="w-10 h-10 rounded-full bg-cyan-50 flex items-center justify-center mb-2">
                        <i class="fa-solid fa-envelope text-cyan-500"></i>
                    </div>
                    <span class="text-xs font-semibold text-gray-700">Message Parents</span>
                </a>
            </div>
            
        </div>

        <!-- ════ RIGHT COLUMN (1/3) ════ -->
        <div class="space-y-6">
            
            <!-- Campus News / Notices -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Campus News</h3>
                    <a href="notifications/index.php" class="text-xs font-medium text-indigo-500 hover:text-indigo-700 transition-colors">All →</a>
                </div>
                <div class="p-4">
                    <!-- Featured image card -->
                    <div class="rounded-xl overflow-hidden mb-4 relative group">
                        <div class="w-full h-32 bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 flex items-center justify-center">
                            <i class="fa-solid fa-bullhorn text-4xl text-white/30"></i>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent p-3">
                            <p class="text-xs font-bold text-white">Important Announcements</p>
                        </div>
                    </div>

                    <!-- Notice list -->
                    <div class="space-y-3">
                        <?php if (!empty($latestNotices)): ?>
                            <?php foreach($latestNotices as $notice): ?>
                            <div class="flex gap-3 items-start">
                                <div class="w-1.5 h-1.5 rounded-full bg-indigo-400 mt-2 flex-shrink-0"></div>
                                <div>
                                    <p class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($notice['title']); ?></p>
                                    <p class="text-[11px] text-gray-400 mt-0.5"><?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-xs text-gray-400 text-center py-2">No notices yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Helpful Links -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50">
                    <h3 class="text-sm font-bold text-gray-800">Resources</h3>
                </div>
                <div class="p-4 space-y-2">
                    <a href="study-materials/index.php" class="flex items-center gap-3 p-2 hover:bg-gray-50 rounded-lg transition-colors">
                        <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-500">
                            <i class="fa-solid fa-file-pdf text-xs"></i>
                        </div>
                        <span class="text-sm text-gray-700 font-medium">Study Materials</span>
                    </a>
                    <a href="my-profile/index.php" class="flex items-center gap-3 p-2 hover:bg-gray-50 rounded-lg transition-colors">
                        <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-500">
                            <i class="fa-solid fa-id-card text-xs"></i>
                        </div>
                        <span class="text-sm text-gray-700 font-medium">My Profile & Settings</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
