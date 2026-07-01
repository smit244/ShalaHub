<?php
// Determine which panel we are in
$panelType = '';
if (isset($_SESSION['student_id']) || isset($_SESSION['student_profile_id'])) {
    $panelType = 'student';
} elseif (isset($_SESSION['teacher_id'])) {
    $panelType = 'teacher';
} elseif (isset($_SESSION['school_admin_id']) || isset($_SESSION['admin_id'])) {
    $panelType = 'school-admin';
} elseif (isset($_SESSION['executive_id'])) {
    $panelType = 'office-executive';
}

if ($panelType):
    // Active states
    $currentUri = $_SERVER['REQUEST_URI'];
    $isHome = strpos($currentUri, 'dashboard.php') !== false;
    $isSearch = strpos($currentUri, 'search') !== false || strpos($currentUri, 'explore') !== false;
    $isCalendar = strpos($currentUri, 'timetable') !== false || strpos($currentUri, 'calendar') !== false;
    $isProfile = strpos($currentUri, 'profile') !== false;
?>
<!-- Mobile Bottom Navigation (Hidden on md and larger screens) -->
<div class="print:hidden print-hidden fixed bottom-0 left-0 right-0 z-50 md:hidden bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-t border-[var(--border-color)] pb-safe shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
    <div class="flex justify-around items-center h-16">
        <a href="/schoolos/<?php echo $panelType; ?>/dashboard.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isHome ? 'text-primary-600 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
            <i class="<?php echo $isHome ? 'fa-solid' : 'fa-solid'; ?> fa-house text-xl mb-1 <?php echo $isHome ? 'transform scale-110' : ''; ?> transition-transform"></i>
            <span class="text-[10px] font-semibold">Home</span>
        </a>
        
        <?php if ($panelType === 'student' || $panelType === 'teacher'): ?>
        <a href="/schoolos/<?php echo $panelType; ?>/timetable/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isCalendar ? 'text-primary-600 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
            <i class="<?php echo $isCalendar ? 'fa-solid' : 'fa-regular'; ?> fa-calendar-days text-xl mb-1 <?php echo $isCalendar ? 'transform scale-110' : ''; ?> transition-transform"></i>
            <span class="text-[10px] font-semibold">Schedule</span>
        </a>
        <?php endif; ?>

        <?php if ($panelType === 'student'): ?>
        <!-- Study Material Quick Action -->
        <div class="relative w-full flex justify-center -mt-6">
            <a href="/schoolos/student/study-materials/index.php" class="flex items-center justify-center w-14 h-14 rounded-full bg-gradient-to-tr from-primary-600 to-accent-500 text-white shadow-lg shadow-primary-500/40 hover:scale-105 active:scale-95 transition-all border-4 border-[var(--bg-app)]">
                <i class="fa-solid fa-book-open text-xl"></i>
            </a>
        </div>
        <?php endif; ?>

        <a href="/schoolos/<?php echo $panelType; ?>/<?php echo $panelType === 'student' ? 'profile' : 'my-profile'; ?>/index.php" class="flex flex-col items-center justify-center w-full h-full <?php echo $isProfile ? 'text-primary-600 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'; ?> transition-colors">
            <i class="<?php echo $isProfile ? 'fa-solid' : 'fa-regular'; ?> fa-user text-xl mb-1 <?php echo $isProfile ? 'transform scale-110' : ''; ?> transition-transform"></i>
            <span class="text-[10px] font-semibold">Profile</span>
        </a>
        
        <button onclick="toggleMobileSidebar()" class="flex flex-col items-center justify-center w-full h-full text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
            <i class="fa-solid fa-bars text-xl mb-1"></i>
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
