<?php
$page = 'dashboard';
$pageTitle = 'School Dashboard - Shalahub';
$topbarTitle = 'Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
require_once __DIR__ . '/../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Initialize KPIs
$totalStudents = 0;
$totalTeachers = 0;
$todayAttendance = 0;
$feeCollectionToday = 0;
$pendingFees = 0;
$upcomingExamsCount = 0;
$homeworkPending = 0;
$assignmentsPending = 0;
$monthlyRevenue = 0;
$recentAdmissions = [];
$latestNotices = [];
$schoolPerformance = 85; // Placeholder percentage

if ($conn) {
    try {
        // Total Students
        $stmt = $conn->prepare("SELECT COUNT(*) FROM students WHERE school_id = :sid AND status = 'active'");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $totalStudents = $stmt->fetchColumn();

        // Total Teachers
        $stmt = $conn->prepare("SELECT COUNT(*) FROM teachers WHERE school_id = :sid");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $totalTeachers = $stmt->fetchColumn();

        // Fee Collection Today
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND fp.payment_date = :today");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':today', $today);
        $stmt->execute();
        $feeCollectionToday = $stmt->fetchColumn() ?: 0;

        // Monthly Revenue
        $currentMonth = date('m');
        $currentYear = date('Y');
        $stmt = $conn->prepare("SELECT SUM(fp.amount) FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid AND MONTH(fp.payment_date) = :m AND YEAR(fp.payment_date) = :y");
        $stmt->bindParam(':sid', $school_id);
        $stmt->bindParam(':m', $currentMonth);
        $stmt->bindParam(':y', $currentYear);
        $stmt->execute();
        $monthlyRevenue = $stmt->fetchColumn() ?: 0;

        // Pending Fees (Mock logic if actual pending logic is complex)
        $stmt = $conn->prepare("SELECT SUM(fs.amount) as expected FROM fee_structure fs WHERE school_id = :sid");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $expected = $stmt->fetchColumn() ?: 0;
        $pendingFees = max(0, ($expected * $totalStudents) - $monthlyRevenue); // Simplified mockup

        // Recent Admissions
        $stmt = $conn->prepare("SELECT first_name, last_name, admission_no FROM students WHERE school_id = :sid ORDER BY id DESC LIMIT 5");
        $stmt->bindParam(':sid', $school_id);
        $stmt->execute();
        $recentAdmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Upcoming Exams (assuming exams table exists)
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM exams WHERE school_id = :sid AND exam_date >= :today");
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':today', $today);
            $stmt->execute();
            $upcomingExamsCount = $stmt->fetchColumn();
        } catch (Exception $e) {}

        // Latest Notices
        try {
            $stmt = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 4");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $latestNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}

    } catch (PDOException $e) {
        // Silently handle schema issues if tables are missing
    }
}
?>

