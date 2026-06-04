<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = (isset($base_url)) ? $base_url : '';
?>
<!-- Sidebar -->
<aside class="w-64 bg-brand-900 text-white flex flex-col hidden md:flex shadow-2xl relative z-20">
    <div class="h-16 flex items-center px-6 border-b border-brand-700/50">
        <i class="fa-solid fa-graduation-cap text-2xl text-brand-50 mr-3"></i>
        <span class="text-xl font-bold tracking-wide">ShalaHub</span>
    </div>
    
    <div class="px-6 py-4 border-b border-brand-700/50">
        <p class="text-xs text-brand-100 uppercase tracking-wider mb-1">School Panel</p>
        <p class="font-semibold text-sm truncate" title="<?php echo htmlspecialchars($_SESSION['school_name'] ?? ''); ?>">
            <?php echo htmlspecialchars($_SESSION['school_name'] ?? 'School Admin'); ?>
        </p>
    </div>

    <div class="flex-1 overflow-y-auto py-4 px-3 space-y-1 custom-scrollbar">
        <a href="<?php echo $basePath; ?>dashboard.php" class="sidebar-item <?php echo ($currentPage == 'dashboard') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-chart-pie w-6 text-lg <?php echo ($currentPage == 'dashboard') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Dashboard</span>
        </a>

        <div class="pt-4 pb-2">
            <p class="px-4 text-xs font-semibold text-brand-100/70 uppercase tracking-wider">Academics</p>
        </div>

        <a href="<?php echo $basePath; ?>students/index.php" class="sidebar-item <?php echo ($currentPage == 'students') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-users w-6 text-lg <?php echo ($currentPage == 'students') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Students</span>
        </a>

        <a href="<?php echo $basePath; ?>teachers/index.php" class="sidebar-item <?php echo ($currentPage == 'teachers') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-chalkboard-user w-6 text-lg <?php echo ($currentPage == 'teachers') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Teachers</span>
        </a>

        <a href="<?php echo $basePath; ?>attendance/student-attendance.php" class="sidebar-item <?php echo ($currentPage == 'attendance') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-clipboard-user w-6 text-lg <?php echo ($currentPage == 'attendance') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Attendance</span>
        </a>

        <a href="<?php echo $basePath; ?>exams/exam-list.php" class="sidebar-item <?php echo ($currentPage == 'exams') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-file-pen w-6 text-lg <?php echo ($currentPage == 'exams') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Exams & Results</span>
        </a>
        
        <div class="pt-4 pb-2">
            <p class="px-4 text-xs font-semibold text-brand-100/70 uppercase tracking-wider">Administration</p>
        </div>

        <a href="<?php echo $basePath; ?>fees/fee-collection.php" class="sidebar-item <?php echo ($currentPage == 'fees') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-indian-rupee-sign w-6 text-lg <?php echo ($currentPage == 'fees') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Fees Collection</span>
        </a>
        
        <a href="<?php echo $basePath; ?>communication/notices.php" class="sidebar-item <?php echo ($currentPage == 'communication') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium hover:bg-brand-700/50 text-white">
            <i class="fa-solid fa-bullhorn w-6 text-lg <?php echo ($currentPage == 'communication') ? 'text-brand-100' : 'text-brand-500'; ?>"></i> 
            <span>Notices / Comm</span>
        </a>
    </div>

    <div class="p-4 border-t border-brand-700/50">
        <a href="<?php echo $basePath; ?>settings/school-settings.php" class="flex items-center px-4 py-2 text-sm font-medium text-brand-100 hover:text-white hover:bg-brand-700/50 rounded-lg transition-colors">
            <i class="fa-solid fa-gear w-6"></i> Settings
        </a>
        <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="flex items-center px-4 py-2 mt-1 text-sm font-medium text-red-300 hover:text-red-100 hover:bg-red-900/50 rounded-lg transition-colors">
            <i class="fa-solid fa-right-from-bracket w-6"></i> Logout
        </a>
    </div>
</aside>

<style>
/* Custom scrollbar for sidebar */
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.3); }
</style>
