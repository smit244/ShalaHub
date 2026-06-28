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
                                LEFT JOIN teacher_subjects ts ON s.class_id = ts.class_id AND ts.teacher_id = :tid
                                LEFT JOIN class_teachers ct ON s.class_id = ct.class_id AND (ct.section_id = s.section_id OR ct.section_id = '' OR ct.section_id IS NULL) AND ct.teacher_id = :tid
                                WHERE s.school_id = :sid AND s.status = 'active' AND (ts.teacher_id IS NOT NULL OR ct.teacher_id IS NOT NULL)");
        $stmt->bindParam(':tid', $teacher_id);
        $stmt->bindParam(':sid', $school_id);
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

<!-- ═══ Premium Dashboard Content ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8 md:pt-4">

    <!-- Premium Greeting Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-[var(--bg-panel)] border border-[var(--border-color)] p-8 mb-8 shadow-sm fade-up isolate group">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-accent-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-[var(--text-main)] tracking-tight"><?php echo $greeting; ?>, <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-accent-600"><?php echo htmlspecialchars($teacherName); ?></span></h1>
                <p class="text-sm text-[var(--text-muted)] mt-2 max-w-xl">Welcome back. Here is your timetable, active assignments, and recent announcements for <span class="font-semibold text-[var(--text-main)]"><?php echo $todayFormatted; ?></span>.</p>
            </div>
            <div>
                <button class="bg-[var(--bg-app)] hover:bg-slate-100 dark:hover:bg-slate-800 text-[var(--text-main)] font-semibold py-2 px-4 rounded-xl text-sm transition-all border border-[var(--border-color)] flex items-center shadow-sm">
                    <i class="fa-solid fa-calendar-day mr-2 text-primary-500"></i> View Full Timetable
                </button>
            </div>
        </div>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">

        <!-- My Students -->
        <a href="students/index.php" class="kpi-card p-6 fade-up stagger-1 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center text-primary-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-users"></i>
                </div>
                <span class="badge badge-success flex items-center gap-1">
                    Enrolled
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($totalStudents); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">My Students</p>
        </a>

        <!-- My Subjects -->
        <a href="my-subjects/index.php" class="kpi-card p-6 fade-up stagger-2 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-secondary-50 dark:bg-secondary-900/20 flex items-center justify-center text-secondary-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-book"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($totalSubjects); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Subjects Taught</p>
        </a>

        <!-- Active Homework -->
        <a href="homework/index.php" class="kpi-card p-6 fade-up stagger-3 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center text-amber-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
                <span class="badge badge-warning flex items-center gap-1">
                    Due Soon
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($pendingHomeworks); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Active Homework</p>
        </a>
    </div>

    <!-- ── Main Grid ── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up stagger-4">

        <!-- ════ LEFT COLUMN (2/3) ════ -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Today's Classes -->
            <div class="panel overflow-hidden">
                <div class="px-6 py-5 border-b border-[var(--border-color)] flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Today's Timetable</h3>
                    <a href="timetable/index.php" class="text-xs font-bold text-primary-500 hover:text-primary-600 transition-colors">Full Schedule →</a>
                </div>
                <div class="p-6 space-y-4">
                    <?php if (!empty($todayClasses)): ?>
                        <?php foreach($todayClasses as $idx => $cls): 
                            $bgColors = ['bg-primary-50 dark:bg-primary-900/20', 'bg-emerald-50 dark:bg-emerald-900/20', 'bg-amber-50 dark:bg-amber-900/20', 'bg-rose-50 dark:bg-rose-900/20', 'bg-cyan-50 dark:bg-cyan-900/20'];
                            $textColors = ['text-primary-600', 'text-emerald-600', 'text-amber-600', 'text-rose-600', 'text-cyan-600'];
                            $colorIdx = $idx % count($bgColors);
                        ?>
                        <div class="flex items-center gap-4 p-4 rounded-2xl border border-[var(--border-color)] hover:shadow-sm hover:border-slate-300 dark:hover:border-slate-700 bg-[var(--bg-app)] transition-all duration-300">
                            <div class="w-16 h-16 rounded-xl <?php echo $bgColors[$colorIdx]; ?> flex flex-col items-center justify-center flex-shrink-0">
                                <span class="text-xs font-bold <?php echo $textColors[$colorIdx]; ?>"><?php echo date('h:i A', strtotime($cls['start_time'])); ?></span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-bold text-[var(--text-main)]"><?php echo htmlspecialchars($cls['subject_name']); ?></p>
                                <p class="text-xs text-[var(--text-muted)] mt-1 font-semibold">Class <?php echo htmlspecialchars($cls['class_name'] . ($cls['section_name'] ? ' - '.$cls['section_name'] : '')); ?></p>
                            </div>
                            <div class="text-right hidden sm:block">
                                <p class="text-[10px] font-bold text-[var(--text-muted)] uppercase">Duration</p>
                                <p class="text-xs font-semibold text-[var(--text-main)] mt-0.5">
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
                        <div class="text-center py-10">
                            <div class="w-16 h-16 bg-[var(--bg-app)] border border-[var(--border-color)] rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fa-solid fa-mug-hot text-2xl text-[var(--text-muted)]"></i>
                            </div>
                            <p class="text-sm font-bold text-[var(--text-main)]">No classes scheduled for today.</p>
                            <p class="text-xs text-[var(--text-muted)] mt-1">Enjoy your free time or prepare for upcoming lectures.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Access / Actions -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="attendance/index.php" class="panel p-5 flex flex-col items-center text-center hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center mb-3 text-emerald-600 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-clipboard-user text-lg"></i>
                    </div>
                    <span class="text-xs font-bold text-[var(--text-main)]">Take Attendance</span>
                </a>
                <a href="homework/create.php" class="panel p-5 flex flex-col items-center text-center hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group">
                    <div class="w-11 h-11 rounded-xl bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center mb-3 text-primary-600 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-plus text-lg"></i>
                    </div>
                    <span class="text-xs font-bold text-[var(--text-main)]">Assign Homework</span>
                </a>
                <a href="exams/index.php" class="panel p-5 flex flex-col items-center text-center hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center mb-3 text-amber-600 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-pen-nib text-lg"></i>
                    </div>
                    <span class="text-xs font-bold text-[var(--text-main)]">Update Marks</span>
                </a>
                <a href="communication/index.php" class="panel p-5 flex flex-col items-center text-center hover:-translate-y-1 hover:shadow-md transition-all duration-300 cursor-pointer group">
                    <div class="w-11 h-11 rounded-xl bg-cyan-50 dark:bg-cyan-900/20 flex items-center justify-center mb-3 text-cyan-600 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-envelope text-lg"></i>
                    </div>
                    <span class="text-xs font-bold text-[var(--text-main)]">Message Parents</span>
                </a>
            </div>
            
        </div>

        <!-- ════ RIGHT COLUMN (1/3) ════ -->
        <div class="space-y-6">
            
            <!-- Campus News / Notices -->
            <div class="panel p-6">
                <div class="flex items-center justify-between border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Campus Notices</h3>
                    <a href="notifications/index.php" class="text-xs font-bold text-primary-500 hover:text-primary-600 transition-colors">All →</a>
                </div>
                <div>
                    <!-- Featured Notice Card -->
                    <div class="rounded-xl overflow-hidden mb-4 relative group cursor-pointer shadow-sm">
                        <div class="w-full h-24 bg-gradient-to-br from-primary-500 via-accent-500 to-secondary-500 flex items-center justify-center relative">
                            <i class="fa-solid fa-bullhorn text-3xl text-white/20"></i>
                            <div class="absolute inset-0 bg-black/10 group-hover:bg-black/20 transition-colors"></div>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-slate-900/80 to-transparent p-3">
                            <p class="text-xs font-bold text-white leading-tight">Important Announcements</p>
                        </div>
                    </div>

                    <!-- Notice list -->
                    <div class="space-y-4">
                        <?php if (!empty($latestNotices)): ?>
                            <?php foreach($latestNotices as $notice): ?>
                            <div class="group cursor-pointer">
                                <p class="text-xs font-semibold text-[var(--text-main)] group-hover:text-primary-500 transition-colors leading-tight"><?php echo htmlspecialchars($notice['title']); ?></p>
                                <p class="text-[10px] text-[var(--text-muted)] mt-1"><i class="fa-regular fa-calendar mr-1"></i> <?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-xs text-[var(--text-muted)] text-center py-4">No recent notices.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Helpful Links -->
            <div class="panel p-6">
                <div class="border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Resources</h3>
                </div>
                <div class="space-y-2">
                    <a href="study-materials/index.php" class="flex items-center gap-3 p-2 hover:bg-[var(--bg-app)] rounded-xl transition-colors">
                        <div class="w-8 h-8 rounded-lg bg-[var(--bg-app)] border border-[var(--border-color)] flex items-center justify-center text-[var(--text-muted)]">
                            <i class="fa-solid fa-file-pdf text-xs"></i>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]">Study Materials</span>
                    </a>
                    <a href="my-profile/index.php" class="flex items-center gap-3 p-2 hover:bg-[var(--bg-app)] rounded-xl transition-colors">
                        <div class="w-8 h-8 rounded-lg bg-[var(--bg-app)] border border-[var(--border-color)] flex items-center justify-center text-[var(--text-muted)]">
                            <i class="fa-solid fa-id-card text-xs"></i>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]">My Profile & Settings</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
