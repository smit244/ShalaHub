<?php
    $adminName = $_SESSION['admin_name'] ?? 'Super Admin';
    $currentPage = $page ?? 'dashboard';
    $basePath = '/schoolos/Super admin/';
?>
<!-- Mobile Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-30 hidden md:hidden transition-opacity" onclick="toggleMobileSidebar()"></div>

<!-- Premium Floating Sidebar -->
<aside id="sidebar" class="w-[260px] floating-sidebar flex flex-col z-40 fixed inset-y-0 left-0 md:inset-y-4 md:left-4 md:rounded-2xl transform -translate-x-full transition-all duration-300 md:translate-x-0 md:h-[calc(100vh-32px)] shadow-glass overflow-hidden">

    <!-- Logo -->
    <div class="h-20 flex items-center px-6 border-b border-[var(--border-color)]">
        <img src="/schoolos/assets/images/schoolos-logo.png" alt="SchoolOS Logo" class="w-10 h-10 rounded-xl object-contain bg-white shadow-sm ring-1 ring-slate-900/5 mr-3 p-1">
        <div class="overflow-hidden flex-1">
            <h1 class="text-sm font-bold text-[var(--text-main)] leading-none tracking-tight truncate">SchoolOS</h1>
            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">Super Admin</p>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 pt-4 pb-4 overflow-y-auto sidebar-scroll space-y-1">
        <p class="px-4 pt-2 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Overview</p>
        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage=='dashboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-objects-column"></i><span>Dashboard</span>
        </a>
        
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Management</p>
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
        <a href="<?php echo $basePath; ?>partners/index.php" class="nav-item <?php echo ($currentPage=='partners')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-handshake"></i><span>Partners Directory</span>
        </a>
        <a href="<?php echo $basePath; ?>partners/levels.php" class="nav-item <?php echo ($currentPage=='partner_levels')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-layer-group"></i><span>Partner Levels</span>
        </a>
        <a href="<?php echo $basePath; ?>partners/marketing_assets.php" class="nav-item <?php echo ($currentPage=='marketing_assets')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Marketing Assets</span>
        </a>
        <a href="<?php echo $basePath; ?>gamification/rules.php" class="nav-item <?php echo ($currentPage=='gamification_rules')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-gamepad"></i><span>Gamification Rules</span>
        </a>
        <a href="<?php echo $basePath; ?>gamification/rewards.php" class="nav-item <?php echo ($currentPage=='gamification_rewards')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-gift"></i><span>Reward Approvals</span>
        </a>
        <a href="<?php echo $basePath; ?>gamification/certificates.php" class="nav-item <?php echo ($currentPage=='gamification_certificates')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i><span>Certificates Registry</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Operations</p>
        <div class="space-y-1">
            <a href="<?php echo $basePath; ?>hosting/index.php" class="nav-item <?php echo ($currentPage=='hosting_manage')?'active':''; ?>">
                <i class="nav-icon fa-solid fa-server"></i><span>Hosting Management</span>
            </a>
            <a href="<?php echo $basePath; ?>hosting/add-school.php" class="nav-item <?php echo ($currentPage=='hosting_add')?'active':''; ?> pl-10 text-xs">
                <i class="nav-icon fa-solid fa-plus text-[10px]"></i><span>Add School (Hosting)</span>
            </a>
            <a href="<?php echo $basePath; ?>hosting/dns-verification.php" class="nav-item <?php echo ($currentPage=='hosting_dns')?'active':''; ?> pl-10 text-xs">
                <i class="nav-icon fa-solid fa-globe text-[10px]"></i><span>DNS Verification</span>
            </a>
            <a href="<?php echo $basePath; ?>hosting/deployment-logs.php" class="nav-item <?php echo ($currentPage=='hosting_logs')?'active':''; ?> pl-10 text-xs">
                <i class="nav-icon fa-solid fa-terminal text-[10px]"></i><span>Deployment Logs</span>
            </a>
        </div>
        <a href="<?php echo $basePath; ?>support/index.php" class="nav-item <?php echo ($currentPage=='support')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-headset"></i><span>Support Tickets</span>
        </a>
        <div class="px-4 py-2 mt-2">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Finance</p>
        </div>
        <a href="<?php echo $basePath; ?>partners/commissions.php" class="nav-item <?php echo ($currentPage=='partner_commissions')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-file-invoice-dollar"></i><span>Commission Ledger</span>
        </a>
        <a href="<?php echo $basePath; ?>partners/withdrawals.php" class="nav-item <?php echo ($currentPage=='partner_withdrawals')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-money-bill-transfer"></i><span>Payout Requests</span>
        </a>
        <a href="<?php echo $basePath; ?>partners/settings.php" class="nav-item <?php echo ($currentPage=='partner_settings')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-gear"></i><span>Finance Settings</span>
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

    <!-- Bottom: Profile -->
    <div class="p-4 border-t border-[var(--border-color)]">
        <a href="<?php echo $basePath; ?>support/index.php" class="flex items-center justify-center w-full px-4 py-2.5 bg-primary-500 hover:bg-primary-600 text-white rounded-xl text-xs font-semibold transition-colors shadow-lg shadow-primary-500/20 mb-3">
            <i class="fa-solid fa-sparkles mr-2"></i> Support Assistant
        </a>
        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">
            <div class="w-9 h-9 rounded-full bg-gradient-to-r from-secondary-500 to-primary-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">
                <?php echo strtoupper(substr($adminName, 0, 1)); ?>
            </div>
            <div class="ml-3 flex-1 min-w-0">
                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($adminName); ?></p>
                <p class="text-[11px] text-[var(--text-muted)] truncate">Super Admin</p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>
