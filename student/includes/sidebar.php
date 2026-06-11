<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/shalahub/student/';
$studentName = $_SESSION['student_name'] ?? 'Student';
$schoolName = $_SESSION['school_name'] ?? 'School';
?>
<!-- Mobile Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-gray-900/50 z-30 hidden md:hidden" onclick="toggleSidebar()"></div>

<aside id="mobile-sidebar" class="w-[250px] dark-sidebar flex flex-col z-40 fixed inset-y-0 left-0 transform -translate-x-full transition-transform duration-300 md:relative md:translate-x-0 h-full">
    <div class="h-16 flex items-center px-5 border-b border-white/[0.06]">
        <div class="w-8 h-8 rounded-lg bg-indigo-500 flex items-center justify-center text-white mr-3">
            <i class="fa-solid fa-graduation-cap text-xs"></i>
        </div>
        <div>
            <h1 class="text-sm font-bold text-white leading-none tracking-tight">ShalaHub</h1>
            <p class="text-[9px] text-white/25 font-medium uppercase tracking-widest mt-0.5">Student Portal</p>
        </div>
    </div>

    <div class="mx-4 mt-4 mb-2 px-4 py-3 rounded-xl" style="background:rgba(99,102,241,0.08); border:1px solid rgba(99,102,241,0.1);">
        <p class="text-[10px] font-semibold text-white/25 uppercase tracking-wider mb-0.5">Student</p>
        <p class="font-semibold text-[13px] text-white/90 truncate"><?php echo htmlspecialchars($studentName); ?></p>
        <p class="text-[10px] text-white/30 truncate mt-0.5"><?php echo htmlspecialchars($schoolName); ?></p>
    </div>

    <nav class="flex-1 px-3 pt-2 pb-4 overflow-y-auto sidebar-scroll space-y-0.5">
        <p class="px-4 pt-3 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Overview</p>
        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage=='dashboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-objects-column"></i><span>Dashboard</span>
        </a>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Academics</p>
        <a href="<?php echo $basePath; ?>study-materials/subjects.php" class="nav-item <?php echo ($currentPage=='subjects')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-book"></i><span>My Subjects</span>
        </a>

        <a href="<?php echo $basePath; ?>digital-locker/index.php" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-box-archive text-indigo-400"></i>
            <span>My Digital Locker</span>
        </a>

        <a href="<?php echo $basePath; ?>attendance/attendance.php" class="nav-item <?php echo ($currentPage=='attendance')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-check"></i><span>My Attendance</span>
        </a>
        <a href="<?php echo $basePath; ?>assignments/index.php" class="nav-item <?php echo ($currentPage=='assignments')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i><span>Assignments</span>
        </a>
        <a href="<?php echo $basePath; ?>homework/index.php" class="nav-item <?php echo ($currentPage=='homework')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-pen-clip"></i><span>Homework</span>
        </a>
        <a href="<?php echo $basePath; ?>exams/index.php" class="nav-item <?php echo ($currentPage=='exams')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i><span>Exams & Results</span>
        </a>
        <a href="<?php echo $basePath; ?>study-materials/syllabus.php" class="nav-item <?php echo ($currentPage=='syllabus')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-list-check"></i><span>Syllabus</span>
        </a>
        <a href="<?php echo $basePath; ?>study-materials/index.php" class="nav-item <?php echo ($currentPage=='study-materials')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-laptop-file"></i><span>Study Materials</span>
        </a>
        
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Timetable & Calendar</p>
        <a href="<?php echo $basePath; ?>timetable/index.php" class="nav-item <?php echo ($currentPage=='timetable')?'active':''; ?>">
            <i class="nav-icon fa-regular fa-calendar-days"></i><span>Class Timetable</span>
        </a>
        <a href="<?php echo $basePath; ?>timetable/exams.php" class="nav-item <?php echo ($currentPage=='exam-timetable')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-calendar-check"></i><span>Exam Timetable</span>
        </a>
        <a href="<?php echo $basePath; ?>timetable/holidays.php" class="nav-item <?php echo ($currentPage=='holidays')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-umbrella-beach"></i><span>Holiday List</span>
        </a>
        <a href="<?php echo $basePath; ?>planner/index.php" class="nav-item <?php echo ($currentPage=='planner')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-calendar-star"></i><span>Study Planner</span>
        </a>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Other</p>
        <a href="<?php echo $basePath; ?>fees/pending-fees.php" class="nav-item <?php echo ($currentPage=='fees')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i><span>Fees & Payments</span>
        </a>
        <a href="<?php echo $basePath; ?>notices/index.php" class="nav-item <?php echo ($currentPage=='notices')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Notices</span>
        </a>
        <a href="<?php echo $basePath; ?>certificates/index.php" class="nav-item <?php echo ($currentPage=='certificates')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i><span>Certificates</span>
        </a>
        <a href="<?php echo $basePath; ?>complaints/index.php" class="nav-item <?php echo ($currentPage=='complaints')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-triangle-exclamation text-red-400"></i><span class="text-red-400 font-semibold hover:text-white">Complaints</span>
        </a>
    </nav>

    <div class="px-3 pb-3 border-t border-white/[0.06] pt-3">
        <div class="flex items-center px-3 py-2 rounded-lg hover:bg-white/[0.04] transition-colors cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold">
                <?php echo strtoupper(substr($studentName, 0, 1)); ?>
            </div>
            <div class="ml-2.5 flex-1 min-w-0">
                <p class="text-xs font-semibold text-white/80 truncate"><?php echo htmlspecialchars($studentName); ?></p>
                <p class="text-[10px] text-white/25">Student</p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-white/15 hover:text-red-400 transition-colors" title="Sign out">
                <i class="fa-solid fa-right-from-bracket text-xs"></i>
            </a>
        </div>
    </div>
</aside>
