<?php

$currentPage = isset($page) ? $page : 'dashboard';

$basePath = '/schoolos/school-admin/';

$adminName = $_SESSION['school_admin_name'] ?? 'Admin';

$schoolName = $_SESSION['school_name'] ?? 'School';

$school_id = $_SESSION['school_id'] ?? 0;

$lock_academics = !has_feature('academics');
$lock_student_management = !has_feature('student_management');
$lock_digital_locker = !has_feature('digital_locker');
$lock_teachers = !has_feature('teachers');
$lock_timetable = !has_feature('timetable');
$lock_attendance = !has_feature('attendance');
$lock_exams = !has_feature('exams');
$lock_hr_payroll = !has_feature('hr_payroll');
$lock_fees = !has_feature('fees');
$lock_website_builder = !has_feature('website_builder');
$lock_office_executives = !has_feature('office_executives');
$lock_reports = !has_feature('reports');
$lock_communication = !has_feature('communication');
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

            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">School Admin</p>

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
        <a href="<?php echo $lock_academics ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'academic-years/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'academic-years') ? 'active' : ''; ?> <?php echo $lock_academics ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-calendar-days"></i>
            <span class="flex-1">Academic Years</span>
            <?php if($lock_academics): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_academics ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'classes/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'classes') ? 'active' : ''; ?> <?php echo $lock_academics ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard"></i>
            <span class="flex-1">Classes & Sections</span>
            <?php if($lock_academics): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_academics ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'subjects/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'subjects') ? 'active' : ''; ?> <?php echo $lock_academics ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i>
            <span class="flex-1">Subjects</span>
            <?php if($lock_academics): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Users</p>
        <a href="<?php echo $lock_student_management ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'students/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?> <?php echo $lock_student_management ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span class="flex-1">Students</span>
            <?php if($lock_student_management): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_student_management ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'students/bulk-import.php'; ?>" class="nav-item <?php echo ($currentPage == 'students_bulk_import') ? 'active' : ''; ?> <?php echo $lock_student_management ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-import"></i>
            <span class="flex-1">Bulk Import</span>
            <?php if($lock_student_management): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_teachers ? '/schoolos/locked_feature.php?feature=teachers' : $basePath . 'teachers/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'teachers') ? 'active' : ''; ?> <?php echo $lock_teachers ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard-user"></i>
            <span class="flex-1">Teachers</span>
            <?php if($lock_teachers): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_teachers ? '/schoolos/locked_feature.php?feature=teachers' : $basePath . 'teachers/bulk-import.php'; ?>" class="nav-item <?php echo ($currentPage == 'teachers_bulk_import') ? 'active' : ''; ?> <?php echo $lock_teachers ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-cloud-arrow-up"></i>
            <span class="flex-1">Teacher Bulk Import</span>
            <?php if($lock_teachers): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_office_executives ? '/schoolos/locked_feature.php?feature=office_executives' : $basePath . 'office-executives/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'office-executives') ? 'active' : ''; ?> <?php echo $lock_office_executives ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span class="flex-1">Office Executives</span>
            <?php if($lock_office_executives): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Timetable & Attendance</p>
        <a href="<?php echo $lock_timetable ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?> <?php echo $lock_timetable ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-clock"></i>
            <span class="flex-1">Timetable View</span>
            <?php if($lock_timetable): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_timetable ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/settings.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-settings') ? 'active' : ''; ?> <?php echo $lock_timetable ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-gear"></i>
            <span class="flex-1">Timetable Settings</span>
            <?php if($lock_timetable): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_timetable ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/lab_batches.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-batches') ? 'active' : ''; ?> <?php echo $lock_timetable ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-flask"></i>
            <span class="flex-1">Lab Batches</span>
            <?php if($lock_timetable): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_timetable ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/generate.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-generate') ? 'active' : ''; ?> <?php echo $lock_timetable ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-wand-magic-sparkles"></i>
            <span class="flex-1">Generate Timetable</span>
            <?php if($lock_timetable): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_attendance ? '/schoolos/locked_feature.php?feature=attendance' : $basePath . 'attendance/student-attendance.php'; ?>" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?> <?php echo $lock_attendance ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-user-check"></i>
            <span class="flex-1">Attendance</span>
            <?php if($lock_attendance): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Exams & Assessments</p>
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
        <a href="<?php echo $lock_exams ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/exam-list.php'; ?>" class="nav-item <?php echo ($currentPage == 'exams' && strpos($_SERVER['PHP_SELF'], 'exam-subjects') === false) ? 'active' : ''; ?> <?php echo $lock_exams ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span class="flex-1">Exams List</span>
            <?php if($lock_exams): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_exams ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/exam-subjects.php'; ?>" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'exam-subjects') !== false) ? 'active' : ''; ?> <?php echo $lock_exams ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-calendar-check"></i>
            <span class="flex-1">Exam Timetable</span>
            <?php if($lock_exams): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Digital & Documents</p>
        <a href="<?php echo $lock_digital_locker ? '/schoolos/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $lock_digital_locker ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-vault"></i>
            <span class="flex-1">Digital Locker</span>
            <?php if($lock_digital_locker): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>document-templates/index.php" class="nav-item <?php echo ($currentPage == 'document-templates') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-lines"></i>
            <span>Custom Documents</span>
        </a>
        <a href="<?php echo $basePath; ?>gallery/index.php" class="nav-item <?php echo ($currentPage == 'gallery') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-images"></i>
            <span class="flex-1">Gallery</span>
        </a>
        <a href="<?php echo $basePath; ?>banners/index.php" class="nav-item <?php echo ($currentPage == 'banners') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i>
            <span class="flex-1">Banners</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Finance & Payroll</p>
        <a href="<?php echo $lock_fees ? '/schoolos/locked_feature.php?feature=fees' : $basePath . 'fees/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'fees') ? 'active' : ''; ?> <?php echo $lock_fees ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i>
            <span class="flex-1">Manage Fees</span>
            <?php if($lock_fees): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_hr_payroll ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/payroll-setup.php'; ?>" class="nav-item <?php echo ($currentPage == 'payroll-setup') ? 'active' : ''; ?> <?php echo $lock_hr_payroll ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-wallet"></i>
            <span class="flex-1">Add Salary</span>
            <?php if($lock_hr_payroll): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $lock_hr_payroll ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/generate-salary.php'; ?>" class="nav-item <?php echo ($currentPage == 'generate-salary') ? 'active' : ''; ?> <?php echo $lock_hr_payroll ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span class="flex-1">Pay Salary</span>
            <?php if($lock_hr_payroll): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Communication & Website</p>
        <a href="<?php echo $lock_communication ? '/schoolos/locked_feature.php?feature=communication' : $basePath . 'communication/notices.php'; ?>" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?> <?php echo $lock_communication ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-bell"></i>
            <span class="flex-1">Communications</span>
            <?php if($lock_communication): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="javascript:void(0)" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-solid fa-comments"></i>
            <span class="flex-1">Chats</span>
            <span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>
        <a href="<?php echo $lock_website_builder ? '/schoolos/locked_feature.php?feature=website_builder' : $basePath . 'website-builder/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'website-builder') ? 'active' : ''; ?> <?php echo $lock_website_builder ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-globe"></i>
            <span class="flex-1">Website Builder</span>
            <?php if($lock_website_builder): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Administration & Reports</p>
        <a href="<?php echo $lock_reports ? '/schoolos/locked_feature.php?feature=reports' : $basePath . 'reports/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'reports') ? 'active' : ''; ?> <?php echo $lock_reports ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-chart-pie"></i>
            <span class="flex-1">Analytics & Reports</span>
            <?php if($lock_reports): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>settings/school-settings.php" class="nav-item <?php echo ($currentPage == 'settings' && strpos($_SERVER['PHP_SELF'], 'payment.php') === false) ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-gear"></i><span>General Settings</span>
        </a>
        <a href="<?php echo $basePath; ?>settings/payment.php" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'payment.php') !== false) ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-credit-card"></i>
            <span>Payment Gateway</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Account</p>
        <a href="<?php echo $basePath; ?>subscription/upgrade.php" class="nav-item <?php echo ($currentPage == 'subscription' && strpos($_SERVER['PHP_SELF'], 'billing') === false) ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-crown"></i>
            <span>My Subscription</span>
        </a>
        <a href="<?php echo $basePath; ?>subscription/billing.php" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'billing') !== false) ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-receipt"></i>
            <span>Billing History</span>
        </a>

    </nav>

    <!-- Bottom: Profile -->

    <div class="p-4 border-t border-[var(--border-color)]">

        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">

            <div class="w-9 h-9 rounded-full bg-gradient-to-r from-secondary-500 to-primary-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">

                <?php echo strtoupper(substr($adminName, 0, 1)); ?>

            </div>

            <div class="ml-3 flex-1 min-w-0">

                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($adminName); ?></p>

                <a href="<?php echo $basePath; ?>profile/index.php" class="text-[11px] text-[var(--text-muted)] truncate hover:text-primary-600">View Profile</a>

            </div>

            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">

                <i class="fa-solid fa-arrow-right-from-bracket"></i>

            </a>

        </div>

    </div>

</aside>

