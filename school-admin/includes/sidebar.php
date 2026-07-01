<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/schoolos/school-admin/';
$adminName = $_SESSION['school_admin_name'] ?? 'Admin';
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
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-500 to-accent-500 flex items-center justify-center text-white shadow-md mr-3 ring-1 ring-slate-900/5">
                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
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
            <i data-lucide="layout-dashboard" class="nav-icon w-4 h-4 mr-3"></i>
            <span>Dashboard</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Academics</p>

        <?php $l_acad = !has_feature('academics'); ?>
        <a href="<?php echo $l_acad ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'academic-years/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'academic-years') ? 'active' : ''; ?> <?php echo $l_acad ? 'opacity-50' : ''; ?>">
            <i data-lucide="calendar-days" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Academic Years</span>
            <?php if($l_acad): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_acad ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'classes/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'classes') ? 'active' : ''; ?> <?php echo $l_acad ? 'opacity-50' : ''; ?>">
            <i data-lucide="monitor" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Classes & Sections</span>
            <?php if($l_acad): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_acad ? '/schoolos/locked_feature.php?feature=academics' : $basePath . 'subjects/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'subjects') ? 'active' : ''; ?> <?php echo $l_acad ? 'opacity-50' : ''; ?>">
            <i data-lucide="book-open" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Subjects</span>
            <?php if($l_acad): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_stu = !has_feature('student_management'); ?>
        <a href="<?php echo $l_stu ? '/schoolos/locked_feature.php?feature=student_management' : $basePath . 'students/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?> <?php echo $l_stu ? 'opacity-50' : ''; ?>">
            <i data-lucide="users" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Students</span>
            <?php if($l_stu): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>gallery/index.php" class="nav-item <?php echo ($currentPage == 'gallery') ? 'active' : ''; ?>">
            <i data-lucide="image" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Gallery</span>
        </a>

        <a href="<?php echo $basePath; ?>banners/index.php" class="nav-item <?php echo ($currentPage == 'banners') ? 'active' : ''; ?>">
            <i data-lucide="megaphone" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Banners</span>
        </a>

        <?php $l_dig = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_dig ? '/schoolos/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $l_dig ? 'opacity-50' : ''; ?>">
            <i data-lucide="vault" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Digital Locker</span>
            <?php if($l_dig): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_teach = !has_feature('teachers'); ?>
        <a href="<?php echo $l_teach ? '/schoolos/locked_feature.php?feature=teachers' : $basePath . 'teachers/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'teachers') ? 'active' : ''; ?> <?php echo $l_teach ? 'opacity-50' : ''; ?>">
            <i data-lucide="briefcase" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Teachers</span>
            <?php if($l_teach): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_time = !has_feature('timetable'); ?>
        <a href="<?php echo $l_time ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?> <?php echo $l_time ? 'opacity-50' : ''; ?>">
            <i data-lucide="clock" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Timetable View</span>
            <?php if($l_time): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_time ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/settings.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-settings') ? 'active' : ''; ?> <?php echo $l_time ? 'opacity-50' : ''; ?>">
            <i data-lucide="settings" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Timetable Settings</span>
            <?php if($l_time): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_time ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/lab_batches.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-batches') ? 'active' : ''; ?> <?php echo $l_time ? 'opacity-50' : ''; ?>">
            <i data-lucide="flask-conical" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Lab Batches</span>
            <?php if($l_time): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_time ? '/schoolos/locked_feature.php?feature=timetable' : $basePath . 'timetable/generate.php'; ?>" class="nav-item <?php echo ($currentPage == 'timetable-generate') ? 'active' : ''; ?> <?php echo $l_time ? 'opacity-50' : ''; ?>">
            <i data-lucide="sparkles" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Generate Timetable</span>
            <?php if($l_time): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_att = !has_feature('attendance'); ?>
        <a href="<?php echo $l_att ? '/schoolos/locked_feature.php?feature=attendance' : $basePath . 'attendance/student-attendance.php'; ?>" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?> <?php echo $l_att ? 'opacity-50' : ''; ?>">
            <i data-lucide="user-check" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Attendance</span>
            <?php if($l_att): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_exm = !has_feature('exams'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Exams & Results</p>

        <a href="<?php echo $l_exm ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/exam-list.php'; ?>" class="nav-item <?php echo ($currentPage == 'exams' && strpos($_SERVER['PHP_SELF'], 'exam-subjects') === false) ? 'active' : ''; ?> <?php echo $l_exm ? 'opacity-50' : ''; ?>">
            <i data-lucide="file-signature" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Exams List</span>
            <?php if($l_exm): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_exm ? '/schoolos/locked_feature.php?feature=exams' : $basePath . 'exams/exam-subjects.php'; ?>" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'exam-subjects') !== false) ? 'active' : ''; ?> <?php echo $l_exm ? 'opacity-50' : ''; ?>">
            <i data-lucide="calendar-check-2" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Exam Timetable</span>
            <?php if($l_exm): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_hr = !has_feature('hr_payroll'); ?>
        <?php $l_hr = !has_feature('hr_payroll'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Finance</p>

        <a href="<?php echo $l_hr ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/payroll-setup.php'; ?>" class="nav-item <?php echo ($currentPage == 'payroll-setup') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i data-lucide="wallet" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Add Salary</span>
            <?php if($l_hr): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hr ? '/schoolos/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/generate-salary.php'; ?>" class="nav-item <?php echo ($currentPage == 'generate-salary') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i data-lucide="banknote" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Pay Salary</span>
            <?php if($l_hr): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_fee = !has_feature('fees'); ?>
        <a href="<?php echo $l_fee ? '/schoolos/locked_feature.php?feature=fees' : $basePath . 'fees/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'fees') ? 'active' : ''; ?> <?php echo $l_fee ? 'opacity-50' : ''; ?>">
            <i data-lucide="coins" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Manage Fees</span>
            <?php if($l_fee): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Administration</p>

        <a href="<?php echo $basePath; ?>document-templates/index.php" class="nav-item <?php echo ($currentPage == 'document-templates') ? 'active' : ''; ?>">
            <i data-lucide="file-text" class="nav-icon w-4 h-4 mr-3"></i>
            <span>Custom Documents</span>
        </a>

        <?php $l_exec = !has_feature('office_executives'); ?>
        <a href="<?php echo $l_exec ? '/schoolos/locked_feature.php?feature=office_executives' : $basePath . 'office-executives/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'office-executives') ? 'active' : ''; ?> <?php echo $l_exec ? 'opacity-50' : ''; ?>">
            <i data-lucide="users" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Office Executives</span>
            <?php if($l_exec): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_rep = !has_feature('reports'); ?>
        <a href="<?php echo $l_rep ? '/schoolos/locked_feature.php?feature=reports' : $basePath . 'reports/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'reports') ? 'active' : ''; ?> <?php echo $l_rep ? 'opacity-50' : ''; ?>">
            <i data-lucide="pie-chart" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Analytics & Reports</span>
            <?php if($l_rep): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <?php $l_comm = !has_feature('communication'); ?>
        <a href="<?php echo $l_comm ? '/schoolos/locked_feature.php?feature=communication' : $basePath . 'communication/notices.php'; ?>" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?> <?php echo $l_comm ? 'opacity-50' : ''; ?>">
            <i data-lucide="bell" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Communications</span>
            <?php if($l_comm): ?><i data-lucide="lock" class="w-4 h-4"></i><?php endif; ?>
        </a>

        <a href="javascript:void(0)" class="nav-item opacity-50 cursor-not-allowed">
            <i data-lucide="message-square" class="nav-icon w-4 h-4 mr-3"></i>
            <span class="flex-1">Chats</span>
            <span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
        </a>

        <a href="<?php echo $basePath; ?>settings/school-settings.php" class="nav-item <?php echo ($currentPage == 'settings' && strpos($_SERVER['PHP_SELF'], 'payment.php') === false) ? 'active' : ''; ?>">
            <i data-lucide="settings" class="nav-icon w-4 h-4 mr-3"></i><span>General Settings</span>
        </a>

        <a href="<?php echo $basePath; ?>settings/payment.php" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'payment.php') !== false) ? 'active' : ''; ?>">
            <i data-lucide="credit-card" class="nav-icon w-4 h-4 mr-3"></i>
            <span>Payment Gateway</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Account</p>

        <a href="<?php echo $basePath; ?>subscription/upgrade.php" class="nav-item <?php echo ($currentPage == 'subscription' && strpos($_SERVER['PHP_SELF'], 'billing') === false) ? 'active' : ''; ?>">
            <i data-lucide="crown" class="nav-icon w-4 h-4 mr-3"></i>
            <span>My Subscription</span>
        </a>

        <a href="<?php echo $basePath; ?>subscription/billing.php" class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'billing') !== false) ? 'active' : ''; ?>">
            <i data-lucide="receipt" class="nav-icon w-4 h-4 mr-3"></i>
            <span>Billing History</span>
        </a>

    </nav>

    <!-- Bottom: Profile -->
    <div class="p-4 border-t border-[var(--border-color)]">
        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">
            <div class="w-9 h-9 rounded-full bg-gradient-to-r from-primary-600 to-primary-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div class="ml-3 flex-1 min-w-0">
                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($adminName); ?></p>
                <a href="<?php echo $basePath; ?>profile/index.php" class="text-[11px] text-[var(--text-muted)] truncate hover:text-primary-600">View Profile</a>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">
                <i data-lucide="log-out" class="w-4 h-4"></i>
            </a>
        </div>
    </div>
</aside>
