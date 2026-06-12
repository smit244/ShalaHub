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
        <?php $l_stu_m = !has_feature('study_materials'); ?>
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Academics</p>
        <a href="<?php echo $l_stu_m ? '/shalahub/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/subjects.php'; ?>" class="nav-item <?php echo ($currentPage=='subjects')?'active':''; ?> <?php echo $l_stu_m ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-book"></i><span class="flex-1">My Subjects</span>
            <?php if($l_stu_m): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_dig = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_dig ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'digital-locker/index.php'; ?>" class="nav-item <?php echo ($currentPage == 'digital-locker') ? 'active' : ''; ?> <?php echo $l_dig ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-box-archive text-indigo-400"></i>
            <span class="flex-1">My Digital Locker</span>
            <?php if($l_dig): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>

        <?php $l_att = !has_feature('attendance'); ?>
        <a href="<?php echo $l_att ? '/shalahub/locked_feature.php?feature=attendance' : $basePath . 'attendance/attendance.php'; ?>" class="nav-item <?php echo ($currentPage=='attendance')?'active':''; ?> <?php echo $l_att ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-clipboard-check"></i><span class="flex-1">My Attendance</span>
            <?php if($l_att): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <?php $l_hw = !has_feature('homework'); ?>
        <a href="<?php echo $l_hw ? '/shalahub/locked_feature.php?feature=homework' : $basePath . 'assignments/index.php'; ?>" class="nav-item <?php echo ($currentPage=='assignments')?'active':''; ?> <?php echo $l_hw ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-book-open"></i><span class="flex-1">Assignments</span>
            <?php if($l_hw): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_hw ? '/shalahub/locked_feature.php?feature=homework' : $basePath . 'homework/index.php'; ?>" class="nav-item <?php echo ($currentPage=='homework')?'active':''; ?> <?php echo $l_hw ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-pen-clip"></i><span class="flex-1">Homework</span>
            <?php if($l_hw): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <?php $l_exm = !has_feature('exams'); ?>
        <a href="<?php echo $l_exm ? '/shalahub/locked_feature.php?feature=exams' : $basePath . 'exams/index.php'; ?>" class="nav-item <?php echo ($currentPage=='exams')?'active':''; ?> <?php echo $l_exm ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-file-pen"></i><span class="flex-1">Exams & Results</span>
            <?php if($l_exm): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <?php $l_stu_m2 = !has_feature('study_materials'); ?>
        <a href="<?php echo $l_stu_m2 ? '/shalahub/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/syllabus.php'; ?>" class="nav-item <?php echo ($currentPage=='syllabus')?'active':''; ?> <?php echo $l_stu_m2 ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-list-check"></i><span class="flex-1">Syllabus</span>
            <?php if($l_stu_m2): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $l_stu_m2 ? '/shalahub/locked_feature.php?feature=study_materials' : $basePath . 'study-materials/index.php'; ?>" class="nav-item <?php echo ($currentPage=='study-materials')?'active':''; ?> <?php echo $l_stu_m2 ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-laptop-file"></i><span class="flex-1">Study Materials</span>
            <?php if($l_stu_m2): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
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
        <?php $l_fee = !has_feature('fees'); ?>
        <a href="<?php echo $l_fee ? '/shalahub/locked_feature.php?feature=fees' : $basePath . 'fees/pending-fees.php'; ?>" class="nav-item <?php echo ($currentPage=='fees')?'active':''; ?> <?php echo $l_fee ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-indian-rupee-sign"></i><span class="flex-1">Fees & Payments</span>
            <?php if($l_fee): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <a href="<?php echo $basePath; ?>notices/index.php" class="nav-item <?php echo ($currentPage=='notices')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Notices</span>
        </a>
        <?php $l_cer = !has_feature('digital_locker'); ?>
        <a href="<?php echo $l_cer ? '/shalahub/locked_feature.php?feature=digital_locker' : $basePath . 'certificates/index.php'; ?>" class="nav-item <?php echo ($currentPage=='certificates')?'active':''; ?> <?php echo $l_cer ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i><span class="flex-1">Certificates</span>
            <?php if($l_cer): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
        </a>
        <?php $l_com = !has_feature('student_management'); ?>
        <a href="<?php echo $l_com ? '/shalahub/locked_feature.php?feature=student_management' : $basePath . 'complaints/index.php'; ?>" class="nav-item <?php echo ($currentPage=='complaints')?'active':''; ?> <?php echo $l_com ? 'opacity-60' : ''; ?>">
            <i class="nav-icon fa-solid fa-triangle-exclamation text-red-400"></i><span class="text-red-400 font-semibold hover:text-white flex-1">Complaints</span>
            <?php if($l_com): ?><i class="fa-solid fa-lock text-[10px] text-yellow-500/80 ml-auto"></i><?php endif; ?>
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
