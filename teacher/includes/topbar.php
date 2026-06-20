<?php
$basePath = isset($basePath) ? $basePath : '/shalahub/teacher/';
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
?>
<!-- ═══ Main Content Wrapper ═══ -->
<div class="flex-1 flex flex-col h-screen overflow-hidden bg-[var(--bg-app)] md:pl-[276px] transition-all duration-300">
    
    <!-- Premium Topbar -->
    <header class="h-16 md:h-20 bg-[var(--bg-app)] flex items-center justify-between px-4 md:px-8 z-10 flex-shrink-0 transition-all">
        
        <div class="flex items-center flex-1 gap-4">
            <!-- Mobile toggle -->
            <button type="button" class="md:hidden text-[var(--text-muted)] hover:text-[var(--text-main)] focus:outline-none p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" onclick="toggleMobileSidebar()">
                <i class="fa-solid fa-bars-staggered text-lg"></i>
            </button>

            <!-- Command Palette Trigger (Search) -->
            <button onclick="toggleCommandPalette()" class="hidden md:flex items-center gap-3 px-4 py-2 bg-white dark:bg-slate-900 border border-[var(--border-color)] rounded-full text-sm text-[var(--text-muted)] hover:text-[var(--text-main)] hover:border-slate-300 dark:hover:border-slate-600 transition-all shadow-sm w-64 lg:w-96 group">
                <i class="fa-solid fa-magnifying-glass text-[var(--text-muted)] group-hover:text-primary-500 transition-colors"></i>
                <span class="flex-1 text-left">Search anything...</span>
                <div class="flex items-center gap-1">
                    <kbd class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 rounded border border-slate-200 dark:border-slate-700">⌘</kbd>
                    <kbd class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-500 rounded border border-slate-200 dark:border-slate-700">K</kbd>
                </div>
            </button>
        </div>

        <div class="flex items-center gap-1.5 md:gap-3">
            
            <button id="pwa-install-btn" class="hidden sm:flex bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white text-xs font-bold py-2 px-4 rounded-full items-center gap-2 transition-all shadow-sm shadow-primary-500/20">
                <i class="fa-solid fa-download"></i> <span>Install App</span>
            </button>

            <!-- Theme Toggle -->
            <button onclick="toggleTheme()" class="w-10 h-10 rounded-full flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-main)] hover:bg-white dark:hover:bg-slate-800 border border-transparent hover:border-[var(--border-color)] transition-all shadow-sm" title="Toggle Theme">
                <i class="fa-solid fa-moon dark:hidden"></i>
                <i class="fa-solid fa-sun hidden dark:block text-amber-400"></i>
            </button>

            <!-- Quick Actions -->
            <a href="<?php echo $basePath; ?>timetable/index.php" class="w-10 h-10 rounded-full flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-main)] hover:bg-white dark:hover:bg-slate-800 border border-transparent hover:border-[var(--border-color)] transition-all shadow-sm hidden sm:flex" title="My Timetable">
                <i class="fa-regular fa-calendar-days text-[15px]"></i>
            </a>

            <!-- Notifications -->
            <div class="relative">
                <a href="<?php echo $basePath; ?>notifications/index.php" class="w-10 h-10 rounded-full flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-main)] hover:bg-white dark:hover:bg-slate-800 border border-transparent hover:border-[var(--border-color)] transition-all shadow-sm" title="Notifications">
                    <i class="fa-regular fa-bell text-[15px]"></i>
                    <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 rounded-full border-2 border-[var(--bg-app)] animate-pulse"></span>
                </a>
            </div>

            <div class="w-px h-6 bg-[var(--border-color)] mx-1"></div>

            <!-- Profile Dropdown -->
            <div class="relative group cursor-pointer">
                <div class="flex items-center gap-2 pl-2 pr-1 py-1 rounded-full hover:bg-white dark:hover:bg-slate-800 border border-transparent hover:border-[var(--border-color)] transition-all shadow-sm">
                    <div class="hidden lg:block text-right mr-1">
                        <p class="text-xs font-bold text-[var(--text-main)] leading-none"><?php echo htmlspecialchars($teacherName); ?></p>
                        <p class="text-[10px] font-semibold text-[var(--text-muted)] mt-1 uppercase tracking-wider">Teacher</p>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-gradient-to-r from-secondary-500 to-primary-500 flex items-center justify-center text-white text-xs font-extrabold shadow-inner">
                        <?php echo strtoupper(substr($teacherName, 0, 1)); ?>
                    </div>
                    <i class="fa-solid fa-chevron-down text-[var(--text-muted)] text-[9px] hidden lg:block mr-2 transition-transform group-hover:rotate-180"></i>
                </div>

                <!-- Dropdown Menu -->
                <div class="absolute right-0 mt-2 w-56 bg-[var(--bg-panel)] rounded-2xl shadow-glass border border-[var(--border-color)] py-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right scale-95 group-hover:scale-100 z-50">
                    <div class="px-4 py-3 border-b border-[var(--border-color)] mb-2 lg:hidden">
                        <p class="text-sm font-bold text-[var(--text-main)]"><?php echo htmlspecialchars($teacherName); ?></p>
                        <p class="text-xs text-[var(--text-muted)]">Teacher</p>
                    </div>
                    
                    <a href="<?php echo $basePath; ?>my-profile/index.php" class="flex items-center px-4 py-2.5 text-sm font-semibold text-[var(--text-main)] hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                        <i class="fa-regular fa-user w-6 text-primary-500"></i> My Profile
                    </a>
                    
                    <a href="<?php echo $basePath; ?>settings/index.php" class="flex items-center px-4 py-2.5 text-sm font-semibold text-[var(--text-main)] hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                        <i class="fa-solid fa-gear w-6 text-slate-400"></i> Settings
                    </a>
                    
                    <div class="border-t border-[var(--border-color)] my-2"></div>
                    
                    <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="flex items-center px-4 py-2.5 text-sm font-semibold text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors">
                        <i class="fa-solid fa-arrow-right-from-bracket w-6"></i> Sign out
                    </a>
                </div>
            </div>
        </div>
    </header>
