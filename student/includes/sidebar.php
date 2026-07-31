<?php

$currentPage = isset($page) ? $page : 'dashboard';

$basePath = '/schoolos/student/';

$studentName = $_SESSION['student_name'] ?? 'Student';

$schoolName = $_SESSION['school_name'] ?? 'School';

$school_id = $_SESSION['school_id'] ?? 0;

$is_student_inactive = ($_SESSION['student_status'] ?? 'active') === 'inactive';

$lock_study_materials = !has_feature('study_materials');
$lock_digital_locker = !$is_student_inactive && !has_feature('digital_locker');
$lock_attendance = !has_feature('attendance');
$lock_homework = !has_feature('homework');
$lock_exams = !has_feature('exams');
$lock_fees = !has_feature('fees');
$lock_student_management = !has_feature('student_management');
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

                <i class="fa-solid fa-graduation-cap text-sm"></i>

            </div>

        <?php endif; ?>

        <div class="overflow-hidden flex-1">

            <h1 class="text-sm font-bold text-[var(--text-main)] leading-none tracking-tight truncate" title="<?php echo htmlspecialchars($schoolName); ?>"><?php echo htmlspecialchars($schoolName); ?></h1>

            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">Student Portal</p>

        </div>

    </div>

    <!-- Student Profile Card in Sidebar -->

    <div class="mx-4 mt-4 mb-2 p-3 rounded-xl bg-gradient-to-br from-primary-500/5 to-secondary-500/5 border border-primary-500/10 dark:border-primary-500/20 shadow-sm relative overflow-hidden group">

        <div class="absolute top-0 right-0 w-16 h-16 bg-primary-500/10 rounded-full blur-xl pointer-events-none group-hover:scale-150 transition-transform duration-700"></div>

        <p class="text-[10px] font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider mb-1">Student</p>

        <p class="font-bold text-sm text-[var(--text-main)] truncate"><?php echo htmlspecialchars($studentName); ?></p>

        <p class="text-[10px] font-semibold text-[var(--text-muted)] truncate mt-0.5"><?php echo htmlspecialchars($schoolName); ?></p>

    </div>

    <!-- Nav -->

        <nav class="flex-1 px-3 pt-2 pb-4 overflow-y-auto sidebar-scroll space-y-1">

        <?php if (!$is_student_inactive): ?>
        <p class="px-4 pt-2 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Overview</p>
        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage=='dashboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i><span>Dashboard</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Academics</p>
        <a href="<?php echo $lock_study_materials ? '/schoolos/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/subjects.php'; ?>" class="nav-item <?php echo ($currentPage=='subjects')?'active':''; ?> <?php echo $lock_study_materials ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-book"></i><span class="flex-1">My Subjects</span>
            <?php if($lock_study_materials): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Timetable & Attendance</p>
        <a href="<?php echo $basePath; ?>timetable/index.php" class="nav-item <?php echo ($currentPage=='timetable')?'active':''; ?>">
            <i class="nav-icon fa-regular fa-calendar-days"></i><span>Class Timetable</span>
        </a>
        <a href="<?php echo $lock_attendance ? '/schoolos/locked_feature.php?feature=attendance' : $basePath . 'attendance/attendance.php'; ?>" class="nav-item <?php echo ($currentPage=='attendance')?'active':''; ?> <?php echo $lock_attendance ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-user-check"></i><span class="flex-1">My Attendance</span>
            <?php if($lock_attendance): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>timetable/exams.php" class="nav-item <?php echo ($currentPage=='exam-timetable')?'active':''; ?>">
            <i class="nav-icon fa-regular fa-calendar-check"></i><span>Exam Timetable</span>
        </a>
        <a href="<?php echo $basePath; ?>timetable/holidays.php" class="nav-item <?php echo ($currentPage=='holidays')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-umbrella-beach"></i><span>Holiday List</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Learning & Assessments</p>
        <a href="<?php echo $lock_homework ? '/schoolos/locked_feature.php?feature=homework' : $basePath . 'homework/index.php'; ?>" class="nav-item <?php echo ($currentPage=='homework')?'active':''; ?> <?php echo $lock_homework ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open-reader"></i><span class="flex-1">Homework</span>
            <?php if($lock_homework): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_homework ? '/schoolos/locked_feature.php?feature=homework' : $basePath . 'assignments/index.php'; ?>" class="nav-item <?php echo ($currentPage=='assignments')?'active':''; ?> <?php echo $lock_homework ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i><span class="flex-1">Assignments</span>
            <?php if($lock_homework): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_study_materials ? '/schoolos/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/index.php'; ?>" class="nav-item <?php echo ($currentPage=='study-materials')?'active':''; ?> <?php echo $lock_study_materials ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-folder-open"></i><span class="flex-1">Study Materials</span>
            <?php if($lock_study_materials): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_study_materials ? '/schoolos/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/syllabus.php'; ?>" class="nav-item <?php echo ($currentPage=='syllabus')?'active':''; ?> <?php echo $lock_study_materials ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-list-check"></i><span class="flex-1">Syllabus</span>
            <?php if($lock_study_materials): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_exams ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/index.php'; ?>" class="nav-item <?php echo ($currentPage=='exams')?'active':''; ?> <?php echo $lock_exams ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i><span class="flex-1">Exams & Results</span>
            <?php if($lock_exams): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>planner/index.php" class="nav-item <?php echo ($currentPage=='planner')?'active':''; ?>">
            <i class="nav-icon fa-regular fa-calendar-star"></i><span>Study Planner</span>
        </a>
        <?php endif; ?>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Digital & Documents</p>
        <a href="<?php echo $lock_digital_locker ? '/schoolos/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $lock_digital_locker ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-vault"></i>
            <span class="flex-1">My Digital Locker</span>
            <?php if($lock_digital_locker): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <?php if (!$is_student_inactive): ?>
        <a href="<?php echo $lock_digital_locker ? '/schoolos/locked_feature.php?feature=digital_locker' : $basePath . 'certificates/index.php'; ?>" class="nav-item <?php echo ($currentPage=='certificates')?'active':''; ?> <?php echo $lock_digital_locker ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i><span class="flex-1">Certificates</span>
            <?php if($lock_digital_locker): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>gallery/index.php" class="nav-item <?php echo ($currentPage=='gallery')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-images"></i><span class="flex-1">Gallery</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Finance</p>
        <a href="<?php echo $lock_fees ? '/schoolos/locked_feature.php?feature=fees' : $basePath . 'fees/pending-fees.php'; ?>" class="nav-item <?php echo ($currentPage=='fees')?'active':''; ?> <?php echo $lock_fees ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i><span class="flex-1">Fees & Payments</span>
            <?php if($lock_fees): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Communication</p>
        <a href="<?php echo $basePath; ?>notices/index.php" class="nav-item <?php echo ($currentPage=='notices')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Notices</span>
        </a>
        <a href="javascript:void(0)" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-solid fa-comments"></i>
            <span class="flex-1">Chats</span>
            <span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>
        <a href="<?php echo $lock_student_management ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'complaints/index.php'; ?>" class="nav-item <?php echo ($currentPage=='complaints')?'active':''; ?> <?php echo $lock_student_management ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-triangle-exclamation text-rose-500"></i><span class="text-rose-500 font-semibold hover:text-[var(--text-main)] flex-1 transition-colors">Complaints</span>
            <?php if($lock_student_management): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <?php endif; ?>

    </nav>

    <!-- Bottom: Profile -->

    <div class="p-4 border-t border-[var(--border-color)]">

        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">

            <?php if (!empty($_SESSION['student_photo'])): ?>

                <img src="/schoolos/<?php echo htmlspecialchars($_SESSION['student_photo']); ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover shadow-sm ring-2 ring-white dark:ring-slate-900">

            <?php else: ?>

                <div class="w-9 h-9 rounded-full bg-gradient-to-r from-secondary-500 to-primary-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">

                    <?php echo strtoupper(substr($studentName, 0, 1)); ?>

                </div>

            <?php endif; ?>

            <div class="ml-3 flex-1 min-w-0">

                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($studentName); ?></p>

                <a href="<?php echo $basePath; ?>profile/index.php" class="text-[11px] text-[var(--text-muted)] truncate hover:text-primary-600">View Profile</a>

            </div>

            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">

                <i class="fa-solid fa-arrow-right-from-bracket"></i>

            </a>

        </div>

    </div>

</aside>

