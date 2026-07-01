<?php
$page = 'dashboard';
$pageTitle = 'Student Dashboard - Schoolos';
$topbarTitle = 'My Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
require_once __DIR__ . '/../Super admin/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$student_id = $_SESSION['student_id'] ?? 0;
$student_profile_id = $_SESSION['student_profile_id'] ?? 0;
$school_id = $_SESSION['school_id'] ?? 0;
$class_id = $_SESSION['class_id'] ?? 0;
$section_id = $_SESSION['section_id'] ?? 0;

// Initialize Student KPIs
$attendancePercentage = 0; 
$activeAssignmentsCount = 0;
$upcomingExamsCount = 0;
$pendingFeesAmount = 0;
$latestNotices = [];
$recentGrades = [];
$active_banner = null;

if ($conn) {
    // Fetch Active Banner
    try {
        $stmtBanner = $conn->prepare("SELECT image_path FROM school_banners WHERE school_id = ? AND is_active = 1 LIMIT 1");
        $stmtBanner->execute([$school_id]);
        $active_banner = $stmtBanner->fetchColumn();
    } catch (Exception $e) {}

    try {
        // Calculate Real Attendance
        try {
            $stmtAtt = $conn->prepare("
                SELECT 
                    COUNT(CASE WHEN status = 'Present' THEN 1 END) as present,
                    COUNT(*) as total 
                FROM attendance_students 
                WHERE student_id = :stid
            ");
            $stmtAtt->execute([':stid' => $student_profile_id]);
            $attData = $stmtAtt->fetch(PDO::FETCH_ASSOC);
            if ($attData && $attData['total'] > 0) {
                $attendancePercentage = round(($attData['present'] / $attData['total']) * 100);
            }
        } catch (Exception $e) {}

        // Calculate Real Pending Fees
        try {
            $totalRequired = 0;
            $totalPaid = 0;

            // 1. Get total required fees for student's class
            $stmtReq = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE class_id = :cid AND school_id = :sid AND status = 'active'");
            $stmtReq->execute([':cid' => $class_id, ':sid' => $school_id]);
            $totalRequired = (float)$stmtReq->fetchColumn();

            // 2. Get total paid fees by student
            $stmtPaid = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
            $stmtPaid->execute([':stid' => $student_profile_id]);
            $totalPaid = (float)$stmtPaid->fetchColumn();

            $pendingFeesAmount = max(0, $totalRequired - $totalPaid);
        } catch (Exception $e) {}

        // Active Assignments Count (Only non-submitted published assignments)
        try {
            $stmtAss = $conn->prepare("
                SELECT COUNT(DISTINCT a.id) 
                FROM assignments a
                LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = :stid
                WHERE a.class_id = :cid AND (a.section_id = :secid OR a.section_id IS NULL OR a.section_id = 0 OR a.section_id = '') AND a.school_id = :sid AND a.status = 'Published' AND s.id IS NULL
            ");
            $stmtAss->execute([
                ':stid' => $student_profile_id,
                ':cid' => $class_id,
                ':secid' => $section_id,
                ':sid' => $school_id
            ]);
            $activeAssignmentsCount = (int)$stmtAss->fetchColumn();
        } catch (Exception $e) {}

        // Upcoming Exams
        try {
            $today = date('Y-m-d');
            $stmtEx = $conn->prepare("
                SELECT COUNT(DISTINCT e.id) 
                FROM exams e
                JOIN exam_subjects es ON e.id = es.exam_id
                WHERE e.school_id = :sid 
                  AND es.class_id = :cid 
                  AND e.end_date >= :today
            ");
            $stmtEx->execute([
                ':sid' => $school_id,
                ':cid' => $class_id,
                ':today' => $today
            ]);
            $upcomingExamsCount = (int)$stmtEx->fetchColumn();
        } catch (Exception $e) {}

        // Latest Notices
        try {
            $stmt = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid ORDER BY date DESC LIMIT 4");
            $stmt->bindParam(':sid', $school_id);
            $stmt->execute();
            $latestNotices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}

        // Get last 6 months labels and calculate attendance per month
        $chartMonths = [];
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-d', strtotime("-$i months first day of this month"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $monthLabel = date('M', strtotime("-$i months"));
            $chartMonths[] = $monthLabel;
            
            $monthAttendance = 0; // Default fallback if no records
            try {
                $stmtMonth = $conn->prepare("
                    SELECT 
                        COUNT(CASE WHEN status = 'Present' THEN 1 END) as present,
                        COUNT(*) as total 
                    FROM attendance_students 
                    WHERE student_id = :stid AND attendance_date BETWEEN :start AND :end
                ");
                $stmtMonth->execute([
                    ':stid' => $student_profile_id,
                    ':start' => $monthStart,
                    ':end' => $monthEnd
                ]);
                $monthData = $stmtMonth->fetch(PDO::FETCH_ASSOC);
                if ($monthData && $monthData['total'] > 0) {
                    $monthAttendance = round(($monthData['present'] / $monthData['total']) * 100);
                } else {
                    if ($i === 0) {
                        $monthAttendance = $attendancePercentage;
                    } else {
                        $monthAttendance = 0;
                    }
                }
            } catch (Exception $e) {}
            $chartData[] = $monthAttendance;
        }

    } catch (PDOException $e) {}
}
?>

<!-- Premium Dashboard Content -->
<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 md:p-8 md:pt-4">
    <!-- Premium Greeting Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-[var(--bg-panel)] border border-[var(--border-color)] p-8 mb-8 shadow-sm fade-up isolate group">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-accent-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        
        <div class="relative z-10">
            <h1 class="text-2xl md:text-3xl font-bold text-[var(--text-main)] tracking-tight">Hello, <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-accent-600"><?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?></span>! 👋</h1>
            <p class="text-sm text-[var(--text-muted)] mt-2 max-w-xl">Welcome back. Here is your dashboard overview. Track your attendance, upcoming exams, and check recent notices below.</p>
        </div>
    </div>

    <!-- Top KPI Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        
        <!-- Attendance -->
        <div class="kpi-card p-6 fade-up stagger-1 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center text-primary-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo $attendancePercentage; ?>%</h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Attendance</p>
        </div>

        <!-- Assignments -->
        <a href="assignments/index.php" class="kpi-card p-6 fade-up stagger-2 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-book"></i>
                </div>
                <span class="badge badge-warning flex items-center gap-1">Due</span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo $activeAssignmentsCount; ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Assignments</p>
        </a>

        <!-- Upcoming Exams -->
        <a href="exams/exam-list.php" class="kpi-card p-6 fade-up stagger-3 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center text-purple-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-file-pen"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo $upcomingExamsCount; ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Upcoming Exams</p>
        </a>

        <!-- Pending Fees -->
        <a href="fees/pending-fees.php" class="kpi-card p-6 fade-up stagger-4 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-900/20 flex items-center justify-center text-rose-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
                <?php if($pendingFeesAmount > 0): ?>
                    <span class="badge badge-danger flex items-center gap-1">Pending</span>
                <?php endif; ?>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]">₹<?php echo number_format($pendingFeesAmount); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Pending Fees</p>
        </a>

    </div>

    <!-- Content Sections -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up stagger-4">
        
        <!-- Attendance Chart Area -->
        <div class="panel lg:col-span-2 p-6 flex flex-col justify-between">
            <div class="mb-4">
                <h3 class="text-base font-bold text-[var(--text-main)]">My Attendance Overview</h3>
                <p class="text-xs text-[var(--text-muted)] mt-0.5">Monthly summary of your attendance records.</p>
            </div>
            <div class="h-64 relative w-full">
                <canvas id="attendanceChart"></canvas>
            </div>
        </div>

        <!-- Sidebar Widgets -->
        <div class="space-y-6">
            
            <!-- Latest Notices -->
            <div class="panel p-6">
                <div class="flex items-center justify-between border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Latest Notices</h3>
                    <a href="notices/index.php" class="text-xs font-bold text-primary-500 hover:text-primary-600 transition-colors">View All →</a>
                </div>
                <div class="space-y-4">
                    <?php if (empty($latestNotices)): ?>
                        <p class="text-xs text-[var(--text-muted)] text-center py-4">No active notices.</p>
                    <?php else: ?>
                        <?php foreach($latestNotices as $notice): ?>
                        <div class="group cursor-pointer">
                            <p class="text-xs font-semibold text-[var(--text-main)] group-hover:text-primary-500 transition-colors leading-tight"><?php echo htmlspecialchars($notice['title']); ?></p>
                            <p class="text-[10px] text-[var(--text-muted)] mt-1"><i class="fa-regular fa-calendar mr-1"></i> <?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="panel p-6">
                <div class="border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Quick Links</h3>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <a href="study-materials/index.php" class="p-3 text-center rounded-xl bg-[var(--bg-app)] border border-[var(--border-color)] hover:border-primary-500 hover:shadow-sm transition-all duration-200 group">
                        <div class="w-9 h-9 rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-600 flex items-center justify-center mx-auto mb-2 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-download text-sm"></i>
                        </div>
                        <p class="text-[11px] font-bold text-[var(--text-main)]">Study Material</p>
                    </a>
                    <a href="assignments/index.php" class="p-3 text-center rounded-xl bg-[var(--bg-app)] border border-[var(--border-color)] hover:border-emerald-500 hover:shadow-sm transition-all duration-200 group">
                        <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 flex items-center justify-center mx-auto mb-2 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-cloud-arrow-up text-sm"></i>
                        </div>
                        <p class="text-[11px] font-bold text-[var(--text-main)]">Submit Work</p>
                    </a>
                    <a href="fees/pending-fees.php" class="p-3 text-center rounded-xl bg-[var(--bg-app)] border border-[var(--border-color)] hover:border-purple-500 hover:shadow-sm transition-all duration-200 group">
                        <div class="w-9 h-9 rounded-lg bg-purple-50 dark:bg-purple-900/20 text-purple-600 flex items-center justify-center mx-auto mb-2 group-hover:scale-110 transition-transform">
                            <i class="fa-regular fa-credit-card text-sm"></i>
                        </div>
                        <p class="text-[11px] font-bold text-[var(--text-main)]">Pay Fees</p>
                    </a>
                    <a href="timetable/weekly.php" class="p-3 text-center rounded-xl bg-[var(--bg-app)] border border-[var(--border-color)] hover:border-amber-500 hover:shadow-sm transition-all duration-200 group">
                        <div class="w-9 h-9 rounded-lg bg-amber-50 dark:bg-amber-900/20 text-amber-600 flex items-center justify-center mx-auto mb-2 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-calendar-day text-sm"></i>
                        </div>
                        <p class="text-[11px] font-bold text-[var(--text-main)]">Timetable</p>
                    </a>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    
    // Nice gradient for area chart
    const gradient = ctx.createLinearGradient(0, 0, 0, 220);
    gradient.addColorStop(0, 'rgba(79, 70, 229, 0.25)');
    gradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartMonths); ?>,
            datasets: [{
                label: 'Attendance %',
                data: <?php echo json_encode($chartData); ?>,
                borderColor: '#4f46e5',
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#4f46e5',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleFont: { size: 12, weight: 'bold' },
                    bodyFont: { size: 12 },
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Attendance: ' + context.parsed.y + '%';
                        }
                    }
                }
            },
            scales: {
                y: {
                    min: 0,
                    max: 100,
                    grid: { color: 'rgba(241, 245, 249, 0.8)' },
                    ticks: {
                        color: '#94a3b8',
                        font: { size: 10 },
                        callback: function(value) { return value + '%'; }
                    },
                    border: { display: false }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { size: 10 } },
                    border: { display: false }
                }
            }
        }
    });
});
</script>

