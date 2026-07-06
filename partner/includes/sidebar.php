<?php
    $partnerName = $_SESSION['partner_name'] ?? 'Partner';
    $currentPage = $page ?? 'dashboard';
    $basePath = '/schoolos/partner/';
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
            <p class="text-[10px] text-[var(--text-muted)] font-semibold uppercase tracking-widest mt-1.5">Partner Portal</p>
        </div>
    </div>

    <!-- Nav -->
    <nav class="flex-1 px-3 pt-4 pb-4 overflow-y-auto sidebar-scroll space-y-1">
        <p class="px-4 pt-2 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Overview</p>
        <a href="<?php echo $basePath; ?>dashboard.php" class="nav-item <?php echo ($currentPage=='dashboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-objects-column"></i><span>Dashboard</span>
        </a>
        
        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Business</p>
        <a href="<?php echo $basePath; ?>add_school.php" class="nav-item <?php echo ($currentPage=='add_school')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-graduation-cap"></i><span>Onboard School</span>
        </a>
        <a href="<?php echo $basePath; ?>leads/index.php" class="nav-item <?php echo ($currentPage=='leads')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-users-viewfinder"></i><span>Leads CRM</span>
        </a>
        <a href="<?php echo $basePath; ?>schools/index.php" class="nav-item <?php echo ($currentPage=='schools')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-school"></i><span>My Schools</span>
        </a>
        <a href="<?php echo $basePath; ?>wallet.php" class="nav-item <?php echo ($currentPage=='wallet')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-wallet"></i><span>Wallet & Earnings</span>
        </a>

        <p class="px-4 pt-5 pb-2 text-[10px] font-bold text-[var(--text-muted)] uppercase tracking-wider">Resources</p>
        <a href="<?php echo $basePath; ?>rewards.php" class="nav-item <?php echo ($currentPage=='rewards')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-medal"></i><span>Rewards & Badges</span>
        </a>
        <a href="<?php echo $basePath; ?>marketing.php" class="nav-item <?php echo ($currentPage=='marketing')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-bullhorn"></i><span>Marketing Assets</span>
        </a>
        <a href="<?php echo $basePath; ?>leaderboard.php" class="nav-item <?php echo ($currentPage=='leaderboard')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-trophy"></i><span>Leaderboard</span>
        </a>
        <a href="<?php echo $basePath; ?>documents/index.php" class="nav-item <?php echo ($currentPage=='documents')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-folder-open"></i><span>Document Center</span>
        </a>
        <a href="<?php echo $basePath; ?>certificates.php" class="nav-item <?php echo ($currentPage=='certificates')?'active':''; ?>">
            <i class="nav-icon fa-solid fa-certificate"></i><span>My Certificates</span>
        </a>
    </nav>

    <!-- Bottom: Profile -->
    <div class="p-4 border-t border-[var(--border-color)]">
        <div class="flex items-center p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer border border-transparent hover:border-[var(--border-color)]">
            <div class="w-9 h-9 rounded-full bg-gradient-to-r from-sky-500 to-blue-500 flex items-center justify-center text-white text-sm font-bold shadow-sm ring-2 ring-white dark:ring-slate-900">
                <?php echo strtoupper(substr($partnerName, 0, 1)); ?>
            </div>
            <div class="ml-3 flex-1 min-w-0">
                <p class="text-sm font-semibold text-[var(--text-main)] truncate"><?php echo htmlspecialchars($partnerName); ?></p>
                <p class="text-[11px] text-[var(--text-muted)] truncate"><?php echo htmlspecialchars($_SESSION['partner_level'] ?? 'Partner'); ?></p>
            </div>
            <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="text-[var(--text-muted)] hover:text-rose-500 transition-colors p-2" title="Sign out">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>