<!-- Main Dashboard Content -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900">Welcome back, <?php echo htmlspecialchars($_SESSION['school_admin_name'] ?? 'Admin'); ?>!</h1>
        <p class="text-gray-500 mt-1">Here is what's happening at <?php echo htmlspecialchars($_SESSION['school_name'] ?? 'your school'); ?> today.</p>
    </div>

    <!-- Top KPI Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
        
        <!-- Total Students -->
        <a href="students/index.php" class="glass-card rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow block">
            <div class="w-14 h-14 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-2xl mr-4">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Total Students</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo number_format($totalStudents); ?></h3>
            </div>
        </a>

        <!-- Total Teachers -->
        <a href="teachers/index.php" class="glass-card rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow block">
            <div class="w-14 h-14 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 text-2xl mr-4">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Total Teachers</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo number_format($totalTeachers); ?></h3>
            </div>
        </a>

        <!-- Fee Collection Today -->
        <div class="glass-card rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow">
            <div class="w-14 h-14 rounded-full bg-green-100 flex items-center justify-center text-green-600 text-2xl mr-4">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Collected Today</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">₹<?php echo number_format($feeCollectionToday, 2); ?></h3>
            </div>
        </div>

        <!-- Today's Attendance -->
        <div class="glass-card rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center hover:shadow-md transition-shadow">
            <div class="w-14 h-14 rounded-full bg-yellow-100 flex items-center justify-center text-yellow-600 text-2xl mr-4">
                <i class="fa-solid fa-clipboard-user"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Attendance</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">92% <span class="text-sm font-normal text-gray-400 ml-1">Present</span></h3>
            </div>
        </div>

    </div>

    <!-- Secondary KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Pending Fees</p>
            <p class="text-xl font-bold text-red-500">₹<?php echo number_format($pendingFees); ?></p>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Upcoming Exams</p>
            <p class="text-xl font-bold text-brand-600"><?php echo $upcomingExamsCount; ?> Scheduled</p>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Homework Pending</p>
            <p class="text-xl font-bold text-orange-500"><?php echo $homeworkPending; ?> Classes</p>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase mb-1">Assignments Pending</p>
            <p class="text-xl font-bold text-blue-500"><?php echo $assignmentsPending; ?> Needs grading</p>
        </div>
    </div>

    <!-- Content Sections -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Monthly Revenue Chart Area -->
        <div class="glass-card rounded-2xl shadow-sm border border-gray-100 lg:col-span-2 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-white">
                <h3 class="text-lg font-semibold text-gray-800">Monthly Revenue</h3>
                <span class="text-sm font-medium text-green-500"><i class="fa-solid fa-arrow-trend-up mr-1"></i> ₹<?php echo number_format($monthlyRevenue, 2); ?></span>
            </div>
            <div class="p-6 bg-white flex items-center justify-center min-h-[300px]">
                <!-- Placeholder for Chart -->
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Sidebar Widgets -->
        <div class="space-y-6">
            
            <!-- School Performance -->
            <div class="glass-card rounded-2xl p-6 shadow-sm border border-gray-100 bg-white">
                <h3 class="text-base font-semibold text-gray-800 mb-4">School Performance</h3>
                <div class="flex items-center justify-center">
                    <div class="relative w-32 h-32">
                        <svg class="w-full h-full" viewBox="0 0 36 36">
                            <path class="text-gray-100" stroke-width="3.8" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            <path class="text-brand-500" stroke-dasharray="<?php echo $schoolPerformance; ?>, 100" stroke-width="3.8" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center flex-col">
                            <span class="text-2xl font-bold text-gray-800"><?php echo $schoolPerformance; ?>%</span>
                            <span class="text-xs text-gray-500">Score</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Admissions -->
            <div class="glass-card rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Recent Admissions</h3>
                </div>
                <ul class="divide-y divide-gray-100 p-2">
                    <?php if (empty($recentAdmissions)): ?>
                        <li class="p-4 text-sm text-gray-500 text-center">No recent admissions.</li>
                    <?php else: ?>
                        <?php foreach($recentAdmissions as $student): ?>
                        <li class="p-3 flex items-center">
                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mr-3 flex-shrink-0">
                                <i class="fa-solid fa-user text-xs"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                                <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($student['admission_no']); ?></p>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Latest Notices -->
            <div class="glass-card rounded-2xl shadow-sm border border-gray-100 bg-white">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Latest Notices</h3>
                </div>
                <div class="p-4 space-y-4">
                    <?php if (empty($latestNotices)): ?>
                        <p class="text-sm text-gray-500 text-center py-2">No active notices.</p>
                    <?php else: ?>
                        <?php foreach($latestNotices as $notice): ?>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 mt-1.5 rounded-full bg-orange-400 flex-shrink-0"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($notice['title']); ?></p>
                                <p class="text-xs text-gray-400 mt-0.5"><?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
// Setup Revenue Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Revenue',
            data: [12000, 19000, 15000, 22000, 20000, <?php echo $monthlyRevenue; ?>],
            borderColor: '#14b8a6', // brand-500
            backgroundColor: 'rgba(20, 184, 166, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            x: {
                grid: {
                    display: false,
                    drawBorder: false
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