<?php if ($active_banner): ?>
<!-- Banner Modal -->
<div id="bannerModal" class="fixed inset-0 bg-black/70 z-[100] hidden flex items-center justify-center backdrop-blur-sm transition-opacity duration-300 opacity-0">
    <div class="relative bg-white rounded-2xl shadow-2xl max-w-2xl w-full transform scale-95 transition-transform duration-300 mx-4 overflow-hidden">
        <button onclick="closeBannerModal()" class="absolute top-3 right-3 w-8 h-8 bg-black/50 hover:bg-black/80 text-white rounded-full flex items-center justify-center transition-colors z-10">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="aspect-video w-full bg-gray-100 flex items-center justify-center">
            <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/banners/<?php echo htmlspecialchars($active_banner); ?>" alt="Welcome Banner" class="w-full h-full object-cover">
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Check if banner was already shown in this session
        if (!sessionStorage.getItem('banner_shown')) {
            const bModal = document.getElementById('bannerModal');
            const bModalContent = bModal.querySelector('div.bg-white');
            
            bModal.classList.remove('hidden');
            setTimeout(() => {
                bModal.classList.remove('opacity-0');
                bModalContent.classList.remove('scale-95');
            }, 50);
            
            sessionStorage.setItem('banner_shown', 'true');
        }
    });

    function closeBannerModal() {
        const bModal = document.getElementById('bannerModal');
        const bModalContent = bModal.querySelector('div.bg-white');
        bModal.classList.add('opacity-0');
        bModalContent.classList.add('scale-95');
        setTimeout(() => {
            bModal.classList.add('hidden');
        }, 300);
    }
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
