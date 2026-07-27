<?php
$page = 'dashboard';
$pageTitle = 'School Dashboard - SchoolOS';
$topbarTitle = 'Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
require_once __DIR__ . '/../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Initialize
$totalStudents = 0;
$totalTeachers = 0;
$feeCollectionToday = 0;
$monthlyRevenue = 0;
$pendingFees = 0;
$upcomingExamsCount = 0;
$recentAdmissions = [];
$latestNotices = [];

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE school_id = :sid AND status = 'active'");
        $stmt->bindParam(':sid', $school_id); $stmt->execute();
        $totalStudents = $stmt->fetchColumn();

        $stmt = $conn->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = :sid");
        $stmt->bindParam(':sid', $school_id); $stmt->execute();
        $totalTeachers = $stmt->fetchColumn();

        $today = date('Y-m-d');
        try {
            $stmt = $conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND fp.payment_date = :today");
            $stmt->bindParam(':sid', $school_id); $stmt->bindParam(':today', $today); $stmt->execute();
            $feeCollectionToday = $stmt->fetchColumn() ?: 0;
        } catch (Exception $e) {}

        $currentMonth = date('m'); $currentYear = date('Y');
        try {
            $stmt = $conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND MONTH(fp.payment_date) = :m AND YEAR(fp.payment_date) = :y");
            $stmt->bindParam(':sid', $school_id); $stmt->bindParam(':m', $currentMonth); $stmt->bindParam(':y', $currentYear);
            $stmt->execute(); $monthlyRevenue = $stmt->fetchColumn() ?: 0;
        } catch (Exception $e) {}

        $stmt = $conn->prepare("SELECT first_name, last_name, admission_no, email FROM students WHERE school_id = :sid ORDER BY id DESC LIMIT 5");
        $stmt->bindParam(':sid', $school_id); $stmt->execute();
        $recentAdmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM exams WHERE school_id = :sid AND exam_date >= :today");
            $stmt->bindParam(':sid', $school_id); $stmt->bindParam(':today', $today); $stmt->execute();
            $upcomingExamsCount = $stmt->fetchColumn();
        } catch (Exception $e) {}

        try {
            $stmt = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 4");
            $stmt->bindParam(':sid', $school_id); $stmt->execute();
            $latestNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}

        try {
            $stmt = $conn->prepare("SELECT trial_ends_at FROM schools WHERE id = :sid");
            $stmt->bindParam(':sid', $school_id); $stmt->execute();
            $trial_ends_at = $stmt->fetchColumn();
        } catch(Exception $e) {}
    } catch (PDOException $e) {}
}

// Greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$adminName = $_SESSION['school_admin_name'] ?? 'Principal';
$schoolName = $_SESSION['school_name'] ?? 'your school';
$todayFormatted = date('l, F j, Y');
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header (Sticky) -->
    <div id="dashboardHeader" class="glass-header flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($adminName); ?></span></h1>
            <p class="text-sm text-gray-500 mt-1">Welcome to <?php echo htmlspecialchars($schoolName); ?> ERP</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative hidden sm:block">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" placeholder="Search modules..." class="pl-10 pr-4 py-2 bg-white/50 border border-white/80 rounded-[16px] focus:outline-none focus:ring-2 focus:ring-blue-500/50 backdrop-blur-md shadow-sm w-full md:w-64">
            </div>
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <?php 
    if (isset($trial_ends_at) && $trial_ends_at) {
        $daysLeft = (strtotime($trial_ends_at) - time()) / (60 * 60 * 24);
        if ($daysLeft > 0 && $daysLeft <= 7) {
            $daysLeftInt = ceil($daysLeft);
    ?>
        <div class="panel bg-amber-50/50 border-amber-200/50 p-4 mb-8 flex justify-between items-center rounded-2xl" style="background: rgba(254, 243, 199, 0.4); backdrop-filter: blur(20px);">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center text-amber-600">
                    <i class="fa-solid fa-clock-rotate-left text-xl"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-900">Trial Expiring Soon</h3>
                    <p class="text-sm text-gray-600">Your free trial will expire in <span class="font-bold text-amber-600"><?php echo $daysLeftInt; ?> day(s)</span>.</p>
                </div>
            </div>
            <a href="subscription/index.php" class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-[16px] font-semibold transition-colors shadow-sm shadow-amber-500/20">Upgrade</a>
        </div>
    <?php } } ?>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Students</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-orange-50 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalTeachers); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Teachers</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($feeCollectionToday); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Fees Today</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-calendar-days"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($upcomingExamsCount); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Exams</div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">School Modules</h2>
    <div class="module-grid">
        
        <a href="students/index.php" class="module-card">
            <div class="module-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <div class="module-title">Students</div>
            <div class="module-subtitle">Manage Records</div>
        </a>

        <a href="teachers/index.php" class="module-card">
            <div class="module-icon" style="color: #f97316; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div class="module-title">Teachers</div>
            <div class="module-subtitle">Faculty & Staff</div>
        </a>
        
        <a href="attendance/index.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-regular fa-calendar-check"></i></div>
            <div class="module-title">Attendance</div>
            <div class="module-subtitle">Daily Tracking</div>
        </a>

        <a href="fees/index.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div class="module-title">Fees</div>
            <div class="module-subtitle">Collection & Dues</div>
        </a>

        <a href="exams/index.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-pen-nib"></i></div>
            <div class="module-title">Examinations</div>
            <div class="module-subtitle">Tests & Results</div>
        </a>

        <a href="assignments/index.php" class="module-card">
            <div class="module-icon" style="color: #06b6d4; background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);"><i class="fa-solid fa-book-open"></i></div>
            <div class="module-title">Assignments</div>
            <div class="module-subtitle">Manage Tasks</div>
        </a>

        <a href="timetable/index.php" class="module-card">
            <div class="module-icon" style="color: #eab308; background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);"><i class="fa-solid fa-clock"></i></div>
            <div class="module-title">Timetable</div>
            <div class="module-subtitle">Class Schedules</div>
        </a>

        <a href="javascript:void(0)" onclick="alert('Transport Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-bus"></i></div>
            <div class="module-title">Transport</div>
            <div class="module-subtitle">Buses & Routes</div>
        </a>
        
        <a href="javascript:void(0)" onclick="alert('Library Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #14b8a6; background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%);"><i class="fa-solid fa-book"></i></div>
            <div class="module-title">Library</div>
            <div class="module-subtitle">Books & Issue</div>
        </a>

        <a href="reports/index.php" class="module-card">
            <div class="module-icon" style="color: #ec4899; background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);"><i class="fa-solid fa-chart-pie"></i></div>
            <div class="module-title">Reports</div>
            <div class="module-subtitle">Analytics</div>
        </a>

        <a href="settings/school-settings.php" class="module-card">
            <div class="module-icon" style="color: #334155; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);"><i class="fa-solid fa-gear"></i></div>
            <div class="module-title">Settings</div>
            <div class="module-subtitle">Configuration</div>
        </a>

        <a href="subscription/index.php" class="module-card">
            <div class="module-icon" style="color: #4f46e5; background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);"><i class="fa-solid fa-crown"></i></div>
            <div class="module-title">Subscription</div>
            <div class="module-subtitle">Manage Plan</div>
        </a>

    </div>

</main>
</div>

<?php if(isset($conn)) $conn = null; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
