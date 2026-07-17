<?php
$page = 'dashboard';
$pageTitle = 'Student Dashboard - SchoolOS';
$topbarTitle = 'Overview';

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
$active_banner = null;

if ($conn) {
    try {
            $stmtBanner = $conn->prepare("SELECT image_path FROM school_gallery WHERE school_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmtBanner->execute([$school_id]);
            $active_banners = $stmtBanner->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {}

    try {
        try {
            $stmtAtt = $conn->prepare("SELECT COUNT(CASE WHEN status = 'Present' THEN 1 END) as present, COUNT(*) as total FROM attendance_students WHERE student_id = :stid");
            $stmtAtt->execute([':stid' => $student_profile_id]);
            $attData = $stmtAtt->fetch(PDO::FETCH_ASSOC);
            if ($attData && $attData['total'] > 0) $attendancePercentage = round(($attData['present'] / $attData['total']) * 100);
        } catch (Exception $e) {}

        try {
            $totalRequired = 0; $totalPaid = 0;
            $stmtReq = $conn->prepare("SELECT SUM(amount) FROM fee_structure WHERE class_id = :cid AND school_id = :sid AND status = 'active'");
            $stmtReq->execute([':cid' => $class_id, ':sid' => $school_id]);
            $totalRequired = (float)$stmtReq->fetchColumn();

            $stmtPaid = $conn->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = :stid");
            $stmtPaid->execute([':stid' => $student_profile_id]);
            $totalPaid = (float)$stmtPaid->fetchColumn();
            $pendingFeesAmount = max(0, $totalRequired - $totalPaid);
        } catch (Exception $e) {}

        try {
            $stmtAss = $conn->prepare("SELECT COUNT(DISTINCT a.id) FROM assignments a LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.student_id = :stid WHERE a.class_id = :cid AND (a.section_id = :secid OR a.section_id IS NULL OR a.section_id = 0 OR a.section_id = '') AND a.school_id = :sid AND a.status = 'Published' AND s.id IS NULL");
            $stmtAss->execute([':stid' => $student_profile_id, ':cid' => $class_id, ':secid' => $section_id, ':sid' => $school_id]);
            $activeAssignmentsCount = (int)$stmtAss->fetchColumn();
        } catch (Exception $e) {}

        try {
            $today = date('Y-m-d');
            $stmtEx = $conn->prepare("SELECT COUNT(DISTINCT e.id) FROM exams e JOIN exam_subjects es ON e.id = es.exam_id WHERE e.school_id = :sid AND es.class_id = :cid AND e.end_date >= :today");
            $stmtEx->execute([':sid' => $school_id, ':cid' => $class_id, ':today' => $today]);
            $upcomingExamsCount = (int)$stmtEx->fetchColumn();
        } catch (Exception $e) {}

        try {
            $stmtNot = $conn->prepare("SELECT title, date FROM notices WHERE school_id = :sid AND (target_audience = 'all' OR target_audience = 'students') ORDER BY date DESC LIMIT 3");
            $stmtNot->execute([':sid' => $school_id]);
            $latestNotices = $stmtNot->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {}
    } catch (PDOException $e) {}
}

$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good morning';
elseif ($hour < 17) $greeting = 'Good afternoon';
else $greeting = 'Good evening';
$studentName = $_SESSION['student_name'] ?? 'Student';
?>

<!-- ═══ Apple Glassmorphism Module Launcher ═══ -->
<main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-8 relative z-10" style="background-color: var(--apple-bg);">

    <!-- Glass Header (Sticky) -->
    <div id="dashboardHeader" class="glass-header flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-900"><?php echo $greeting; ?>, <span class="text-blue-600"><?php echo htmlspecialchars($studentName); ?></span> 👨‍🎓</h1>
            <p class="text-sm text-gray-500 mt-1">Ready to learn today?</p>
        </div>
        <div class="flex items-center gap-3">
            <button class="w-10 h-10 rounded-full bg-white/60 border border-white flex items-center justify-center text-gray-600 shadow-sm hover:bg-white transition-colors relative">
                <i class="fa-regular fa-bell"></i>
                <?php if(!empty($latestNotices)) echo '<span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>'; ?>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 text-white flex items-center justify-center font-bold shadow-md cursor-pointer">
                <?php echo strtoupper(substr($studentName, 0, 1)); ?>
            </div>
        </div>
    </div>

    <!-- Active Banners Auto-Scrolling Slider -->
    <?php if (!empty($active_banners)): ?>
    <div class="mt-6 mb-6 overflow-hidden rounded-2xl w-full relative group bg-white shadow-sm border border-[var(--border-color)]">
        <div class="flex transition-transform duration-500 ease-in-out w-full" id="bannerSlider" style="will-change: transform;">
            <?php foreach($active_banners as $banner): ?>
                <div class="w-full flex-shrink-0">
                    <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/gallery/<?php echo htmlspecialchars($banner); ?>" class="w-full h-56 sm:h-64 md:h-72 lg:h-80 object-contain rounded-2xl" alt="School Banner">
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (count($active_banners) > 1): ?>
        <button onclick="moveBanner(-1)" class="absolute left-3 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity backdrop-blur-sm z-10">
            <i class="fa-solid fa-chevron-left text-sm"></i>
        </button>
        <button onclick="moveBanner(1)" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity backdrop-blur-sm z-10">
            <i class="fa-solid fa-chevron-right text-sm"></i>
        </button>
        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5 z-10" id="bannerDots">
            <?php foreach($active_banners as $index => $banner): ?>
                <div class="w-2 h-2 rounded-full bg-white/50 transition-colors shadow-sm <?php echo $index === 0 ? 'bg-white scale-125' : ''; ?>"></div>
            <?php endforeach; ?>
        </div>
        <script>
            let currentBanner = 0;
            const totalBanners = <?php echo count($active_banners); ?>;
            const slider = document.getElementById('bannerSlider');
            let bannerInterval;
            
            function updateBannerUI() {
                if(!slider) return;
                slider.style.transform = `translate3d(-${currentBanner * 100}%, 0, 0)`;
                document.querySelectorAll('#bannerDots > div').forEach((dot, index) => {
                    dot.className = 'w-2 h-2 rounded-full bg-white/50 transition-all shadow-sm';
                    if(index === currentBanner) {
                        dot.className = 'w-2 h-2 rounded-full bg-white transition-all shadow-sm scale-125';
                    }
                });
            }
            function moveBanner(dir) {
                currentBanner = (currentBanner + dir + totalBanners) % totalBanners;
                updateBannerUI();
                resetBannerInterval();
            }
            function resetBannerInterval() {
                clearInterval(bannerInterval);
                bannerInterval = setInterval(() => moveBanner(1), 3500); // 3.5 seconds
            }
            resetBannerInterval();
        </script>
        <?php endif; ?>
    </div>
    <?php endif; ?>


    <!-- Quick Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $attendancePercentage; ?>%</div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Attendance</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-blue-50 text-blue-600 flex items-center justify-center text-xl"><i class="fa-solid fa-book-open"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $activeAssignmentsCount; ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Pending HW</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-purple-50 text-purple-600 flex items-center justify-center text-xl"><i class="fa-solid fa-graduation-cap"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $upcomingExamsCount; ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Upcoming Exams</div>
            </div>
        </div>
        <div class="glass-card p-4 flex items-center gap-4 rounded-[28px]">
            <div class="w-12 h-12 rounded-[18px] bg-rose-50 text-rose-600 flex items-center justify-center text-xl"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            <div>
                <div class="text-2xl font-bold text-gray-900">₹<?php echo number_format($pendingFeesAmount); ?></div>
                <div class="text-[10px] font-bold text-gray-500 uppercase tracking-wide">Pending Fees</div>
            </div>
        </div>
    </div>

    <!-- Modules Grid -->
    <h2 class="text-xl font-bold text-gray-900 mb-4 pl-2">My Modules</h2>
    <div class="module-grid">
        
        <a href="attendance/index.php" class="module-card">
            <div class="module-icon" style="color: #10b981; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);"><i class="fa-regular fa-calendar-check"></i></div>
            <div class="module-title">Attendance</div>
            <div class="module-subtitle">View Records</div>
        </a>

        <a href="homework/index.php" class="module-card">
            <div class="module-icon" style="color: #06b6d4; background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%);"><i class="fa-solid fa-book-open"></i></div>
            <div class="module-title">Homework</div>
            <div class="module-subtitle">Assignments</div>
        </a>

        <a href="study-materials/index.php" class="module-card">
            <div class="module-icon" style="color: #8b5cf6; background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);"><i class="fa-solid fa-file-pdf"></i></div>
            <div class="module-title">Study Material</div>
            <div class="module-subtitle">Notes & Files</div>
        </a>

        <a href="fees/index.php" class="module-card">
            <div class="module-icon" style="color: #f59e0b; background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div class="module-title">Fees</div>
            <div class="module-subtitle">Pay & Receipts</div>
        </a>

        <a href="exams/index.php" class="module-card">
            <div class="module-icon" style="color: #ef4444; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);"><i class="fa-solid fa-pen-nib"></i></div>
            <div class="module-title">Examinations</div>
            <div class="module-subtitle">Schedule & Results</div>
        </a>

        <a href="timetable/index.php" class="module-card">
            <div class="module-icon" style="color: #eab308; background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);"><i class="fa-solid fa-clock"></i></div>
            <div class="module-title">Timetable</div>
            <div class="module-subtitle">Class Schedule</div>
        </a>

        <a href="javascript:void(0)" onclick="alert('Transport Module Coming Soon!'); return false;" class="module-card">
            <div class="module-icon" style="color: #64748b; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);"><i class="fa-solid fa-bus"></i></div>
            <div class="module-title">Transport</div>
            <div class="module-subtitle">Bus Route</div>
        </a>
        
        <a href="notices/index.php" class="module-card">
            <div class="module-icon" style="color: #ec4899; background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);"><i class="fa-solid fa-bullhorn"></i></div>
            <div class="module-title">Notice Board</div>
            <div class="module-subtitle">School Updates</div>
        </a>

    </div>

</main>
</div>

<?php if(isset($conn)) $conn = null; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
