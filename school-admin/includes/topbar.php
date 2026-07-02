<?php
$basePath = (isset($base_url)) ? $base_url : '';
$adminName = $_SESSION['school_admin_name'] ?? 'Admin';
?>
<!-- ═══ Main Content Wrapper ═══ -->
<div class="flex-1 flex flex-col h-screen overflow-hidden bg-[var(--bg-app)] md:pl-[276px] transition-all duration-300">
    
    <!-- Premium Topbar -->
    <header class="h-16 premium-topbar flex items-center justify-between px-6 z-10 flex-shrink-0 mt-0 md:mt-4 md:mr-4 md:rounded-2xl shadow-sm">
        
        <div class="flex items-center flex-1">
            <!-- Mobile toggle -->
            <button type="button" class="md:hidden text-[var(--text-muted)] hover:text-[var(--text-main)] focus:outline-none mr-4" onclick="toggleMobileSidebar()">
                <i data-lucide="menu" class=" text-xl"></i>
            </button>

            <!-- Global Command Palette Search -->
            <div class="search-box relative hidden md:flex items-center px-4 py-2 w-96 cursor-text" onclick="document.getElementById('globalSearchInput').focus()">
                <i data-lucide="search" class=" text-[var(--text-muted)] text-sm"></i>
                <input id="globalSearchInput" type="text" placeholder="Search students, teachers, reports..." class="bg-transparent border-none focus:outline-none text-sm text-[var(--text-main)] w-full ml-3 placeholder-[var(--text-muted)]">
                <div class="flex items-center gap-1 bg-slate-100 dark:bg-slate-800 text-[var(--text-muted)] rounded px-2 py-0.5 text-[10px] font-bold ml-2 flex-shrink-0 border border-[var(--border-color)]">
                    <span>Ctrl</span><span>K</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button id="pwa-install-btn" class="bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white text-xs font-semibold py-2 px-4 rounded-xl flex items-center gap-2 transition-all shadow-md shadow-primary-500/20 mr-2 hidden sm:flex">
                <i data-lucide="download" class=""></i> <span>Install App</span>
            </button>
            
            <!-- AI Assistant Button -->
            <button class="w-9 h-9 rounded-xl flex items-center justify-center text-accent-500 hover:bg-accent-50 dark:hover:bg-accent-900/20 transition-colors border border-transparent hover:border-accent-200" title="Ask AI Assistant" onclick="alert('AI Assistant is processing your data... 🚀')">
                <i data-lucide="sparkles" class="text-sm"></i>
            </button>
            
            <!-- Theme Toggle -->
            <button class="w-9 h-9 rounded-xl flex items-center justify-center text-[var(--text-muted)] hover:bg-[var(--bg-panel)] hover:text-primary-500 transition-colors border border-transparent hover:border-[var(--border-color)]" title="Toggle Theme" onclick="toggleTheme()">
                <i data-lucide="moon" class=" text-sm dark:hidden"></i>
                <i data-lucide="sun" class=" text-sm hidden dark:block"></i>
            </button>

            <!-- Calendar -->
            <button class="w-9 h-9 rounded-xl flex items-center justify-center text-[var(--text-muted)] hover:bg-[var(--bg-panel)] hover:text-primary-500 transition-colors border border-transparent hover:border-[var(--border-color)]" title="Calendar" onclick="window.location.href='/schoolos/school-admin/academic-years/index.php'">
                <i data-lucide="calendar" class=" text-sm"></i>
            </button>

            <!-- Notifications -->
            <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/notifications_dropdown.php'; ?>

            <div class="w-px h-6 bg-[var(--border-color)] mx-1"></div>

            <!-- Profile Dropdown -->
            <div class="relative group cursor-pointer">
                <div class="flex items-center gap-2.5 px-2 py-1.5 rounded-xl hover:bg-[var(--bg-panel)] transition-colors border border-transparent hover:border-[var(--border-color)]">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-accent-500 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                        <?php echo strtoupper(substr($adminName, 0, 1)); ?>
                    </div>
                    <i data-lucide="chevron-down" class=" text-[var(--text-muted)] text-[10px] hidden lg:block transition-transform group-hover:rotate-180"></i>
                </div>

                <!-- Dropdown -->
                <div class="absolute right-0 mt-2 w-56 bg-[var(--bg-panel)] rounded-xl shadow-glass border border-[var(--border-color)] py-2 hidden group-hover:block z-50 transform origin-top-right transition-all opacity-0 group-hover:opacity-100 animate-slide-up">
                    <div class="px-4 py-2 border-b border-[var(--border-color)] mb-1">
                        <p class="text-sm font-semibold text-[var(--text-main)]"><?php echo htmlspecialchars($adminName); ?></p>
                        <p class="text-xs text-[var(--text-muted)]">Administrator</p>
                    </div>
                    <a href="<?php echo $basePath; ?>profile/index.php" class="flex items-center px-4 py-2 text-sm text-[var(--text-muted)] hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[var(--text-main)] transition-colors">
                        <i data-lucide="user" class=" w-5"></i> My Profile
                    </a>
                    <a href="<?php echo $basePath; ?>settings/school-settings.php" class="flex items-center px-4 py-2 text-sm text-[var(--text-muted)] hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-[var(--text-main)] transition-colors">
                        <i data-lucide="sliders-horizontal" class=" w-5"></i> Settings
                    </a>
                    <div class="border-t border-[var(--border-color)] my-1"></div>
                    <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="flex items-center px-4 py-2 text-sm text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors">
                        <i data-lucide="log-out" class=" w-5"></i> Sign out
                    </a>
                </div>
            </div>
        </div>
    </header>
