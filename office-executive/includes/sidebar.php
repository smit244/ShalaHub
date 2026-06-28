<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/shalahub/office-executive/';
$adminName = $_SESSION['office_executive_name'] ?? 'Executive';
$schoolName = $_SESSION['school_name'] ?? 'School';
?>
<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-30 hidden md:hidden transition-opacity" onclick="toggleMobileSidebar()"></div>

<!-- Premium Floating Sidebar -->
<aside id="sidebar" class="w-[260px] floating-sidebar flex flex-col z-40 fixed inset-y-0 left-0 md:inset-y-4 md:left-4 md:rounded-2xl transform -translate-x-full transition-all duration-300 md:translate-x-0 md:h-[calc(100vh-32px)] shadow-glass overflow-hidden">

    <!-- Logo -->
    <div class="h-20 flex items-center px-6 border-b border-[var(--border-color)]">
        <?php if (!empty($_SESSION['school_logo'])): ?>
            <img src="/shalahub/uploads/logos/<?php echo htmlspecialchars($_SESSION['school_logo']); ?>" alt="Logo" class="w-10 h-10 rounded-xl object-contain bg-white shadow-sm ring-1 ring-slate-900/5 mr-3 p-1">
        <?php else: ?>
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-secondary-500 to-primary-500 flex items-center justify-center text-white shadow-md mr-3 ring-1 ring-slate-900/5">
                <i class="fa-solid fa-building-user text-sm"></i>
            </div>
        <?php endif; ?>
        <div class="overflow-hidden flex-1">
            <h1 class="text-sm font-bold text-[var(--text-main)] leading-none tracking-tight truncate" title="<?php echo htmlspecialchars($schoolName); ?>"><?php echo htmlspecialchars($schoolName); ?></h1>
            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">Office Executive</p>
        </div>
    </div>

    <!-- Quick Search -->
    <div class="px-4 pt-4 pb-2">
        <div class="flex items-center bg-[var(--bg-app)] rounded-xl px-3 py-2 border border-[var(--border-color)] focus-within:border-primary-500 focus-within:ring-2 focus-within:ring-primary-500/20 transition-all">
            <i class="fa-solid fa-magnifying-glass text-xs text-[var(--text-muted)]"></i>
            <input type="text" placeholder="Quick search..." class="bg-transparent border-none focus:outline-none text-xs text-[var(--text-main)] w-full ml-2 placeholder-[var(--text-muted)]">
            <div class="flex items-center gap-0.5 bg-[var(--bg-panel)] border border-[var(--border-color)] text-[var(--text-muted)] rounded px-1.5 py-0.5 text-[9px] font-bold ml-1">
                <span>⌘</span><span>K</span>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 pt-2 pb-4 overflow-y-auto sidebar-scroll space-y-1">

        <p class="px-4 pt-2 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Overview</p>

        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i>
            <span>Dashboard</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Operations</p>

        <?php $l_stu = !has_feature('student_management'); ?>
        <a href="<?php echo $l_stu ? '/shalahub/locked_feature.php?feature=student_management' : $basePath . 'students/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?> <?php echo $l_stu ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span class="flex-1">Students</span>
            <?php if($l_stu): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>gallery/index.php" class="nav-item <?php echo ($currentPage == 'gallery') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-images"></i>
            <span class="flex-1">Gallery</span>
        </a>

        <?php $l_dig = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_dig ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $l_dig ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-vault"></i>
            <span class="flex-1">Digital Locker</span>
            <?php if($l_dig): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

         <a href="<?php echo $basePath; ?>teachers/index.php" class="nav-item <?php echo ($currentPage == 'teachers') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard-user"></i>
            <span>Teachers</span>
        </a>

        <?php $l_att = !has_feature('attendance'); ?>
        <a href="<?php echo $l_att ? '/shalahub/locked_feature.php?feature=attendance' : $basePath . 'attendance/student-attendance.php'; ?>" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?> <?php echo $l_att ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-user-check"></i>
            <span class="flex-1">Attendance</span>
            <?php if($l_att): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Academic Support</p>

        <a href="<?php echo $basePath; ?>academic/allocations.php" class="nav-item <?php echo ($currentPage == 'allocations') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i>
            <span>Class Allocations</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/timetable.php" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-calendar-week"></i>
            <span>Timetable</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/homework.php" class="nav-item <?php echo ($currentPage == 'homework') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i>
            <span>Homework</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/calendar.php" class="nav-item <?php echo ($currentPage == 'academic_calendar') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-calendar-days"></i>
            <span>Academic Calendar</span>
        </a>

        <?php $l_doc = !has_feature('digital_locker'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Document Management</p>

        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'document-templates/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'document-templates') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i>
            <span class="flex-1">Template Designer</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/students.php'; ?>" class="nav-item <?php echo ($currentPage == 'student_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice"></i>
            <span class="flex-1">Student Documents</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/staff.php'; ?>" class="nav-item <?php echo ($currentPage == 'staff_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-id-card-clip"></i>
            <span class="flex-1">Staff Documents</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/expiring.php'; ?>" class="nav-item <?php echo ($currentPage == 'expiring_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-regular fa-clock"></i>
            <span class="flex-1">Expiry Tracking</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/bulk-upload.php'; ?>" class="nav-item <?php echo ($currentPage == 'bulk_upload') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-cloud-arrow-up"></i>
            <span class="flex-1">Bulk Upload</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_exm = !has_feature('exams'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Exams & Results</p>

        <a href="<?php echo $l_exm ? '/shalahub/locked_feature.php?feature=exams' : $basePath . 'exams/exam-list.php'; ?>" class="nav-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?> <?php echo $l_exm ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span class="flex-1">Exams List</span>
            <?php if($l_exm): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_hr = !has_feature('hr_payroll'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Payroll</p>

        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/payroll-setup.php'; ?>" class="nav-item <?php echo ($currentPage == 'payroll-setup') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-money-check-dollar"></i>
            <span class="flex-1">Add Salary</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/generate-salary.php'; ?>" class="nav-item <?php echo ($currentPage == 'generate-salary') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span class="flex-1">Pay Salary</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>
        
        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/salary-history.php'; ?>" class="nav-item <?php echo ($currentPage == 'salary-history') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-clock-rotate-left"></i>
            <span class="flex-1">Salary History</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Administration</p>

        <?php $l_fee = !has_feature('fees'); ?>
        <a href="<?php echo $l_fee ? '/shalahub/locked_feature.php?feature=fees' : $basePath . 'fees/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'fees') ? 'active' : ''; ?> <?php echo $l_fee ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i>
            <span class="flex-1">Manage Fees</span>
            <?php if($l_fee): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_fee ? '/shalahub/locked_feature.php?feature=fees' : $basePath . 'finance/dashboard.php'; ?>" class="nav-item <?php echo (strpos($currentPage, 'finance') !== false) ? 'active' : ''; ?> <?php echo $l_fee ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-wallet"></i>
            <span class="flex-1">Finance & Expenses</span>
            <?php if($l_fee): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_cer = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_cer ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'certificates/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'certificates') ? 'active' : ''; ?> <?php echo $l_cer ? 'opacity-50' : ''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i>
            <span class="flex-1">Certificates</span>
            <?php if($l_cer): ?><i class="fa-solid fa-lock text-[10px] text-amber-500 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>reports/index.php" class="nav-item <?php echo ($currentPage == 'reports') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chart-line"></i>
            <span>Reports</span>
        </a>

        <a href="<?php echo $basePath; ?>communication/notices.php" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Notices & Comm</span>
        </a>
        <a href="javascript:void(0)" class="nav-item opacity-50 cursor-not-allowed">
            <i class="nav-icon fa-regular fa-comments"></i>
            <span class="flex-1">Chats</span>
            <span class="bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider ml-auto">Soon</span>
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
