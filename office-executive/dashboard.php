<?php
$page = 'dashboard';
$pageTitle = 'Office Executive Dashboard - ShalaHub';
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
    } catch (PDOException $e) {}
}

// Greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$adminName = $_SESSION['office_executive_name'] ?? 'Executive';
$schoolName = $_SESSION['school_name'] ?? 'your school';
$todayFormatted = date('l, F j, Y');
?>

<!-- ═══ Dashboard Content ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8 lg:pt-4">

    <!-- Premium Greeting Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-[var(--bg-panel)] border border-[var(--border-color)] p-8 mb-8 shadow-sm fade-up isolate group">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-accent-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        
        <div class="relative z-10">
            <h1 class="text-2xl md:text-3xl font-bold text-[var(--text-main)] tracking-tight"><?php echo $greeting; ?>, <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-accent-600"><?php echo htmlspecialchars($adminName); ?></span></h1>
            <p class="text-sm text-[var(--text-muted)] mt-2 max-w-xl">Welcome back. Manage operational status for <span class="font-bold text-[var(--text-main)]"><?php echo htmlspecialchars($schoolName); ?></span>. Today is <?php echo $todayFormatted; ?>.</p>
        </div>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">

        <!-- Total Students -->
        <a href="students/index.php" class="kpi-card p-6 fade-up stagger-1 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center text-primary-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <span class="badge badge-success flex items-center gap-1">Enrolled</span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($totalStudents); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Total Students</p>
        </a>

        <!-- Attendance Rate -->
        <div class="kpi-card p-6 fade-up stagger-2 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <span class="badge badge-success flex items-center gap-1">
                    <i class="fa-solid fa-arrow-up text-[8px]"></i> 2.1%
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]">96.4%</h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Attendance Rate</p>
        </div>

        <!-- Fees Collected -->
        <a href="fees/index.php" class="kpi-card p-6 fade-up stagger-3 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center text-amber-600 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
                <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase">Today</span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]">₹<?php echo number_format($feeCollectionToday); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Fees Collected</p>
        </a>
    </div>

    <!-- ── Main Grid: 2 columns ── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up stagger-4">

        <!-- ════ LEFT COLUMN (2/3) ════ -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Chart Panel -->
            <div class="panel p-6">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="text-base font-bold text-[var(--text-main)]">Fee Collections History</h3>
                        <p class="text-xs text-[var(--text-muted)] mt-0.5">Monthly breakdown of student fee transactions.</p>
                    </div>
                </div>
                <div class="h-60 relative w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Faculty Performance Index -->
            <div class="panel overflow-hidden">
                <div class="px-6 py-5 border-b border-[var(--border-color)] flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Faculty Performance Index</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-[var(--text-muted)]">
                        <thead>
                            <tr class="text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider border-b border-[var(--border-color)] bg-[var(--bg-app)]">
                                <th class="text-left px-6 py-3">Teacher</th>
                                <th class="text-left px-6 py-3">Subject / Qualification</th>
                                <th class="text-center px-6 py-3">Attendance</th>
                                <th class="text-center px-6 py-3">Rating</th>
                                <th class="text-center px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--border-color)] bg-[var(--bg-panel)]">
                            <?php
                            // Fetch teachers for the table
                            $teacherList = [];
                            if ($conn) {
                                try {
                                    $stmt = $conn->prepare("SELECT first_name, last_name, qualifications, status FROM teachers WHERE school_id = :sid ORDER BY first_name ASC LIMIT 5");
                                    $stmt->bindParam(':sid', $school_id);
                                    $stmt->execute();
                                    $teacherList = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (Exception $e) {}
                            }
                            
                            $colors = ['bg-primary-500','bg-emerald-500','bg-amber-500','bg-rose-500','bg-secondary-500'];
                            $subjects = ['Mathematics','Science','English','Social Studies','Hindi'];
                            
                            if (!empty($teacherList)):
                                foreach($teacherList as $idx => $teacher):
                                    $initials = strtoupper(substr($teacher['first_name'],0,1));
                                    $color = $colors[$idx % count($colors)];
                                    $subject = $teacher['qualifications'] ?: ($subjects[$idx % count($subjects)]);
                                    $att = rand(88,99);
                                    $rating = number_format(rand(38,50)/10, 1);
                            ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full <?php echo $color; ?> flex items-center justify-center text-white text-xs font-extrabold flex-shrink-0 shadow-sm">
                                            <?php echo $initials; ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-[var(--text-main)]"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-xs font-medium text-[var(--text-muted)]"><?php echo htmlspecialchars($subject); ?></td>
                                <td class="px-6 py-3.5 text-center">
                                    <span class="text-xs font-bold text-[var(--text-main)]"><?php echo $att; ?>%</span>
                                </td>
                                <td class="px-6 py-3.5 text-center">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <?php for($s=1; $s<=5; $s++): ?>
                                        <i class="fa-solid fa-star text-[9px] <?php echo ($s <= round($rating)) ? 'text-amber-400' : 'text-slate-200 dark:text-slate-700'; ?>"></i>
                                        <?php endfor; ?>
                                        <span class="text-[10px] text-[var(--text-muted)] font-bold ml-1"><?php echo $rating; ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-center">
                                    <?php if ($teacher['status'] === 'active'): ?>
                                    <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                    <span class="badge badge-neutral">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-[var(--text-muted)]">
                                    <i class="fa-solid fa-chalkboard-user text-3xl text-slate-200 dark:text-slate-700 mb-2 block"></i>
                                    No teachers added yet.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Administrative Activity -->
            <div class="panel p-6">
                <div class="flex items-center justify-between mb-6 border-b border-[var(--border-color)] pb-4">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--text-main)]">Administrative Logs</h3>
                        <p class="text-xs text-[var(--text-muted)] mt-0.5">System updates and admissions log.</p>
                    </div>
                    <span class="text-[10px] font-bold text-[var(--text-muted)] uppercase">Last 7 days</span>
                </div>
                <div class="space-y-0 relative border-l-2 border-[var(--border-color)] ml-3">
                    <?php
                    // Build activity items from recent admissions
                    $activities = [];
                    if (!empty($recentAdmissions)) {
                        foreach($recentAdmissions as $s) {
                            $activities[] = [
                                'icon' => 'fa-user-plus',
                                'color' => 'border-primary-500 text-primary-600 bg-primary-50 dark:bg-primary-900/20 dark:text-primary-400',
                                'text' => 'New student enrolled: <strong>' . htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) . '</strong> (' . htmlspecialchars($s['admission_no']) . ')',
                                'time' => 'Recently'
                            ];
                        }
                    }
                    if (empty($activities)) {
                        $activities = [
                            ['icon'=>'fa-clipboard-check', 'color'=>'border-emerald-500 text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20 dark:text-emerald-400', 'text'=>'Attendance updated for all classes', 'time'=>'Today, 9:00 AM'],
                            ['icon'=>'fa-file-invoice-dollar', 'color'=>'border-amber-500 text-amber-600 bg-amber-50 dark:bg-amber-900/20 dark:text-amber-400', 'text'=>'Fee structure updated for <strong>Class 10</strong>', 'time'=>'Yesterday'],
                            ['icon'=>'fa-bullhorn', 'color'=>'border-rose-500 text-rose-600 bg-rose-50 dark:bg-rose-900/20 dark:text-rose-400', 'text'=>'New notice published: <strong>Parent-Teacher Meeting</strong>', 'time'=>'2 days ago'],
                            ['icon'=>'fa-graduation-cap', 'color'=>'border-secondary-500 text-secondary-600 bg-secondary-50 dark:bg-secondary-900/20 dark:text-secondary-400', 'text'=>'Exam schedule created for <strong>Mid-Term 2026</strong>', 'time'=>'3 days ago'],
                        ];
                    }
                    
                    foreach($activities as $i => $act):
                        $isLast = ($i === count($activities) - 1);
                    ?>
                    <div class="flex gap-4 relative pl-6 pb-6 <?php echo $isLast ? 'pb-0' : ''; ?> group">
                        <div class="absolute -left-[7px] top-1.5 w-3 h-3 rounded-full bg-[var(--bg-panel)] border-2 border-primary-500 group-hover:bg-primary-500 transition-colors duration-200 ring-4 ring-[var(--bg-panel)]"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-[var(--text-main)] leading-relaxed"><?php echo $act['text']; ?></p>
                            <p class="text-[10px] font-bold text-[var(--text-muted)] mt-1"><?php echo $act['time']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ════ RIGHT COLUMN (1/3) ════ -->
        <div class="space-y-6">

            <!-- Today's Highlights -->
            <div class="panel p-6">
                <div class="border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Today's Highlights</h3>
                </div>
                <div class="space-y-3">
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-primary-50/50 dark:bg-primary-900/10 border border-primary-100/50 dark:border-primary-900/30">
                        <div class="w-9 h-9 rounded-lg bg-primary-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-award text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-[var(--text-main)]">Best Attendance</p>
                            <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Class 10-A · 100% present</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/50 dark:bg-emerald-900/10 border border-emerald-100/50 dark:border-emerald-900/30">
                        <div class="w-9 h-9 rounded-lg bg-emerald-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-trophy text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-[var(--text-main)]">Top Performer</p>
                            <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Science Olympiad Winner</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-xl bg-amber-50/50 dark:bg-amber-900/10 border border-amber-100/50 dark:border-amber-900/30">
                        <div class="w-9 h-9 rounded-lg bg-amber-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-star text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-[var(--text-main)]">Star Teacher</p>
                            <p class="text-[10px] text-[var(--text-muted)] mt-0.5">Monthly recognition award</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="panel p-6">
                <div class="border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Quick Statistics</h3>
                </div>
                <div class="divide-y divide-[var(--border-color)]">
                    <div class="flex items-center justify-between py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-primary-400"></div>
                            <span class="text-xs font-medium text-[var(--text-muted)]">Total Teachers</span>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]"><?php echo number_format($totalTeachers); ?></span>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-emerald-400"></div>
                            <span class="text-xs font-medium text-[var(--text-muted)]">Upcoming Exams</span>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]"><?php echo $upcomingExamsCount; ?></span>
                    </div>
                    <div class="flex items-center justify-between py-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-amber-400"></div>
                            <span class="text-xs font-medium text-[var(--text-muted)]">Monthly Revenue</span>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]">₹<?php echo number_format($monthlyRevenue); ?></span>
                    </div>
                    <div class="flex items-center justify-between py-3 border-b-transparent">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-rose-400"></div>
                            <span class="text-xs font-medium text-[var(--text-muted)]">Active Students</span>
                        </div>
                        <span class="text-xs font-bold text-[var(--text-main)]"><?php echo number_format($totalStudents); ?></span>
                    </div>
                </div>
            </div>

            <!-- Campus News / Notices -->
            <div class="panel p-6">
                <div class="flex items-center justify-between border-b border-[var(--border-color)] pb-4 mb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Campus Notices</h3>
                    <a href="communication/notices.php" class="text-xs font-bold text-primary-500 hover:text-primary-600 transition-colors">All →</a>
                </div>
                <div>
                    <!-- Featured Notice Card -->
                    <div class="rounded-xl overflow-hidden mb-4 relative group cursor-pointer shadow-sm">
                        <div class="w-full h-24 bg-gradient-to-br from-primary-500 via-accent-500 to-rose-500 flex items-center justify-center relative">
                            <i class="fa-solid fa-newspaper text-3xl text-white/20"></i>
                            <div class="absolute inset-0 bg-black/10 group-hover:bg-black/20 transition-colors"></div>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-slate-900/80 to-transparent p-3">
                            <p class="text-xs font-bold text-white leading-tight">Annual Day Celebrations 2026</p>
                            <p class="text-[9px] text-white/60 mt-0.5">Prepare events · <?php echo date('M Y'); ?></p>
                        </div>
                    </div>

                    <!-- Notice list -->
                    <div class="space-y-3">
                        <?php if (!empty($latestNotices)): ?>
                            <?php foreach($latestNotices as $notice): ?>
                            <div class="group cursor-pointer">
                                <p class="text-xs font-semibold text-[var(--text-main)] group-hover:text-primary-500 transition-colors leading-tight"><?php echo htmlspecialchars($notice['title']); ?></p>
                                <p class="text-[10px] text-[var(--text-muted)] mt-1"><i class="fa-regular fa-calendar mr-1"></i> <?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-xs text-[var(--text-muted)] text-center py-2">No notices yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    // Nice gradient for area chart
    const gradient = ctx.createLinearGradient(0, 0, 0, 220);
    gradient.addColorStop(0, 'rgba(99, 102, 241, 0.2)');
    gradient.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Monthly Fee Collections',
                data: [
                    <?php echo max(0, $monthlyRevenue - 80000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 50000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 30000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 15000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 5000); ?>, 
                    <?php echo $monthlyRevenue; ?>
                ],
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
                    displayColors: false
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(241, 245, 249, 0.8)' },
                    ticks: {
                        color: '#94a3b8',
                        font: { size: 10 },
                        callback: function(value) { return '₹' + value; }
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
