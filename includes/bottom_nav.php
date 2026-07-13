<?php
// Determine which panel we are in
$panelType = '';
if (isset($_SESSION['student_id']) || isset($_SESSION['student_profile_id'])) {
    $panelType = 'student';
} elseif (isset($_SESSION['teacher_id'])) {
    $panelType = 'teacher';
} elseif (isset($_SESSION['school_admin_id']) || isset($_SESSION['admin_id'])) {
    $panelType = 'school-admin';
} elseif (isset($_SESSION['office_executive_id']) || isset($_SESSION['executive_id'])) {
    $panelType = 'office-executive';
}

if ($panelType):
    // Active states
    $currentUri = $_SERVER['REQUEST_URI'];
    $isHome = strpos($currentUri, 'dashboard.php') !== false;
    $isCalendar = strpos($currentUri, '/timetable/') !== false || strpos($currentUri, 'calendar') !== false;
    $isProfile = strpos($currentUri, '/profile/') !== false || strpos($currentUri, '/my-profile/') !== false;
    $isStudents = strpos($currentUri, '/students/') !== false;
    $isTeachers = strpos($currentUri, '/teachers/') !== false;
    $isAttendance = strpos($currentUri, '/attendance/') !== false;
    $isFees = strpos($currentUri, '/fees/') !== false;
?>
<!-- Mobile Bottom Navigation (Hidden on md and larger screens) -->
<div class="print:hidden print-hidden fixed bottom-0 left-0 right-0 z-50 md:hidden bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-t border-[var(--border-color)] pb-safe shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
    <div class="flex justify-around items-center h-16">
        
        <!-- HOME (All Roles) -->
        <a href="/schoolos/<?php echo $panelType; ?>/dashboard.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isHome ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
            <i class="fa-solid fa-house text-[20px] mb-1 <?php echo $isHome ? 'transform scale-110' : ''; ?> transition-transform"></i>
            <span class="text-[10px] font-semibold">Home</span>
        </a>
        
        <?php if ($panelType === 'school-admin'): ?>
            <!-- ADMIN SPECIFIC LINKS -->
            <a href="/schoolos/school-admin/students/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isStudents ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-user-graduate text-[20px] mb-1 <?php echo $isStudents ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Students</span>
            </a>
            <a href="/schoolos/school-admin/teachers/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isTeachers ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-chalkboard-user text-[20px] mb-1 <?php echo $isTeachers ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Teachers</span>
            </a>

        <?php elseif ($panelType === 'teacher'): ?>
            <!-- TEACHER SPECIFIC LINKS -->
            <a href="/schoolos/teacher/attendance/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isAttendance ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-clipboard-user text-[20px] mb-1 <?php echo $isAttendance ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Attendance</span>
            </a>
            <a href="/schoolos/teacher/timetable/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isCalendar ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-calendar-days text-[20px] mb-1 <?php echo $isCalendar ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Schedule</span>
            </a>

        <?php elseif ($panelType === 'student'): ?>
            <!-- STUDENT SPECIFIC LINKS -->
            <a href="/schoolos/student/timetable/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isCalendar ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-calendar-days text-[20px] mb-1 <?php echo $isCalendar ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Schedule</span>
            </a>
            
            <!-- Study Material Quick Action (Center FAB style) -->
            <div class="relative w-full flex justify-center -mt-6">
                <a href="/schoolos/student/study-materials/index.php" class="flex items-center justify-center w-14 h-14 rounded-full text-white shadow-lg shadow-[var(--theme-color)]/40 hover:scale-105 active:scale-95 transition-all border-4 border-[#F4F5F7] dark:border-slate-900" style="background: var(--theme-color);">
                    <i class="fa-solid fa-book-open text-xl"></i>
                </a>
            </div>

            <a href="/schoolos/student/attendance/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isAttendance ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-clipboard-user text-[20px] mb-1 <?php echo $isAttendance ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Attendance</span>
            </a>

        <?php elseif ($panelType === 'office-executive'): ?>
            <!-- OFFICE EXECUTIVE SPECIFIC LINKS -->
            <a href="/schoolos/office-executive/students/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isStudents ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-users text-[20px] mb-1 <?php echo $isStudents ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Students</span>
            </a>
            <a href="/schoolos/office-executive/fees/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isFees ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
                <i class="fa-solid fa-indian-rupee-sign text-[20px] mb-1 <?php echo $isFees ? 'transform scale-110' : ''; ?> transition-transform"></i>
                <span class="text-[10px] font-semibold">Fees</span>
            </a>
        <?php endif; ?>

        <!-- PROFILE (All Roles Except some, handled dynamically) -->
        <a href="/schoolos/<?php echo $panelType; ?>/<?php echo ($panelType === 'school-admin' || $panelType === 'student' || $panelType === 'office-executive') ? 'profile' : 'my-profile'; ?>/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isProfile ? 'text-[var(--theme-color)]' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
            <i class="fa-user text-[20px] mb-1 <?php echo $isProfile ? 'fa-solid transform scale-110' : 'fa-regular'; ?> transition-transform"></i>
            <span class="text-[10px] font-semibold">Profile</span>
        </a>
        
        <!-- MENU -->
        <button onclick="toggleMobileSidebar()" class="flex flex-col items-center justify-center w-full h-full text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
            <i class="fa-solid fa-bars text-[20px] mb-1"></i>
            <span class="text-[10px] font-semibold">Menu</span>
        </button>
    </div>
</div>

<style>
/* Safe area inset for iOS */
.pb-safe {
    padding-bottom: env(safe-area-inset-bottom);
}
</style>
<?php endif; ?>
