    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">
        
        <!-- Top Header -->
        <header class="h-14 bg-white border-b border-gray-100/80 flex items-center justify-between px-6 z-10 flex-shrink-0">
            <div class="flex items-center space-x-4 flex-1">
                <?php if(isset($backUrl) && $backUrl): ?>
                    <a href="<?php echo $backUrl; ?>" class="text-gray-400 hover:text-indigo-500"><i class="fa-solid fa-arrow-left"></i></a>
                <?php else: ?>
                    <button type="button" class="md:hidden text-gray-400 hover:text-gray-700 focus:outline-none" onclick="toggleSidebar()">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                <?php endif; ?>
                
                <h2 class="text-base font-bold text-gray-800 hidden md:block">ShalaHub ERP</h2>
                
                <!-- Search Bar -->
                <div class="search-box hidden md:flex items-center px-3 py-1.5 w-80 ml-4">
                    <i class="fa-solid fa-magnifying-glass text-gray-300 text-xs"></i>
                    <input type="text" placeholder="Search schools, metrics..." class="bg-transparent border-none focus:outline-none text-sm text-gray-700 w-full ml-2.5 placeholder-gray-400">
                    <div class="flex items-center gap-0.5 bg-gray-200/60 text-gray-400 rounded px-1.5 py-0.5 text-[10px] font-semibold ml-2 flex-shrink-0">
                        <span>⌘</span><span>K</span>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="hidden lg:flex items-center space-x-5 ml-6">
                    <a href="/shalahub/Super admin/Schools/index.php" class="text-xs text-gray-400 hover:text-gray-700 font-medium transition-colors">Directory</a>
                    <a href="/shalahub/Super admin/subscriptions/index.php" class="text-xs text-gray-400 hover:text-gray-700 font-medium transition-colors">Subscriptions</a>
                    <a href="/shalahub/Super admin/reports/school-report.php" class="text-xs text-gray-400 hover:text-gray-700 font-medium transition-colors">Reports</a>
                </div>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-1">
                <button id="pwa-install-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold py-1.5 px-3 rounded-lg flex items-center gap-1.5 transition-colors shadow-sm mr-2">
                    <i class="fa-solid fa-download"></i> <span class="hidden sm:inline">Install App</span>
                </button>
                
                <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-50 hover:text-gray-600 transition-colors hidden sm:flex"><i class="fa-solid fa-grip text-sm"></i></button>
                
                <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-50 hover:text-gray-600 transition-colors relative">
                    <i class="fa-regular fa-bell text-sm"></i>
                    <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full border border-white"></span>
                </button>

                <div class="w-px h-6 bg-gray-100 mx-2"></div>

                <div class="relative flex items-center">
                    <a href="/shalahub/Super admin/controllers/AuthController.php?action=logout" class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold hover:ring-2 hover:ring-indigo-200 transition-all">
                            <?php echo strtoupper(substr($adminName ?? 'A', 0, 1)); ?>
                        </div>
                    </a>
                </div>
            </div>
        </header>
