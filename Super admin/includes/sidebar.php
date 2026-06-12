<?php
    $adminName = $_SESSION['admin_name'] ?? 'Super Admin';
    $currentPage = $page ?? 'dashboard';
    $basePath = '/shalahub/Super admin/';
?>
<!-- Mobile Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-gray-900/50 z-30 hidden md:hidden" onclick="toggleSidebar()"></div>

<aside id="mobile-sidebar" class="w-[250px] dark-sidebar flex flex-col z-40 fixed inset-y-0 left-0 transform -translate-x-full transition-transform duration-300 md:relative md:translate-x-0 h-full">
    <div class="h-16 flex items-center px-5 border-b border-white/[0.06]">
        <div class="w-8 h-8 rounded-lg bg-indigo-500 flex items-center justify-center text-white mr-3">
            <i class="fa-solid fa-layer-group text-xs"></i>
        </div>
        <div>
            <h1 class="text-sm font-bold text-white leading-none tracking-tight">ShalaHub</h1>
            <p class="text-[9px] text-white/25 font-medium uppercase tracking-widest mt-0.5">Super Admin</p>
        </div>
    </div>

    <nav class="flex-1 px-3 py-4 overflow-y-auto sidebar-scroll space-y-0.5">
        <p class="px-4 pt-2 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Overview</p>
        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage=='dashboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-objects-column"></i><span>Dashboard</span>
        </a>
        
        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Management</p>
        <a href="<?php echo $basePath; ?>Schools/index.php" class="nav-item <?php echo ($currentPage=='schools')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-school"></i><span>Schools</span>
        </a>
        <a href="<?php echo $basePath; ?>Schools/manage-features.php" class="nav-item <?php echo ($currentPage=='manage_features')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-sliders"></i><span>Feature Access</span>
        </a>
        <a href="<?php echo $basePath; ?>subscriptions/index.php" class="nav-item <?php echo ($currentPage=='subscriptions')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i><span>Subscriptions</span>
        </a>
        <a href="<?php echo $basePath; ?>plans/index.php" class="nav-item <?php echo ($currentPage=='plans')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-tags"></i><span>Plans</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-semibold text-white/15 uppercase tracking-[0.12em]">Operations</p>
        <a href="<?php echo $basePath; ?>support/index.php" class="nav-item <?php echo ($currentPage=='support')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-headset"></i><span>Support Tickets</span>
        </a>
        <a href="<?php echo $basePath; ?>revenue/index.php" class="nav-item <?php echo ($currentPage=='revenue')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-chart-line"></i><span>Revenue</span>
        </a>
        <a href="<?php echo $basePath; ?>reports/school-report.php" class="nav-item <?php echo ($currentPage=='reports')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-file-contract"></i><span>Reports</span>
        </a>
        <a href="<?php echo $basePath; ?>notifications/email.php" class="nav-item <?php echo ($currentPage=='notifications')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Notifications</span>
        </a>
        <a href="<?php echo $basePath; ?>backups/index.php" class="nav-item <?php echo ($currentPage=='backups')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-database"></i><span>Backups</span>
        </a>
        <a href="<?php echo $basePath; ?>settings/index.php" class="nav-item <?php echo ($currentPage=='settings')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-gear"></i><span>Settings</span>
        </a>
    </nav>

    <div class="px-3 pb-3 border-t border-white/[0.06] pt-3">
        <a href="<?php echo $basePath; ?>support/index.php" class="flex items-center justify-center w-full px-4 py-2.5 bg-indigo-500 hover:bg-indigo-600 text-white rounded-xl text-xs font-semibold transition-colors shadow-lg shadow-indigo-500/20">
            <i class="fa-solid fa-sparkles mr-2"></i> Support Assistant
        </a>
        <div class="flex items-center px-3 py-2.5 mt-2 rounded-lg hover:bg-white/[0.04] transition-colors cursor-pointer">
            <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div class="ml-2.5 flex-1 min-w-0">
                <p class="text-xs font-semibold text-white/80 truncate"><?php echo htmlspecialchars($adminName); ?></p>
                <p class="text-[10px] text-white/25">Super Admin</p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-white/15 hover:text-red-400 transition-colors" title="Logout">
                <i class="fa-solid fa-right-from-bracket text-xs"></i>
            </a>
        </div>
    </div>
</aside>
