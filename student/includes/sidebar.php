<?php
$currentPage = isset($page) ? $page : 'dashboard';
$basePath = (isset($base_url)) ? $base_url : '';
?>
<!-- Sidebar -->
<aside class="w-64 bg-white border-r border-gray-100 flex flex-col z-20 hidden md:flex h-full shadow-sm">
    <div class="h-16 flex items-center px-6 border-b border-gray-100">
        <div class="w-8 h-8 rounded-lg bg-gray-900 flex items-center justify-center text-white mr-3 shadow-sm">
            <i class="fa-solid fa-graduation-cap text-sm"></i>
        </div>
        <div>
            <h1 class="text-base font-bold text-gray-900 leading-tight tracking-tight text-blue-800">ShalaHub</h1>
            <p class="text-[10px] text-gray-500 font-medium uppercase tracking-wider">Student Portal</p>
        </div>
    </div>
    
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Student</p>
        <p class="font-bold text-sm text-gray-800 truncate" title="<?php echo htmlspecialchars($_SESSION['student_name'] ?? ''); ?>">
            <?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?>
        </p>
        <p class="text-xs text-gray-500 mt-0.5 truncate"><?php echo htmlspecialchars($_SESSION['school_name'] ?? ''); ?></p>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto custom-scrollbar">
        <a href="<?php echo $basePath; ?>dashboard.php" class="sidebar-item <?php echo ($currentPage == 'dashboard') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-border-all w-6 text-lg <?php echo ($currentPage == 'dashboard') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Dashboard</span>
        </a>

        <div class="pt-4 pb-2">
            <p class="px-4 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Academics</p>
        </div>

        <a href="<?php echo $basePath; ?>attendance/attendance.php" class="sidebar-item <?php echo ($currentPage == 'attendance') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-clipboard-user w-6 text-lg <?php echo ($currentPage == 'attendance') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>My Attendance</span>
        </a>

        <a href="<?php echo $basePath; ?>assignments/index.php" class="sidebar-item <?php echo ($currentPage == 'assignments') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-book-open w-6 text-lg <?php echo ($currentPage == 'assignments') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Assignments</span>
        </a>

        <a href="<?php echo $basePath; ?>exams/results.php" class="sidebar-item <?php echo ($currentPage == 'exams') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-file-pen w-6 text-lg <?php echo ($currentPage == 'exams') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Exams & Results</span>
        </a>

        <a href="<?php echo $basePath; ?>study-materials/index.php" class="sidebar-item <?php echo ($currentPage == 'study-materials') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-laptop-file w-6 text-lg <?php echo ($currentPage == 'study-materials') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Study Materials</span>
        </a>
        
        <div class="pt-4 pb-2">
            <p class="px-4 text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Administration</p>
        </div>

        <a href="<?php echo $basePath; ?>fees/pending-fees.php" class="sidebar-item <?php echo ($currentPage == 'fees') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-indian-rupee-sign w-6 text-lg <?php echo ($currentPage == 'fees') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Fees & Payments</span>
        </a>
        
        <a href="<?php echo $basePath; ?>notices/index.php" class="sidebar-item <?php echo ($currentPage == 'notices') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
            <i class="fa-solid fa-bullhorn w-6 text-lg <?php echo ($currentPage == 'notices') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
            <span>Notices</span>
        </a>
    </nav>

    <div class="p-4 border-t border-gray-100">
        <a href="<?php echo $basePath; ?>profile/profile.php" class="flex items-center px-4 py-2.5 text-sm font-medium text-gray-600 hover:text-blue-600 hover:bg-gray-50 rounded-lg transition-colors">
            <i class="fa-solid fa-user w-6"></i> Profile
        </a>
        <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="flex items-center px-4 py-2.5 mt-1 text-sm font-medium text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">
            <i class="fa-solid fa-right-from-bracket w-6"></i> Sign out
        </a>
    </div>
</aside>

<style>
/* Custom scrollbar for sidebar */
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0,0,0,0.2); }
</style>
