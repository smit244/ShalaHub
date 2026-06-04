    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden relative bg-white">
        
        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-6 z-10 w-full">
            <div class="flex items-center space-x-6 flex-1">
                <?php if(isset($backUrl) && $backUrl): ?>
                    <a href="<?php echo $backUrl; ?>" class="text-gray-400 hover:text-blue-600 md:hidden lg:inline-block"><i class="fa-solid fa-arrow-left"></i></a>
                <?php else: ?>
                    <button class="md:hidden text-gray-400 hover:text-blue-600 focus:outline-none">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                <?php endif; ?>
                
                <h2 class="text-lg font-bold text-blue-700 hidden md:block tracking-wide">ShalaHub ERP</h2>
                
                <!-- Search Bar -->
                <div class="hidden md:flex items-center bg-gray-50 rounded-lg px-3 py-1.5 border border-gray-200 w-96 ml-4">
                    <i class="fa-solid fa-search text-gray-400 text-sm"></i>
                    <input type="text" placeholder="Search schools, metrics..." class="bg-transparent border-none focus:outline-none text-sm text-gray-700 w-full ml-2 placeholder-gray-400">
                    <div class="bg-gray-200 text-gray-500 rounded px-1.5 py-0.5 text-[10px] font-bold">⌘K</div>
                </div>

                <!-- Quick Links -->
                <div class="hidden lg:flex items-center space-x-6 ml-6">
                    <a href="/Shalahub/Super admin/Schools/index.php" class="text-sm text-gray-500 hover:text-gray-800 font-medium transition-colors">Directory</a>
                    <a href="/Shalahub/Super admin/subscriptions/index.php" class="text-sm text-gray-500 hover:text-gray-800 font-medium transition-colors">Subscriptions</a>
                    <a href="/Shalahub/Super admin/reports/school-report.php" class="text-sm text-gray-500 hover:text-gray-800 font-medium transition-colors">Reports</a>
                </div>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center space-x-5">
                <button class="text-gray-400 hover:text-gray-700 transition-colors hidden sm:block"><i class="fa-solid fa-grip text-lg"></i></button>
                <button class="text-gray-400 hover:text-gray-700 transition-colors hidden sm:block"><i class="fa-solid fa-globe text-lg"></i></button>
                
                <button class="text-gray-400 hover:text-gray-700 transition-colors relative">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span class="absolute top-0 right-0 -mt-1 -mr-1 bg-red-500 text-white text-[9px] font-bold px-1 rounded-full border border-white">3</span>
                </button>
                
                <button class="hidden md:flex items-center bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-full px-3 py-1.5 text-xs font-bold transition-colors">
                    <i class="fa-solid fa-sparkles mr-1.5"></i> AI Assistant
                </button>

                <div class="relative flex items-center">
                    <a href="/Shalahub/Super admin/controllers/AuthController.php?action=logout" class="flex items-center">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($adminName ?? 'Admin'); ?>&background=0D8ABC&color=fff&rounded=true" alt="Profile" class="w-8 h-8 rounded-full border border-gray-200 shadow-sm cursor-pointer hover:ring-2 hover:ring-blue-100 transition-all">
                    </a>
                </div>
            </div>
        </header>
