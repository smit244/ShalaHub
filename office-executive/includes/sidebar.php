<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = '/shalahub/office-executive/';
$adminName = $_SESSION['office_executive_name'] ?? 'Executive';
$schoolName = $_SESSION['school_name'] ?? 'School';
?>
<!-- ═══ Dark Sidebar ═══ -->
<aside class="w-[250px] dark-sidebar flex flex-col z-20 hidden md:flex h-full">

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

        <a href="<?php echo $basePath; ?>students/index.php" class="nav-item <?php echo ($currentPage == 'students') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-users"></i>
            <span>Students</span>
        </a>

        <a href="<?php echo $basePath; ?>digital-locker/index.php" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-box-archive text-indigo-400"></i>
            <span>Digital Locker</span>
        </a>

         <a href="<?php echo $basePath; ?>teachers/index.php" class="nav-item <?php echo ($currentPage == 'teachers') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-chalkboard-user"></i>
            <span>Teachers</span>
        </a>

        <a href="<?php echo $basePath; ?>attendance/student-attendance.php" class="nav-item <?php echo ($currentPage == 'attendance') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-check"></i>
            <span>Attendance</span>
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

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Document Management</p>

        <a href="<?php echo $basePath; ?>document-templates/index.php" class="nav-item <?php echo ($currentPage == 'document-templates') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i>
            <span>Template Designer</span>
        </a>
        <a href="<?php echo $basePath; ?>documents/students.php" class="nav-item <?php echo ($currentPage == 'student_documents') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice"></i>
            <span>Student Documents</span>
        </a>
        <a href="<?php echo $basePath; ?>documents/staff.php" class="nav-item <?php echo ($currentPage == 'staff_documents') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-signature"></i>
            <span>Staff Documents</span>
        </a>
        <a href="<?php echo $basePath; ?>documents/expiring.php" class="nav-item <?php echo ($currentPage == 'expiring_documents') ? 'active' : ''; ?>">
            <i class="nav-icon fa-regular fa-clock"></i>
            <span>Expiry Tracking</span>
        </a>
        <a href="<?php echo $basePath; ?>documents/bulk-upload.php" class="nav-item <?php echo ($currentPage == 'bulk_upload') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-cloud-arrow-up"></i>
            <span>Bulk Upload</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Exams & Results</p>

        <a href="<?php echo $basePath; ?>exams/exam-list.php" class="nav-item <?php echo ($currentPage == 'exams') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i>
            <span>Exams List</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">HR & Payroll</p>

        <a href="<?php echo $basePath; ?>hr-payroll/staff-attendance.php" class="nav-item <?php echo ($currentPage == 'staff-attendance') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-user"></i>
            <span>Staff Attendance</span>
        </a>

        <a href="<?php echo $basePath; ?>hr-payroll/leave-requests.php" class="nav-item <?php echo ($currentPage == 'leave-requests') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-person-walking-arrow-right"></i>
            <span>Leave Requests</span>
        </a>

        <a href="<?php echo $basePath; ?>hr-payroll/payroll-setup.php" class="nav-item <?php echo ($currentPage == 'payroll-setup') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-money-check-dollar"></i>
            <span>Payroll Setup</span>
        </a>

        <a href="<?php echo $basePath; ?>hr-payroll/generate-salary.php" class="nav-item <?php echo ($currentPage == 'generate-salary') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i>
            <span>Generate Salary</span>
        </a>
        
        <a href="<?php echo $basePath; ?>hr-payroll/salary-history.php" class="nav-item <?php echo ($currentPage == 'salary-history') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-clock-rotate-left"></i>
            <span>Salary History</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Administration</p>

        <a href="<?php echo $basePath; ?>fees/index.php" class="nav-item <?php echo ($currentPage == 'fees') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i>
            <span>Manage Fees</span>
        </a>

        <a href="<?php echo $basePath; ?>finance/dashboard.php" class="nav-item <?php echo (strpos($currentPage, 'finance') !== false) ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-wallet"></i>
            <span>Finance & Expenses</span>
        </a>

        <a href="<?php echo $basePath; ?>certificates/index.php" class="nav-item <?php echo ($currentPage == 'certificates') ? 'active' : ''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i>
            <span>Certificates</span>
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
