<?php
$page = 'certificates';
$pageTitle = 'Certificate Templates - Shalahub';
$topbarTitle = 'Certificate Templates';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Certificate Templates</h1>
            <p class="text-sm text-gray-500 mt-1">Available certificate formats in the system.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
            <a href="generate.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition-colors shadow-sm flex items-center">
                <i class="fa-solid fa-plus mr-2"></i> Generate New
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Bonafide Template -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
            <div class="h-32 bg-indigo-50 flex items-center justify-center border-b border-gray-100">
                <i class="fa-solid fa-id-card text-5xl text-indigo-300"></i>
            </div>
            <div class="p-5">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Bonafide Certificate</h3>
                <p class="text-sm text-gray-500 mb-4 line-clamp-2">Standard bonafide certificate confirming the student is currently studying in the school.</p>
                <div class="flex justify-between items-center">
                    <span class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-full">Standard A4</span>
                    <a href="generate.php" class="text-sm text-blue-600 hover:underline font-medium">Use Template <i class="fa-solid fa-arrow-right ml-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Character Template -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
            <div class="h-32 bg-green-50 flex items-center justify-center border-b border-gray-100">
                <i class="fa-solid fa-star text-5xl text-green-300"></i>
            </div>
            <div class="p-5">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Character Certificate</h3>
                <p class="text-sm text-gray-500 mb-4 line-clamp-2">Certificate of good moral character issued to students upon request.</p>
                <div class="flex justify-between items-center">
                    <span class="text-xs font-semibold text-green-600 bg-green-50 px-2.5 py-1 rounded-full">Standard A4</span>
                    <a href="generate.php" class="text-sm text-blue-600 hover:underline font-medium">Use Template <i class="fa-solid fa-arrow-right ml-1"></i></a>
                </div>
            </div>
        </div>

        <!-- Leaving Template -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
            <div class="h-32 bg-red-50 flex items-center justify-center border-b border-gray-100">
                <i class="fa-solid fa-building-columns text-5xl text-red-300"></i>
            </div>
            <div class="p-5">
                <h3 class="text-lg font-bold text-gray-900 mb-2">School Leaving (LC)</h3>
                <p class="text-sm text-gray-500 mb-4 line-clamp-2">Official school leaving certificate (LC/TC) when a student graduates or transfers.</p>
                <div class="flex justify-between items-center">
                    <span class="text-xs font-semibold text-red-600 bg-red-50 px-2.5 py-1 rounded-full">Standard A4</span>
                    <a href="generate.php" class="text-sm text-blue-600 hover:underline font-medium">Use Template <i class="fa-solid fa-arrow-right ml-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
