<?php
$page = 'dashboard';
$pageTitle = 'Student Dashboard - Shalahub';
$topbarTitle = 'My Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
require_once __DIR__ . '/../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$student_id = $_SESSION['student_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;

// Initialize Student KPIs
$attendancePercentage = 88; // Placeholder for logic
$activeAssignmentsCount = 0;
$upcomingExamsCount = 0;
$pendingFeesAmount = 0;
$latestNotices = [];
$recentGrades = [];

if ($conn) {
    try {
        // Attendance logic mockup (usually calculated from attendance table)
        // $stmt = $conn->prepare("...");

        // Calculate Real Pending Fees
        $pendingFeesAmount = 0;
        try {
            $totalRequired = 0;
            $totalPaid = 0;

            // 1. Get total required fees for student's class
            $stmtReq = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE class_id = :cid AND school_id = :sid AND status = 'active'");
            $stmtReq->execute([':cid' => $class_id, ':sid' => $school_id]);
            $totalRequired = (float)$stmtReq->fetchColumn();

            // 2. Get total paid fees by student
            $stmtPaid = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
            $stmtPaid->execute([':stid' => $student_id]);
            $totalPaid = (float)$stmtPaid->fetchColumn();

            $pendingFeesAmount = max(0, $totalRequired - $totalPaid);
        } catch (Exception $e) {
            $pendingFeesAmount = 0;
        }

        // Upcoming Exams (Mockup)
        try {
            $today = date('Y-m-d');
            $stmt = $conn->prepare("SELECT COUNT(*) FROM exams WHERE school_id = :sid AND class_id = :cid AND exam_date >= :today");
            $stmt->bindParam(':sid', $school_id);
            $stmt->bindParam(':cid', $class_id);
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

    } catch (PDOException $e) {}
}
?>

<!-- Main Dashboard Content -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 md:p-8">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900">Hello, <?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?>! 👋</h1>
        <p class="text-gray-500 mt-1">Welcome to your student portal. Here's your overview for today.</p>
    </div>

    <!-- Top KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg: grid-cols-1 md:grid-cols-4  gap-6 mb-8">
        
        <!-- Attendance -->
        <div class="glass-card rounded-2xl p-6 flex items-center">
            <div class="w-14 h-14 rounded-full bg-green-100 flex items-center justify-center text-green-600 text-2xl mr-4 flex-shrink-0">
                <i class="fa-solid fa-clipboard-check"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Attendance</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $attendancePercentage; ?>%</h3>
            </div>
        </div>

        <!-- Assignments -->
        <div class="glass-card rounded-2xl p-6 flex items-center">
            <div class="w-14 h-14 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-2xl mr-4 flex-shrink-0">
                <i class="fa-solid fa-book"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Assignments</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $activeAssignmentsCount; ?> <span class="text-sm font-normal text-gray-400">Due soon</span></h3>
            </div>
        </div>

        <!-- Upcoming Exams -->
        <div class="glass-card rounded-2xl p-6 flex items-center">
            <div class="w-14 h-14 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 text-2xl mr-4 flex-shrink-0">
                <i class="fa-solid fa-file-pen"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Upcoming Exams</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1"><?php echo $upcomingExamsCount; ?></h3>
            </div>
        </div>

        <!-- Pending Fees -->
        <div class="glass-card rounded-2xl p-6 flex items-center">
            <div class="w-14 h-14 rounded-full bg-red-100 flex items-center justify-center text-red-600 text-2xl mr-4 flex-shrink-0">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Pending Fees</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1">₹<?php echo number_format($pendingFeesAmount); ?></h3>
            </div>
        </div>

    </div>

    <!-- Content Sections -->
    <div class="grid grid-cols-1 lg: grid-cols-1 md:grid-cols-3  gap-6">
        
        <!-- Attendance Chart Area -->
        <div class="glass-card rounded-2xl lg:col-span-2 overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">My Attendance Overview</h3>
            </div>
            <div class="p-6 flex items-center justify-center min-h-[300px]">
                <canvas id="attendanceChart"></canvas>
            </div>
        </div>

        <!-- Sidebar Widgets -->
        <div class="space-y-6">
            
            <!-- Latest Notices -->
            <div class="glass-card rounded-2xl">
                <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-800">Latest Notices</h3>
                    <a href="notices/index.php" class="text-xs text-blue-600 hover:underline">View All</a>
                </div>
                <div class="p-4 space-y-4">
                    <?php if (empty($latestNotices)): ?>
                        <p class="text-sm text-gray-500 text-center py-2">No active notices.</p>
                    <?php else: ?>
                        <?php foreach($latestNotices as $notice): ?>
                        <div class="flex gap-3">
                            <div class="w-2 h-2 mt-1.5 rounded-full bg-blue-500 flex-shrink-0"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($notice['title']); ?></p>
                                <p class="text-xs text-gray-400 mt-0.5"><?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="glass-card rounded-2xl">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-800">Quick Links</h3>
                </div>
                <div class="p-2 grid  grid-cols-1 md:grid-cols-2  gap-2">
                    <a href="study-materials/index.php" class="p-3 text-center rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fa-solid fa-download text-blue-500 text-xl mb-2"></i>
                        <p class="text-xs font-medium text-gray-700">Study Material</p>
                    </a>
                    <a href="assignments/index.php" class="p-3 text-center rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fa-solid fa-cloud-arrow-up text-green-500 text-xl mb-2"></i>
                        <p class="text-xs font-medium text-gray-700">Submit Work</p>
                    </a>
                    <a href="fees/pending-fees.php" class="p-3 text-center rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fa-regular fa-credit-card text-purple-500 text-xl mb-2"></i>
                        <p class="text-xs font-medium text-gray-700">Pay Fees</p>
                    </a>
                    <a href="timetable/weekly.php" class="p-3 text-center rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fa-solid fa-calendar-day text-orange-500 text-xl mb-2"></i>
                        <p class="text-xs font-medium text-gray-700">Timetable</p>
                    </a>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
// Setup Attendance Chart
const ctx = document.getElementById('attendanceChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Attendance %',
            data: [92, 88, 95, 80, 90, <?php echo $attendancePercentage; ?>],
            backgroundColor: '#3b82f6', // blue-500
            borderRadius: 4,
            barPercentage: 0.5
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
                max: 100,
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

