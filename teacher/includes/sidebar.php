<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/shalahub/teacher/';
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
$schoolName = $_SESSION['school_name'] ?? 'School';
?>
<!-- Mobile Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-gray-900/50 z-30 hidden md:hidden" onclick="toggleSidebar()"></div>

<!-- ═══ Dark Sidebar ═══ -->
<aside id="mobile-sidebar" class="w-[250px] dark-sidebar flex flex-col z-40 fixed inset-y-0 left-0 transform -translate-x-full transition-transform duration-300 md:relative md:translate-x-0 h-full">

    <!-- Logo -->
    <div class="h-16 flex items-center px-5 border-b border-white/[0.06]">
        <?php if (!empty($_SESSION['school_logo'])): ?>
            <img src="/shalahub/uploads/logos/<?php echo htmlspecialchars($_SESSION['school_logo']); ?>" alt="Logo" class="w-8 h-8 rounded-lg object-contain bg-white mr-3">
        <?php else: ?>
            <div class="w-8 h-8 rounded-lg bg-indigo-500 flex items-center justify-center text-white mr-3">
                <i class="fa-solid fa-book-open text-xs"></i>
            </div>
        <?php endif; ?>
        <div class="overflow-hidden">
            <h1 class="text-sm font-bold text-white leading-none tracking-tight truncate w-40" title="<?php echo htmlspecialchars($schoolName); ?>"><?php echo htmlspecialchars($schoolName); ?></h1>
            <p class="text-[9px] text-white/25 font-medium uppercase tracking-widest mt-0.5">Teacher Portal</p>
        </div>
    </div>

    <!-- Quick Search -->
    <div class="px-4 pt-4 pb-2">
        <div class="flex items-center bg-white/[0.05] rounded-lg px-3 py-2 border border-white/[0.06]">
            <i class="fa-solid fa-magnifying-glass text-[11px] text-white/20"></i>
            <input type="text" placeholder="Quick search..." class="bg-transparent border-none focus:outline-none text-xs text-white/60 w-full ml-2 placeholder-white/20">
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 pt-2 pb-4 overflow-y-auto sidebar-scroll space-y-0.5">

        <p class="px-4 pt-3 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Overview</p>

        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-objects-column"></i>
            <span>Dashboard</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Academics</p>

        <a href="<?php echo $basePath; ?>my-classes/index.php" class="nav-item <?php echo ($currentPage == 'my-classes') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard"></i>
            <span>My Classes</span>
        </a>

        <a href="<?php echo $basePath; ?>my-subjects/index.php" class="nav-item <?php echo ($currentPage == 'my-subjects') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book"></i>
            <span>My Subjects</span>
        </a>

        <a href="<?php echo $basePath; ?>syllabus/index.php" class="nav-item <?php echo ($currentPage == 'syllabus') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i>
            <span>Syllabus</span>
        </a>

        <a href="<?php echo $basePath; ?>students/index.php" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span>Students</span>
        </a>

        <a href="<?php echo $basePath; ?>digital-locker/index.php" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-box-archive text-indigo-400"></i>
            <span>Digital Locker</span>
        </a>

        <a href="<?php echo $basePath; ?>attendance/index.php" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-user"></i>
            <span>Attendance</span>
        </a>

        <a href="<?php echo $basePath; ?>timetable/index.php" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clock"></i>
            <span>Timetable</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Assessments</p>

        <a href="<?php echo $basePath; ?>homework/index.php" class="nav-item <?php echo ($currentPage == 'homework') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open-reader"></i>
            <span>Homework</span>
        </a>

        <a href="<?php echo $basePath; ?>assignments/index.php" class="nav-item <?php echo ($currentPage == 'assignments') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i>
            <span>Assignments</span>
        </a>

        <a href="<?php echo $basePath; ?>exams/index.php" class="nav-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span>Exams & Marks</span>
        </a>

        <a href="<?php echo $basePath; ?>study-materials/index.php" class="nav-item <?php echo ($currentPage == 'study-materials') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-folder-open"></i>
            <span>Study Materials</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Communication</p>

        <a href="<?php echo $basePath; ?>communication/index.php" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-comments"></i>
            <span>Messages</span>
        </a>

        <a href="<?php echo $basePath; ?>complaints/index.php" class="nav-item <?php echo ($currentPage == 'complaints') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-triangle-exclamation"></i>
            <span>Complaints</span>
        </a>

        <a href="<?php echo $basePath; ?>notifications/index.php" class="nav-item <?php echo ($currentPage == 'notifications') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-bell"></i>
            <span>Notifications</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">My HR</p>

        <a href="<?php echo $basePath; ?>my-hr/attendance.php" class="nav-item <?php echo ($currentPage == 'my-attendance') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-user"></i>
            <span>My Attendance</span>
        </a>

        <a href="<?php echo $basePath; ?>my-hr/leaves.php" class="nav-item <?php echo ($currentPage == 'my-leaves') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-person-walking-arrow-right"></i>
            <span>My Leaves</span>
        </a>

        <a href="<?php echo $basePath; ?>my-hr/payslips.php" class="nav-item <?php echo ($currentPage == 'payslips') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span>My Payslips</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Personal</p>

        <a href="<?php echo $basePath; ?>my-profile/index.php" class="nav-item <?php echo ($currentPage == 'my-profile') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-user"></i>
            <span>My Profile</span>
        </a>

    </nav>

    <!-- Bottom: Profile -->
    <div class="px-3 pb-3 border-t border-white/[0.06] pt-3">
        <div class="flex items-center px-3 py-2 rounded-lg hover:bg-white/[0.04] transition-colors cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold">
                <?php echo strtoupper(substr($teacherName, 0, 1)); ?>
            </div>
            <div class="ml-2.5 flex-1 min-w-0">
                <p class="text-xs font-semibold text-white/80 truncate"><?php echo htmlspecialchars($teacherName); ?></p>
                <p class="text-[10px] text-white/25 truncate">Teacher</p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-white/15 hover:text-red-400 transition-colors ml-1" title="Sign out">
                <i class="fa-solid fa-right-from-bracket text-xs"></i>
            </a>
        </div>
    </div>
</aside>
