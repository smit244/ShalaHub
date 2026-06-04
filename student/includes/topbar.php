<?php
$basePath = (isset($base_url)) ? $base_url : '';
?>
<!-- Main Content Wrapper -->
<div class="flex-1 flex flex-col h-screen overflow-hidden bg-gray-50">
    
    <!-- Topbar -->
    <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-6 z-10 shadow-sm relative">
        <div class="flex items-center">
            <!-- Mobile Menu Toggle -->
            <button class="md:hidden text-gray-500 hover:text-gray-700 focus:outline-none">
                <i class="fa-solid fa-bars text-xl"></i>
            </button>
            
            <h2 class="text-xl font-semibold text-gray-800 hidden md:block ml-2">
                <?php echo isset($topbarTitle) ? htmlspecialchars($topbarTitle) : 'Dashboard'; ?>
            </h2>
        </div>

        <div class="flex items-center space-x-4">
            <!-- Notifications -->
            <button class="text-gray-400 hover:text-blue-600 relative transition-colors">
                <i class="fa-regular fa-bell text-xl"></i>
                <span class="absolute top-0 right-0 -mt-1 -mr-1 flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500 border-2 border-white"></span>
                </span>
            </button>

            <div class="h-8 w-px bg-gray-200 mx-2"></div>

            <!-- Profile Dropdown -->
            <div class="relative group cursor-pointer">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold border border-blue-200">
                        <?php echo strtoupper(substr($_SESSION['student_name'] ?? 'S', 0, 1)); ?>
                    </div>
                    <div class="hidden md:block text-sm">
                        <p class="font-medium text-gray-700 leading-none"><?php echo htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?></p>
                        <p class="text-gray-400 text-xs mt-1">Class <?php echo htmlspecialchars($_SESSION['class_id'] ?? '-'); ?></p>
                    </div>
                    <i class="fa-solid fa-chevron-down text-gray-400 text-xs ml-1 transition-transform group-hover:rotate-180"></i>
                </div>

                <!-- Dropdown Menu -->
                <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-100 py-1 hidden group-hover:block transition-all opacity-0 group-hover:opacity-100 transform translate-y-2 group-hover:translate-y-0 origin-top-right">
                    <a href="<?php echo $basePath; ?>profile/profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-blue-600">
                        <i class="fa-regular fa-user w-5"></i> My Profile
                    </a>
                    <a href="<?php echo $basePath; ?>settings/account-settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-blue-600">
                        <i class="fa-solid fa-gear w-5"></i> Settings
                    </a>
                    <div class="border-t border-gray-100 my-1"></div>
                    <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i class="fa-solid fa-right-from-bracket w-5"></i> Sign out
                    </a>
                </div>
            </div>
        </div>
    </header>
