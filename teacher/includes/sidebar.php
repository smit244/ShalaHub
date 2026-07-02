<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/schoolos/teacher/';
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
$schoolName = $_SESSION['school_name'] ?? 'School';
$school_id = $_SESSION['school_id'] ?? 0;
?>
<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-30 hidden md:hidden transition-opacity" onclick="toggleMobileSidebar()"></div>

<!-- Premium Floating Sidebar -->
<aside id="sidebar" class="w-[260px] floating-sidebar flex flex-col z-40 fixed inset-y-0 left-0 md:inset-y-4 md:left-4 md:rounded-2xl transform -translate-x-full transition-all duration-300 md:translate-x-0 md:h-[calc(100vh-32px)] shadow-glass overflow-hidden">

    <!-- Logo -->
    <div class="h-20 flex items-center px-6 border-b border-[var(--border-color)]">
        <?php if (!empty($_SESSION['school_logo'])): ?>
            <img src="/schoolos/uploads/school_<?php echo $school_id; ?>/logos/<?php echo htmlspecialchars($_SESSION['school_logo']); ?>?v=<?php echo time(); ?>" alt="Logo" class="w-10 h-10 rounded-xl object-contain bg-white shadow-sm mr-3 ring-1 ring-slate-900/5" onerror="this.onerror=null; this.src='/schoolos/assets/images/default-logo.png';">
        <?php else: ?>
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-secondary-500 to-primary-500 flex items-center justify-center text-white shadow-md mr-3 ring-1 ring-slate-900/5">
                <i class="fa-solid fa-book-open text-sm"></i>
            </div>
        <?php endif; ?>
        <div class="overflow-hidden flex-1">
            <h1 class="text-sm font-bold text-[var(--text-main)] leading-none tracking-tight truncate" title="<?php echo htmlspecialchars($schoolName); ?>"><?php echo htmlspecialchars($schoolName); ?></h1>
            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">Teacher Portal</p>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 pt-4 pb-4 overflow-y-auto sidebar-scroll space-y-1">

        <p class="px-4 pt-2 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Overview</p>

        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i>
            <span>Dashboard</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Academics</p>

        <a href="<?php echo $basePath; ?>my-classes/index.php" class="nav-item <?php echo ($currentPage == 'my-classes') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard"></i>
            <span>My Classes</span>
        </a>

        <a href="<?php echo $basePath; ?>my-subjects/index.php" class="nav-item <?php echo ($currentPage == 'my-subjects') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i>
            <span>My Subjects</span>
        </a>

        <a href="<?php echo $basePath; ?>syllabus/index.php" class="nav-item <?php echo ($currentPage == 'syllabus') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-list-check"></i>
            <span>Syllabus</span>
        </a>

        <?php $l_stu = !has_feature('student_management'); ?>
        <a href="<?php echo $l_stu ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'students/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?> <?php echo $l_stu ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span class="flex-1">Students</span>
            <?php if($l_stu): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>gallery/index.php" class="nav-item <?php echo ($currentPage == 'gallery') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-images"></i>
            <span class="flex-1">Gallery</span>
        </a>

        <?php $l_dig = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_dig ? '/schoolos/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $l_dig ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-vault"></i>
            <span class="flex-1">Digital Locker</span>
            <?php if($l_dig): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_att = !has_feature('attendance'); ?>
        <a href="<?php echo $l_att ? '/schoolos/locked_feature.php?feature=attendance' : $basePath . 'attendance/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?> <?php echo $l_att ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-user-check"></i>
            <span class="flex-1">Attendance</span>
            <?php if($l_att): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>timetable/index.php" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-clock"></i>
            <span>Timetable</span>
        </a>

        <?php $l_hw = !has_feature('homework'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Assessments</p>

        <a href="<?php echo $l_hw ? '/schoolos/locked_feature.php?feature=homework' : $basePath . 'homework/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'homework') ? 'active' : ''; ?> <?php echo $l_hw ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open-reader"></i>
            <span class="flex-1">Homework</span>
            <?php if($l_hw): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hw ? '/schoolos/locked_feature.php?feature=homework' : $basePath . 'assignments/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'assignments') ? 'active' : ''; ?> <?php echo $l_hw ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i>
            <span class="flex-1">Assignments</span>
            <?php if($l_hw): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_exm = !has_feature('exams'); ?>
        <a href="<?php echo $l_exm ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?> <?php echo $l_exm ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span class="flex-1">Exams & Marks</span>
            <?php if($l_exm): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_stu_m = !has_feature('study_materials'); ?>
        <a href="<?php echo $l_stu_m ? '/schoolos/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'study-materials') ? 'active' : ''; ?> <?php echo $l_stu_m ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-folder-open"></i>
            <span class="flex-1">Study Materials</span>
            <?php if($l_stu_m): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

                <a href="#" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-solid fa-database text-blue-500"></i>
            <span class="flex-1">Question Bank</span>
            <span class="bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>

        <a href="#" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-solid fa-map text-purple-500"></i>
            <span class="flex-1">Blueprint Builder</span>
            <span class="bg-purple-100 text-purple-700 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>

<p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Communication</p>

        <a href="<?php echo $basePath; ?>communication/index.php" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-comments"></i>
            <span>Messages</span>
        </a>

        <a href="javascript:void(0)" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-solid fa-comments"></i>
            <span class="flex-1">Chats</span>
            <span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>

        <?php $l_com = !has_feature('student_management'); ?>
        <a href="<?php echo $l_com ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'complaints/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'complaints') ? 'active' : ''; ?> <?php echo $l_com ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-triangle-exclamation"></i>
            <span class="flex-1">Complaints</span>
            <?php if($l_com): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>notifications/index.php" class="nav-item <?php echo ($currentPage == 'notifications') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-bell"></i>
            <span>Notifications</span>
        </a>

        <?php $l_hr = !has_feature('hr_payroll'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">My HR</p>

        <a href="<?php echo $l_hr ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'my-hr/attendance.php'; ?>" class="nav-item <?php echo ($currentPage == 'my-attendance') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-user"></i>
            <span class="flex-1">My Attendance</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hr ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'my-hr/leaves.php'; ?>" class="nav-item <?php echo ($currentPage == 'my-leaves') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-person-walking-arrow-right"></i>
            <span class="flex-1">My Leaves</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hr ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'my-hr/payslips.php'; ?>" class="nav-item <?php echo ($currentPage == 'payslips') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span class="flex-1">My Payslips</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Personal</p>

        <a href="<?php echo $basePath; ?>my-profile/index.php" class="nav-item <?php echo ($currentPage == 'my-profile') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-user"></i>
            <span>My Profile</span>
        </a>

    </nav>

    <!-- Bottom: Profile -->
    <div class="p-4 border-t border-[var(--border-color)]">
        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">
            <div class="w-9 h-9 rounded-full bg-gradient-to-r from-secondary-500 to-primary-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">
                <?php echo strtoupper(substr($teacherName, 0, 1)); ?>
            </div>
            <div class="ml-3 flex-1 min-w-0">
                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($teacherName); ?></p>
                <p class="text-[11px] text-[var(--text-muted)] truncate">Teacher</p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>
