<?php
    $adminName = $_SESSION['admin_name'] ?? 'Super Admin';
    $currentPage = $page ?? 'dashboard';
    $basePath = '/Shalahub/Super admin/';
?>
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-100 flex flex-col z-20 hidden md:flex h-full">
        <div class="h-16 flex items-center px-6 border-b border-gray-100">
            <div class="w-8 h-8 rounded-lg bg-gray-900 flex items-center justify-center text-white mr-3 shadow-sm">
                <i class="fa-solid fa-layer-group text-sm"></i>
            </div>
            <div>
                <h1 class="text-base font-bold text-gray-900 leading-tight tracking-tight text-blue-800">ShalaHub</h1>
                <p class="text-[10px] text-gray-500 font-medium uppercase tracking-wider">Super Admin</p>
            </div>
        </div>
        
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            <a href="<?php echo $basePath; ?>dashboard.php" class="sidebar-item <?php echo ($currentPage == 'dashboard') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-border-all w-6 text-lg <?php echo ($currentPage == 'dashboard') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Dashboard</span>
            </a>
            
            <a href="<?php echo $basePath; ?>Schools/index.php" class="sidebar-item <?php echo ($currentPage == 'schools') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-school w-6 text-lg <?php echo ($currentPage == 'schools') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Schools</span>
            </a>
            
            <a href="<?php echo $basePath; ?>subscriptions/index.php" class="sidebar-item <?php echo ($currentPage == 'subscriptions') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-file-invoice-dollar w-6 text-lg <?php echo ($currentPage == 'subscriptions') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Subscriptions</span>
            </a>
            
            <a href="<?php echo $basePath; ?>plans/index.php" class="sidebar-item <?php echo ($currentPage == 'plans') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-tags w-6 text-lg <?php echo ($currentPage == 'plans') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Plans</span>
            </a>
            
            <a href="<?php echo $basePath; ?>support/index.php" class="sidebar-item <?php echo ($currentPage == 'support') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-headset w-6 text-lg <?php echo ($currentPage == 'support') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Support Tickets</span>
            </a>
            
            <a href="<?php echo $basePath; ?>revenue/index.php" class="sidebar-item <?php echo ($currentPage == 'revenue') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-chart-line w-6 text-lg <?php echo ($currentPage == 'revenue') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Revenue</span>
            </a>

            <a href="<?php echo $basePath; ?>reports/school-report.php" class="sidebar-item <?php echo ($currentPage == 'reports') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-file-contract w-6 text-lg <?php echo ($currentPage == 'reports') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Reports</span>
            </a>
            
            <a href="<?php echo $basePath; ?>notifications/email.php" class="sidebar-item <?php echo ($currentPage == 'notifications') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-bullhorn w-6 text-lg <?php echo ($currentPage == 'notifications') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Notifications</span>
            </a>
            
            <a href="<?php echo $basePath; ?>backups/index.php" class="sidebar-item <?php echo ($currentPage == 'backups') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-database w-6 text-lg <?php echo ($currentPage == 'backups') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Backups</span>
            </a>
            
            <a href="<?php echo $basePath; ?>settings/index.php" class="sidebar-item <?php echo ($currentPage == 'settings') ? 'sidebar-active' : ''; ?> flex items-center px-4 py-2.5 rounded-lg text-sm font-medium transition-colors">
                <i class="fa-solid fa-gear w-6 text-lg <?php echo ($currentPage == 'settings') ? 'text-blue-600' : 'text-gray-400'; ?>"></i> 
                <span>Settings</span>
            </a>
        </nav>
        
        <div class="p-4 mt-auto">
            <a href="<?php echo $basePath; ?>support/index.php" class="flex items-center justify-center w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold transition-colors shadow-sm">
                <i class="fa-solid fa-sparkles mr-2"></i> Support Assistant
            </a>
        </div>
    </aside>
