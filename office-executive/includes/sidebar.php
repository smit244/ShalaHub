<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/shalahub/office-executive/';
$adminName = $_SESSION['office_executive_name'] ?? 'Executive';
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
                <i class="fa-solid fa-building-user text-xs"></i>
            </div>
        <?php endif; ?>
        <div class="overflow-hidden">
            <h1 class="text-sm font-bold text-white leading-none tracking-tight truncate w-40" title="<?php echo htmlspecialchars($schoolName); ?>"><?php echo htmlspecialchars($schoolName); ?></h1>
            <p class="text-[9px] text-white/25 font-medium uppercase tracking-widest mt-0.5">Office Executive</p>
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

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Operations</p>

        <?php $l_stu = !has_feature('student_management'); ?>
        <a href="<?php echo $l_stu ? '/shalahub/locked_feature.php?feature=student_management' : $basePath . 'students/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?> <?php echo $l_stu ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span class="flex-1">Students</span>
            <?php if($l_stu): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_dig = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_dig ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $l_dig ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-box-archive text-indigo-400"></i>
            <span class="flex-1">Digital Locker</span>
            <?php if($l_dig): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

         <a href="<?php echo $basePath; ?>teachers/index.php" class="nav-item <?php echo ($currentPage == 'teachers') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard-user"></i>
            <span>Teachers</span>
        </a>

        <?php $l_att = !has_feature('attendance'); ?>
        <a href="<?php echo $l_att ? '/shalahub/locked_feature.php?feature=attendance' : $basePath . 'attendance/student-attendance.php'; ?>" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?> <?php echo $l_att ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-check"></i>
            <span class="flex-1">Attendance</span>
            <?php if($l_att): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Academic Support</p>

        <a href="<?php echo $basePath; ?>academic/allocations.php" class="nav-item <?php echo ($currentPage == 'allocations') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i>
            <span>Class Allocations</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/timetable.php" class="nav-item <?php echo ($currentPage == 'timetable') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-calendar-week"></i>
            <span>Timetable</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/homework.php" class="nav-item <?php echo ($currentPage == 'homework') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-book"></i>
            <span>Homework</span>
        </a>
        <a href="<?php echo $basePath; ?>academic/calendar.php" class="nav-item <?php echo ($currentPage == 'academic_calendar') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-calendar-days"></i>
            <span>Academic Calendar</span>
        </a>

        <?php $l_doc = !has_feature('digital_locker'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Document Management</p>

        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'document-templates/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'document-templates') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i>
            <span class="flex-1">Template Designer</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/students.php'; ?>" class="nav-item <?php echo ($currentPage == 'student_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice"></i>
            <span class="flex-1">Student Documents</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/staff.php'; ?>" class="nav-item <?php echo ($currentPage == 'staff_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i>
            <span class="flex-1">Staff Documents</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/expiring.php'; ?>" class="nav-item <?php echo ($currentPage == 'expiring_documents') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-regular fa-clock"></i>
            <span class="flex-1">Expiry Tracking</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_doc ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'documents/bulk-upload.php'; ?>" class="nav-item <?php echo ($currentPage == 'bulk_upload') ? 'active' : ''; ?> <?php echo $l_doc ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-cloud-arrow-up"></i>
            <span class="flex-1">Bulk Upload</span>
            <?php if($l_doc): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_exm = !has_feature('exams'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Exams & Results</p>

        <a href="<?php echo $l_exm ? '/shalahub/locked_feature.php?feature=exams' : $basePath . 'exams/exam-list.php'; ?>" class="nav-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?> <?php echo $l_exm ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span class="flex-1">Exams List</span>
            <?php if($l_exm): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_hr = !has_feature('hr_payroll'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Payroll</p>

        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/payroll-setup.php'; ?>" class="nav-item <?php echo ($currentPage == 'payroll-setup') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-money-check-dollar"></i>
            <span class="flex-1">Add Salary</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/generate-salary.php'; ?>" class="nav-item <?php echo ($currentPage == 'generate-salary') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span class="flex-1">Pay Salary</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        
        <a href="<?php echo $l_hr ? '/shalahub/locked_feature.php?feature=hr_payroll' : $basePath . 'hr-payroll/salary-history.php'; ?>" class="nav-item <?php echo ($currentPage == 'salary-history') ? 'active' : ''; ?> <?php echo $l_hr ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-clock-rotate-left"></i>
            <span class="flex-1">Salary History</span>
            <?php if($l_hr): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Administration</p>

        <?php $l_fee = !has_feature('fees'); ?>
        <a href="<?php echo $l_fee ? '/shalahub/locked_feature.php?feature=fees' : $basePath . 'fees/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'fees') ? 'active' : ''; ?> <?php echo $l_fee ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i>
            <span class="flex-1">Manage Fees</span>
            <?php if($l_fee): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $l_fee ? '/shalahub/locked_feature.php?feature=fees' : $basePath . 'finance/dashboard.php'; ?>" class="nav-item <?php echo (strpos($currentPage, 'finance') !== false) ? 'active' : ''; ?> <?php echo $l_fee ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-wallet"></i>
            <span class="flex-1">Finance & Expenses</span>
            <?php if($l_fee): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_cer = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_cer ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'certificates/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'certificates') ? 'active' : ''; ?> <?php echo $l_cer ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i>
            <span class="flex-1">Certificates</span>
            <?php if($l_cer): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <a href="<?php echo $basePath; ?>reports/index.php" class="nav-item <?php echo ($currentPage == 'reports') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chart-line"></i>
            <span>Reports</span>
        </a>

        <a href="<?php echo $basePath; ?>communication/notices.php" class="nav-item <?php echo ($currentPage == 'communication') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i>
            <span>Notices / Comms</span>
        </a>

    </nav>

    <!-- Bottom: Profile -->
    <div class="px-3 pb-3 border-t border-white/[0.06] pt-3">
        <div class="flex items-center px-3 py-2 rounded-lg hover:bg-white/[0.04] transition-colors cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div class="ml-2.5 flex-1 min-w-0">
                <p class="text-xs font-semibold text-white/80 truncate"><?php echo htmlspecialchars($adminName); ?></p>
                <p class="text-[10px] text-white/25 truncate"><?php echo htmlspecialchars($schoolName); ?></p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-white/15 hover:text-red-400 transition-colors ml-1" title="Sign out">
                <i class="fa-solid fa-right-from-bracket text-xs"></i>
            </a>
        </div>
    </div>
</aside>
