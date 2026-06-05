<?php
$page = 'fees';
$pageTitle = 'Fee Reports - Shalahub';
$topbarTitle = 'Fee Reports';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fee Reports</h1>
            <p class="text-sm text-gray-500 mt-1">Analytics and summaries of fee collections.</p>
        </div>
    </div>

    <!-- Cards Section -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Total Collected</p>
                <h3 class="text-2xl font-bold text-gray-900">₹0.00</h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                <i class="fa-solid fa-indian-rupee-sign text-xl"></i>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Total Pending</p>
                <h3 class="text-2xl font-bold text-gray-900">₹0.00</h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center text-orange-600">
                <i class="fa-solid fa-clock text-xl"></i>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500 mb-1">Today's Collection</p>
                <h3 class="text-2xl font-bold text-gray-900">₹0.00</h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                <i class="fa-solid fa-calendar-day text-xl"></i>
            </div>
        </div>
    </div>

    <!-- Charts / Detail placeholder -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Recent Report Data</h3>
        <div class="p-8 text-center text-gray-500">
            <i class="fa-solid fa-chart-line text-4xl mb-3 text-gray-300"></i>
            <p>Sufficient data is not available yet to generate complex reports.</p>
        </div>
    </div>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
