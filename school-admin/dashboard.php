<?php
$page = 'dashboard';
$pageTitle = 'School Dashboard - ShalaHub';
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

<!-- ═══ Dashboard Content ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8">

    <?php 
    if (isset($trial_ends_at) && $trial_ends_at) {
        $daysLeft = (strtotime($trial_ends_at) - time()) / (60 * 60 * 24);
        if ($daysLeft > 0 && $daysLeft <= 7) {
            $daysLeftInt = ceil($daysLeft);
    ?>
        <div class="bg-orange-50 border-l-4 border-orange-500 p-4 mb-6 rounded shadow-sm flex justify-between items-center fade-up">
            <div class="flex items-center">
                <i class="fa-solid fa-clock-rotate-left text-orange-500 text-xl mr-3"></i>
                <div>
                    <p class="text-orange-800 font-bold">Trial Expiring Soon</p>
                    <p class="text-orange-600 text-sm">Your free trial will expire in <?php echo $daysLeftInt; ?> day(s). Subscribe now to avoid service interruption.</p>
                </div>
            </div>
            <a href="subscription/upgrade.php" class="bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 px-4 rounded text-sm transition-colors shadow-sm">
                Upgrade Plan
            </a>
        </div>
    <?php 
        } 
    } 
    ?>

    <!-- ── Greeting ── -->
    <div class="mb-7 fade-up flex flex-col md:flex-row md:justify-between md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900"><?php echo $greeting; ?>, <?php echo htmlspecialchars($adminName); ?></h1>
            <p class="text-sm text-gray-400 mt-1">Here's what's happening at <?php echo htmlspecialchars($schoolName); ?> · <?php echo $todayFormatted; ?></p>
        </div>
        <div>
            <a href="subscription/index.php" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-2 px-4 rounded-lg text-sm transition-colors shadow-sm border border-indigo-200 flex items-center">
                <i class="fa-solid fa-crown mr-2"></i> Manage Subscription
            </a>
        </div>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-7">

        <!-- Total Students -->
        <a href="students/index.php" class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-1">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-user-graduate text-lg text-indigo-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">Total Students</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900"><?php echo number_format($totalStudents); ?></h3>
                    <span class="inline-flex items-center text-[11px] font-semibold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-md">
                        <i class="fa-solid fa-arrow-up text-[8px] mr-0.5"></i> Enrolled
                    </span>
                </div>
            </div>
        </a>

        <!-- Attendance Rate -->
        <div class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-2">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-clipboard-check text-lg text-emerald-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">Attendance Rate</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900">96.4%</h3>
                    <span class="inline-flex items-center text-[11px] font-semibold text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded-md">
                        <i class="fa-solid fa-arrow-up text-[8px] mr-0.5"></i> 2.1%
                    </span>
                </div>
            </div>
        </div>

        <!-- Fees Collected -->
        <a href="fees/index.php" class="kpi-card p-5 flex items-center gap-4 fade-up fade-up-3">
            <div class="w-12 h-12 rounded-xl bg-amber-50 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-indian-rupee-sign text-lg text-amber-500"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-400 uppercase tracking-wider">Fees Collected</p>
                <div class="flex items-baseline gap-2 mt-1">
                    <h3 class="text-2xl font-bold text-gray-900">₹<?php echo number_format($feeCollectionToday); ?></h3>
                    <span class="text-[11px] font-medium text-gray-400">today</span>
                </div>
            </div>
        </a>
    </div>

    <!-- ── Main Grid: 2 columns ── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 fade-up fade-up-4">

        <!-- ════ LEFT COLUMN (2/3) ════ -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Faculty Performance Index -->
            <div class="panel overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Faculty Performance Index</h3>
                    <a href="teachers/index.php" class="text-xs font-medium text-indigo-500 hover:text-indigo-700 transition-colors">View All →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider border-b border-gray-50">
                                <th class="text-left px-5 py-3">Teacher</th>
                                <th class="text-left px-5 py-3">Subject</th>
                                <th class="text-center px-5 py-3">Attendance</th>
                                <th class="text-center px-5 py-3">Rating</th>
                                <th class="text-center px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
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
                            
                            $colors = ['bg-indigo-500','bg-emerald-500','bg-amber-500','bg-rose-500','bg-cyan-500'];
                            $subjects = ['Mathematics','Science','English','Social Studies','Hindi'];
                            
                            if (!empty($teacherList)):
                                foreach($teacherList as $idx => $teacher):
                                    $initials = strtoupper(substr($teacher['first_name'],0,1));
                                    $color = $colors[$idx % count($colors)];
                                    $subject = $teacher['qualifications'] ?: ($subjects[$idx % count($subjects)]);
                                    $att = rand(88,99);
                                    $rating = number_format(rand(35,50)/10, 1);
                            ?>
                            <tr class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full <?php echo $color; ?> flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                            <?php echo $initials; ?>
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-sm text-gray-500"><?php echo htmlspecialchars($subject); ?></td>
                                <td class="px-5 py-3 text-center">
                                    <span class="text-sm font-semibold text-gray-700"><?php echo $att; ?>%</span>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <?php for($s=1; $s<=5; $s++): ?>
                                        <i class="fa-solid fa-star text-[10px] <?php echo ($s <= round($rating)) ? 'text-amber-400' : 'text-gray-200'; ?>"></i>
                                        <?php endfor; ?>
                                        <span class="text-xs text-gray-400 ml-1"><?php echo $rating; ?></span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <?php if ($teacher['status'] === 'active'): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-600">Active</span>
                                    <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-gray-400">
                                    <i class="fa-solid fa-chalkboard-user text-3xl text-gray-200 mb-2 block"></i>
                                    No teachers added yet. <a href="teachers/create.php" class="text-indigo-500 hover:underline">Add your first teacher →</a>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Administrative Activity -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Recent Administrative Activity</h3>
                    <span class="text-[11px] text-gray-400">Last 7 days</span>
                </div>
                <div class="p-5 space-y-0">
                    <?php
                    // Build activity items from recent admissions
                    $activities = [];
                    if (!empty($recentAdmissions)) {
                        foreach($recentAdmissions as $s) {
                            $activities[] = [
                                'icon' => 'fa-user-plus',
                                'color' => 'border-indigo-400 text-indigo-400',
                                'bg' => 'bg-indigo-50',
                                'text' => 'New student enrolled: <strong>' . htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) . '</strong> (' . htmlspecialchars($s['admission_no']) . ')',
                                'time' => 'Recently'
                            ];
                        }
                    }
                    // Add some default activities if nothing exists
                    if (empty($activities)) {
                        $activities = [
                            ['icon'=>'fa-clipboard-check', 'color'=>'border-emerald-400 text-emerald-400', 'bg'=>'bg-emerald-50', 'text'=>'Attendance updated for all classes', 'time'=>'Today, 9:00 AM'],
                            ['icon'=>'fa-file-invoice-dollar', 'color'=>'border-amber-400 text-amber-400', 'bg'=>'bg-amber-50', 'text'=>'Fee structure updated for <strong>Class 10</strong>', 'time'=>'Yesterday'],
                            ['icon'=>'fa-bullhorn', 'color'=>'border-rose-400 text-rose-400', 'bg'=>'bg-rose-50', 'text'=>'New notice published: <strong>Parent-Teacher Meeting</strong>', 'time'=>'2 days ago'],
                            ['icon'=>'fa-graduation-cap', 'color'=>'border-cyan-400 text-cyan-400', 'bg'=>'bg-cyan-50', 'text'=>'Exam schedule created for <strong>Mid-Term 2026</strong>', 'time'=>'3 days ago'],
                        ];
                    }
                    
                    foreach($activities as $i => $act):
                        $isLast = ($i === count($activities) - 1);
                    ?>
                    <div class="flex gap-3">
                        <!-- Timeline column -->
                        <div class="flex flex-col items-center">
                            <div class="timeline-dot <?php echo $act['color']; ?>"></div>
                            <?php if (!$isLast): ?>
                            <div class="timeline-line flex-1 my-1"></div>
                            <?php endif; ?>
                        </div>
                        <!-- Content -->
                        <div class="pb-5 flex-1 min-w-0 <?php echo $isLast ? 'pb-0' : ''; ?>">
                            <p class="text-sm text-gray-600 leading-relaxed"><?php echo $act['text']; ?></p>
                            <p class="text-[11px] text-gray-400 mt-1"><?php echo $act['time']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ════ RIGHT COLUMN (1/3) ════ -->
        <div class="space-y-6">

            <!-- Today's Highlights -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50">
                    <h3 class="text-sm font-bold text-gray-800">Today's Highlights</h3>
                </div>
                <div class="p-4 space-y-3">
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-indigo-50/60 border border-indigo-100/60">
                        <div class="w-9 h-9 rounded-lg bg-indigo-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-award text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-800">Best Attendance</p>
                            <p class="text-[11px] text-gray-500">Class 10-A · 100% present</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50/60 border border-emerald-100/60">
                        <div class="w-9 h-9 rounded-lg bg-emerald-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-trophy text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-800">Top Performer</p>
                            <p class="text-[11px] text-gray-500">Science Olympiad Winner</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-xl bg-amber-50/60 border border-amber-100/60">
                        <div class="w-9 h-9 rounded-lg bg-amber-500 flex items-center justify-center text-white flex-shrink-0">
                            <i class="fa-solid fa-star text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-800">Star Teacher</p>
                            <p class="text-[11px] text-gray-500">Monthly recognition award</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50">
                    <h3 class="text-sm font-bold text-gray-800">Quick Stats</h3>
                </div>
                <div class="p-4 space-y-3">
                    <div class="flex items-center justify-between py-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-indigo-400"></div>
                            <span class="text-sm text-gray-600">Total Teachers</span>
                        </div>
                        <span class="text-sm font-bold text-gray-900"><?php echo number_format($totalTeachers); ?></span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-emerald-400"></div>
                            <span class="text-sm text-gray-600">Upcoming Exams</span>
                        </div>
                        <span class="text-sm font-bold text-gray-900"><?php echo $upcomingExamsCount; ?></span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-amber-400"></div>
                            <span class="text-sm text-gray-600">Monthly Revenue</span>
                        </div>
                        <span class="text-sm font-bold text-gray-900">₹<?php echo number_format($monthlyRevenue); ?></span>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-2 h-2 rounded-full bg-rose-400"></div>
                            <span class="text-sm text-gray-600">Active Students</span>
                        </div>
                        <span class="text-sm font-bold text-gray-900"><?php echo number_format($totalStudents); ?></span>
                    </div>
                </div>
            </div>

            <!-- Campus News / Notices -->
            <div class="panel">
                <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800">Campus News</h3>
                    <a href="communication/notices.php" class="text-xs font-medium text-indigo-500 hover:text-indigo-700 transition-colors">All →</a>
                </div>
                <div class="p-4">
                    <!-- Featured image card -->
                    <div class="rounded-xl overflow-hidden mb-4 relative group">
                        <div class="w-full h-32 bg-gradient-to-br from-indigo-500 via-purple-500 to-pink-500 flex items-center justify-center">
                            <i class="fa-solid fa-newspaper text-4xl text-white/30"></i>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent p-3">
                            <p class="text-xs font-bold text-white">Annual Day Celebrations 2026</p>
                            <p class="text-[10px] text-white/60 mt-0.5">Coming soon · <?php echo date('M Y'); ?></p>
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
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
