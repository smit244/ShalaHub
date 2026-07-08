<?php
$page = 'dashboard';
$pageTitle = 'Office Executive Dashboard - SchoolOS';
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
            $stmt = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 4");
            $stmt->bindParam(':sid', $school_id); $stmt->execute();
            $latestNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}
    } catch (PDOException $e) {}
}

// Greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$adminName = $_SESSION['office_executive_name'] ?? 'Executive';
$schoolName = $_SESSION['school_name'] ?? 'your school';
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header -->
    <div class="glass-header rounded-[32px] mb-8 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($adminName); ?></span> 💼</h1>
            <p class="text-sm text-gray-500 mt-1">Manage operations for <?php echo htmlspecialchars($schoolName); ?>.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="relative hidden sm:block">
                <i class="fa-solid fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" placeholder="Search records..." class="pl-10 pr-4 py-2 bg-white/50 border border-white/80 rounded-[16px] focus:outline-none focus:ring-2 focus:ring-blue-500/50 backdrop-blur-md shadow-sm w-full md:w-64">
            </div>
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <?php if(!empty($latestNotices)) echo '<span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>'; ?>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Total Students</div>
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
            <div class="w-12 h-12 rounded-[18px] bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-wallet"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($monthlyRevenue); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Monthly Rev</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-orange-50 text-orange-600 flex items-center justify-center text-xl"><i class="fa-solid fa-user-tie"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo number_format($totalTeachers); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Total Staff</div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">Office Modules</h2>
    <div class="module-grid">
        
        <a href="javascript:void(0)" onclick="alert('Enquiries Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon"><i class="fa-solid fa-phone"></i></div>
            <div class="module-title">Enquiries</div>
            <div class="module-subtitle">Manage Leads</div>
        </a>

        <a href="students/index.php" class="module-card">
            <div class="module-icon" style="color: #f97316; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);"><i class="fa-solid fa-user-plus"></i></div>
            <div class="module-title">Admissions</div>
            <div class="module-subtitle">New Students</div>
        </a>

        <a href="fees/index.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div class="module-title">Fee Collection</div>
            <div class="module-subtitle">Collect & Receipt</div>
        </a>
        
        <a href="finance/expenses/index.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-wallet"></i></div>
            <div class="module-title">Expenses</div>
            <div class="module-subtitle">Track Spending</div>
        </a>

        <a href="attendance/index.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-regular fa-calendar-check"></i></div>
            <div class="module-title">Attendance</div>
            <div class="module-subtitle">Student & Staff</div>
        </a>

        <a href="communication/index.php" class="module-card">
            <div class="module-icon" style="color: #06b6d4; background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);"><i class="fa-solid fa-envelope"></i></div>
            <div class="module-title">Communication</div>
            <div class="module-subtitle">SMS & Email</div>
        </a>

        <a href="javascript:void(0)" onclick="alert('Transport Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #eab308; background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);"><i class="fa-solid fa-bus"></i></div>
            <div class="module-title">Transport</div>
            <div class="module-subtitle">Fleet Management</div>
        </a>

        <a href="javascript:void(0)" onclick="alert('Visitor Book Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-id-badge"></i></div>
            <div class="module-title">Visitor Book</div>
            <div class="module-subtitle">Front Desk</div>
        </a>
        
        <a href="certificates/index.php" class="module-card">
            <div class="module-icon" style="color: #14b8a6; background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%);"><i class="fa-solid fa-certificate"></i></div>
            <div class="module-title">Certificates</div>
            <div class="module-subtitle">TC & Bonafide</div>
        </a>

        <a href="reports/index.php" class="module-card">
            <div class="module-icon" style="color: #ec4899; background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);"><i class="fa-solid fa-chart-line"></i></div>
            <div class="module-title">Reports</div>
            <div class="module-subtitle">Daily Collections</div>
        </a>

    </div>

</main>
</div>

<?php if(isset($conn)) $conn = null; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
