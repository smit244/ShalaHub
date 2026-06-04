<?php
$page = 'fees';
$pageTitle = 'Fee Receipts - Shalahub';
$topbarTitle = 'Receipts';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fee Receipts</h1>
            <p class="text-sm text-gray-500 mt-1">View and print past fee receipts.</p>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500 font-semibold">
                        <th class="p-4">Receipt No</th>
                        <th class="p-4">Date</th>
                        <th class="p-4">Student</th>
                        <th class="p-4">Amount</th>
                        <th class="p-4">Mode</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td colspan="6" class="p-8 text-center text-gray-500">
                            <i class="fa-solid fa-receipt text-4xl mb-3 text-gray-300"></i>
                            <p>No receipts found.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
