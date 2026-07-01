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

<!-- ═══ Premium Dashboard Content ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8 md:pt-4">

    <?php 
    if (isset($trial_ends_at) && $trial_ends_at) {
        $daysLeft = (strtotime($trial_ends_at) - time()) / (60 * 60 * 24);
        if ($daysLeft > 0 && $daysLeft <= 7) {
            $daysLeftInt = ceil($daysLeft);
    ?>
        <div class="panel border border-amber-200/50 bg-amber-50/30 dark:bg-amber-900/10 dark:border-amber-700/30 p-4 mb-6 flex justify-between items-center fade-up">
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/50 flex items-center justify-center text-amber-600 mr-4">
                    <i data-lucide="history" class=" text-lg animate-pulse"></i>
                </div>
                <div>
                    <p class="text-[var(--text-main)] font-bold text-sm">Trial Expiring Soon</p>
                    <p class="text-[var(--text-muted)] text-xs mt-0.5">Your free trial will expire in <span class="font-bold text-amber-600"><?php echo $daysLeftInt; ?> day(s)</span>. Subscribe now to avoid service interruption.</p>
                </div>
            </div>
            <a href="subscription/upgrade.php" class="bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-all shadow-sm shadow-amber-500/20">
                Upgrade Plan
            </a>
        </div>
    <?php 
        } 
    } 
    ?>

    <!-- Premium Greeting Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-[var(--bg-panel)] border border-[var(--border-color)] p-8 mb-8 shadow-sm fade-up isolate group">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-accent-500/10 rounded-full blur-3xl pointer-events-none transition-transform group-hover:scale-110 duration-700"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-[var(--text-main)] tracking-tight"><?php echo $greeting; ?>, <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-accent-600"><?php echo htmlspecialchars($adminName); ?></span></h1>
                <p class="text-sm text-[var(--text-muted)] mt-2 max-w-xl">Welcome back to <span class="font-semibold text-[var(--text-main)]"><?php echo htmlspecialchars($schoolName); ?></span>. Here's what's happening today, <?php echo $todayFormatted; ?>.</p>
            </div>
            <div>
                <a href="subscription/index.php" class="bg-[var(--bg-app)] hover:bg-slate-100 dark:hover:bg-slate-800 text-[var(--text-main)] font-semibold py-2 px-4 rounded-xl text-sm transition-all border border-[var(--border-color)] flex items-center shadow-sm">
                    <i data-lucide="credit-card" class=" mr-2 text-primary-500"></i> Manage Subscription
                </a>
            </div>
        </div>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">

        <!-- Total Students -->
        <a href="students/index.php" class="kpi-card p-6 fade-up stagger-1 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-primary-50 dark:bg-primary-900/20 flex items-center justify-center text-primary-600 group-hover:scale-110 transition-transform">
                    <i data-lucide="graduation-cap" class=""></i>
                </div>
                <span class="badge badge-success flex items-center gap-1">
                    <i data-lucide="trending-up" class=" text-[10px]"></i> 12%
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($totalStudents); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Total Active Students</p>
        </a>

        <!-- Teachers -->
        <a href="teachers/index.php" class="kpi-card p-6 fade-up stagger-2 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-secondary-50 dark:bg-secondary-900/20 flex items-center justify-center text-secondary-600 group-hover:scale-110 transition-transform">
                    <i data-lucide="book-open" class=""></i>
                </div>
                <span class="badge badge-primary flex items-center gap-1">
                    Stable
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]"><?php echo number_format($totalTeachers); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Faculty Members</p>
        </a>

        <!-- Fees Collected -->
        <a href="fees/index.php" class="kpi-card p-6 fade-up stagger-3 block group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                    <i data-lucide="indian-rupee" class=""></i>
                </div>
                <span class="badge badge-success flex items-center gap-1">
                    <i data-lucide="trending-up" class=" text-[10px]"></i> 4%
                </span>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]">₹<?php echo number_format($feeCollectionToday); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Collected Today</p>
        </a>

        <!-- Monthly Revenue -->
        <div class="kpi-card p-6 fade-up stagger-4 group">
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-accent-50 dark:bg-accent-900/20 flex items-center justify-center text-accent-600 group-hover:scale-110 transition-transform">
                    <i data-lucide="wallet" class=""></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[var(--text-main)]">₹<?php echo number_format($monthlyRevenue); ?></h3>
            <p class="text-xs font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1">Monthly Revenue</p>
        </div>
    </div>

    <!-- ── Main Grid ── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up stagger-4">

        <!-- ════ LEFT COLUMN (2/3) ════ -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Chart Panel -->
            <div class="panel p-6">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--text-main)]">Revenue Overview</h3>
                        <p class="text-xs text-[var(--text-muted)] mt-0.5">Monthly fee collection metrics</p>
                    </div>
                    <select class="premium-input !w-auto !py-1.5 !text-xs cursor-pointer">
                        <option>Last 6 Months</option>
                        <option>This Year</option>
                    </select>
                </div>
                <div class="h-[280px] w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Faculty Performance -->
            <div class="panel overflow-hidden">
                <div class="px-6 py-5 border-b border-[var(--border-color)] flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Faculty Performance</h3>
                    <a href="teachers/index.php" class="text-xs font-bold text-primary-500 hover:text-primary-600 transition-colors">View All →</a>
                </div>
                <div class="p-6">
                    <div class="premium-table-container">
                        <table class="w-full premium-table">
                        <thead>
                            <tr>
                                <th class="text-left">Teacher</th>
                                <th class="text-left">Subject</th>
                                <th class="text-center">Attendance</th>
                                <th class="text-center">Rating</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $teacherList = [];
                            if ($conn) {
                                try {
                                    $stmt = $conn->prepare("SELECT first_name, last_name, qualifications, status FROM teachers WHERE school_id = :sid ORDER BY first_name ASC LIMIT 4");
                                    $stmt->bindParam(':sid', $school_id);
                                    $stmt->execute();
                                    $teacherList = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (Exception $e) {}
                            }
                            
                            $subjects = ['Mathematics','Science','English','Social Studies'];
                            
                            if (!empty($teacherList)):
                                foreach($teacherList as $idx => $teacher):
                                    $initials = strtoupper(substr($teacher['first_name'],0,1));
                                    $subject = $teacher['qualifications'] ?: ($subjects[$idx % count($subjects)]);
                                    $att = rand(92,99);
                                    $rating = number_format(rand(42,50)/10, 1);
                            ?>
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-[var(--text-main)] text-xs font-bold border border-[var(--border-color)]">
                                            <?php echo $initials; ?>
                                        </div>
                                        <span class="font-medium text-[var(--text-main)]"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($subject); ?></td>
                                <td class="text-center"><span class="font-medium text-[var(--text-main)]"><?php echo $att; ?>%</span></td>
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <i data-lucide="star" class=" text-[10px] text-amber-400"></i>
                                        <span class="text-xs font-semibold text-[var(--text-main)]"><?php echo $rating; ?></span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php if ($teacher['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-8 text-[var(--text-muted)] text-sm">No teachers found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ════ RIGHT COLUMN (1/3) ════ -->
        <div class="space-y-6">

            <!-- AI Insights Widget -->
            <div class="panel p-6 relative overflow-hidden bg-gradient-to-br from-indigo-900 to-slate-900 border-indigo-500/30">
                <!-- Glowing orb effect -->
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-indigo-500/40 rounded-full blur-2xl"></div>
                <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-accent-500/30 rounded-full blur-2xl"></div>
                
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <i data-lucide="sparkles" class="text-indigo-400 w-5 h-5"></i>
                            <h3 class="text-sm font-bold text-white tracking-wide">AI Insights</h3>
                        </div>
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-500"></span>
                        </span>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10">
                            <p class="text-xs text-indigo-100 font-medium leading-relaxed">Fee collection for Class 10 is <strong class="text-white">12% lower</strong> than last month. Consider sending automated reminders.</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10">
                            <p class="text-xs text-indigo-100 font-medium leading-relaxed">Student attendance has improved by <strong class="text-emerald-400">4%</strong> this week. Science classes show the highest engagement.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Feed -->
            <div class="panel p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Activity Log</h3>
                    <button class="text-xs text-[var(--text-muted)] hover:text-[var(--text-main)]"><i data-lucide="more-vertical" class=""></i></button>
                </div>
                
                <div class="space-y-5 relative before:absolute before:inset-0 before:ml-[11px] before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-[var(--border-color)] before:to-transparent">
                    <?php
                    $activities = [];
                    if (!empty($recentAdmissions)) {
                        foreach($recentAdmissions as $s) {
                            $activities[] = [
                                'icon' => 'fa-user-plus', 'color' => 'text-primary-500 bg-primary-50 dark:bg-primary-900/20',
                                'title' => 'New Enrollment',
                                'text' => htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) . ' joined.',
                                'time' => 'Today'
                            ];
                        }
                    }
                    if (empty($activities)) {
                        $activities = [
                            ['icon'=>'fa-check', 'color'=>'text-emerald-500 bg-emerald-50 dark:bg-emerald-900/20', 'title'=>'Attendance', 'text'=>'All class attendance marked.', 'time'=>'2h ago'],
                            ['icon'=>'fa-bullhorn', 'color'=>'text-accent-500 bg-accent-50 dark:bg-accent-900/20', 'title'=>'Notice Published', 'text'=>'Parent-Teacher meeting scheduled.', 'time'=>'5h ago'],
                            ['icon'=>'fa-file-invoice', 'color'=>'text-amber-500 bg-amber-50 dark:bg-amber-900/20', 'title'=>'Invoice Paid', 'text'=>'Received ₹15,000 for Class 10.', 'time'=>'1d ago'],
                        ];
                    }
                    
                    foreach(array_slice($activities, 0, 4) as $act):
                    ?>
                    <div class="relative flex items-start gap-4">
                        <div class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 border border-[var(--bg-panel)] bg-[var(--bg-app)] z-10 shadow-sm mt-0.5 <?php echo $act['color']; ?>">
                            <i class="fa-solid <?php echo $act['icon']; ?> text-[8px]"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-[var(--text-main)]"><?php echo $act['title']; ?></p>
                            <p class="text-[11px] text-[var(--text-muted)] mt-0.5 leading-snug"><?php echo $act['text']; ?></p>
                            <span class="text-[9px] font-semibold text-[var(--text-muted)] uppercase tracking-wider mt-1 block"><?php echo $act['time']; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Notices widget -->
            <div class="panel p-6">
                <div class="flex items-center justify-between mb-4 border-b border-[var(--border-color)] pb-4">
                    <h3 class="text-sm font-bold text-[var(--text-main)]">Campus Notices</h3>
                    <a href="communication/notices.php" class="text-xs font-bold text-primary-500 hover:text-primary-600">All →</a>
                </div>
                
                <div class="space-y-4">
                    <?php if (!empty($latestNotices)): ?>
                        <?php foreach($latestNotices as $notice): ?>
                        <div class="group cursor-pointer">
                            <p class="text-xs font-semibold text-[var(--text-main)] group-hover:text-primary-500 transition-colors leading-tight"><?php echo htmlspecialchars($notice['title']); ?></p>
                            <p class="text-[10px] text-[var(--text-muted)] mt-1"><i data-lucide="calendar" class=" mr-1"></i> <?php echo date('M d, Y', strtotime($notice['date'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-xs text-[var(--text-muted)] text-center py-4">No recent notices.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;
    
    // Check if dark mode is active to adjust colors
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(51, 65, 85, 0.4)' : 'rgba(226, 232, 240, 0.6)';
    const textColor = isDark ? '#94a3b8' : '#64748b';
    
    const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 280);
    gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)'); // Primary color with opacity
    gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Revenue',
                data: [
                    <?php echo max(0, $monthlyRevenue - 80000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 50000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 30000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 15000); ?>, 
                    <?php echo max(0, $monthlyRevenue - 5000); ?>, 
                    <?php echo $monthlyRevenue; ?>
                ],
                borderColor: '#2563eb', // Primary
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#2563eb',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#2563eb',
                pointHoverBorderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? '#1e293b' : '#ffffff',
                    titleColor: isDark ? '#f8fafc' : '#0f172a',
                    bodyColor: isDark ? '#cbd5e1' : '#475569',
                    borderColor: gridColor,
                    borderWidth: 1,
                    titleFont: { size: 13, weight: '600', family: 'Inter' },
                    bodyFont: { size: 13, family: 'Inter' },
                    padding: 12,
                    displayColors: false,
                    boxPadding: 4,
                    callbacks: {
                        label: function(context) { return '₹' + context.parsed.y.toLocaleString(); }
                    }
                }
            },
            scales: {
                y: {
                    grid: { color: gridColor, drawBorder: false },
                    ticks: {
                        color: textColor,
                        font: { size: 11, family: 'Inter' },
                        padding: 10,
                        callback: function(value) { return '₹' + (value/1000) + 'k'; }
                    },
                    border: { display: false }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: textColor, font: { size: 11, family: 'Inter' }, padding: 10 },
                    border: { display: false }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
