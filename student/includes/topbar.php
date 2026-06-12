<?php
$basePath = (isset($base_url)) ? $base_url : '';
$studentName = $_SESSION['student_name'] ?? 'Student';
?>
<div class="flex-1 flex flex-col h-screen overflow-hidden">
    <header class="h-14 bg-white border-b border-gray-100/80 flex items-center justify-between px-6 z-10 flex-shrink-0">
        <div class="flex items-center flex-1">
            <button type="button" class="md:hidden text-gray-400 hover:text-gray-700 focus:outline-none mr-3" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
            <h2 class="text-base font-semibold text-gray-800 hidden md:block">
                <?php echo isset($topbarTitle) ? htmlspecialchars($topbarTitle) : 'Dashboard'; ?>
            </h2>
        </div>
        <div class="flex items-center gap-1">
            <button id="pwa-install-btn" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold py-1.5 px-3 rounded-lg flex items-center gap-1.5 transition-colors shadow-sm mr-2">
                <i class="fa-solid fa-download"></i> <span class="hidden sm:inline">Install App</span>
            </button>
            <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-gray-50 hover:text-gray-600 transition-colors relative">
                <i class="fa-regular fa-bell text-sm"></i>
                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full border border-white"></span>
            </button>
            <div class="w-px h-6 bg-gray-100 mx-2"></div>
            <div class="relative group cursor-pointer">
                <div class="flex items-center gap-2.5 px-1.5 py-1 rounded-lg hover:bg-gray-50 transition-colors">
                    <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold">
                        <?php echo strtoupper(substr($studentName, 0, 1)); ?>
                    </div>
                    <div class="hidden lg:block text-right">
                        <p class="text-xs font-semibold text-gray-700 leading-none"><?php echo htmlspecialchars($studentName); ?></p>
                        <p class="text-[10px] text-gray-400 mt-0.5">Class <?php echo htmlspecialchars($_SESSION['class_id'] ?? '-'); ?></p>
                    </div>
                </div>
                <div class="absolute right-0 mt-1 w-48 bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 hidden group-hover:block z-50">
                    <a href="<?php echo $basePath; ?>profile/profile.php" class="flex items-center px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"><i class="fa-regular fa-user w-5 text-gray-400"></i> My Profile</a>
                    <a href="<?php echo $basePath; ?>settings/account-settings.php" class="flex items-center px-4 py-2 text-sm text-gray-600 hover:bg-gray-50"><i class="fa-solid fa-gear w-5 text-gray-400"></i> Settings</a>
                    <div class="border-t border-gray-100 my-1"></div>
                    <a href="<?php echo $basePath; ?>controllers/AuthController.php?action=logout" class="flex items-center px-4 py-2 text-sm text-red-500 hover:bg-red-50"><i class="fa-solid fa-right-from-bracket w-5"></i> Sign out</a>
                </div>
            </div>
        </div>
    </header>
