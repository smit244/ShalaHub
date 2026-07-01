<?php
$page = 'reports';
$pageTitle = 'Reports Dashboard - Schoolos';
$topbarTitle = 'Reports & Analytics';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

// Fetch quick stats
$total_students = 0;
$total_teachers = 0;
$total_classes = 0;
$total_fee_collected = 0;
$total_fee_due = 0;
$attendance_rate = 0;

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM students WHERE school_id = :sid");
        $stmt->execute([':sid' => $school_id]);
        $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM teachers WHERE school_id = :sid");
        $stmt->execute([':sid' => $school_id]);
        $total_teachers = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM classes WHERE school_id = :sid");
        $stmt->execute([':sid' => $school_id]);
        $total_classes = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

        $stmt = $conn->prepare("SELECT COALESCE(SUM(fp.amount), 0) as total FROM fee_payments fp JOIN students s ON fp.student_id = s.id WHERE s.school_id = :sid");
        $stmt->execute([':sid' => $school_id]);
        $total_fee_collected = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        $stmt = $conn->prepare("SELECT COALESCE(SUM(fs.amount), 0) as total FROM fee_structure fs WHERE fs.school_id = :sid");
        $stmt->execute([':sid' => $school_id]);
        $total_fee_structure = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        $total_fee_due = max(0, ($total_fee_structure * $total_students) - $total_fee_collected);

        // Attendance rate (last 30 days)
        $stmt = $conn->prepare("SELECT 
            COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
            COUNT(*) as total_count
            FROM attendance_students a 
            JOIN students s ON a.student_id = s.id 
            WHERE s.school_id = :sid AND a.attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $stmt->execute([':sid' => $school_id]);
        $att = $stmt->fetch(PDO::FETCH_ASSOC);
        $attendance_rate = ($att['total_count'] > 0) ? round(($att['present_count'] / $att['total_count']) * 100, 1) : 0;

    } catch (PDOException $e) {}
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto fade-up">

        <div class="flex flex-col md:flex-row justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Reports & Analytics</h1>
                <p class="text-sm text-gray-500 mt-1">View comprehensive reports across all school modules.</p>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-indigo-50 rounded-full -mr-8 -mt-8"></div>
                <div class="relative z-10">
                    <div class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center text-indigo-600 mb-3">
                        <i class="fa-solid fa-users text-lg"></i>
                    </div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Students</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_students); ?></p>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-emerald-50 rounded-full -mr-8 -mt-8"></div>
                <div class="relative z-10">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-600 mb-3">
                        <i class="fa-solid fa-chalkboard-user text-lg"></i>
                    </div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Teachers</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1"><?php echo number_format($total_teachers); ?></p>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-amber-50 rounded-full -mr-8 -mt-8"></div>
                <div class="relative z-10">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center text-amber-600 mb-3">
                        <i class="fa-solid fa-indian-rupee-sign text-lg"></i>
                    </div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Fee Collected</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1">₹<?php echo number_format($total_fee_collected); ?></p>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-24 h-24 bg-sky-50 rounded-full -mr-8 -mt-8"></div>
                <div class="relative z-10">
                    <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center text-sky-600 mb-3">
                        <i class="fa-solid fa-clipboard-check text-lg"></i>
                    </div>
                    <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Attendance (30d)</p>
                    <p class="text-2xl font-extrabold text-gray-900 mt-1"><?php echo $attendance_rate; ?>%</p>
                </div>
            </div>
        </div>

        <!-- Report Cards Grid -->
        <h2 class="text-lg font-bold text-gray-800 mb-4">Available Reports</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

            <!-- Students Report -->
            <a href="students-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-indigo-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center shrink-0 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-user-graduate text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-indigo-600 transition-colors">Students Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Class-wise student enrollment, gender distribution, and demographic breakdown.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-indigo-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- Teacher Report -->
            <a href="teacher-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-emerald-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center shrink-0 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-chalkboard-user text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-emerald-600 transition-colors">Teacher Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Staff listing, subject assignments, and teacher workload summary.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-emerald-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- Fee Report -->
            <a href="fee-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-amber-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-indian-rupee-sign text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-amber-600 transition-colors">Fee Collection Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Total collections, payment mode breakdown, and pending dues summary.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-amber-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- Attendance Report -->
            <a href="attendance-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-sky-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-500 flex items-center justify-center shrink-0 group-hover:bg-sky-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-calendar-check text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-sky-600 transition-colors">Attendance Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Student attendance rate by class, date range, and absent trends.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-sky-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- Exam Report -->
            <a href="exam-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-purple-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-500 flex items-center justify-center shrink-0 group-hover:bg-purple-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-chart-bar text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-purple-600 transition-colors">Exam Results Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Exam-wise results, class toppers, and subject pass/fail analysis.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-purple-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- Custom Report -->
            <a href="custom-report.php" class="group bg-white rounded-2xl shadow-sm border border-gray-100 p-6 hover:shadow-md hover:border-rose-200 transition-all duration-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center shrink-0 group-hover:bg-rose-500 group-hover:text-white transition-colors">
                        <i class="fa-solid fa-sliders text-xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 group-hover:text-rose-600 transition-colors">Custom Report</h3>
                        <p class="text-sm text-gray-500 mt-1">Build a custom report by choosing modules, date ranges, and filters.</p>
                        <span class="inline-flex items-center text-xs font-semibold text-rose-500 mt-3 group-hover:translate-x-1 transition-transform">
                            View Report <i class="fa-solid fa-arrow-right ml-1.5"></i>
                        </span>
                    </div>
                </div>
            </a>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
